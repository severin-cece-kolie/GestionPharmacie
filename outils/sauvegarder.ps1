# Sauvegarde verifiee de la base. Garde 30 jours. Lance chaque jour par la tache planifiee.
#   powershell -ExecutionPolicy Bypass -File outils\sauvegarder.ps1 [-Copie E:\Sauvegardes]
param(
    [string]$Serveur = '.\SQLEXPRESS',
    [string]$Base = 'GestionPharmacie',
    [string]$Dossier = 'C:\Sauvegardes',
    [string]$Copie = '',
    [int]$Jours = 30
)
$ErrorActionPreference = 'Stop'
$journal = Join-Path $PSScriptRoot '..\storage\logs\sauvegardes.log'
function Noter($texte) {
    Write-Output $texte
    Add-Content -Path $journal -Value ((Get-Date -Format 'yyyy-MM-dd HH:mm:ss') + ' ' + $texte) -Encoding UTF8
}
try {
    if ($Base -notmatch '^[A-Za-z0-9_]+$') { throw "Nom de base refusé : $Base" }
    if (-not (Test-Path $Dossier)) { New-Item -ItemType Directory -Path $Dossier | Out-Null }
    $fichier = Join-Path $Dossier ("auto_{0}_{1}.bak" -f $Base, (Get-Date -Format 'yyyy-MM-dd'))
    $connexion = New-Object System.Data.SqlClient.SqlConnection "Server=$Serveur;Database=master;Integrated Security=true;TrustServerCertificate=true"
    if ($env:GP_SQL_TEST) { $connexion.ConnectionString = $env:GP_SQL_TEST }
    $connexion.Open()
    try {
        foreach ($sql in "BACKUP DATABASE [$Base] TO DISK = @f WITH INIT, CHECKSUM, COPY_ONLY", 'RESTORE VERIFYONLY FROM DISK = @f WITH CHECKSUM') {
            $commande = $connexion.CreateCommand()
            $commande.CommandText = $sql
            $commande.CommandTimeout = 1800
            [void]$commande.Parameters.AddWithValue('@f', $fichier)
            [void]$commande.ExecuteNonQuery()
        }
    } finally { $connexion.Close() }
    Noter "Sauvegarde vérifiée : $fichier"
    if ($Copie -ne '') {
        if (Test-Path $Copie) { Copy-Item $fichier $Copie -Force; Noter "Copiée vers $Copie" }
        else { Noter "ATTENTION : dossier de copie absent ($Copie). Branchez la clé ou le disque." }
    }
    # Seulement apres une sauvegarde reussie, et seulement les fichiers crees par ce script.
    Get-ChildItem -Path $Dossier -Filter "auto_${Base}_*.bak" | Where-Object { $_.Name -match "^auto_${Base}_\d{4}-\d\d-\d\d\.bak$" -and $_.LastWriteTime -lt (Get-Date).AddDays(-$Jours) } | Remove-Item
} catch {
    Noter "ECHEC de la sauvegarde : $($_.Exception.Message)"
    exit 1
}
