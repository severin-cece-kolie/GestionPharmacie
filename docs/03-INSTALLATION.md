# Installation et mise à niveau

## 1. Prérequis

- PHP 8.1 ou plus, extensions `mbstring` et `pdo_sqlsrv` ([pilote Microsoft](https://learn.microsoft.com/fr-fr/sql/connect/php/download-drivers-php-sql-server), avec l'ODBC Driver 17 ou 18).
- SQL Server 2017 ou plus (testé avec la version 2022). L'authentification mixte et le protocole TCP/IP doivent être activés.
- Apache (XAMPP) ou IIS.

Vérifier le pilote (la commande doit afficher `pdo_sqlsrv`) :

```bash
php -m
```

## 2. Vous avez déjà une base GestionPharmacie : lisez ceci d'abord

La mise à niveau ajoute des tables et des colonnes ; elle ne supprime rien. Faites-la hors des heures d'ouverture, dans cet ordre.

1. **Arrêtez l'ancienne version.** Ne la relancez jamais sur la base migrée : elle modifierait le stock sans mettre à jour les lots.
2. **Sauvegardez la base**, et vérifiez que le fichier existe :

```sql
BACKUP DATABASE GestionPharmacie TO DISK = 'C:\Sauvegardes\GestionPharmacie_avant.bak' WITH INIT, CHECKSUM;
RESTORE VERIFYONLY FROM DISK = 'C:\Sauvegardes\GestionPharmacie_avant.bak' WITH CHECKSUM;
```

3. Essayez d'abord sur une copie restaurée sous un autre nom (indiquez-le dans `DB_DATABASE`).
4. Suivez les étapes 3 à 6. `database.sql` conserve une base existante : il n'ajoute que les deux nouveaux comptes SQL.
5. Lancez le contrôle de cohérence :

```bash
php bin/check-integrity.php
```

Il est en lecture seule. S'il signale des ventes payées au-delà de leur total, elles viennent du défaut d'encaissement simultané de l'ancienne version (audit, C4). Il ne les corrige pas : comparez avec la caisse avant de décider.

6. Désactivez l'ancien compte SQL, dont le mot de passe est dans l'historique Git (dépôt public) :

```sql
ALTER LOGIN [Diddy] DISABLE;
```

**Ce que devient l'existant :** le stock de chaque médicament est repris dans un lot `INITIAL` avec sa date de péremption, et les montants déjà payés deviennent des paiements de type « reprise ». Le prix d'achat de ce stock est inconnu : le bénéfice des ventes correspondantes est affiché comme partiel. Vous pouvez répartir un lot `INITIAL` par ajustement après un inventaire.

**Tables `utilisateurs` ou `fournisseurs` déjà présentes :** certaines bases en contiennent, d'une version intermédiaire. Elles sont conservées intactes sous les noms `utilisateurs_ancien` et `fournisseurs_ancien`. Les anciens comptes ne sont pas repris : recréez-les dans l'application. Si l'ancienne table `fournisseurs` contient des lignes, la migration s'arrête sans rien modifier.

**Revenir en arrière :** restaurez la sauvegarde et remettez l'ancienne version. Les ventes saisies entre-temps seraient perdues ; décidez donc avant la réouverture.

## 3. Base et comptes SQL

Ouvrez `database.sql`, remplacez `REMPLACEZ-MOI-1` et `REMPLACEZ-MOI-2`, puis exécutez-le en administrateur. N'enregistrez pas ces mots de passe dans Git.

| Compte | Usage | Droits |
|---|---|---|
| `pharmacie_app` | Application, au quotidien | Lire et écrire les données |
| `pharmacie_migration` | `bin/migrate.php` seulement | Modifier la structure |

## 4. Configuration

Copiez `.env.example` en `.env` et remplissez au moins `DB_SERVER`, `DB_PASSWORD`, `DB_MIGRATION_USERNAME` et `DB_MIGRATION_PASSWORD`. Après la migration, videz les deux dernières valeurs.

- `APP_DEBUG` reste à `false` en pharmacie.
- `APP_HTTPS=true` dès que le site est en HTTPS.
- `DB_TRUST_SERVER_CERTIFICATE=true` seulement si SQL Server est sur la même machine.

Le serveur web doit pouvoir écrire dans `storage/logs/`.

## 5. Tables et premier administrateur

Aperçu sans modification, puis application :

```bash
php bin/migrate.php --etat
```

```bash
php bin/migrate.php
```

```bash
php bin/create-admin.php admin "Votre nom"
```

Le mot de passe est demandé au clavier (10 caractères au minimum). La même commande réinitialise le mot de passe d'un administrateur qui l'a oublié.

Rendez ensuite le journal d'audit non modifiable par l'application :

```sql
USE GestionPharmacie;
DENY UPDATE, DELETE ON dbo.audit_log TO pharmacie_app;
```

## 6. Serveur web

**Recommandé : servir uniquement `public/`.** Exemple Apache :

```apache
<VirtualHost *:80>
    ServerName pharmacie.local
    DocumentRoot "C:/xampp/htdocs/GestionPharmacie/public"
    <Directory "C:/xampp/htdocs/GestionPharmacie/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

**XAMPP sans hôte virtuel :** `http://localhost/GestionPharmacie/` fonctionne, les anciens favoris aussi. Les fichiers internes sont alors protégés par les `.htaccess`, donc `AllowOverride All` est indispensable. Vérifiez que ces deux adresses répondent **403** :

- `http://localhost/GestionPharmacie/.env`
- `http://localhost/GestionPharmacie/.git/config`

**IIS et nginx ignorent les `.htaccess`** : la racine du site doit obligatoirement être `public/`.

Si d'autres postes que le serveur utilisent l'application, activez HTTPS : sans lui, les mots de passe circulent en clair sur le réseau.

## 7. Première utilisation

1. **Réglages > Ma pharmacie** : nom et coordonnées de la pharmacie, repris sur les factures.
2. **Réglages > Comptes** : un compte par personne, jamais partagé. Le mot de passe provisoire est à changer à la première connexion.
3. **Rôles et droits** : vérifiez les droits proposés.

Chaque page a son bouton **Aide**. Les textes sont dans `config/aide.php`.

## 8. Exploitation

- **Sauvegarde quotidienne** de la base, copiée hors du serveur. Testez une restauration régulièrement. `outils\installer-taches.ps1` la programme (voir [Espace en ligne et tâches automatiques](07-ESPACE-EN-LIGNE.md)).
- `php bin/check-integrity.php` chaque semaine : code de sortie 1 si une anomalie est trouvée.
- Journaux techniques dans `storage/logs/`. Une erreur affichée porte une référence, à y rechercher.
- Mise à jour : sauvegarde, nouveaux fichiers, `php bin/migrate.php`.

## 9. Pannes courantes

| Message | Cause probable |
|---|---|
| Le pilote PHP pour SQL Server n'est pas activé | `pdo_sqlsrv` absent du `php.ini` utilisé par le serveur web, qui peut différer de celui de la ligne de commande |
| Connexion à la base impossible | SQL Server arrêté, TCP/IP désactivé, ou `.env` incorrect (détail dans `storage/logs/`) |
| Déconnexion immédiate après la connexion | `APP_HTTPS=true` alors que le site est en HTTP |
| Trop de tentatives | Attendre 15 minutes |
