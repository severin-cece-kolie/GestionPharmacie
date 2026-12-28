<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Clock;
use App\Core\Db;
use App\Core\Money;

/** Chiffres du tableau de bord et des rapports. Les ventes annulees sont toujours exclues. */
final class Rapport
{
    public function __construct(private readonly Db $db)
    {
    }

    public function count(string $table): int
    {
        return (int) $this->db->value(match ($table) {
            'medicaments' => 'SELECT COUNT(*) FROM medicaments WHERE actif = 1',
            'clients' => 'SELECT COUNT(*) FROM clients',
            'ventes' => "SELECT COUNT(*) FROM ventes WHERE statut = 'validee'",
        });
    }

    /** Recettes = argent encaisse, remboursements deduits. */
    public function totalReceipts(): string
    {
        return (string) $this->db->value('SELECT ISNULL(SUM(CAST(montant_paye AS DECIMAL(18,2))), 0) FROM ventes');
    }

    /**
     * Synthese d'une periode, en centimes.
     * La marge ne porte que sur les unites dont le prix d'achat est connu.
     */
    public function summary(string $from, string $to): array
    {
        $range = [$from . 'T00:00:00', $to . 'T00:00:00'];
        $sales = $this->db->one(
            "SELECT COUNT(*) AS nombre, ISNULL(SUM(total_net), 0) AS ca, ISNULL(SUM(reste), 0) AS reste, ISNULL(SUM(total_retours), 0) AS retours
             FROM vue_ventes WHERE statut = 'validee' AND date_vente >= ? AND date_vente < DATEADD(DAY, 1, CAST(? AS DATETIME))",
            $range
        );
        $margin = $this->db->one(
            "SELECT ISNULL(SUM(CAST(x.quantite - x.quantite_retournee AS DECIMAL(18,0)) * vm.prix_unitaire), 0) AS ca,
                    ISNULL(SUM(CAST(x.quantite - x.quantite_restockee AS DECIMAL(18,0)) * x.prix_achat), 0) AS cout
             FROM vente_medicament_lots x
             INNER JOIN vente_medicaments vm ON vm.id = x.vente_medicament_id
             INNER JOIN ventes v ON v.id = vm.vente_id
             WHERE x.prix_achat IS NOT NULL AND v.statut = 'validee'
               AND v.date_vente >= ? AND v.date_vente < DATEADD(DAY, 1, CAST(? AS DATETIME))",
            $range
        );
        $cash = $this->db->value(
            'SELECT ISNULL(SUM(montant), 0) FROM paiements WHERE cree_le >= ? AND cree_le < DATEADD(DAY, 1, CAST(? AS DATETIME))',
            $range
        );
        $expenses = $this->db->value(
            "SELECT ISNULL(SUM(montant), 0) FROM depenses WHERE statut = 'validee' AND date_depense BETWEEN ? AND ?",
            [$from, $to]
        );
        $ca = Money::cents($sales['ca']);
        $covered = Money::cents($margin['ca']);
        $cost = Money::cents($margin['cout']);
        $expenses = Money::cents($expenses);
        return [
            'ventes' => (int) $sales['nombre'],
            'ca' => $ca,
            'reste' => Money::cents($sales['reste']),
            'retours' => Money::cents($sales['retours']),
            'encaisse' => Money::cents($cash),
            'cout' => $cost,
            'marge' => $covered - $cost,
            'ca_sans_cout' => $ca - $covered,
            'depenses' => $expenses,
            'resultat' => $covered - $cost - $expenses,
        ];
    }

    /** @return array<string,array{ca:string,ventes:int}> un element par jour, jours sans vente compris */
    public function daily(string $from, string $to): array
    {
        $rows = $this->db->all(
            "SELECT CONVERT(CHAR(10), date_vente, 23) AS jour, SUM(total_net) AS ca, COUNT(*) AS ventes FROM vue_ventes
             WHERE statut = 'validee' AND date_vente >= ? AND date_vente < DATEADD(DAY, 1, CAST(? AS DATETIME))
             GROUP BY CONVERT(CHAR(10), date_vente, 23)",
            [$from . 'T00:00:00', $to . 'T00:00:00']
        );
        $byDay = array_column($rows, null, 'jour');
        $days = [];
        for ($day = $from; $day <= $to; $day = date('Y-m-d', strtotime($day . ' +1 day'))) {
            $days[$day] = ['ca' => (string) ($byDay[$day]['ca'] ?? '0'), 'ventes' => (int) ($byDay[$day]['ventes'] ?? 0)];
        }
        return $days;
    }

    /** Medicaments les plus vendus, retours deduits. Sans dates : depuis l'origine. */
    public function topProducts(int $limit, ?string $from = null, ?string $to = null): array
    {
        $period = $from !== null ? 'AND v.date_vente >= ? AND v.date_vente < DATEADD(DAY, 1, CAST(? AS DATETIME))' : '';
        return $this->db->all(
            "SELECT TOP ({$limit}) m.nom, SUM(vm.quantite - ISNULL(r.q, 0)) AS total_vendu,
                    SUM(CAST(vm.quantite - ISNULL(r.q, 0) AS DECIMAL(18,0)) * vm.prix_unitaire) AS ca
             FROM vente_medicaments vm
             INNER JOIN ventes v ON v.id = vm.vente_id AND v.statut = 'validee'
             INNER JOIN medicaments m ON m.id = vm.medicament_id
             OUTER APPLY (SELECT SUM(quantite) AS q FROM retour_lignes WHERE vente_medicament_id = vm.id) r
             WHERE 1 = 1 {$period}
             GROUP BY m.id, m.nom HAVING SUM(vm.quantite - ISNULL(r.q, 0)) > 0
             ORDER BY total_vendu DESC, m.nom",
            $from !== null ? [$from . 'T00:00:00', $to . 'T00:00:00'] : []
        );
    }

    public function bySeller(string $from, string $to): array
    {
        return $this->db->all(
            "SELECT ISNULL(u.nom, N'Avant la gestion des comptes') AS vendeur, COUNT(*) AS ventes, SUM(v.total_net) AS ca
             FROM vue_ventes v LEFT JOIN utilisateurs u ON u.id = v.utilisateur_id
             WHERE v.statut = 'validee' AND v.date_vente >= ? AND v.date_vente < DATEADD(DAY, 1, CAST(? AS DATETIME))
             GROUP BY u.id, u.nom ORDER BY ca DESC",
            [$from . 'T00:00:00', $to . 'T00:00:00']
        );
    }

    /** Une ligne par vente, pour l'export. */
    public function salesRows(string $from, string $to): iterable
    {
        return $this->db->run(
            "SELECT v.id, v.date_vente, c.nom, v.total_net, v.montant_paye, v.reste, v.etat, u.nom AS vendeur
             FROM vue_ventes v INNER JOIN clients c ON c.id = v.client_id LEFT JOIN utilisateurs u ON u.id = v.utilisateur_id
             WHERE v.date_vente >= ? AND v.date_vente < DATEADD(DAY, 1, CAST(? AS DATETIME)) ORDER BY v.date_vente, v.id",
            [$from . 'T00:00:00', $to . 'T00:00:00']
        );
    }
}
