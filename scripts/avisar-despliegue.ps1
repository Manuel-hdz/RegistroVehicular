# Espera a que termine el despliegue de un commit de main (flujo migrar-produccion.yml) y avisa con sonido en esta PC.
# Uso: powershell -ExecutionPolicy Bypass -File scripts/avisar-despliegue.ps1 [-Commit <sha>]
# Sin acentos en los textos: PowerShell 5.1 lee mal los archivos UTF-8 sin BOM.
param([string]$Commit = 'origin/main')

function Send-Sound([string]$File, [int]$Times) {
    $player = New-Object System.Media.SoundPlayer (Join-Path $env:WINDIR "Media\$File")
    try { 1..$Times | ForEach-Object { $player.PlaySync() } } catch { [Console]::Beep(880, 400) }
}

$sha = git rev-parse $Commit
$id = $null
# El flujo tarda unos segundos en aparecer despues del push.
for ($i = 0; $i -lt 12 -and -not $id; $i++) {
    if ($i) { Start-Sleep -Seconds 5 }
    $id = gh run list --workflow=migrar-produccion.yml --commit $sha --limit 1 --json databaseId --jq '.[0].databaseId'
}
if ($id) { gh run watch $id --exit-status --interval 5 | Out-Null }

if ($id -and $LASTEXITCODE -eq 0) {
    Write-Output "DESPLIEGUE LISTO: $sha (flujo $id)"
    Send-Sound 'Windows Notify System Generic.wav' 2
    exit 0
}
Write-Output "DESPLIEGUE CON FALLA: $sha (flujo $id). Revisa: gh run view $id --log-failed"
Send-Sound 'Windows Critical Stop.wav' 3
exit 1
