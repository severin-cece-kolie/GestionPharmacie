# Gestion Pharmacie

Application de gestion d'officine : ventes et caisse, stock par lot, péremptions, achats, retours, dépenses, rapports, comptes et droits.

PHP 8.1+ sans framework, SQL Server. Aucune dépendance externe en production ; l'interface fonctionne sans Internet.

## Démarrage rapide (poste de développement)

1. Exécuter `database.sql` dans SQL Server, après avoir remplacé les deux mots de passe.
2. Copier `.env.example` en `.env` et le remplir.
3. Créer les tables, puis le premier administrateur :

```bash
php bin/migrate.php
```

```bash
php bin/create-admin.php admin "Votre nom"
```

4. Lancer l'application, puis ouvrir <http://localhost:8000> :

```bash
php -S localhost:8000 -t public
```

Pour une vraie pharmacie, ou pour **mettre à niveau une base existante**, suivre [docs/03-INSTALLATION.md](docs/03-INSTALLATION.md).

## Organisation

| Dossier | Contenu |
|---|---|
| `public/` | Seul dossier servi : point d'entrée, CSS, JS, icônes |
| `app/Core/` | Routeur, base de données, session, validation, journal |
| `app/Middleware/` | En-têtes, connexion, CSRF, droits : exécutés avant chaque contrôleur |
| `app/Controllers/` | Lecture de la requête et choix de la vue |
| `app/Services/` | Règles métier : ventes, stock, achats, comptes |
| `app/Models/` | Requêtes SQL |
| `config/` | Routes, droits et textes d'aide |
| `database/migrations/` | Évolutions de la base |
| `bin/` | Migration, création d'administrateur, contrôle de cohérence, envoi en ligne |
| `en-ligne/` | Site de consultation à distance (Netlify), indépendant de l'application |
| `outils/` | Sauvegarde et tâches planifiées Windows |

Pour ajouter une page : une ligne dans `config/routes.php` (avec son droit), une méthode de contrôleur, une vue. Une adresse absente de ce fichier est refusée. Toute écriture de stock passe par `StockService`.

## Documentation

1. [Audit initial](docs/01-AUDIT-INITIAL.md)
2. [Plan de refonte](docs/02-PLAN-DE-REFONTE.md)
3. [Installation et mise à niveau](docs/03-INSTALLATION.md)
4. [Sécurité](docs/04-SECURITE.md)
5. [Rapport de tests](docs/05-RAPPORT-DE-TESTS.md)
6. [Risques restants](docs/06-RISQUES-RESTANTS.md)
7. [Espace en ligne et sauvegarde automatique](docs/07-ESPACE-EN-LIGNE.md)
8. [Accès distant complet](docs/08-ACCES-DISTANT-COMPLET.md)
