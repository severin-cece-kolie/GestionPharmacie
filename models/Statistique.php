<?php

class Statistique
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getDashboardStats()
    {
        return [
            'total_medicaments' => $this->countTable('medicaments'),
            'total_clients' => $this->countTable('clients'),
            'total_ventes' => $this->countTable('ventes'),
            'recettes_totales' => $this->getRecettes(),
            'produits_expires' => $this->countWhere('medicaments', 'date_expiration < CAST(GETDATE() AS DATE)'),
            'produits_bientot_expires' => $this->countWhere(
                'medicaments',
                'date_expiration >= CAST(GETDATE() AS DATE) AND date_expiration <= DATEADD(DAY, 30, CAST(GETDATE() AS DATE))'
            ),
            'stock_faible' => $this->countWhere('medicaments', 'quantite <= 10'),
        ];
    }

    public function getMedicamentsPlusVendus()
    {
        $sql = "SELECT m.nom, SUM(vm.quantite) AS total_vendu
                FROM vente_medicaments vm
                INNER JOIN medicaments m ON vm.medicament_id = m.id
                GROUP BY m.id, m.nom
                ORDER BY total_vendu DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function getRecettes()
    {
        $row = $this->pdo->query("SELECT ISNULL(SUM(montant_paye), 0) AS total FROM ventes")->fetch();
        return $row ? $row['total'] : 0;
    }

    public function getProduitsExpiresStats()
    {
        return [
            'expires' => $this->countWhere('medicaments', 'date_expiration < CAST(GETDATE() AS DATE)'),
            'bientot_expires' => $this->countWhere(
                'medicaments',
                'date_expiration >= CAST(GETDATE() AS DATE) AND date_expiration <= DATEADD(DAY, 30, CAST(GETDATE() AS DATE))'
            ),
        ];
    }

    private function countTable($table)
    {
        $row = $this->pdo->query("SELECT COUNT(*) AS total FROM {$table}")->fetch();
        return $row ? (int) $row['total'] : 0;
    }

    private function countWhere($table, $where)
    {
        $row = $this->pdo->query("SELECT COUNT(*) AS total FROM {$table} WHERE {$where}")->fetch();
        return $row ? (int) $row['total'] : 0;
    }
}
