# Acces distant complet par Cloudflare : verifie les DNS, pose la protection par code e-mail, cree le tunnel.
# A lancer dans PowerShell ouvert en administrateur. Peut etre relance sans risque : il reprend ou il en etait.
#   powershell -ExecutionPolicy Bypass -File outils\mettre-en-ligne.ps1 -Domaine exemple.com
# Changer les personnes autorisees : ajouter -Personnes "a@exemple.com,b@exemple.com" (remplace la liste).
# La cle Cloudflare est demandee a l'ecran ; elle n'est ni affichee ni enregistree.
param(
    [Parameter(Mandatory = $true)][ValidatePattern('^[a-z0-9-]+(\.[a-z0-9-]+)+$')][string]$Domaine,
    [ValidatePattern('^[a-z0-9-]+$')][string]$Nom = 'caisse',
    [int]$Port = 8090,
    [string]$Personnes = '',
    [string]$Api = 'https://api.cloudflare.com/client/v4'
)
$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'
[Net.ServicePointManager]::SecurityProtocol = [Net.ServicePointManager]::SecurityProtocol -bor [Net.SecurityProtocolType]::Tls12
$test = [bool]$env:GP_CLE_TEST
$hote = "$Nom.$Domaine"

function Etape($texte) { Write-Host "`n== $texte" -ForegroundColor Green }
function Arret($texte) { Write-Host "`nARRET : $texte" -ForegroundColor Yellow; exit 1 }
function Cf($methode, $chemin, $corps) {
    $p = @{ Method = $methode; Uri = "$Api$chemin"; Headers = @{ Authorization = "Bearer $script:cle" }; TimeoutSec = 60; UseBasicParsing = $true }
    if ($null -ne $corps) { $p.Body = (ConvertTo-Json -InputObject $corps -Depth 12 -Compress); $p.ContentType = 'application/json' }
    try { $r = Invoke-RestMethod @p } catch {
        $detail = if ($_.ErrorDetails) { $_.ErrorDetails.Message } else { $_.Exception.Message }
        # Windows PowerShell 5.1 ne lit pas toujours la reponse d'erreur.
        if (-not $_.ErrorDetails -and $_.Exception.Response -is [Net.HttpWebResponse]) {
            try {
                $flux = $_.Exception.Response.GetResponseStream()
                if ($flux.CanSeek) { $flux.Position = 0 }
                $texte = (New-Object IO.StreamReader $flux).ReadToEnd()
                if ($texte) { $detail = $texte }
            } catch { }
        }
        try { $detail = (@((ConvertFrom-Json $detail).errors) | ForEach-Object { "$($_.code) $($_.message)" }) -join ' ; ' } catch { }
        throw "Cloudflare refuse ($methode $($chemin -replace '[a-f0-9]{32}', '...')) : $detail"
    }
    return $r.result
}
function Lire-Dns($nomComplet, $type) {
    $r = @(Resolve-DnsName -Name $nomComplet -Type $type -Server $script:serveurDns -DnsOnly -ErrorAction SilentlyContinue | Where-Object { "$($_.Type)" -eq $type -and $_.Name.TrimEnd('.') -eq $nomComplet })
    foreach ($x in $r) {
        switch ($type) {
            'A' { @{ valeur = "$($x.IPAddress)" } }
            'AAAA' { @{ valeur = "$($x.IPAddress)" } }
            'CNAME' { @{ valeur = "$($x.NameHost)".TrimEnd('.').ToLower() } }
            'MX' { @{ valeur = "$($x.NameExchange)".TrimEnd('.').ToLower(); priorite = [int]$x.Preference } }
            'TXT' { @{ valeur = ($x.Strings -join '') } }
        }
    }
}
function Net-Valeur($r) {
    if ($r.type -eq 'TXT') { return ($r.content -replace '"\s+"', '').Trim('"') }
    return "$($r.content)".TrimEnd('.').ToLower()
}

if (-not $test) {
    $moi = New-Object Security.Principal.WindowsPrincipal ([Security.Principal.WindowsIdentity]::GetCurrent())
    if (-not $moi.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) { Arret 'ouvrez PowerShell avec un clic droit, « Exécuter en tant qu''administrateur », puis relancez.' }
}

Etape '1/6 Entrée de l''application sur ce PC'
function Entree-Prete { try { return (Invoke-WebRequest "http://127.0.0.1:$Port/index.php?page=connexion" -UseBasicParsing -TimeoutSec 15).Content -match 'identifiant' } catch { return $false } }
if (-not (Entree-Prete)) {
    & (Join-Path $PSScriptRoot 'preparer-acces-distant.ps1') -Port $Port
    Read-Host 'Dans le panneau XAMPP, cliquez Stop puis Start sur la ligne Apache, puis appuyez ici sur Entrée' | Out-Null
    if (-not (Entree-Prete)) { Arret "http://127.0.0.1:$Port ne montre pas la page de connexion. Vérifiez qu'Apache est démarré dans XAMPP." }
}
Write-Host 'Prête.'

Etape '2/6 Compte Cloudflare'
if ($test) { $cle = $env:GP_CLE_TEST } else {
    $secret = Read-Host 'Collez la clé Cloudflare (clic droit pour coller, rien ne s''affiche), puis Entrée' -AsSecureString
    $cle = (New-Object Net.NetworkCredential '', $secret).Password.Trim()
}
if ($cle -eq '') { Arret 'aucune clé saisie.' }
$zone = @(Cf GET "/zones?name=$Domaine") | Select-Object -First 1
if (-not $zone) { Arret "$Domaine n'est pas dans ce compte Cloudflare, ou la clé n'y a pas accès. Ajoutez le domaine avec l'offre Free, puis relancez." }
$z = $zone.id; $compte = $zone.account.id; $actif = $zone.status -eq 'active'
Write-Host "$Domaine trouvé."

Etape '3/6 Réglages DNS : votre site et vos e-mails'
if ($actif) { Write-Host 'Le domaine est déjà géré par Cloudflare : rien à copier.' } else {
    $anciens = @(Resolve-DnsName -Name $Domaine -Type NS -DnsOnly | Where-Object { "$($_.Type)" -eq 'NS' } | ForEach-Object { $_.NameHost })
    if ($anciens.Count -eq 0) { Arret 'impossible de lire les serveurs de noms actuels. Vérifiez la connexion.' }
    $serveurDns = $anciens[0]
    Write-Host "Serveurs actuels, à garder pour un retour en arrière : $($anciens -join ', ')"
    if (@(Resolve-DnsName -Name $Domaine -Type DS -DnsOnly -ErrorAction SilentlyContinue | Where-Object { "$($_.Type)" -eq 'DS' }).Count) { Arret 'DNSSEC est activé. Désactivez-le chez le vendeur du domaine, attendez 24 heures, puis relancez.' }
    $noms = '', 'www', 'mail', 'imap', 'pop', 'smtp', 'ftp', 'webmail', 'autodiscover', 'autoconfig', 'api', 'admin', 'blog', '_dmarc', 'dkim._domainkey', 'default._domainkey'
    $existants = @(Cf GET "/zones/$z/dns_records?per_page=500")
    $lus = 0; $douteux = @()
    foreach ($n in $noms) {
        $complet = if ($n) { "$n.$Domaine" } else { $Domaine }
        $cname = @(Lire-Dns $complet 'CNAME')
        $types = if ($cname.Count) { @('CNAME') } else { 'A', 'AAAA', 'MX', 'TXT' }
        foreach ($type in $types) {
            $voulus = @(Lire-Dns $complet $type)
            $lus += $voulus.Count
            $memes = @($existants | Where-Object { $_.name -eq $complet -and $_.type -eq $type })
            foreach ($v in $voulus) {
                $trouve = @($memes | Where-Object { (Net-Valeur $_) -ceq $v.valeur }) | Select-Object -First 1
                $envoi = @{ type = $type; name = $complet; content = $v.valeur; ttl = 1 }
                if ($type -eq 'MX') { $envoi.priority = $v.priorite }
                if ($type -in 'A', 'AAAA', 'CNAME') { $envoi.proxied = $false }
                if (-not $trouve) {
                    # Un ancien type sur le meme nom bloquerait l'ajout : on ne supprime rien sans accord.
                    Cf POST "/zones/$z/dns_records" $envoi | Out-Null
                    Write-Host "  ajouté   $type $complet"
                } elseif ($trouve.proxied -or ($type -eq 'MX' -and [int]$trouve.priority -ne $v.priorite)) {
                    $modif = @{}
                    if ($trouve.proxied) { $modif.proxied = $false }
                    if ($type -eq 'MX') { $modif.priority = $v.priorite }
                    Cf PATCH "/zones/$z/dns_records/$($trouve.id)" $modif | Out-Null
                    Write-Host "  corrigé  $type $complet"
                } else { Write-Host "  correct  $type $complet" }
            }
            if ($voulus.Count) {
                $douteux += @($memes | Where-Object { $r = $_; -not @($voulus | Where-Object { $_.valeur -ceq (Net-Valeur $r) }).Count } | ForEach-Object { "$($_.type) $($_.name) = $($_.content)" })
            }
        }
    }
    if ($lus -lt 3) { Arret "seulement $lus réglages lus chez le vendeur actuel : lecture incomplète. Réessayez avec une autre connexion." }
    if ($douteux.Count) { Arret ("Cloudflare contient des lignes en trop, à vérifier avant de continuer :`n  " + ($douteux -join "`n  ")) }
    # Les textes longs sont relus : un collage incomplet enverrait les e-mails en indesirables.
    Write-Host "$lus réglages identiques des deux côtés."
}

function Suite-Vendeur {
    Write-Host "`nA FAIRE chez le vendeur du domaine : remplacez les serveurs de noms par ces deux-là, et seulement eux :" -ForegroundColor Yellow
    $zone.name_servers | ForEach-Object { Write-Host "    $_" -ForegroundColor Cyan }
    Write-Host 'Puis relancez cette commande quand Cloudflare vous aura envoyé l''e-mail d''activation.'
}

Etape '4/6 Protection par code e-mail'
$org = $null
try { $org = Cf GET "/accounts/$compte/access/organizations" } catch { }
if (-not $org.auth_domain) {
    $equipe = "caisse-$($z.Substring(0, 8))"
    try { $org = Cf POST "/accounts/$compte/access/organizations" @{ name = 'Pharmacie'; auth_domain = "$equipe.cloudflareaccess.com" } } catch {
        Write-Host $_.Exception.Message
        Arret 'ouvrez une fois https://one.dash.cloudflare.com, choisissez un nom d''équipe et l''offre Free, puis relancez cette commande.'
    }
}
$equipe = $org.auth_domain -replace '\.cloudflareaccess\.com$', ''
$code = @(Cf GET "/accounts/$compte/access/identity_providers" | Where-Object { $_.type -eq 'onetimepin' }) | Select-Object -First 1
if (-not $code) { $code = Cf POST "/accounts/$compte/access/identity_providers" @{ name = 'Code par e-mail'; type = 'onetimepin'; config = @{} } }
$app = @(Cf GET "/accounts/$compte/access/apps" | Where-Object { $_.domain -eq $hote }) | Select-Object -First 1
if (-not $app) {
    try {
        $app = Cf POST "/accounts/$compte/access/apps" @{ name = 'Caisse'; type = 'self_hosted'; domain = $hote; session_duration = '24h'; allowed_idps = @($code.id); auto_redirect_to_identity = $true; app_launcher_visible = $false; http_only_cookie_attribute = $true }
    } catch {
        if ($actif) { throw }
        Write-Host 'Normal à ce stade : la protection et le tunnel seront créés quand Cloudflare gérera le domaine.'
        Write-Host "(détail : $($_.Exception.Message))"
        Suite-Vendeur; exit 0
    }
}
$regles = @(Cf GET "/accounts/$compte/access/apps/$($app.id)/policies" | Where-Object { $_ })
if ($regles.Count -eq 0 -or $Personnes -ne '') {
    $saisie = if ($Personnes -ne '') { $Personnes } elseif ($test) { $env:GP_MAILS_TEST } else { Read-Host 'Adresses e-mail autorisées, séparées par des virgules' }
    $mails = @($saisie -split '[,; ]+' | Where-Object { $_ } | ForEach-Object { $_.ToLower() })
    if ($mails.Count -eq 0 -or @($mails | Where-Object { $_ -notmatch '^[^@\s]+@[^@\s]+\.[^@\s]+$' }).Count) { Arret 'adresse e-mail absente ou incorrecte. Relancez la commande.' }
    foreach ($ancienne in $regles) { Write-Host "Règle trouvée : $($ancienne.name) [$($ancienne.decision)] $(ConvertTo-Json -InputObject @{ include = @($ancienne.include); require = @($ancienne.require); exclude = @($ancienne.exclude) } -Depth 8 -Compress)" }
    $regle = @{ name = 'Personnes autorisees'; decision = 'allow'; precedence = 1; include = @($mails | ForEach-Object { @{ email = @{ email = $_ } } }); require = @(); exclude = @() }
    $notre = @($regles | Where-Object { $_.name -eq $regle.name }) | Select-Object -First 1
    if (-not $notre) { Cf POST "/accounts/$compte/access/apps/$($app.id)/policies" $regle | Out-Null }
    elseif ($notre.reusable) { $regle.Remove('precedence'); Cf PUT "/accounts/$compte/access/policies/$($notre.id)" $regle | Out-Null }
    else { Cf PUT "/accounts/$compte/access/apps/$($app.id)/policies/$($notre.id)" $regle | Out-Null }
    # Relecture : on affiche ce que Cloudflare a vraiment retenu.
    $lues = @(Cf GET "/accounts/$compte/access/apps/$($app.id)/policies" | Where-Object { $_ -and $_.name -eq $regle.name } | ForEach-Object { $_.include } | ForEach-Object { $_.email.email } | Where-Object { $_ })
    if (@($mails | Where-Object { $lues -notcontains $_ }).Count) { Arret "Cloudflare n'a pas retenu toutes les adresses. Retenues : $($lues -join ', ')" }
    Write-Host "Personnes autorisées : $($lues -join ', ')"
    $autres = @($regles | Where-Object { $_.name -ne $regle.name })
    if ($autres.Count) { Write-Host "ATTENTION, autres règles à vérifier : $(($autres | ForEach-Object { "$($_.name) [$($_.decision)]" }) -join ', ')" -ForegroundColor Yellow }
} else { Write-Host 'Déjà en place.' }

Etape '5/6 Tunnel'
$tunnel = @(Cf GET "/accounts/$compte/cfd_tunnel?is_deleted=false&name=$Nom-pharmacie") | Select-Object -First 1
if (-not $tunnel) { $tunnel = Cf POST "/accounts/$compte/cfd_tunnel" @{ name = "$Nom-pharmacie"; config_src = 'cloudflare' } }
# Seconde barriere : le PC refuse lui-meme toute visite sans code valide.
$acces = @{ required = $true; teamName = $equipe; audTag = @($app.aud) }
Cf PUT "/accounts/$compte/cfd_tunnel/$($tunnel.id)/configurations" @{ config = @{ ingress = @(@{ hostname = $hote; service = "http://127.0.0.1:$Port"; originRequest = @{ access = $acces } }, @{ service = 'http_status:404' }) } } | Out-Null
if (-not $test -and -not (Get-Service cloudflared -ErrorAction SilentlyContinue)) {
    $exe = Join-Path ${env:ProgramFiles(x86)} 'cloudflared\cloudflared.exe'
    if (-not (Test-Path $exe)) {
        Write-Host 'Téléchargement du programme de Cloudflare...'
        $msi = Join-Path $env:TEMP 'cloudflared.msi'
        Invoke-WebRequest 'https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.msi' -OutFile $msi -UseBasicParsing
        $signature = Get-AuthenticodeSignature $msi
        if ($signature.Status -ne 'Valid' -or $signature.SignerCertificate.Subject -notmatch 'Cloudflare') { Arret 'le programme téléchargé n''est pas signé par Cloudflare. Rien n''a été installé.' }
        Start-Process msiexec.exe -ArgumentList '/i', "`"$msi`"", '/qn', '/norestart' -Wait
        if (-not (Test-Path $exe)) { $exe = Join-Path $env:ProgramFiles 'cloudflared\cloudflared.exe' }
        if (-not (Test-Path $exe)) { Arret 'installation de cloudflared impossible.' }
    }
    $jeton = Cf GET "/accounts/$compte/cfd_tunnel/$($tunnel.id)/token"
    $ErrorActionPreference = 'Continue'
    & $exe service install $jeton 2>&1 | Out-Null
    $ErrorActionPreference = 'Stop'
    if (-not (Get-Service cloudflared -ErrorAction SilentlyContinue)) { Arret 'le service cloudflared n''a pas été créé.' }
}
if (-not $test) { Set-Service cloudflared -StartupType Automatic; Start-Service cloudflared }
Write-Host 'Démarré, et relancé à chaque démarrage du PC.'

Etape "6/6 Adresse https://$hote"
$cible = "$($tunnel.id).cfargotunnel.com"
$ligne = @(Cf GET "/zones/$z/dns_records?name=$hote") | Select-Object -First 1
if ($ligne -and $ligne.content -ne $cible) { Arret "l'adresse $hote sert déjà à autre chose ($($ligne.content)). Relancez avec -Nom pharmacie." }
if (-not $ligne) { Cf POST "/zones/$z/dns_records" @{ type = 'CNAME'; name = $hote; content = $cible; proxied = $true; ttl = 1 } | Out-Null }
if (-not $actif) { Suite-Vendeur; exit 0 }

# Sans code, la caisse ne doit jamais repondre. Sinon l'adresse est retiree aussitot.
$vu = $null
for ($i = 0; $i -lt 12 -and -not $vu; $i++) {
    try {
        $demande = [Net.HttpWebRequest]::Create($(if ($test) { $env:GP_URL_TEST } else { "https://$hote/" }))
        $demande.AllowAutoRedirect = $false; $demande.Timeout = 15000
        $rep = $demande.GetResponse(); $vu = @{ code = [int]$rep.StatusCode; vers = "$($rep.Headers['Location'])" }; $rep.Close()
    } catch {
        $erreur = $_.Exception; while ($erreur -and -not ($erreur -is [Net.WebException])) { $erreur = $erreur.InnerException }
        if ($erreur -and $erreur.Response) { $vu = @{ code = [int]$erreur.Response.StatusCode; vers = '' } } elseif (-not $test) { Start-Sleep 10 }
    }
}
if (-not $vu) { Write-Host "L'adresse n'est pas encore prête (certificat en cours de création). Relancez cette commande dans une heure."; exit 0 }
if ($vu.code -eq 302 -and $vu.vers -match '^https://[a-z0-9-]+\.cloudflareaccess\.com/') {
    Write-Host "`nTERMINE. Ouvrez https://$hote sur votre téléphone : code par e-mail, puis votre compte habituel." -ForegroundColor Green
    Write-Host 'Vous pouvez supprimer la clé dans Cloudflare : elle ne sert plus.'
} elseif ($vu.code -eq 200) {
    $ligne = @(Cf GET "/zones/$z/dns_records?name=$hote") | Select-Object -First 1
    Cf DELETE "/zones/$z/dns_records/$($ligne.id)" | Out-Null
    Arret 'la protection par code ne fonctionnait pas : l''adresse a été retirée par sécurité.'
} else { Arret "réponse inattendue de l'adresse (code $($vu.code)). La caisse n'est pas visible. Relancez dans quelques minutes." }
