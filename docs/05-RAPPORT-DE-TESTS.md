# Rapport de tests

Exécutés le 28 décembre 2026 sous Linux, avec PHP 8.3 et un vrai SQL Server 2022. Aucune donnée réelle de la pharmacie n'a été utilisée.

## 1. Tests automatiques : 72 réussis sur 72

| Suite | Tests | Vérifications | Couvre |
|---|---|---|---|
| `unitaires` | 33 | 227 | Espace en ligne (chiffrement, réglages refusés), montants, validation, droits déclarés sur chaque route, mots de passe, CSV, masquage des secrets |
| `integration` | 27 | 132 | Mise à niveau d'une base d'origine et d'une base contenant déjà des tables de même nom, ventes, retours, annulations, bénéfice, stock, achats, comptes, concurrence |
| `http` | 12 | 239 | Application complète par HTTP : accès anonyme, matrice rôle × adresse, CSRF, injection, XSS, prix falsifié, sessions, erreurs |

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
| Nouvelle interface : 26 pages à 320, 390, 768, 844 (téléphone couché), 1024, 1360, 1440 et 1920 px | Aucun débordement horizontal, aucune erreur JavaScript |
| Vente complète au doigt sur téléphone simulé (Pixel 7) et sur ordinateur : panier, nouveau client, paiement total, partiel et différé, monnaie à rendre | Réussi |
| Compression et mise en cache sous Apache | CSS 8 Ko, JavaScript 6 Ko, icônes 7 Ko transférés, gardés un an par le navigateur |
| Apache dans un sous-dossier, comme XAMPP : 23 adresses internes (`.env`, `.git`, code, SQL, journaux…) | 403 partout |
| Même contrôle sans `mod_rewrite`, sur les fichiers les plus sensibles | 403 |
| `APP_HTTPS=true` | Cookie `Secure` et HSTS envoyés (sans vrai certificat) |
| Syntaxe et tests unitaires sous PHP 8.1 | Réussi |
| Cohérence de la base après le parcours (`bin/check-integrity.php`) | 5 contrôles sur 5 |
| Espace en ligne, sur un site local : envoi, relecture dans Chromium, mauvais mot de passe, jeton refusé, données invalides | Réussi |
| Même parcours sur le site Netlify réel, avec des données d'essai | Réussi |
| Coupure de connexion, puis retour | Essai suivant réussi, puis aucun envoi sans changement |
| `outils/preparer-acces-distant.ps1` avec Apache sous Linux : accès local inchangé, cookies `Secure`, vraie adresse du visiteur enregistrée, autres dossiers inaccessibles, retour en arrière. Tunnel non essayé | Réussi |
| `outils/mettre-en-ligne.ps1` sous PowerShell 7 contre un faux Cloudflare : première mise en place, relance, lignes DNS en trop, protection absente, mauvaise clé, DNSSEC. Vrai Cloudflare et installation du service non essayés | Réussi |
| `outils/sauvegarder.ps1` sous PowerShell 7 : sauvegarde vérifiée, puis dossier interdit | Réussi, puis échec signalé avec code 1 |

### Vitesse avec 100 000 ventes, 2 000 médicaments et 3 000 clients

Mesures sur une base jetable, seconde visite de chaque page, serveur PHP local.

| Page | Avant | Après |
|---|---|---|
| Accueil | 1,7 s | 0,4 à 0,5 s |
| Ventes, « Reste à encaisser » | 1,3 s | 0,2 s |
| Rapports sur un an | 3,6 s | 0,8 s |
| Caisse et listes | moins de 0,05 s | inchangé |

Les chiffres affichés par les anciennes et les nouvelles requêtes ont été comparés : identiques. Un test automatique refait cette comparaison sur un petit jeu de ventes.

## 3. Défauts de la nouvelle version trouvés par ces tests, puis corrigés

- Page d'erreur sans mise en forme pour une adresse inconnue.
- Formulaire expiré : le code 419 devenait une erreur 500 sous Apache. L'application répond désormais 403.
- `.git/` et `vendor/` lisibles si `mod_rewrite` était désactivé.
- Fenêtre de confirmation mal placée, graphique illisible sur téléphone, marges de facture absentes.

## 4. Non testé

- Tâches planifiées Windows et Windows PowerShell 5.1 (syntaxe vérifiée seulement).
- Windows, XAMPP et IIS eux-mêmes ; SQL Server Express et les versions antérieures à 2022.
- Tests de base de données sous PHP 8.1 (syntaxe et tests unitaires seulement).
- Firefox et Safari ; imprimantes de caisse.
- **Votre base réelle** : la mise à niveau a été essayée sur une base créée et remplie par l'ancienne application, pas sur la vôtre. Essayez-la d'abord sur une copie.
- Vrais téléphones et tablettes (largeurs simulées dans Chromium). Le CSS utilise `:has()` : navigateurs de 2023 ou plus récents.
- Nombreux utilisateurs en même temps pendant une longue durée ; test d'intrusion par un tiers.
