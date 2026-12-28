<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

final class Achat extends Model
{
    protected const TABLE = 'achats';
    private const FROM = 'achats a INNER JOIN fournisseurs f ON f.id = a.fournisseur_id INNER JOIN utilisateurs u ON u.id = a.utilisateur_id
        CROSS APPLY (SELECT COUNT(*) AS lignes, ISNULL(SUM(quantite * prix_achat), 0) AS total FROM achat_lignes WHERE achat_id = a.id) t';
    private const SELECT = 'a.*, f.nom AS fournisseur, u.nom AS utilisateur, t.lignes, t.total';

    public function find(int $id): ?array
    {
        return $this->db->one('SELECT ' . self::SELECT . ' FROM ' . self::FROM . ' WHERE a.id = ?', [$id]);
    }

    public function paginate(string $keyword, int $page): array
    {
        $where = '1 = 1';
        $params = [];
        if ($keyword !== '') {
            $where = "(f.nom LIKE ? ESCAPE '\\' OR a.numero_facture LIKE ? ESCAPE '\\')";
            $params = [Db::like($keyword), Db::like($keyword)];
        }
        return $this->db->paginate(self::SELECT, self::FROM, $where, $params, 'a.date_achat DESC, a.id DESC', $page);
    }

    public function lines(int $id): array
    {
        return $this->db->all(
            'SELECT x.*, m.nom AS medicament, l.numero_lot, l.date_expiration, l.quantite AS restant
             FROM achat_lignes x INNER JOIN medicaments m ON m.id = x.medicament_id INNER JOIN lots l ON l.id = x.lot_id
             WHERE x.achat_id = ? ORDER BY x.id',
            [$id]
        );
    }
}
