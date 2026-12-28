# Sécurité

## 1. Chemin d'une requête

`public/index.php` → route déclarée dans `config/routes.php` → en-têtes → connexion → CSRF → droit → contrôleur. Une adresse non déclarée répond 404. Une page sans droit associé est limitée à la connexion, au compte personnel et au tableau de bord ; un test le vérifie.

## 2. Mesures

| Menace | Protection | Où |
|---|---|---|
| Injection SQL | Paramètres liés partout ; noms de colonnes et tris issus du code | `Core/Db.php` |
| XSS | Échappement `h()` et CSP `default-src 'self'`, sans script ni style en ligne | `helpers.php`, `SecurityHeaders` |
| CSRF | Jeton de session sur chaque POST ; aucune écriture en GET ; cookie `SameSite=Lax` | `VerifyCsrf`, `Csrf` |
| Vol de mot de passe | Argon2id (bcrypt si PHP ne l'a pas) ; 10 caractères au minimum, mots de passe évidents refusés | `AuthService` |
| Force brute | Sur 15 minutes : 5 échecs par compte et adresse, 30 par compte, 30 par adresse | `AuthService` |
| Devinette de comptes | Même message pour un compte inconnu, désactivé ou un mauvais mot de passe | `AuthService` |
| Vol de session | Cookie `HttpOnly`, `Secure` en HTTPS ; identifiant renouvelé à la connexion ; 30 min d'inactivité, 12 h au total | `Session` |
| Compte retiré ou rôle changé | Compte relu à chaque requête ; sessions fermées aussitôt | `Authenticate` |
| Escalade de droits | Nul ne peut donner un droit qu'il n'a pas, modifier un compte plus puissant, ni changer son propre rôle | `UtilisateurService` |
| Falsification du prix | Prix relu en base ; tout prix envoyé par le navigateur est ignoré | `VenteService` |
| Falsification des quantités | Entier positif, stock vérifié sous verrou, contraintes `CHECK` en base | `VenteService`, migrations |
| Références croisées (IDOR) | Une ligne de retour doit appartenir à la vente indiquée | `VenteService` |
| Double envoi | Jeton unique par vente et par achat | `VenteService`, `AchatService` |
| Fuite par les erreurs | L'écran n'affiche qu'une référence ; le détail va dans le journal | `Core/App.php` |
| Secrets dans les journaux | Mots de passe et jetons masqués | `Core/Logger.php` |
| Formules dans les exports CSV | Cellules neutralisées | `Core/Csv.php` |
| Accès aux fichiers internes | `public/` seul dossier servi ; `.htaccess` de secours | `.htaccess` |

L'application ne reçoit aucun fichier : il n'y a donc pas de contrôle de téléversement. Si cette fonction est ajoutée, prévoir liste de types, taille maximale, nom généré et stockage hors de `public/`.

## 3. Rôles par défaut

| | Pharmacien | Caissier | Magasinier |
|---|---|---|---|
| Vendre, encaisser | oui | oui | non |
| Annuler une vente, rembourser | oui | non | non |
| Clients | oui | oui, sans suppression | non |
| Médicaments, catégories | oui | lecture des médicaments | oui, sans suppression |
| Lots et ajustements | oui | non | oui |
| Achats | oui | non | oui, sans annulation |
| Dépenses, rapports | oui | non | non |
| Employés, utilisateurs, paramètres, audit | non | non | non |

L'administrateur a tous les droits. Seul un administrateur modifie les droits d'un rôle (**Utilisateurs > Rôles et droits**).

**Choix à connaître :** les ventes sont communes à la pharmacie. Toute personne autorisée à voir les ventes voit celles de ses collègues, car un client peut régler son reste à une autre caisse.

## 4. Journal d'audit

Enregistre connexions, échecs, ventes, encaissements, annulations, retours, achats, ajustements, dépenses et changements de comptes, de droits ou de paramètres, avec l'auteur, la date et l'adresse. Il ne contient aucun mot de passe. L'application n'offre aucun moyen de le modifier ; la commande `DENY` de l'installation l'interdit aussi au compte SQL.

## 5. À faire par l'exploitant

- Désactiver l'ancien compte SQL `Diddy` : son mot de passe est lisible dans l'historique Git, et le dépôt GitHub était public le 28 décembre 2026. Le retirer du code ne suffit pas.
- HTTPS dès qu'un second poste se connecte.
- Sauvegardes hors du serveur, et protégées : elles contiennent les données des clients.
- `.env` lisible uniquement par le serveur web.

## 6. En cas d'incident

1. Désactiver le compte concerné (**Utilisateurs**) : ses sessions se ferment immédiatement.
2. Consulter le **journal d'audit** et `storage/logs/`.
3. Changer les mots de passe SQL et le fichier `.env` si le serveur est touché.
4. Lancer `php bin/check-integrity.php`.
