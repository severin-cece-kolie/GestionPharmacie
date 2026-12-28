<?php

declare(strict_types=1);

namespace App\Models;

final class Employe extends Model
{
    protected const TABLE = 'employes';
    protected const SEARCH = ['nom', 'fonction', 'telephone'];
    protected const ORDER = 'actif DESC, nom, id';

    public function deletionBlocker(int $id): ?string
    {
        return $this->exists('utilisateurs', 'employe_id', $id) ? 'Un compte utilisateur est lié à cet employé. Archivez-le plutôt que de le supprimer.' : null;
    }
}
