# Accès distant complet (vendre à distance)

L'application reste sur le PC, avec une seule base. Un tunnel relie une adresse HTTPS à une entrée réservée d'Apache (`127.0.0.1:8090`). Aucun port n'est ouvert sur la box, et SQL Server n'est jamais exposé.

| Situation | À la pharmacie | À distance |
|---|---|---|
| PC allumé, Internet présent | Tout fonctionne | Tout fonctionne |
| Internet coupé à la pharmacie | Tout fonctionne | Indisponible ; derniers chiffres dans l'[espace en ligne](07-ESPACE-EN-LIGNE.md) |
| PC éteint ou en veille | Indisponible | Indisponible ; derniers chiffres dans l'espace en ligne |

Une seconde base en ligne a été écartée : pendant une coupure, le PC et le site pourraient vendre la même boîte.

## Préparer Apache

```powershell
powershell -ExecutionPolicy Bypass -File outils\preparer-acces-distant.ps1
```

Puis redémarrer Apache dans le panneau XAMPP. L'entrée ne sert que `public/` : ni phpMyAdmin, ni les autres projets. `-EnTeteIp X-Forwarded-For` si le tunnel n'est pas celui de Cloudflare ; `-Retirer` pour annuler.

## Tout configurer avec Cloudflare

Dans PowerShell ouvert **en administrateur**, le domaine étant déjà ajouté à Cloudflare (offre Free) :

```powershell
powershell -ExecutionPolicy Bypass -File outils\mettre-en-ligne.ps1 -Domaine exemple.com
```

Le programme copie et compare les réglages DNS, crée la protection par code e-mail, installe le tunnel, puis vérifie que l'adresse ne répond pas sans code. Il ne supprime aucune ligne DNS existante et peut être relancé. La clé Cloudflare est demandée à l'écran et n'est pas enregistrée. Droits de la clé : Zone DNS (Edit), Zone (Read), Cloudflare Tunnel (Edit), Access Apps and Policies (Edit), Access Organizations, Identity Providers, and Groups (Edit).

Pour changer les personnes autorisées, ajouter `-Personnes "a@exemple.com,b@exemple.com"` : la liste entière est remplacée.

Le changement des serveurs de noms se fait à la main chez le vendeur du domaine, seulement quand le programme le demande.

## Avant d'ouvrir l'accès

- Un compte et un mot de passe propre à chaque personne ; comptes inutilisés désactivés.
- De préférence, une seconde vérification avant l'application (code par e-mail avec Cloudflare Access).
- Mise en veille du PC désactivée.
- Ne jamais diriger le tunnel vers le port 80 : il montrerait tout XAMPP.
