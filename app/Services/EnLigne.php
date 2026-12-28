<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Clock;
use App\Core\Money;
use App\Models\Lot;
use App\Models\Medicament;
use App\Models\Parametre;
use App\Models\Rapport;
use App\Models\Vente;

/**
 * Espace en ligne : envoie un resume de la pharmacie, consultable a distance.
 *
 * Le PC reste la seule caisse. Le resume est chiffre ici, avec une cle tiree du mot de passe de
 * consultation : l'hebergeur ne stocke qu'un texte illisible. Aucun nom de client ou d'employe n'est envoye.
 */
final class EnLigne
{
    public const TOURS = 600000;
    public const MIN_LENGTH = 12;
    /** Sans changement, un envoi toutes les 6 heures prouve que le PC fonctionne. */
    private const SIGNE_DE_VIE = 21600;

    public function __construct(
        private readonly Rapport $rapport,
        private readonly Medicament $medicaments,
        private readonly Lot $lots,
        private readonly Vente $ventes,
        private readonly Parametre $settings
    ) {
    }

    /** @return array<string,mixed> */
    public function summary(): array
    {
        $today = Clock::today();
        $money = static fn (int $cents): string => Money::decimal($cents);
        $day = $this->rapport->summary($today, $today);
        $month = $this->rapport->summary(substr($today, 0, 8) . '01', $today);
        $timeline = $this->lots->expiryTimeline();
        $debts = $this->ventes->debts();
        return [
            'version' => 1,
            'pharmacie' => $this->settings->all()['pharmacie_nom'],
            'date' => $today,
            'jour' => ['ventes' => $day['ventes'], 'montant' => $money($day['ca']), 'recu' => $money($day['encaisse']), 'reste' => $money($day['reste'])],
            'mois' => ['ventes' => $month['ventes'], 'montant' => $money($month['ca']), 'recu' => $money($month['encaisse']), 'depenses' => $money($month['depenses']), 'benefice' => $money($month['resultat']), 'partiel' => $month['ca_sans_cout'] > 0],
            'dettes' => ['ventes' => (int) $debts['nombre'], 'montant' => (string) $debts['total']],
            'peremption' => ['perimees' => $timeline['expire']['unites'], 'sous_30_jours' => $timeline['j30']['unites']],
            'jours' => array_map(static fn (string $d, array $x): array => [$d, $x['ca'], $x['ventes']], array_keys($days = $this->rapport->daily(Clock::inDays(-13), $today)), $days),
            'stock' => array_map(static fn (array $m): array => [$m['nom'], (string) $m['prix'], (int) $m['vendable'], (int) $m['seuil_alerte'], $m['prochaine']], $this->medicaments->stockList()),
        ];
    }

    /**
     * Prepare la liaison. Le mot de passe n'est pas conserve, seulement les cles qui en sont tirees.
     *
     * @return array{url:string,jeton:string,sel:string,cle:string,lecture:string}
     */
    public static function configure(string $url, string $password): array
    {
        $url = rtrim(trim($url), '/');
        if (!preg_match('#^https://[a-z0-9.-]+$#i', $url)) {
            throw new BusinessException("L'adresse doit commencer par https:// et ne contenir que le nom du site.");
        }
        if (mb_strlen($password) < self::MIN_LENGTH) {
            throw new BusinessException('Le mot de passe de consultation doit avoir ' . self::MIN_LENGTH . ' caractères au minimum. Une phrase courte convient.');
        }
        // La console Windows et le navigateur n'encodent pas les accents de la meme facon.
        if (preg_match('/[^\x20-\x7E]/', $password)) {
            throw new BusinessException('Choisissez un mot de passe sans accent : lettres simples, chiffres, espaces et ponctuation.');
        }
        $salt = random_bytes(16);
        $keys = hash_pbkdf2('sha256', $password, $salt, self::TOURS, 64, true);
        return [
            'url' => $url,
            'jeton' => bin2hex(random_bytes(32)),
            'sel' => bin2hex($salt),
            'cle' => bin2hex(substr($keys, 0, 32)),
            'lecture' => bin2hex(substr($keys, 32)),
        ];
    }

    /** Empreinte a inscrire sur le site : elle ne permet pas de retrouver le jeton. */
    public static function fingerprint(array $config): string
    {
        return hash('sha256', $config['jeton']);
    }

    /** @return array{sel:string,tours:int,lecteur:string,iv:string,donnees:string} */
    public static function encrypt(array $summary, array $config): array
    {
        $iv = random_bytes(12);
        $plain = gzencode(json_encode($summary, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 9);
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', hex2bin($config['cle']), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Chiffrement impossible.');
        }
        return [
            'sel' => $config['sel'],
            'tours' => self::TOURS,
            'lecteur' => hash('sha256', $config['lecture']),
            'iv' => base64_encode($iv),
            'donnees' => base64_encode($cipher . $tag),
        ];
    }

    /** @param array{empreinte?:string,envoye?:int} $state */
    public static function mustSend(string $digest, array $state, int $now): bool
    {
        return ($state['empreinte'] ?? '') !== $digest || $now - (int) ($state['envoye'] ?? 0) >= self::SIGNE_DE_VIE;
    }

    /** @return array{code:int,erreur:string,octets:int} code 0 : pas de connexion */
    public static function send(array $package, array $config): array
    {
        $body = json_encode($package + ['envoye_le' => gmdate('Y-m-d\TH:i:s\Z')], JSON_THROW_ON_ERROR);
        $curl = curl_init($config['url'] . '/api/espace');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $config['jeton']],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_USERAGENT => 'GestionPharmacie',
        ]);
        curl_exec($curl);
        return ['code' => (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'erreur' => curl_error($curl), 'octets' => strlen($body)];
    }
}
