<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Clock;
use App\Core\Db;

final class Lot extends Model
{
    protected const TABLE = 'lots';

    public const MOUVEMENTS = [
        'initial' => 'Stock initial',
        'achat' => 'Achat',
        'annulation_achat' => 'Achat annulé',
        'vente' => 'Vente',
        'annulation_vente' => 'Vente annulée',
        'retour' => 'Retour client',
        'inventaire' => 'Inventaire',
        'perte' => 'Perte ou casse',
        'peremption' => 'Retrait périmé',
    ];

    public function find(int $id): ?array
    {
        return $this->db->one(
            'SELECT l.*, m.nom AS medicament FROM lots l INNER JOIN medicaments m ON m.id = l.medicament_id WHERE l.id = ?',
            [$id]
        );
    }

    /** @param array{q?:string,etat?:string,medicament?:int} $filters */
    public function search(array $filters, int $page, int $alertDays): array
    {
        $where = [];
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $where[] = "(m.nom LIKE ? ESCAPE '\\' OR l.numero_lot LIKE ? ESCAPE '\\')";
            array_push($params, Db::like($filters['q']), Db::like($filters['q']));
        }
        if (!empty($filters['medicament'])) {
            $where[] = 'l.medicament_id = ?';
            $params[] = $filters['medicament'];
        }
        switch ($filters['etat'] ?? '') {
            case 'expire':
                $where[] = 'l.quantite > 0 AND l.date_expiration < ?';
                $params[] = Clock::today();
                break;
            case 'bientot':
                $where[] = 'l.quantite > 0 AND l.date_expiration BETWEEN ? AND ?';
                array_push($params, Clock::today(), Clock::inDays($alertDays));
                break;
            case 'tous':
                $where[] = '1 = 1';
                break;
            default:
                $where[] = 'l.quantite > 0';
        }
        return $this->db->paginate(
            'l.*, m.nom AS medicament, f.nom AS fournisseur',
            'lots l INNER JOIN medicaments m ON m.id = l.medicament_id
             LEFT JOIN achats a ON a.id = l.achat_id LEFT JOIN fournisseurs f ON f.id = a.fournisseur_id',
            implode(' AND ', $where),
            $params,
            'l.date_expiration, m.nom, l.id',
            $page
        );
    }

    /** @param array{medicament?:int,lot?:int,type?:string} $filters */
    public function movements(array $filters, int $page): array
    {
        $where = ['1 = 1'];
        $params = [];
        foreach (['medicament' => 'v.medicament_id', 'lot' => 'v.lot_id', 'type' => 'v.type'] as $key => $column) {
            if (!empty($filters[$key])) {
                $where[] = "{$column} = ?";
                $params[] = $filters[$key];
            }
        }
        return $this->db->paginate(
            'v.*, m.nom AS medicament, l.numero_lot, u.nom AS utilisateur',
            'mouvements_stock v INNER JOIN medicaments m ON m.id = v.medicament_id
             INNER JOIN lots l ON l.id = v.lot_id LEFT JOIN utilisateurs u ON u.id = v.utilisateur_id',
            implode(' AND ', $where),
            $params,
            'v.id DESC',
            $page
        );
    }

    /** Unites en stock par echeance, pour la frise des peremptions. @return array<string,array{lots:int,unites:int}> */
    public function expiryTimeline(): array
    {
        $rows = $this->db->all(
            "SELECT x.tranche, COUNT(*) AS lots, SUM(x.quantite) AS unites FROM (
                SELECT l.quantite, CASE WHEN l.date_expiration < d.jour THEN 'expire'
                    WHEN l.date_expiration <= DATEADD(DAY, 30, d.jour) THEN 'j30'
                    WHEN l.date_expiration <= DATEADD(DAY, 90, d.jour) THEN 'j90'
                    WHEN l.date_expiration <= DATEADD(DAY, 180, d.jour) THEN 'j180'
                    ELSE 'au_dela' END AS tranche
                FROM lots l CROSS JOIN (SELECT CAST(? AS DATE) AS jour) d WHERE l.quantite > 0
            ) x GROUP BY x.tranche",
            [Clock::today()]
        );
        $timeline = array_fill_keys(['expire', 'j30', 'j90', 'j180', 'au_dela'], ['lots' => 0, 'unites' => 0]);
        foreach ($rows as $row) {
            $timeline[$row['tranche']] = ['lots' => (int) $row['lots'], 'unites' => (int) $row['unites']];
        }
        return $timeline;
    }
}
