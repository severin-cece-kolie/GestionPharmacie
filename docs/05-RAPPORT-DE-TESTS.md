# Rapport de tests

Exécutés le 28 décembre 2026 sous Linux, avec PHP 8.3 et un vrai SQL Server 2022. Aucune donnée réelle de la pharmacie n'a été utilisée.

## 1. Tests automatiques : 63 réussis sur 63

| Suite | Tests | Vérifications | Couvre |
|---|---|---|---|
| `unitaires` | 27 | 210 | Montants, validation, droits déclarés sur chaque route, mots de passe, CSV, masquage des secrets |
| `integration` | 25 | 108 | Mise à niveau d'une base d'origine et d'une base contenant déjà des tables de même nom, ventes, retours, annulations, bénéfice, stock, achats, comptes, concurrence |
| `http` | 11 | 231 | Application complète par HTTP : accès anonyme, matrice rôle × adresse, CSRF, injection, XSS, prix falsifié, sessions, erreurs |

Résultats marquants :

- **Encaissements simultanés** : 8 caisses encaissent le même reste, 1 acceptée et 7 refusées. L'ancienne version enregistrait 40 000 GNF pour une vente de 10 000.
- **Survente** : 10 ventes simultanées pour 5 unités, 5 acceptées et 5 refusées, stock final 0.
- **Atomicité** : une vente dont un seul produit manque ne laisse aucune trace en base.
- **Mise à niveau** : médicaments, clients, ventes et lignes identiques avant et après ; seconde exécution sans effet.

Relancer les tests. Ils **effacent et recréent** la base indiquée, dont le nom doit finir par `_test` :

```bash
composer install
```

```bash
TEST_DB_SERVER=localhost TEST_DB_USERNAME=sa TEST_DB_PASSWORD='…' TEST_DB_DATABASE=GestionPharmacie_test vendor/bin/phpunit
```

Sans ces variables, seuls les tests unitaires s'exécutent. Les suites peuvent tourner en parallèle (`--testsuite …`) avec des bases différentes.

## 2. Vérifications en conditions proches du réel

| Vérification | Résultat |
|---|---|
| `database.sql` puis migrations sur une base neuve | Réussi |
| Parcours complet dans Chromium : connexion, catégorie, fournisseur, médicaments, achat, 3 ventes, dépense, retour, annulation, facture PDF | Réussi, aucune erreur JavaScript ni réponse en erreur |
| Ce parcours avec le compte SQL réduit et des connexions SQL en français (défaut E3) | Réussi |
| `DELETE` dans le journal d'audit et `DROP TABLE` avec le compte de l'application | Refusés par SQL Server |
| Largeurs 1360, 820 et 390 px | Aucun débordement horizontal sur les pages visitées |
| Apache dans un sous-dossier, comme XAMPP : 23 adresses internes (`.env`, `.git`, code, SQL, journaux…) | 403 partout |
| Même contrôle sans `mod_rewrite`, sur les fichiers les plus sensibles | 403 |
| `APP_HTTPS=true` | Cookie `Secure` et HSTS envoyés (sans vrai certificat) |
| Syntaxe et tests unitaires sous PHP 8.1 | Réussi |
| Cohérence de la base après le parcours (`bin/check-integrity.php`) | 5 contrôles sur 5 |

## 3. Défauts de la nouvelle version trouvés par ces tests, puis corrigés

- Page d'erreur sans mise en forme pour une adresse inconnue.
- Formulaire expiré : le code 419 devenait une erreur 500 sous Apache. L'application répond désormais 403.
- `.git/` et `vendor/` lisibles si `mod_rewrite` était désactivé.
- Fenêtre de confirmation mal placée, graphique illisible sur téléphone, marges de facture absentes.

## 4. Non testé

- Windows, XAMPP et IIS eux-mêmes ; SQL Server Express et les versions antérieures à 2022.
- Tests de base de données sous PHP 8.1 (syntaxe et tests unitaires seulement).
- Firefox et Safari ; imprimantes de caisse.
- **Votre base réelle** : la mise à niveau a été essayée sur une base créée et remplie par l'ancienne application, pas sur la vôtre. Essayez-la d'abord sur une copie.
- Charge durable et très gros volumes ; test d'intrusion par un tiers.
