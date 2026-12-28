# Rapport d'audit initial

Version auditée : commit `79905b4` (27 fichiers, 2 699 lignes, lus en totalité).
Méthode : lecture du code, puis exécution de l'application d'origine sur un vrai SQL Server 2022 avec PHP 8.3 et `pdo_sqlsrv`. Les points marqués **reproduit** ont été observés, pas seulement déduits.

## 1. Synthèse

L'application est un petit MVC PHP lisible, avec de bons réflexes : requêtes préparées, échappement HTML systématique, vente dans une transaction, prix relu en base. En revanche elle **ne peut pas être utilisée telle quelle dans une pharmacie** : il n'y a ni connexion ni droits, un lien suffit à supprimer une vente, et deux encaissements simultanés faussent la caisse.

Deux écarts avec le cahier des charges :

- La base est **Microsoft SQL Server** (T‑SQL, `pdo_sqlsrv`, instance `SQLEXPRESS`), **pas MySQL**. La règle « conserver la compatibilité avec la base existante » impose de garder ce moteur.
- Sur les 17 modules cités, **5 existent** (tableau de bord, médicaments, clients, ventes, statistiques). Les autres sont à créer, pas à améliorer.

## 2. Architecture existante

| Élément | Constat |
|---|---|
| Entrée | `index.php?page=…&action=…&id=…`, `switch` sur `page` |
| Contrôleurs | Dashboard, Medicament, Client, Vente, Statistique |
| Modèles | Medicament, Client, Vente, Statistique (PDO, T‑SQL) |
| Vues | PHP natif, 480 lignes de CSS dans `views/header.php` |
| Dépendances | Bootstrap 5.3.3 et Bootstrap Icons 1.11.3 par CDN, sans contrôle d'intégrité |
| Sessions / authentification | **Aucune** (« Admin » est un texte fixe dans l'en-tête) |
| Tests, journaux, documentation | Aucun |

Tables et relations :

```
clients 1──n ventes 1──n vente_medicaments n──1 medicaments
```

Contraintes présentes et correctes : clés étrangères, `CHECK` sur prix, quantités et montant payé. Aucun index hors clés primaires.

## 3. Fonctionnalités

| Fonctionnalité | État |
|---|---|
| Médicaments : liste, recherche, ajout, modification, suppression (refusée si vendu) | Complet |
| Clients : idem, avec nombre de ventes et dernière vente | Complet |
| Ventes : création multi-produits, détail, paiement partiel, règlement du reste, suppression avec remise en stock | Fonctionnel, avec défauts (§4) |
| Produits expirés / expirant sous 30 jours | Complet, mais une seule date par médicament |
| Statistiques et tableau de bord | Partiel : totaux depuis l'origine, sans période ni bénéfice |
| Catégories, fournisseurs, employés, achats, lots, mouvements de stock, factures, dépenses, retours, rapports, utilisateurs, paramètres | **Absent** |

## 4. Failles et défauts

### Critique

| N° | Constat | Preuve |
|---|---|---|
| C1 | **Aucune authentification.** Quiconque atteint le serveur lit et modifie tout. | reproduit |
| C2 | **Suppressions par simple lien GET** (`VenteController::delete`, clients, médicaments). Un lien piégé, un préchargement de navigateur ou un robot supprime une vente. | reproduit |
| C3 | **Aucune protection CSRF** sur les formulaires. | reproduit |
| C4 | **Encaissement non protégé contre la concurrence** (`Vente::reglerReste`). Le reste est contrôlé, puis ajouté sans verrou. 8 paiements simultanés de 5 000 sur une vente de 10 000 : **40 000 GNF enregistrés**. | reproduit |
| C5 | **Identifiants SQL en clair dans le dépôt** (`config/database.php`, `database.sql`), avec un compte `db_owner`. Le mot de passe est dérivé de l'identifiant. | lecture |
| C6 | **Supprimer une vente efface l'historique** (vente, lignes, encaissement) sans trace. | reproduit |

### Élevé

| N° | Constat | Preuve |
|---|---|---|
| E1 | `database.sql` et `.git/config` sont **téléchargeables** par le web : la racine du projet est la racine web. Le mot de passe SQL est donc lisible à distance. | reproduit |
| E2 | **Fuite d'erreurs SQL** : `PDOException` hérite de `RuntimeException`, donc `VenteController` affiche le message brut (base, table, contrainte). `index.php` affiche aussi tout message d'exception. | reproduit |
| E3 | **Aucune vente possible si le login SQL est en français** : la date `AAAA-MM-JJ hh:mm:ss` est lue année-jour-mois au-delà du 12 du mois. | reproduit |
| E4 | **`database.sql` échoue** si SQL Server applique sa politique de mots de passe : le mot de passe contient le nom du compte. | reproduit |
| E5 | **Stock modifiable librement** depuis la fiche médicament, sans motif ni trace. | lecture |
| E6 | **Un seul lot par médicament** : une nouvelle livraison oblige à écraser la date de péremption. Traçabilité et rappel de lot impossibles. | lecture |
| E7 | Aucun journal d'erreurs ni d'audit. | lecture |

### Moyen

| N° | Constat | Preuve |
|---|---|---|
| M1 | Le même médicament soumis deux fois crée deux lignes ; l'erreur éventuelle n'indique pas le produit. | reproduit |
| M2 | Double envoi du formulaire = vente en double. | lecture |
| M3 | `(float) 'abc'` vaut 0 : la saisie invalide passe la validation, puis échoue en base avec un message vague. | reproduit |
| M4 | `q[]=1` provoque une erreur interne ; `medicaments=1` provoque des avertissements PHP. | reproduit |
| M5 | `?message=…` affiche n'importe quel texte dans l'interface (hameçonnage). Pas de XSS : le texte est échappé. | reproduit |
| M6 | Montants en `float` : comparaisons de reste à payer inexactes au centime. | lecture |
| M7 | Pas d'en-têtes de sécurité ; `X-Powered-By` exposé. | reproduit |
| M8 | Interface inutilisable sans Internet (CDN) : ni mise en page ni icônes. | lecture |
| M9 | Dates mélangées entre l'horloge de PHP et celle de SQL Server. | lecture |

### Performance

- Listes sans pagination ; l'écran de vente charge **tous** les médicaments et tous les clients.
- Pas d'index sur `ventes.client_id`, `ventes.date_vente`, `vente_medicaments.vente_id` ni `medicament_id`.
- Le « top 5 » lit toute la table puis la coupe en PHP.

### Duplications

- `redirect()` recopié dans 3 contrôleurs ; `create.php` / `edit.php` presque identiques (2 paires).
- Statut de paiement calculé dans `VenteController` et recalculé dans `views/ventes/index.php`.
- `getAll()` / `search()` dupliqués dans 2 modèles ; expression de péremption recopiée 7 fois.
- `Medicament::diminuerStock()` n'est jamais appelé.

## 5. Points vérifiés et sains

- **Injection SQL** : aucune trouvée. Les valeurs sont liées ; les noms de table interpolés dans `Statistique` sont des constantes.
- **XSS** : aucune trouvée ; toutes les sorties passent par `h()`.
- **Manipulation de prix** : le prix est relu en base, le navigateur ne peut pas l'imposer.
- **Vente atomique** : la transaction et la mise à jour conditionnelle empêchent le stock négatif.
- **Téléversement de fichiers** : aucune fonction de ce type.

## 6. Risques pour les données

| Risque | Cause |
|---|---|
| Caisse surévaluée | C4. Les anomalies déjà présentes se détectent avec `php bin/check-integrity.php` |
| Perte d'historique | C2, C6 |
| Stock faux sans explication | E5 |
| Vente d'un produit rappelé | E6 |
