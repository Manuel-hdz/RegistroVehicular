# Agente Starlink: pide el estado a la antena del sitio y lo manda al sistema. Se programa cada 5 minutos.
# Necesita en esta misma carpeta: grpcurl.exe y config.json ({"url": "https://.../starlink/reporte", "token": "..."}).
$ErrorActionPreference = 'Stop'
$dir = Split-Path -Parent $MyInvocation.MyCommand.Path
$config = Get-Content -Raw -Path (Join-Path $dir 'config.json') | ConvertFrom-Json
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

try {
    # La antena responde en 192.168.100.1:9200 dentro de la red del sitio. El JSON de la petición va por la entrada estándar.
    $status = '{"get_status":{}}' | & (Join-Path $dir 'grpcurl.exe') -plaintext -max-time 20 -d '@' 192.168.100.1:9200 SpaceX.API.Device.Device/Handle 2>&1
    if ($LASTEXITCODE -ne 0) { throw ($status -join ' ') }
    $body = $status -join "`n"
} catch {
    $body = @{ error = "$_" } | ConvertTo-Json -Compress
}

$utf8 = [System.Text.Encoding]::UTF8.GetBytes($body)
$answer = Invoke-RestMethod -Uri $config.url -Method Post -Body $utf8 -ContentType 'application/json; charset=utf-8' -Headers @{ Authorization = "Bearer $($config.token)" } -TimeoutSec 30
Add-Content -Path (Join-Path $dir 'agente.log') -Value ("{0:yyyy-MM-dd HH:mm} {1}" -f (Get-Date), $answer.estado)
