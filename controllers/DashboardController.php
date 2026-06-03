<?php

class DashboardController
{
    private $statistique;

    public function __construct(PDO $pdo)
    {
        $this->statistique = new Statistique($pdo);
    }

    public function index()
    {
        $stats = $this->statistique->getDashboardStats();
        $topMedicaments = array_slice($this->statistique->getMedicamentsPlusVendus(), 0, 5);

        $pageTitle = 'Tableau de bord';
        $currentPage = 'dashboard';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/dashboard.php';
        require __DIR__ . '/../views/footer.php';
    }
}
