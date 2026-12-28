# Plan de refonte priorisé

Principe : évolution, pas réécriture. PHP natif et SQL Server sont conservés, les adresses `index.php?page=…&action=…` aussi. Toutes les migrations **ajoutent** ; aucune table ni colonne existante n'est supprimée ou retypée.

| Priorité | Lot | Répond à |
|---|---|---|
| P0 | Connexion, sessions, CSRF, droits, écritures en POST uniquement, secrets hors du code, dossier `public/` | C1 C2 C3 C5 E1 M7 |
| P0 | Encaissement verrouillé, annulation à la place de la suppression, erreurs masquées, dates ISO | C4 C6 E2 E3 M9 |
| P1 | Lots, mouvements de stock, achats, retours, dépenses | E5 E6 |
| P1 | Noyau commun : routeur, validation, services, journal, audit | E7 M1–M6, duplications |
| P2 | Interface, pagination, index, ressources locales | M8, performance |
| P2 | Catégories, fournisseurs, employés, utilisateurs, paramètres, rapports | modules absents |
| Continu | Tests automatiques sur un vrai SQL Server | — |

## Décisions

| Sujet | Décision | Raison |
|---|---|---|
| Moteur | SQL Server conservé | Compatibilité exigée |
| Framework | Aucun | Pas de justification à cette taille ; aucune dépendance en production |
| Stock | `medicaments.quantite` reste, égal à la somme des lots, mis à jour dans la même transaction | Les données et requêtes existantes restent valables |
| « Supprimer une vente » | Devient « Annuler » : stock rendu, argent contre-passé, vente conservée | Ne pas détruire l'historique |
| Sortie de stock | Lot qui périme en premier, lots périmés exclus | Pratique officinale (FEFO) |
| Quantité sur la fiche médicament | Déplacée dans « Ajuster un lot », avec motif obligatoire | Traçabilité |
| Coût d'achat inconnu (stock d'avant migration) | Bénéfice affiché comme partiel, jamais inventé | Ne pas produire de faux chiffres |
