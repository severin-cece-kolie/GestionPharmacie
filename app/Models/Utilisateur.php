<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\User;

final class Utilisateur extends Model
{
    protected const TABLE = 'utilisateurs';
    protected const SEARCH = ['nom', 'identifiant'];

    public function paginate(string $keyword, int $page): array
    {
        [$where, $params] = $this->searchClause($keyword, 'u.');
        return $this->db->paginate(
            'u.id, u.nom, u.identifiant, u.actif, u.derniere_connexion, r.nom AS role, r.code AS role_code, e.nom AS employe',
            'utilisateurs u INNER JOIN roles r ON r.id = u.role_id LEFT JOIN employes e ON e.id = u.employe_id',
            $where,
            $params,
            'u.actif DESC, u.nom, u.id',
            $page
        );
    }

    public function findByLogin(string $identifiant): ?array
    {
        return $this->db->one('SELECT * FROM utilisateurs WHERE identifiant = ?', [$identifiant]);
    }

    /** Utilisateur de la session, si le compte est actif et la session toujours valable. */
    public function forSession(int $id, int $version): ?User
    {
        $row = $this->db->one(
            'SELECT u.id, u.nom, u.identifiant, u.doit_changer_mdp, u.role_id, r.code, r.nom AS role
             FROM utilisateurs u INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.actif = 1 AND u.version_session = ?',
            [$id, $version]
        );
        if ($row === null) {
            return null;
        }
        return new User(
            (int) $row['id'],
            $row['nom'],
            $row['identifiant'],
            $row['code'],
            $row['role'],
            (bool) $row['doit_changer_mdp'],
            $this->rolePermissions((int) $row['role_id'])
        );
    }

    /** @return list<string> */
    public function rolePermissions(int $roleId): array
    {
        return array_column($this->db->all('SELECT permission FROM role_permissions WHERE role_id = ?', [$roleId]), 'permission');
    }

    /** @return array<int,array{id:int,code:string,nom:string,permissions:list<string>}> */
    public function roles(): array
    {
        $roles = [];
        foreach ($this->db->all('SELECT id, code, nom FROM roles ORDER BY id') as $role) {
            $roles[(int) $role['id']] = ['id' => (int) $role['id'], 'permissions' => $this->rolePermissions((int) $role['id'])] + $role;
        }
        return $roles;
    }
}
