<?php

declare(strict_types=1);

namespace App\Core;

/** Utilisateur connecte, relu en base a chaque requete. */
final class User
{
    /** @param list<string> $permissions */
    public function __construct(
        public readonly int $id,
        public readonly string $nom,
        public readonly string $identifiant,
        public readonly string $roleCode,
        public readonly string $roleNom,
        public readonly bool $doitChangerMdp,
        private readonly array $permissions
    ) {
    }

    public function isAdmin(): bool
    {
        return $this->roleCode === 'administrateur';
    }

    public function can(string $permission): bool
    {
        return $this->isAdmin() || in_array($permission, $this->permissions, true);
    }
}
