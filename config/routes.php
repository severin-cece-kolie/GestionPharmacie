<?php

use App\Controllers as C;

/**
 * page => action => [methodes, controleur, methode, droit]
 * Droit : null = tout utilisateur connecte, 'public' = sans connexion.
 * Une adresse absente de cette table n'existe pas. Toute ecriture passe par POST.
 */
return [
    'connexion' => ['index' => ['GET|POST', C\AuthController::class, 'login', 'public']],
    'deconnexion' => ['index' => ['POST', C\AuthController::class, 'logout', null]],
    'compte' => ['index' => ['GET|POST', C\AuthController::class, 'account', null]],
    'dashboard' => ['index' => ['GET', C\DashboardController::class, 'index', null]],

    'medicaments' => [
        'index' => ['GET', C\MedicamentController::class, 'index', 'medicaments.voir'],
        'create' => ['GET|POST', C\MedicamentController::class, 'create', 'medicaments.gerer'],
        'edit' => ['GET|POST', C\MedicamentController::class, 'edit', 'medicaments.gerer'],
        'delete' => ['POST', C\MedicamentController::class, 'delete', 'medicaments.supprimer'],
    ],
    'categories' => [
        'index' => ['GET', C\CategorieController::class, 'index', 'categories.gerer'],
        'create' => ['GET|POST', C\CategorieController::class, 'create', 'categories.gerer'],
        'edit' => ['GET|POST', C\CategorieController::class, 'edit', 'categories.gerer'],
        'delete' => ['POST', C\CategorieController::class, 'delete', 'categories.gerer'],
    ],
    'fournisseurs' => [
        'index' => ['GET', C\FournisseurController::class, 'index', 'fournisseurs.voir'],
        'create' => ['GET|POST', C\FournisseurController::class, 'create', 'fournisseurs.gerer'],
        'edit' => ['GET|POST', C\FournisseurController::class, 'edit', 'fournisseurs.gerer'],
        'delete' => ['POST', C\FournisseurController::class, 'delete', 'fournisseurs.gerer'],
    ],
    'clients' => [
        'index' => ['GET', C\ClientController::class, 'index', 'clients.voir'],
        'create' => ['GET|POST', C\ClientController::class, 'create', 'clients.gerer'],
        'edit' => ['GET|POST', C\ClientController::class, 'edit', 'clients.gerer'],
        'delete' => ['POST', C\ClientController::class, 'delete', 'clients.supprimer'],
        'rapide' => ['POST', C\ClientController::class, 'quickCreate', 'clients.gerer'],
    ],
    'employes' => [
        'index' => ['GET', C\EmployeController::class, 'index', 'employes.voir'],
        'create' => ['GET|POST', C\EmployeController::class, 'create', 'employes.gerer'],
        'edit' => ['GET|POST', C\EmployeController::class, 'edit', 'employes.gerer'],
        'delete' => ['POST', C\EmployeController::class, 'delete', 'employes.gerer'],
    ],
    'achats' => [
        'index' => ['GET', C\AchatController::class, 'index', 'achats.voir'],
        'create' => ['GET|POST', C\AchatController::class, 'create', 'achats.creer'],
        'show' => ['GET', C\AchatController::class, 'show', 'achats.voir'],
        'annuler' => ['POST', C\AchatController::class, 'cancel', 'achats.annuler'],
    ],
    'stocks' => [
        'index' => ['GET', C\StockController::class, 'index', 'stocks.voir'],
        'ajuster' => ['GET|POST', C\StockController::class, 'adjust', 'stocks.ajuster'],
        'mouvements' => ['GET', C\StockController::class, 'movements', 'stocks.voir'],
    ],
    'produits_expires' => ['index' => ['GET', C\StockController::class, 'expired', 'medicaments.voir']],
    'ventes' => [
        'index' => ['GET', C\VenteController::class, 'index', 'ventes.voir'],
        'create' => ['GET|POST', C\VenteController::class, 'create', 'ventes.creer'],
        'recherche' => ['GET', C\VenteController::class, 'searchProducts', 'ventes.creer'],
        'show' => ['GET', C\VenteController::class, 'show', 'ventes.voir'],
        'facture' => ['GET', C\VenteController::class, 'invoice', 'ventes.voir'],
        'regler' => ['GET|POST', C\VenteController::class, 'pay', 'ventes.encaisser'],
        'retour' => ['GET|POST', C\VenteController::class, 'returnItems', 'retours.creer'],
        // « delete » garde son adresse d'origine mais annule la vente sans l'effacer.
        'delete' => ['POST', C\VenteController::class, 'cancel', 'ventes.annuler'],
    ],
    'depenses' => [
        'index' => ['GET', C\DepenseController::class, 'index', 'depenses.voir'],
        'create' => ['GET|POST', C\DepenseController::class, 'create', 'depenses.gerer'],
        'annuler' => ['POST', C\DepenseController::class, 'cancel', 'depenses.gerer'],
    ],
    'statistiques' => [
        'index' => ['GET', C\RapportController::class, 'index', 'rapports.voir'],
        'export' => ['GET', C\RapportController::class, 'export', 'rapports.voir'],
    ],
    'utilisateurs' => [
        'index' => ['GET', C\UtilisateurController::class, 'index', 'utilisateurs.gerer'],
        'create' => ['GET|POST', C\UtilisateurController::class, 'create', 'utilisateurs.gerer'],
        'edit' => ['GET|POST', C\UtilisateurController::class, 'edit', 'utilisateurs.gerer'],
        'roles' => ['GET|POST', C\UtilisateurController::class, 'roles', 'utilisateurs.gerer'],
    ],
    'parametres' => ['index' => ['GET|POST', C\ParametreController::class, 'index', 'parametres.gerer']],
    'audit' => ['index' => ['GET', C\AuditController::class, 'index', 'audit.voir']],
];
