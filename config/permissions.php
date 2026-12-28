<?php

/** Catalogue des droits. Le role « administrateur » les a tous. */
return [
    'Médicaments et stock' => [
        'medicaments.voir' => 'Voir les médicaments',
        'medicaments.gerer' => 'Ajouter et modifier les médicaments',
        'medicaments.supprimer' => 'Supprimer un médicament jamais vendu',
        'categories.gerer' => 'Gérer les catégories',
        'stocks.voir' => 'Voir les lots et les mouvements',
        'stocks.ajuster' => 'Ajuster un lot (inventaire, perte)',
    ],
    'Achats' => [
        'fournisseurs.voir' => 'Voir les fournisseurs',
        'fournisseurs.gerer' => 'Gérer les fournisseurs',
        'achats.voir' => 'Voir les achats',
        'achats.creer' => 'Enregistrer un achat',
        'achats.annuler' => 'Annuler un achat',
    ],
    'Ventes et caisse' => [
        'clients.voir' => 'Voir les clients',
        'clients.gerer' => 'Ajouter et modifier les clients',
        'clients.supprimer' => 'Supprimer un client sans vente',
        'ventes.voir' => 'Voir les ventes et les factures',
        'ventes.creer' => 'Enregistrer une vente',
        'ventes.encaisser' => 'Encaisser un reste à payer',
        'ventes.annuler' => 'Annuler une vente',
        'retours.creer' => 'Enregistrer un retour et rembourser',
    ],
    'Gestion' => [
        'depenses.voir' => 'Voir les dépenses',
        'depenses.gerer' => 'Enregistrer et annuler des dépenses',
        'rapports.voir' => 'Voir les rapports et les montants globaux',
        'employes.voir' => 'Voir les employés',
        'employes.gerer' => 'Gérer les employés',
        'utilisateurs.gerer' => 'Gérer les comptes utilisateurs',
        'parametres.gerer' => 'Modifier les paramètres',
        'audit.voir' => "Consulter le journal d'audit",
    ],
];
