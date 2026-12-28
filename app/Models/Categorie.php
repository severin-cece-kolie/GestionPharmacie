<?php

declare(strict_types=1);

namespace App\Models;

final class Categorie extends Model
{
    protected const TABLE = 'categories';

    public function paginate(string $keyword, int $page): array
    {
        [$where, $params] = $this->searchClause($keyword, 'c.');
        return $this->db->paginate(
            'c.*, (SELECT COUNT(*) FROM medicaments m WHERE m.categorie_id = c.id) AS medicaments',
            'categories c',
            $where,
            $params,
            'c.nom',
            $page
        );
    }

    public function deletionBlocker(int $id): ?string
    {
        return $this->exists('medicaments', 'categorie_id', $id) ? 'Des médicaments utilisent cette catégorie. Changez-les de catégorie avant de la supprimer.' : null;
    }
}
