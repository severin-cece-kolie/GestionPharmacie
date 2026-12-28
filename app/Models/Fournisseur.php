<?php

declare(strict_types=1);

namespace App\Models;

final class Fournisseur extends Model
{
    protected const TABLE = 'fournisseurs';
    protected const SEARCH = ['nom', 'telephone', 'email'];
    protected const ORDER = 'actif DESC, nom, id';

    public function deletionBlocker(int $id): ?string
    {
        return $this->exists('achats', 'fournisseur_id', $id) ? 'Ce fournisseur est lié à des livraisons. Archivez-le plutôt que de le supprimer.' : null;
    }
}
