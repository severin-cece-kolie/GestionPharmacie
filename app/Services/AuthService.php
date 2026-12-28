<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Clock;
use App\Core\Db;
use App\Models\Utilisateur;

final class AuthService
{
    public const WINDOW_MINUTES = 15;
    private const MAX_PER_ACCOUNT_AND_IP = 5;
    private const MAX_PER_ACCOUNT = 30;
    private const MAX_PER_IP = 30;
    public const MIN_LENGTH = 10;

    public function __construct(
        private readonly Db $db,
        private readonly Utilisateur $users,
        private readonly Audit $audit,
        private readonly string $ip
    ) {
    }

    /** @return array{id:int,version:int} */
    public function attempt(string $identifiant, string $password): array
    {
        $identifiant = mb_strtolower(mb_substr($identifiant, 0, 60));
        if ($this->blocked($identifiant)) {
            throw new BusinessException('Trop de tentatives. Réessayez dans ' . self::WINDOW_MINUTES . ' minutes.');
        }
        // Compte avant la verification : des essais simultanes ne passent pas entre les mailles.
        $attempt = $this->db->insert('tentatives_connexion', ['identifiant' => $identifiant, 'ip' => $this->ip, 'cree_le' => Clock::now()]);

        $user = $this->users->findByLogin($identifiant);
        // Meme duree de calcul que le compte existe ou non.
        $valid = password_verify($password, $user['mot_de_passe'] ?? self::dummyHash());
        if ($user === null || !$valid || !(int) $user['actif']) {
            $this->audit->log('connexion.echec', 'utilisateur', null, [], $identifiant);
            throw new BusinessException('Identifiant ou mot de passe incorrect.');
        }

        $this->db->run('DELETE FROM tentatives_connexion WHERE (identifiant = ? AND ip = ?) OR id = ? OR cree_le < ?', [$identifiant, $this->ip, $attempt, Clock::minutesAgo(1440)]);
        $changes = ['derniere_connexion' => Clock::now()];
        if (password_needs_rehash($user['mot_de_passe'], self::algorithm())) {
            $changes['mot_de_passe'] = self::hash($password);
        }
        $this->users->update((int) $user['id'], $changes);
        $this->audit->log('connexion.succes', 'utilisateur', (int) $user['id'], [], $identifiant);
        return ['id' => (int) $user['id'], 'version' => (int) $user['version_session']];
    }

    /** @return int nouvelle version de session */
    public function changeOwnPassword(int $userId, string $current, string $new, string $confirmation): int
    {
        $user = $this->users->find($userId);
        if ($user === null || !password_verify($current, $user['mot_de_passe'])) {
            throw new BusinessException('Le mot de passe actuel est incorrect.');
        }
        if ($new !== $confirmation) {
            throw new BusinessException('Les deux nouveaux mots de passe sont différents.');
        }
        if ($new === $current) {
            throw new BusinessException("Choisissez un mot de passe différent de l'actuel.");
        }
        self::checkStrength($new, $user['identifiant']);
        $version = (int) $user['version_session'] + 1;
        $this->db->transaction(function () use ($userId, $new, $version): void {
            $this->users->update($userId, ['mot_de_passe' => self::hash($new), 'doit_changer_mdp' => false, 'version_session' => $version]);
            $this->audit->log('compte.mot_de_passe', 'utilisateur', $userId);
        });
        return $version;
    }

    public static function hash(string $password): string
    {
        return password_hash($password, self::algorithm());
    }

    public static function checkStrength(string $password, string $identifiant): void
    {
        if (mb_strlen($password) < self::MIN_LENGTH) {
            throw new BusinessException('Le mot de passe doit contenir au moins ' . self::MIN_LENGTH . ' caractères.');
        }
        // Au-dela de 72 octets, bcrypt ignore la fin sans prevenir.
        if (strlen($password) > 72) {
            throw new BusinessException('Le mot de passe est trop long (72 caractères au maximum, moins avec des accents).');
        }
        if (mb_stripos($password, $identifiant) !== false || preg_match('/^(.)\1+$/u', $password)
            || preg_match('/^(0?123456789\d*|motdepasse\d*|password\d*|azertyuiop\d*|qwertyuiop\d*|pharmacie\d*)$/i', $password)) {
            throw new BusinessException("Ce mot de passe est trop facile à deviner. N'utilisez ni l'identifiant, ni une suite courante.");
        }
    }

    private function blocked(string $identifiant): bool
    {
        $row = $this->db->one(
            'SELECT SUM(CASE WHEN identifiant = ? AND ip = ? THEN 1 ELSE 0 END) AS les_deux,
                    SUM(CASE WHEN identifiant = ? THEN 1 ELSE 0 END) AS compte,
                    SUM(CASE WHEN ip = ? THEN 1 ELSE 0 END) AS adresse
             FROM tentatives_connexion WHERE cree_le > ?',
            [$identifiant, $this->ip, $identifiant, $this->ip, Clock::minutesAgo(self::WINDOW_MINUTES)]
        );
        return (int) $row['les_deux'] >= self::MAX_PER_ACCOUNT_AND_IP
            || (int) $row['compte'] >= self::MAX_PER_ACCOUNT
            || (int) $row['adresse'] >= self::MAX_PER_IP;
    }

    private static function algorithm(): string
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }

    private static function dummyHash(): string
    {
        return defined('PASSWORD_ARGON2ID')
            ? '$argon2id$v=19$m=65536,t=4,p=1$c29tZXNhbHRzb21lc2FsdA$MDEyMzQ1Njc4OTAxMjM0NTY3ODkwMTIzNDU2Nzg5MDE'
            : '$2y$10$abcdefghijklmnopqrstuuKZbL9Rj0gXh7YI0L3xH1yqXkq5o3r9e';
    }
}
