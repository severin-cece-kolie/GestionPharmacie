<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Clock;
use App\Core\Db;

final class Medicament extends Model
{
    protected const TABLE = 'medicaments';

    public const STATUTS = [
        'disponible' => 'Disponible',
        'faible' => 'Stock faible',
        'rupture' => 'Rupture',
        'bientot' => 'Bientôt périmé',
        'expire' => 'Lot périmé en stock',
        'archive' => 'Archivé',
    ];

    /** @param array{q?:string,categorie?:int,statut?:string} $filters */
    public function search(array $filters, int $page, int $alertDays): array
    {
        $where = ['1 = 1'];
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $where[] = "m.nom LIKE ? ESCAPE '\\'";
            $params[] = Db::like($filters['q']);
        }
        if (!empty($filters['categorie'])) {
            $where[] = 'm.categorie_id = ?';
            $params[] = $filters['categorie'];
        }
        $statut = $filters['statut'] ?? '';
        $where[] = $statut === 'archive' ? 'm.actif = 0' : 'm.actif = 1';
        $where[] = match ($statut) {
            'faible' => 'm.quantite - s.perimee <= m.seuil_alerte',
            'rupture' => 'm.quantite - s.perimee <= 0',
            'bientot' => 's.bientot > 0',
            'expire' => 's.perimee > 0',
            'disponible' => 'm.quantite - s.perimee > 0',
            default => '1 = 1',
        };
        [$from, $dates] = $this->withLots($alertDays);
        return $this->db->paginate(
            'm.*, c.nom AS categorie, s.perimee, s.bientot, m.quantite - s.perimee AS vendable',
            $from . ' LEFT JOIN categories c ON c.id = m.categorie_id',
            implode(' AND ', $where),
            [...$dates, ...$params],
            'm.nom, m.id',
            $page
        );
    }

    /** Recherche de la caisse : produits vendables seulement. */
    public function sellable(string $keyword, int $limit = 24): array
    {
        [$from, $dates] = $this->withLots(0);
        return $this->db->all(
            "SELECT TOP ({$limit}) m.id, m.nom, m.prix, m.quantite - s.perimee AS stock, s.prochaine AS expiration
             FROM {$from}
             WHERE m.actif = 1 AND m.quantite - s.perimee > 0 AND m.nom LIKE ? ESCAPE '\\'
             ORDER BY CASE WHEN m.nom LIKE ? ESCAPE '\\' THEN 0 ELSE 1 END, m.nom",
            [...$dates, Db::like($keyword), substr(Db::like($keyword), 1)]
        );
    }

    /** @param list<int> $ids */
    public function sellableByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        [$from, $dates] = $this->withLots(0);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        return $this->db->all(
            "SELECT m.id, m.nom, m.prix, m.quantite - s.perimee AS stock, s.prochaine AS expiration FROM {$from} WHERE m.id IN ({$marks})",
            [...$dates, ...$ids]
        );
    }

    /** Tout le stock vendable, pour l'espace en ligne. */
    public function stockList(): array
    {
        [$from, $dates] = $this->withLots(0);
        return $this->db->all(
            "SELECT m.nom, m.prix, m.seuil_alerte, m.quantite - s.perimee AS vendable, s.prochaine FROM {$from} WHERE m.actif = 1 ORDER BY m.nom",
            $dates
        );
    }

    public function lowStock(int $limit): array
    {
        [$from, $dates] = $this->withLots(0);
        return $this->db->all(
            "SELECT TOP ({$limit}) m.id, m.nom, m.seuil_alerte, m.quantite - s.perimee AS vendable
             FROM {$from} WHERE m.actif = 1 AND m.quantite - s.perimee <= m.seuil_alerte
             ORDER BY m.quantite - s.perimee, m.nom",
            $dates
        );
    }

    public function countLowStock(): int
    {
        [$from, $dates] = $this->withLots(0);
        return (int) $this->db->value("SELECT COUNT(*) FROM {$from} WHERE m.actif = 1 AND m.quantite - s.perimee <= m.seuil_alerte", $dates);
    }

    public function deletionBlocker(int $id): ?string
    {
        if ($this->exists('vente_medicaments', 'medicament_id', $id)) {
            return 'Ce médicament est lié à des ventes. Archivez-le plutôt que de le supprimer.';
        }
        if ($this->exists('achat_lignes', 'medicament_id', $id)) {
            return 'Ce médicament est lié à des achats. Archivez-le plutôt que de le supprimer.';
        }
        return null;
    }

    /** Statuts a afficher ; plusieurs peuvent s'appliquer. @return list<array{string,string}> */
    public static function badges(array $row): array
    {
        if (!(int) $row['actif']) {
            return [['Archivé', 'neutral']];
        }
        $badges = [];
        if ((int) $row['vendable'] <= 0) {
            $badges[] = ['Rupture', 'danger'];
        } elseif ((int) $row['vendable'] <= (int) $row['seuil_alerte']) {
            $badges[] = ['Stock faible', 'warning'];
        }
        if ((int) $row['perimee'] > 0) {
            $badges[] = ['Lot périmé en stock', 'danger'];
        }
        if ((int) $row['bientot'] > 0) {
            $badges[] = ['Bientôt périmé', 'warning'];
        }
        return $badges ?: [['Disponible', 'success']];
    }

    /** @return array{string,list<string>} */
    private function withLots(int $alertDays): array
    {
        return [
            'medicaments m CROSS APPLY (
                SELECT ISNULL(SUM(CASE WHEN l.date_expiration < d.jour THEN l.quantite ELSE 0 END), 0) AS perimee,
                       ISNULL(SUM(CASE WHEN l.date_expiration >= d.jour AND l.date_expiration <= d.alerte THEN l.quantite ELSE 0 END), 0) AS bientot,
                       MIN(CASE WHEN l.date_expiration >= d.jour THEN l.date_expiration END) AS prochaine
                FROM (SELECT CAST(? AS DATE) AS jour, CAST(? AS DATE) AS alerte) d
                LEFT JOIN lots l ON l.medicament_id = m.id AND l.quantite > 0
            ) s',
            [Clock::today(), Clock::inDays($alertDays)],
        ];
    }
}
