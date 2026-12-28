# Cree ou met a jour les deux taches automatiques de Windows, pour l'utilisateur en cours :
#   sauvegarde de la base chaque jour, envoi vers l'espace en ligne toutes les 10 minutes.
#   powershell -ExecutionPolicy Bypass -File outils\installer-taches.ps1 [-Heure 18:30] [-Copie E:\Sauvegardes]
param(
    [string]$Heure = '18:30',
    [string]$Copie = '',
    [string]$Serveur = '.\SQLEXPRESS',
    [string]$Php = 'C:\xampp\php\php-win.exe'
)
$ErrorActionPreference = 'Stop'
$racine = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
# Si le PC est eteint a l'heure prevue, la tache part au prochain demarrage.
$reglages = New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Hours 1)

$arguments = "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File `"$racine\outils\sauvegarder.ps1`" -Serveur `"$Serveur`""
if ($Copie -ne '') { $arguments += " -Copie `"$($Copie.TrimEnd('\'))`"" }
$action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $arguments -WorkingDirectory $racine
Register-ScheduledTask -TaskName 'GestionPharmacie - Sauvegarde' -Action $action -Trigger (New-ScheduledTaskTrigger -Daily -At $Heure) -Settings $reglages -Force | Out-Null
Write-Output "Sauvegarde automatique : chaque jour à $Heure."

if (Test-Path "$racine\storage\en-ligne.json") {
    if (-not (Test-Path $Php)) { throw "PHP introuvable : $Php" }
    $action = New-ScheduledTaskAction -Execute $Php -Argument 'bin\en-ligne.php envoyer' -WorkingDirectory $racine
    $declencheur = New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 10)
    Register-ScheduledTask -TaskName 'GestionPharmacie - Envoi en ligne' -Action $action -Trigger $declencheur -Settings $reglages -Force | Out-Null
    Write-Output 'Envoi en ligne : toutes les 10 minutes, seulement s''il y a du nouveau.'
} else {
    Write-Output 'Envoi en ligne : pas encore configuré (php bin\en-ligne.php configurer).'
}
