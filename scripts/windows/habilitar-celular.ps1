# OpForce · habilitar la entrada desde el celular u otra PC de la misma red (Windows).
# Ejecutar con habilitar-celular.bat (pide permiso de administrador).
#  1. Deja UNA sola regla de firewall "OpForce 8443" (entrada TCP 8443, todos los perfiles).
#  2. Desactiva las reglas que BLOQUEAN a Docker Desktop (un bloqueo gana sobre cualquier permiso).
#  3. Ofrece marcar la red actual como Privada (Windows es más estricto con las redes Públicas).
#  4. Comprueba que OpForce responde por la IP de red y que el nombre sslip.io se resuelve.

$ErrorActionPreference = 'Continue'
function Paso($t) { Write-Host ''; Write-Host "== $t" -ForegroundColor Cyan }
function Ok($t) { Write-Host "   [OK] $t" -ForegroundColor Green }
function Aviso($t) { Write-Host "   $t" -ForegroundColor Yellow }
function Falla($t) { Write-Host "   [X] $t" -ForegroundColor Red }

$admin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $admin) { Falla 'Hay que ejecutarlo como administrador (usa habilitar-celular.bat).'; Read-Host 'Enter para salir' | Out-Null; exit 1 }

Write-Host '============================================' -ForegroundColor Cyan
Write-Host '   OpForce - entrada desde el celular' -ForegroundColor Cyan
Write-Host '============================================' -ForegroundColor Cyan

# Red actual
Paso 'Red de este computador'
$cfg = Get-NetIPConfiguration | Where-Object { $_.IPv4DefaultGateway -and $_.NetAdapter.Status -eq 'Up' } | Select-Object -First 1
if (-not $cfg) { Falla 'No hay una red con salida (Wi-Fi o cable).'; Read-Host 'Enter para salir' | Out-Null; exit 1 }
$ip = ($cfg.IPv4Address | Where-Object { $_.IPAddress -notlike '169.254*' } | Select-Object -First 1).IPAddress
$perfil = Get-NetConnectionProfile -InterfaceIndex $cfg.InterfaceIndex
Ok "IP $ip en '$($cfg.InterfaceAlias)', red '$($perfil.Name)' ($($perfil.NetworkCategory))"

# 1. Una sola regla de permiso
Paso 'Regla de firewall OpForce 8443'
$viejas = @(Get-NetFirewallRule -DisplayName 'OpForce 8443', 'Zafora 8443' -ErrorAction SilentlyContinue)  # 'Zafora 8443' = nombre anterior
if ($viejas.Count -gt 0) { $viejas | Remove-NetFirewallRule; Aviso "Quité $($viejas.Count) regla(s) repetida(s)." }
New-NetFirewallRule -DisplayName 'OpForce 8443' -Direction Inbound -Protocol TCP -LocalPort 8443 -Action Allow -Profile Any | Out-Null
Ok 'Una regla: entrada TCP 8443 permitida en todos los perfiles.'

# 2. Bloqueos de Docker Desktop
Paso 'Reglas que bloquean a Docker'
$bloqueos = Get-NetFirewallRule -Direction Inbound -Action Block -Enabled True -ErrorAction SilentlyContinue | Where-Object {
    $r = $_
    $app = ($r | Get-NetFirewallApplicationFilter).Program
    $puerto = ($r | Get-NetFirewallPortFilter).LocalPort
    ($r.DisplayName -match 'docker|vpnkit|wsl') -or ($app -match 'docker|vpnkit|wslrelay') -or ($puerto -contains '8443')
}
if ($bloqueos) {
    foreach ($b in $bloqueos) { Aviso "Desactivo: $($b.DisplayName) [$($b.Profile)]" }
    $bloqueos | Disable-NetFirewallRule
    Ok 'Bloqueos desactivados (no se borraron: se pueden volver a activar en el firewall).'
} else {
    Ok 'No hay reglas que bloqueen a Docker ni al puerto 8443.'
}

# 3. Perfil de la red
Paso 'Perfil de la red'
if ($perfil.NetworkCategory -eq 'Public') {
    Aviso "La red '$($perfil.Name)' está como PÚBLICA. Si es la red de la oficina o de tu casa conviene marcarla como Privada."
    $r = Read-Host "   ¿La marco como Privada? (S/N)"
    if ($r -match '^[sSyY]') {
        Set-NetConnectionProfile -InterfaceIndex $cfg.InterfaceIndex -NetworkCategory Private
        Ok 'Red marcada como Privada.'
    } else { Aviso 'Se deja Pública (la regla igual cubre todos los perfiles).' }
} else { Ok "La red ya es $($perfil.NetworkCategory)." }

# 4. Comprobaciones
Paso 'Comprobaciones'
$nombre = ($ip -replace '\.', '-') + '.sslip.io'
$codigo = & curl.exe -k -s -o NUL -w '%{http_code}' --max-time 15 "https://${ip}:8443/login"
if ($codigo -eq '200') { Ok "OpForce responde por la IP de red (https://${ip}:8443)." }
else { Falla "OpForce no respondió por https://${ip}:8443 (código '$codigo'). Abre «Iniciar OpForce» primero y vuelve a correr esto." }

$dns = Resolve-DnsName $nombre -Type A -ErrorAction SilentlyContinue | Where-Object { $_.IPAddress } | Select-Object -First 1
if ($dns -and $dns.IPAddress -eq $ip) { Ok "El nombre $nombre se resuelve bien en esta red." }
else { Aviso "El router NO resuelve $nombre (bloquea nombres que apuntan a IPs internas). En el celular usa la dirección con la IP." }

Write-Host ''
Write-Host '============================================' -ForegroundColor Green
Write-Host '  En el celular (conectado a la MISMA red Wi-Fi, no datos móviles):' -ForegroundColor Green
Write-Host "    https://${ip}:8443" -ForegroundColor Green
Write-Host "    o https://${nombre}:8443" -ForegroundColor Green
Write-Host "  Red Wi-Fi del computador: $($perfil.Name)" -ForegroundColor Green
Write-Host '  Aviso de certificado: Configuración avanzada > Continuar al sitio.' -ForegroundColor Green
Write-Host '============================================' -ForegroundColor Green
Write-Host '  Si aun así no abre: la red puede ser de invitados o tener «aislamiento de clientes»' -ForegroundColor Yellow
Write-Host '  (los equipos no se ven entre sí). Usa la red principal o activa el punto de acceso' -ForegroundColor Yellow
Write-Host '  del celular y conecta el computador a él.' -ForegroundColor Yellow
Read-Host 'Enter para cerrar' | Out-Null
