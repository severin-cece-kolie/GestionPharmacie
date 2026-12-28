# Risques restants

## À traiter avant la mise en service

| Risque | Conséquence | Action |
|---|---|---|
| Identifiants de l'ancien compte SQL `Diddy` dans l'historique Git | Accès complet à la base si le serveur est joignable | Désactiver le compte **sans attendre** : le dépôt GitHub était public le 28 décembre 2026. Le rendre privé ne suffit pas, le mot de passe a pu être copié |
| Mise à niveau jamais essayée sur la base réelle | Blocage possible sur une donnée imprévue (la migration est alors annulée en entier) | Sauvegarder, puis essayer sur une copie |
| Ancienne et nouvelle versions utilisées en même temps | Stock différent de la somme des lots | Retirer l'ancienne version |
| Ventes déjà payées au-delà de leur total | Recettes historiques surévaluées | `php bin/check-integrity.php`, puis décision humaine |
| HTTP sans chiffrement sur le réseau | Mots de passe interceptables | HTTPS |
| Mise en ligne de l'application elle-même (inutile avec l'[espace en ligne](07-ESPACE-EN-LIGNE.md)) | Exposition à des attaques permanentes | HTTPS avec `APP_HTTPS=true`, racine du site sur `public/`, SQL Server jamais joignable depuis Internet, hébergeur qui propose PHP **et** SQL Server |
| Sauvegardes gardées sur le même disque que la base | Perte de tout en cas de vol ou de panne | `installer-taches.ps1 -Copie` vers une clé ou un autre disque, et essai de restauration |

## Limites fonctionnelles

- **Prix d'achat du stock repris inconnu** : bénéfice partiel tant que ce stock n'est pas écoulé.
- **Montant payé plafonné à 99 999 999,99 GNF par vente** : limite des colonnes d'origine (`DECIMAL(10,2)`), non modifiées.
- **Pas de suivi des dettes envers les fournisseurs** : un achat est enregistré sans échéancier.
- **Numéros de facture** dérivés de l'identifiant de vente : uniques, mais des trous sont possibles. À vérifier avec votre comptable si une numérotation continue est exigée.
- **Pas de TVA, d'ordonnances, de registre des stupéfiants, d'assurance ni de code-barres.** À étudier selon la réglementation applicable à votre pharmacie, qui n'a pas été vérifiée ici.
- **Pas d'ouverture ni de clôture de caisse** avec comptage des espèces.
- Les listes de choix des clients et des fournisseurs sont chargées en entier : à remplacer par une recherche au-delà de quelques milliers de lignes.

## Sécurité

- Pas de double authentification ni de récupération de mot de passe par e-mail (un administrateur réinitialise).
- 30 échecs volontaires bloquent un compte pendant 15 minutes : gêne possible, préférée à une recherche illimitée de mots de passe.
- Un administrateur du serveur ou de SQL Server peut modifier la base et le journal d'audit.
- Postes laissés ouverts : la session expire après 30 minutes d'inactivité. Verrouillez Windows.
