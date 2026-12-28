<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\BusinessException;
use App\Core\Db;
use App\Core\HttpException;
use App\Core\User;
use App\Models\Utilisateur;

/** Comptes et roles. Empeche de s'accorder, ou d'accorder, plus de droits que l'on n'en a. */
final class UtilisateurService
{
    public function __construct(
        private readonly Db $db,
        private readonly Utilisateur $users,
        private readonly Audit $audit
    ) {
    }

    /** Roles que cet utilisateur peut attribuer. @return array<int,string> */
    public function assignableRoles(User $actor): array
    {
        return array_column(array_filter($this->users->roles(), fn (array $role): bool => $this->covers($actor, $role)), 'nom', 'id');
    }

    /** @param array<string,mixed> $data */
    public function create(User $actor, array $data, string $password): int
    {
        AuthService::checkStrength($password, $data['identifiant']);
        $this->checkRole($actor, (int) $data['role_id']);
        return $this->guardUnique(fn (): int => $this->db->transaction(function () use ($data, $password): int {
            $id = $this->users->create($data + ['mot_de_passe' => AuthService::hash($password), 'doit_changer_mdp' => true]);
            $this->audit->log('utilisateur.creation', 'utilisateur', $id, $data);
            return $id;
        }));
    }

    /** @param array<string,mixed> $data ; $password vide = inchange */
    public function update(User $actor, int $id, array $data, string $password = ''): void
    {
        if ($password !== '') {
            AuthService::checkStrength($password, $data['identifiant']);
        }
        $this->guardUnique(fn () => $this->db->transaction(function () use ($actor, $id, $data, $password): void {
            // Verrou commun : deux administrateurs ne peuvent pas se retirer mutuellement en meme temps.
            $this->db->all("SELECT u.id FROM utilisateurs u WITH (UPDLOCK, HOLDLOCK) INNER JOIN roles r ON r.id = u.role_id WHERE r.code = 'administrateur'");
            $before = $this->editable($actor, $id);
            $this->checkRole($actor, (int) $data['role_id']);
            if ($id === $actor->id && (!$data['actif'] || (int) $data['role_id'] !== (int) $before['role_id'])) {
                throw new BusinessException('Vous ne pouvez ni désactiver votre propre compte ni changer votre rôle.');
            }
            $changes = $data;
            if ($password !== '') {
                $changes += ['mot_de_passe' => AuthService::hash($password), 'doit_changer_mdp' => true];
            }
            if ($password !== '' || !$data['actif'] || (int) $data['role_id'] !== (int) $before['role_id']) {
                $changes['version_session'] = (int) $before['version_session'] + 1;
            }
            $this->users->update($id, $changes);
            $admins = $this->db->value("SELECT COUNT(*) FROM utilisateurs u INNER JOIN roles r ON r.id = u.role_id WHERE r.code = 'administrateur' AND u.actif = 1");
            if ((int) $admins === 0) {
                throw new BusinessException('Il doit rester au moins un administrateur actif.');
            }
            $this->audit->log('utilisateur.modification', 'utilisateur', $id, Audit::diff($before, $data) + ['reinitialisation' => $password !== '']);
        }));
    }

    /** Compte que l'utilisateur a le droit de modifier. */
    public function editable(User $actor, int $id): array
    {
        $user = $this->users->find($id) ?? throw HttpException::notFound('Utilisateur introuvable.');
        if (!$this->covers($actor, $this->users->roles()[(int) $user['role_id']])) {
            throw HttpException::forbidden();
        }
        return $user;
    }

    /** @param array<int,list<string>> $matrix role => droits */
    public function savePermissions(User $actor, array $matrix): void
    {
        if (!$actor->isAdmin()) {
            throw HttpException::forbidden();
        }
        $known = array_keys(array_merge(...array_values(require BASE_PATH . '/config/permissions.php')));
        $this->db->transaction(function () use ($matrix, $known): void {
            foreach ($this->users->roles() as $id => $role) {
                if ($role['code'] === 'administrateur') {
                    continue;
                }
                $wanted = array_values(array_intersect($known, $matrix[$id] ?? []));
                $added = array_values(array_diff($wanted, $role['permissions']));
                $removed = array_values(array_diff($role['permissions'], $wanted));
                foreach ($added as $permission) {
                    $this->db->run('INSERT INTO role_permissions (role_id, permission) VALUES (?, ?)', [$id, $permission]);
                }
                foreach ($removed as $permission) {
                    $this->db->run('DELETE FROM role_permissions WHERE role_id = ? AND permission = ?', [$id, $permission]);
                }
                if ($added || $removed) {
                    $this->audit->log('role.permissions', 'role', $id, ['ajoutees' => $added, 'retirees' => $removed]);
                }
            }
        });
    }

    private function checkRole(User $actor, int $roleId): void
    {
        if (!isset($this->assignableRoles($actor)[$roleId])) {
            throw new BusinessException('Vous ne pouvez pas attribuer ce rôle.');
        }
    }

    private function covers(User $actor, array $role): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }
        return $role['code'] !== 'administrateur'
            && array_filter($role['permissions'], static fn (string $p): bool => !$actor->can($p)) === [];
    }

    private function guardUnique(callable $work): mixed
    {
        try {
            return $work();
        } catch (\PDOException $exception) {
            if (Db::isUniqueViolation($exception)) {
                throw new BusinessException('Cet identifiant est déjà utilisé.');
            }
            throw $exception;
        }
    }
}
