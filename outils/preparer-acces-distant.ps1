# Prepare une entree reservee au tunnel Internet : http://127.0.0.1:8090, invisible du reseau.
# Seul le dossier public de l'application y est servi, jamais phpMyAdmin ni les autres projets.
# L'acces habituel du PC (http://localhost/GestionPharmacie) ne change pas.
#   powershell -ExecutionPolicy Bypass -File outils\preparer-acces-distant.ps1 [-Retirer]
param(
    [string]$Apache = 'C:\xampp\apache',
    [int]$Port = 8090,
    [ValidateSet('CF-Connecting-IP', 'X-Forwarded-For')][string]$EnTeteIp = 'CF-Connecting-IP',
    [switch]$Retirer
)
$ErrorActionPreference = 'Stop'
$public = (Resolve-Path (Join-Path $PSScriptRoot '../public')).Path.Replace('\', '/')
$principal = Join-Path $Apache 'conf/httpd.conf'
$extra = Join-Path $Apache 'conf/extra/gestion-pharmacie-distant.conf'
$httpd = Join-Path $Apache 'bin/httpd.exe'
if (-not (Test-Path $principal)) { throw "Fichier introuvable : $principal" }

# Lecture et ecriture sans changer l'encodage du fichier d'Apache.
$latin1 = [Text.Encoding]::GetEncoding(28591)
$avant = [IO.File]::ReadAllText($principal, $latin1)
$ligne = 'Include "conf/extra/gestion-pharmacie-distant.conf"'
$sans = $avant -replace ('(\r?\n)?' + [regex]::Escape($ligne)), ''

if ($Retirer) {
    [IO.File]::WriteAllText($principal, $sans, $latin1)
    Write-Output 'Accès distant retiré. Redémarrez Apache dans le panneau XAMPP.'
    exit 0
}
if (-not $avant.Contains($ligne)) {
    $occupe = Get-Command Get-NetTCPConnection -ErrorAction SilentlyContinue
    if ($occupe -and (Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue)) { throw "Le port $Port est déjà utilisé. Relancez avec -Port 8091." }
    $copie = "$principal.avant-acces-distant"
    if (-not (Test-Path $copie)) { Copy-Item $principal $copie }
}
$contenu = @"
# Cree par outils/preparer-acces-distant.ps1
<IfModule !remoteip_module>
    LoadModule remoteip_module modules/mod_remoteip.so
</IfModule>
<IfModule !headers_module>
    LoadModule headers_module modules/mod_headers.so
</IfModule>
Listen 127.0.0.1:$Port
<VirtualHost 127.0.0.1:$Port>
    DocumentRoot "$public"
    # Vraie adresse du visiteur : sans elle, un seul attaquant bloquerait la connexion de tous.
    RemoteIPHeader $EnTeteIp
    RemoteIPInternalProxy 127.0.0.1
    # Le tunnel n'accepte que HTTPS : cookies reserves au HTTPS.
    SetEnv HTTPS on
    Header always set X-Robots-Tag "noindex, nofollow"
    <Directory "$public">
        Options -Indexes
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
"@
$ancienExtra = if (Test-Path $extra) { [IO.File]::ReadAllText($extra) } else { $null }
[IO.File]::WriteAllText($extra, $contenu, (New-Object Text.UTF8Encoding $false))
[IO.File]::WriteAllText($principal, $sans.TrimEnd() + "`r`n" + $ligne + "`r`n", $latin1)

if (Test-Path $httpd) {
    $ErrorActionPreference = 'Continue'
    $resultat = & $httpd -t 2>&1 | Out-String
    $code = $LASTEXITCODE
    $ErrorActionPreference = 'Stop'
    if ($code -ne 0) {
        [IO.File]::WriteAllText($principal, $avant, $latin1)
        if ($null -ne $ancienExtra) { [IO.File]::WriteAllText($extra, $ancienExtra) } else { Remove-Item $extra }
        throw "Apache refuse ce réglage, tout a été remis comme avant.`n$resultat"
    }
}
Write-Output "Réglage prêt. Redémarrez Apache dans le panneau XAMPP, puis ouvrez http://127.0.0.1:$Port"
