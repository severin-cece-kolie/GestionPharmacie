<?php

/** Catalogue des droits. Le role « administrateur » les a tous. */
return [
    'Médicaments et stock' => [
        'medicaments.voir' => 'Voir les médicaments',
        'medicaments.gerer' => 'Ajouter et modifier les médicaments',
        'medicaments.supprimer' => 'Supprimer un médicament jamais vendu',
        'categories.gerer' => 'Gérer les catégories',
        'stocks.voir' => 'Voir les lots, les entrées et les sorties',
        'stocks.ajuster' => 'Corriger un lot (inventaire, perte)',
    ],
    'Livraisons' => [
        'fournisseurs.voir' => 'Voir les fournisseurs',
        'fournisseurs.gerer' => 'Gérer les fournisseurs',
        'achats.voir' => 'Voir les livraisons',
        'achats.creer' => 'Recevoir une livraison',
        'achats.annuler' => 'Annuler une livraison',
    ],
    'Ventes et caisse' => [
        'clients.voir' => 'Voir les clients',
        'clients.gerer' => 'Ajouter et modifier les clients',
        'clients.supprimer' => 'Supprimer un client sans vente',
        'ventes.voir' => 'Voir les ventes et les factures',
        'ventes.creer' => 'Enregistrer une vente',
        'ventes.encaisser' => 'Encaisser un reste à payer',
        'ventes.annuler' => 'Annuler une vente',
        'retours.creer' => 'Reprendre un article et rembourser',
    ],
    'Gestion' => [
        'depenses.voir' => 'Voir les dépenses',
        'depenses.gerer' => 'Enregistrer et annuler des dépenses',
        'rapports.voir' => 'Voir les rapports et les montants globaux',
        'employes.voir' => 'Voir les employés',
        'employes.gerer' => 'Gérer les employés',
        'utilisateurs.gerer' => 'Gérer les comptes',
        'parametres.gerer' => 'Modifier les informations de la pharmacie',
        'audit.voir' => "Voir l'historique des actions",
    ],
];
