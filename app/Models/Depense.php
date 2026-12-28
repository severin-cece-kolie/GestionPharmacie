<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

final class Depense extends Model
{
    protected const TABLE = 'depenses';

    public const TYPES = [
        'loyer' => 'Loyer',
        'salaires' => 'Salaires',
        'energie' => 'Électricité et carburant',
        'transport' => 'Transport',
        'fournitures' => 'Fournitures',
        'entretien' => 'Entretien et réparations',
        'taxes' => 'Impôts et taxes',
        'autre' => 'Autre',
    ];

    /** @param array{q?:string,type?:string} $filters */
    public function search(array $filters, int $page): array
    {
        $where = ['1 = 1'];
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $where[] = "d.libelle LIKE ? ESCAPE '\\'";
            $params[] = Db::like($filters['q']);
        }
        if (isset(self::TYPES[$filters['type'] ?? ''])) {
            $where[] = 'd.type = ?';
            $params[] = $filters['type'];
        }
        return $this->db->paginate(
            'd.*, u.nom AS utilisateur',
            'depenses d INNER JOIN utilisateurs u ON u.id = d.utilisateur_id',
            implode(' AND ', $where),
            $params,
            'd.date_depense DESC, d.id DESC',
            $page
        );
    }
}
