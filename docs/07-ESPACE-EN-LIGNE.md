# Espace en ligne et tâches automatiques

## Principe

- **La caisse reste sur le PC.** Elle fonctionne sans Internet ; la base du PC est la seule référence.
- **Toutes les 10 minutes**, le PC prépare un résumé. S'il y a du nouveau et une connexion, il l'envoie. Sinon il réessaie au passage suivant : rien à relancer, aucun doublon possible, car chaque envoi remplace le précédent.
- **Le site** montre ce résumé sur un téléphone ou un ordinateur : chiffres du jour et du mois, 14 derniers jours, alertes, stock et prix. Il ne permet pas de vendre.

Un envoi pèse moins de 1 Ko pour quelques médicaments, environ 35 Ko pour 2 000. Sans changement, un seul envoi toutes les 6 heures indique que le PC fonctionne.

## Confidentialité

- Le résumé est chiffré sur le PC (AES-256-GCM, clé tirée du mot de passe par PBKDF2, 600 000 tours) et déchiffré dans le navigateur. L'hébergeur ne reçoit ni le mot de passe, ni les chiffres.
- Aucun nom de client, d'employé ou d'utilisateur n'est envoyé. `php bin/en-ligne.php apercu` montre exactement le contenu.
- Le site ne connaît que l'empreinte SHA-256 du jeton d'envoi. Le jeton et les clés sont dans `storage/en-ligne.json`, ignoré par Git : ne le partagez pas.
- Quelqu'un qui obtiendrait le contenu stocké pourrait essayer des mots de passe sans limite : choisissez une phrase longue, inutilisée ailleurs.

## Installation

1. Créer un site Netlify avec le dossier `en-ligne/` comme dossier de base.
2. Sur le PC, dans le dossier de l'application :

```powershell
C:\xampp\php\php.exe bin\en-ligne.php configurer https://NOM-DU-SITE.netlify.app
```

3. Inscrire l'empreinte affichée dans la variable `EMPREINTE_ENVOI` du site, puis redéployer (une variable n'est lue qu'au déploiement).
4. Premier envoi :

```powershell
C:\xampp\php\php.exe bin\en-ligne.php envoyer
```

5. Créer les tâches automatiques :

```powershell
powershell -ExecutionPolicy Bypass -File outils\installer-taches.ps1
```

Options : `-Heure 18:30`, `-Copie E:\Sauvegardes` (clé USB ou autre disque), `-Serveur .\SQLEXPRESS`.

**Changer le mot de passe** : refaire les étapes 2 et 4. Le jeton est conservé : le site n'est pas à modifier.

## Sauvegarde

`outils\sauvegarder.ps1` écrit chaque jour `C:\Sauvegardes\auto_GestionPharmacie_DATE.bak`, vérifie le fichier et garde 30 jours. Le compte Windows doit être administrateur de SQL Server. Si le PC était éteint à l'heure prévue, la sauvegarde se fait au démarrage suivant. Une sauvegarde sur le même disque ne protège ni du vol ni d'une panne : ajoutez `-Copie`.

## Contrôle

| Fichier | Contenu |
|---|---|
| `storage\logs\en-ligne.log` | Envois, absences de connexion, erreurs |
| `storage\logs\sauvegardes.log` | Sauvegardes réussies ou échouées |

Les tâches s'exécutent quand la session Windows est ouverte (verrouillée convient).

## Limites

- Le PC doit être allumé pour envoyer. Le site indique la date des chiffres et prévient au-delà de 24 heures.
- La limite d'essais par minute est déclarée à Netlify, mais elle ne s'est pas déclenchée lors d'un essai de 36 requêtes. La protection repose sur la longueur du mot de passe.
- L'offre gratuite de Netlify a un plafond mensuel ; chaque redéploiement en consomme une part, les envois très peu. Un plafond atteint suspend le site, jamais la caisse.
