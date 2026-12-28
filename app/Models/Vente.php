<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

final class Vente extends Model
{
    protected const TABLE = 'ventes';

    public const ETATS = [
        'payee' => ['Payée', 'success'],
        'partielle' => ['Payée en partie', 'warning'],
        'impayee' => ['Non payée', 'danger'],
        'annulee' => ['Annulée', 'neutral'],
    ];
    public const MODES = [
        'especes' => 'Espèces',
        'mobile_money' => 'Mobile Money',
        'carte' => 'Carte bancaire',
        'cheque' => 'Chèque',
        'virement' => 'Virement',
    ];

    /** Ventes pas encore payees en entier, trouvees en un seul passage (vue_ventes les calculerait une par une). */
    private const DETTES = "(
        SELECT v.id, SUM((vm.quantite - ISNULL(r.quantite, 0)) * vm.prix_unitaire) - v.montant_paye AS reste
        FROM ventes v
        INNER JOIN vente_medicaments vm ON vm.vente_id = v.id
        LEFT JOIN (SELECT vente_medicament_id, CAST(SUM(quantite) AS DECIMAL(18,0)) AS quantite FROM retour_lignes GROUP BY vente_medicament_id) r
            ON r.vente_medicament_id = vm.id
        WHERE v.statut <> 'annulee'
        GROUP BY v.id, v.montant_paye
        HAVING SUM((vm.quantite - ISNULL(r.quantite, 0)) * vm.prix_unitaire) > v.montant_paye
    )";

    public static function modeLabel(string $mode): string
    {
        return self::MODES[$mode] ?? 'Non précisé';
    }

    public static function numero(int|string $id): string
    {
        return 'F' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public function find(int $id): ?array
    {
        return $this->db->one(
            'SELECT v.*, c.nom AS client_nom, c.telephone AS client_telephone, u.nom AS vendeur, a.nom AS annulateur
             FROM vue_ventes v INNER JOIN clients c ON c.id = v.client_id
             LEFT JOIN utilisateurs u ON u.id = v.utilisateur_id LEFT JOIN utilisateurs a ON a.id = v.annulee_par
             WHERE v.id = ?',
            [$id]
        );
    }

    /** @param array{q?:string,etat?:string,du?:string,au?:string} $filters */
    public function search(array $filters, int $page): array
    {
        $where = ['1 = 1'];
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $condition = "c.nom LIKE ? ESCAPE '\\'";
            $params[] = Db::like($filters['q']);
            if (preg_match('/^#?F?0*(\d{1,9})$/i', $filters['q'], $m)) {
                $condition .= ' OR v.id = ?';
                $params[] = (int) $m[1];
            }
            $where[] = "({$condition})";
        }
        $unpaid = 'SELECT d.id FROM ' . self::DETTES . ' d';
        $state = [
            'a_encaisser' => "v.id IN ({$unpaid})",
            'partielle' => "v.montant_paye > 0 AND v.id IN ({$unpaid})",
            'impayee' => "v.montant_paye <= 0 AND v.id IN ({$unpaid})",
            'payee' => "v.statut <> 'annulee' AND v.id NOT IN ({$unpaid})",
            'annulee' => "v.statut = 'annulee'",
        ][$filters['etat'] ?? ''] ?? null;
        if ($state !== null) {
            $where[] = $state;
        }
        if (($filters['du'] ?? '') !== '') {
            $where[] = 'v.date_vente >= ?';
            $params[] = $filters['du'] . 'T00:00:00';
        }
        if (($filters['au'] ?? '') !== '') {
            $where[] = 'v.date_vente < DATEADD(DAY, 1, CAST(? AS DATETIME))';
            $params[] = $filters['au'] . 'T00:00:00';
        }
        return $this->db->paginate(
            'v.*, c.nom AS client_nom',
            'vue_ventes v INNER JOIN clients c ON c.id = v.client_id',
            implode(' AND ', $where),
            $params,
            'v.date_vente DESC, v.id DESC',
            $page
        );
    }

    /** @return array{nombre:int|string,total:string} ventes pas encore payees en entier */
    public function debts(): array
    {
        return $this->db->one('SELECT COUNT(*) AS nombre, ISNULL(SUM(d.reste), 0) AS total FROM ' . self::DETTES . ' d');
    }

    public function lines(int $id): array
    {
        return $this->db->all(
            "SELECT vm.*, m.nom AS medicament_nom, vm.quantite * vm.prix_unitaire AS total_ligne,
                    ISNULL((SELECT SUM(quantite) FROM retour_lignes WHERE vente_medicament_id = vm.id), 0) AS quantite_retournee,
                    (SELECT STRING_AGG(l.numero_lot, ', ') FROM vente_medicament_lots x INNER JOIN lots l ON l.id = x.lot_id
                     WHERE x.vente_medicament_id = vm.id) AS lots
             FROM vente_medicaments vm INNER JOIN medicaments m ON m.id = vm.medicament_id
             WHERE vm.vente_id = ? ORDER BY vm.id",
            [$id]
        );
    }

    public function payments(int $id): array
    {
        return $this->db->all(
            'SELECT p.*, u.nom AS utilisateur FROM paiements p LEFT JOIN utilisateurs u ON u.id = p.utilisateur_id WHERE p.vente_id = ? ORDER BY p.id',
            [$id]
        );
    }

    public function returns(int $id): array
    {
        return $this->db->all(
            'SELECT r.*, u.nom AS utilisateur, (SELECT SUM(quantite) FROM retour_lignes WHERE retour_id = r.id) AS articles
             FROM retours r INNER JOIN utilisateurs u ON u.id = r.utilisateur_id WHERE r.vente_id = ? ORDER BY r.id',
            [$id]
        );
    }
}
