<?php

class StatistiqueController
{
    private $statistique;
    private $medicament;

    public function __construct(PDO $pdo)
    {
        $this->statistique = new Statistique($pdo);
        $this->medicament = new Medicament($pdo);
    }

    public function index()
    {
        $plusVendus = $this->statistique->getMedicamentsPlusVendus();
        $recettes = $this->statistique->getRecettes();
        $produitsStats = $this->statistique->getProduitsExpiresStats();

        $pageTitle = 'Statistiques';
        $currentPage = 'statistiques';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/statistiques.php';
        require __DIR__ . '/../views/footer.php';
    }

    public function produitsExpires()
    {
        $expires = $this->medicament->getExpires();
        $bientotExpires = $this->medicament->getBientotExpires();

        $pageTitle = 'Produits expires';
        $currentPage = 'produits_expires';
        require __DIR__ . '/../views/header.php';
        require __DIR__ . '/../views/produits_expires.php';
        require __DIR__ . '/../views/footer.php';
    }
}
