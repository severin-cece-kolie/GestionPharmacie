<?php

/**
 * Aide affichee sur chaque page, en langage courant.
 * page ou page/action => [phrase sous le titre, [etapes du bouton « Aide »]]
 */
return [
    'dashboard' => ['', [
        'Choisissez une action dans « Que voulez-vous faire ? ».',
        'Regardez « À surveiller » : ce sont les choses à régler en premier.',
        'En cas de doute, ouvrez cette aide : chaque page a la sienne.',
    ]],
    'ventes/create' => ['Trois étapes : les médicaments, les quantités, le paiement.', [
        'Touchez les boîtes des médicaments demandés. Pour aller vite, tapez les premières lettres du nom.',
        'Vérifiez les quantités avec les boutons − et +.',
        'Choisissez le client, puis dites s\'il paie tout, une partie ou plus tard.',
        'Appuyez sur « Enregistrer la vente ». Le stock diminue tout seul et la facture est prête.',
    ]],
    'ventes' => ['Toutes les ventes, de la plus récente à la plus ancienne.', [
        'Cherchez avec le nom du client ou le numéro de la facture.',
        'Pour voir qui vous doit de l\'argent, choisissez « Reste à encaisser » dans la liste Paiement.',
        'Ouvrez une vente pour imprimer la facture, reprendre un article ou annuler.',
    ]],
    'ventes/show' => ['', [
        '« Facture » ouvre la page à imprimer.',
        '« Encaisser le reste » enregistre un nouveau paiement du client.',
        '« Reprendre un article » sert quand le client rapporte un médicament.',
        '« Annuler la vente » remet tout en stock. La vente reste visible, marquée « Annulée ».',
    ]],
    'ventes/retour' => ['Le client rapporte un ou plusieurs articles.', [
        'Indiquez combien d\'articles reviennent.',
        'Cochez « Remettre en vente » seulement si la boîte est intacte et bien conservée.',
        'L\'écran suivant indique la somme à rendre au client.',
    ]],
    'ventes/regler' => ['Le client revient payer ce qu\'il doit.', [
        'Le montant affiché est tout ce qui reste. Réduisez-le si le client ne paie qu\'une partie.',
    ]],
    'medicaments' => ['Vos médicaments, leur prix et leur stock.', [
        'Cherchez un médicament par son nom.',
        '« Lots » montre les quantités par date de péremption.',
        '« Modifier » change le nom, le prix ou le seuil d\'alerte.',
        'Pour ajouter du stock, enregistrez une livraison dans « Livraisons ».',
    ]],
    'medicaments/create' => ['Remplissez une fiche par médicament et par dosage.', [
        'Écrivez le nom avec son dosage, comme sur la boîte.',
        'Le seuil d\'alerte est la quantité à partir de laquelle vous voulez être prévenu.',
        'Recopiez la date d\'expiration imprimée sur la boîte.',
    ]],
    'categories' => ['Des familles pour ranger les médicaments : antibiotiques, antidouleurs…', []],
    'stocks' => ['Un lot, ce sont les boîtes d\'un même arrivage, avec la même date de péremption.', [
        'La couleur de la date dit l\'essentiel : rouge périmé, orange bientôt, vert bon.',
        '« Corriger » sert quand le nombre en rayon ne correspond pas à l\'écran.',
        '« Historique » montre toutes les entrées et sorties du lot.',
    ]],
    'stocks/ajuster' => ['Corrigez le nombre pour qu\'il corresponde au rayon.', [
        'Comptez les boîtes en rayon et écrivez ce nombre.',
        'Indiquez la raison : elle reste dans l\'historique.',
    ]],
    'stocks/mouvements' => ['Tout ce qui est entré et sorti du stock.', []],
    'produits_expires' => ['Les lots à retirer maintenant, et ceux à vendre en premier.', [
        'Sortez du rayon les boîtes périmées, puis appuyez sur « Retirer ».',
        'La caisse ne vend jamais un lot périmé.',
    ]],
    'achats' => ['Ce que vous avez reçu de vos fournisseurs.', [
        '« Recevoir une livraison » ajoute les boîtes au stock.',
        'Ouvrez une livraison pour revoir son contenu ou l\'annuler en cas d\'erreur.',
    ]],
    'achats/create' => ['Recopiez la facture du fournisseur, une ligne par lot.', [
        'Choisissez le fournisseur et la date.',
        'Pour chaque médicament, recopiez le numéro de lot et la date imprimés sur la boîte.',
        'Le prix d\'achat sert à calculer votre bénéfice.',
    ]],
    'fournisseurs' => ['Les sociétés qui vous livrent.', []],
    'clients' => ['Vos clients et ce qu\'ils vous doivent.', [
        'Pour les clients de passage, créez une seule fiche « Client comptoir ».',
    ]],
    'depenses' => ['Loyer, salaires, électricité… tout sauf les médicaments.', []],
    'employes' => ['Les personnes qui travaillent à la pharmacie.', [
        'Une fiche employé ne permet pas de se connecter. Pour cela, créez un compte dans « Comptes ».',
    ]],
    'statistiques' => ['Ce que la pharmacie a vendu, encaissé et gagné.', [
        'Choisissez une période, puis appuyez sur « Afficher ».',
        '« Encaissé » est l\'argent reçu. « Ventes » compte aussi ce qui reste dû.',
        '« Bénéfice net » est ce qui reste après le prix d\'achat des médicaments vendus et les dépenses.',
    ]],
    'utilisateurs' => ['Qui peut se connecter, et avec quels droits.', [
        'Créez un compte par personne. Ne partagez jamais un mot de passe.',
        'Quand quelqu\'un part, désactivez son compte : il est déconnecté aussitôt.',
    ]],
    'utilisateurs/roles' => ['Ce que chaque rôle peut voir et faire.', []],
    'audit' => ['Qui a fait quoi, et quand. Rien ne peut y être effacé.', []],
    'parametres' => ['Ces informations apparaissent sur vos factures.', []],
    'compte' => ['', []],
];
