# OpForce · arranque de un clic (Windows).
# Se ejecuta con iniciar-opforce.bat (doble clic) o con: powershell -ExecutionPolicy Bypass -File scripts\windows\iniciar-opforce.ps1
#  1. Abre Docker Desktop si está cerrado y espera a que el motor responda.
#  2. Levanta los contenedores (sin reconstruir: rápido).
#  3. Si la IP del equipo cambió (otra red o el router le dio otra), actualiza APP_URL y GOOGLE_REDIRECT_URI en .env
#     (con respaldo en Downloads\respaldos-zafora) y recarga la configuración.
#  4. Espera a que la página responda y la abre en el navegador.

param([switch]$SinPausa)
$ErrorActionPreference = 'Stop'
function Pausa($t) { if (-not $SinPausa) { Read-Host $t | Out-Null } }
$raiz = Resolve-Path (Join-Path $PSScriptRoot '..\..')
Set-Location $raiz
$env:Path = "$env:LOCALAPPDATA\Programs\DockerDesktop\resources\bin;$env:ProgramFiles\Docker\Docker\resources\bin;$env:Path"

function Paso($t) { Write-Host ''; Write-Host "== $t" -ForegroundColor Cyan }
function Ok($t) { Write-Host "   [OK] $t" -ForegroundColor Green }
function Aviso($t) { Write-Host "   $t" -ForegroundColor Yellow }
function DockerVivo { try { docker info *> $null; return ($LASTEXITCODE -eq 0) } catch { return $false } }

Write-Host '============================================' -ForegroundColor Cyan
Write-Host '   OpForce - inicio del ambiente local' -ForegroundColor Cyan
Write-Host '============================================' -ForegroundColor Cyan

# 1. Docker Desktop
Paso 'Docker Desktop'
if (-not (DockerVivo)) {
    $exe = @("$env:LOCALAPPDATA\Programs\DockerDesktop\Docker Desktop.exe", "$env:ProgramFiles\Docker\Docker\Docker Desktop.exe") | Where-Object { Test-Path $_ } | Select-Object -First 1
    if (-not $exe) { Write-Host '   [ERROR] No encuentro Docker Desktop instalado.' -ForegroundColor Red; Pausa 'Enter para salir'; exit 1 }
    Aviso 'Docker Desktop estaba cerrado: lo abro y espero a que arranque (1 a 3 minutos)...'
    Start-Process $exe
    $limite = (Get-Date).AddMinutes(5)
    while (-not (DockerVivo)) {
        if ((Get-Date) -gt $limite) { Write-Host '   [ERROR] Docker no arrancó en 5 minutos. Ábrelo a mano y vuelve a ejecutar este archivo.' -ForegroundColor Red; Pausa 'Enter para salir'; exit 1 }
        Start-Sleep -Seconds 5; Write-Host '   ...' -NoNewline
    }
    Write-Host ''
}
Ok 'Docker está corriendo.'

# 2. Contenedores
Paso 'Contenedores de OpForce'
docker compose up -d web queue scheduler db
if ($LASTEXITCODE -ne 0) { Write-Host '   [ERROR] No se pudieron levantar los contenedores. Revisa los mensajes de arriba.' -ForegroundColor Red; Pausa 'Enter para salir'; exit 1 }
Ok 'Contenedores encendidos.'

# 3. Dirección según la IP actual
Paso 'Dirección de red'
$ip = (Get-NetIPConfiguration | Where-Object { $_.IPv4DefaultGateway -and $_.NetAdapter.Status -eq 'Up' } |
       ForEach-Object { $_.IPv4Address.IPAddress } | Where-Object { $_ -notlike '169.254*' } | Select-Object -First 1)
$envPath = Join-Path $raiz '.env'
$texto = [IO.File]::ReadAllText($envPath)
$actual = if ($texto -match '(?m)^APP_URL=(.*)$') { $Matches[1].Trim() } else { '' }
$recargar = $false
if (-not $ip) {
    Aviso 'No encontré una red con salida (¿sin Wi-Fi ni cable?). Solo funcionará https://localhost:8443'
    $url = 'https://localhost:8443'
} else {
    $nombre = ($ip -replace '\.', '-') + '.sslip.io'
    $url = "https://${nombre}:8443"
    $ipActual = if ($actual -match 'https://([0-9]+[.-][0-9]+[.-][0-9]+[.-][0-9]+)\.sslip\.io') { $Matches[1] -replace '-', '.' } else { '' }
    $redir = if ($texto -match '(?m)^GOOGLE_REDIRECT_URI="?([^"\r\n]*)') { $Matches[1] } else { '' }
    if ($ipActual -eq $ip -and $actual -eq $url -and $redir -eq "$url/mi-correo/google/callback") {
        Ok "La IP no cambió ($ip)."
    } else {
        Aviso "Ajusto la dirección: antes '$actual', ahora $url. Actualizo .env..."
        $resp = Join-Path $env:USERPROFILE 'Downloads\respaldos-zafora'
        New-Item -ItemType Directory -Force $resp | Out-Null
        Copy-Item $envPath (Join-Path $resp (".env.antes-ip-" + ($ip -replace '\.', '-') + '-' + (Get-Date -Format 'yyyyMMdd-HHmm')))
        $texto = [regex]::Replace($texto, '(?m)^APP_URL=.*$', "APP_URL=$url")
        $texto = [regex]::Replace($texto, '(?m)^GOOGLE_REDIRECT_URI=.*$', "GOOGLE_REDIRECT_URI=`"$url/mi-correo/google/callback`"")
        [IO.File]::WriteAllText($envPath, $texto, (New-Object System.Text.UTF8Encoding($false)))
        $recargar = $true
        Ok "APP_URL = $url (respaldo del .env anterior en $resp)"
        Aviso 'Mi correo: registra en Google Cloud la nueva URI de regreso:'
        Aviso "  $url/mi-correo/google/callback"
    }
    # Windows bloquea el puerto 8443 en redes Públicas: el celular y otras PC no entrarían.
    # Solo se avisa (no se cambia solo): una red Pública puede ser un Wi-Fi de café o aeropuerto.
    $perfil = Get-NetConnectionProfile -ErrorAction SilentlyContinue |
        Where-Object { $_.InterfaceIndex -in (Get-NetIPAddress -IPAddress $ip -ErrorAction SilentlyContinue).InterfaceIndex } | Select-Object -First 1
    if ($perfil -and $perfil.NetworkCategory -eq 'Public') {
        Aviso "OJO: Windows tiene la red '$($perfil.Name)' ($($perfil.InterfaceAlias)) como PÚBLICA."
        Aviso '  Desde el celular u otra PC NO se podrá entrar (el firewall bloquea el puerto 8443).'
        Aviso '  Si es la red de la oficina o de tu casa, márcala como Privada:'
        Aviso '  Configuración > Red e Internet > Wi-Fi (o Ethernet) > tu red > Perfil de red: Privada'
    } elseif ($perfil) {
        Ok "Red '$($perfil.Name)' como $($perfil.NetworkCategory): otros equipos de la red pueden entrar."
    }
}

# 4. Esperar a que la página responda (el contenedor prepara cachés al arrancar: 1-3 minutos)
Paso 'Esperando a que OpForce responda (1 a 3 minutos)'
$limite = (Get-Date).AddMinutes(6)
do {
    $codigo = & curl.exe -k -s -o NUL -w '%{http_code}' --max-time 15 'https://localhost:8443/login'
    if ($codigo -eq '200') { break }
    if ((Get-Date) -gt $limite) { Write-Host "   [ERROR] OpForce no respondió en 6 minutos (último código: $codigo). Revisa con logs.bat" -ForegroundColor Red; Pausa 'Enter para salir'; exit 1 }
    Start-Sleep -Seconds 5; Write-Host '   ...' -NoNewline
} while ($true)
Write-Host ''
if ($recargar) {
    docker exec app-web-1 php artisan config:clear | Out-Null
    docker restart app-queue-1 app-scheduler-1 | Out-Null
    Ok 'Configuración recargada con la nueva dirección.'
}
Ok 'OpForce está listo.'

Write-Host ''
Write-Host '============================================' -ForegroundColor Green
Write-Host '  En este computador:  https://localhost:8443' -ForegroundColor Green
if ($ip) { Write-Host "  Celular / otra PC:    $url   (mismo Wi-Fi)" -ForegroundColor Green }
Write-Host '  El certificado es propio: la primera vez elige Avanzado > Continuar.' -ForegroundColor Green
Write-Host '============================================' -ForegroundColor Green
if (-not $SinPausa) { Start-Process $url }
Pausa 'Enter para cerrar esta ventana (OpForce sigue funcionando)'
