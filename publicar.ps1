<#
.SYNOPSIS
    Publica una instalación ya hecha con instalar.ps1:
      - Entrada PÚBLICA por Cloudflare Tunnel (https://<Dominio>): solo formularios de apoderados.
      - Entrada INTERNA por Tailscale Serve (https://<equipo>.<red>.ts.net): login y panel.

.DESCRIPTION
    Requisitos:
      1. Haber ejecutado instalar.ps1 en esta carpeta.
      2. Un túnel creado en Cloudflare (Zero Trust > Networks > Tunnels) con el "Public hostname"
         <Dominio> apuntando a  http://nginx:8081  y su token a mano.
      3. Tailscale instalado y con sesión iniciada en este equipo.

        powershell -ExecutionPolicy Bypass -File .\publicar.ps1 -Dominio cuotas.ejemplo.cl

    El token se pide de forma oculta (o se pasa con -Token). Se puede volver a ejecutar sin problemas.
#>
[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [ValidatePattern('^[a-z0-9.-]+\.[a-z]{2,}$')]
    [string]$Dominio,
    [string]$Token
)

$ErrorActionPreference = 'Continue'
Set-Location -Path $PSScriptRoot

function Escribir-Paso([string]$texto) { Write-Host "`n==> $texto" -ForegroundColor Cyan }
function Fallar([string]$texto) { Write-Host "ERROR: $texto" -ForegroundColor Red; exit 1 }
function Ejecutar {
    $programa = $args[0]
    $resto = @($args | Select-Object -Skip 1)
    & $programa @resto
    if ($LASTEXITCODE -ne 0) { Fallar "falló: $($args -join ' ')" }
}

$archivoEnv = Join-Path $PSScriptRoot '.env'
if (-not (Test-Path $archivoEnv)) { Fallar 'no existe .env: ejecuta primero instalar.ps1.' }

function Leer-Env([string]$clave) {
    $linea = (Get-Content $archivoEnv -Encoding UTF8) | Where-Object { $_ -match "^$clave=" } | Select-Object -Last 1
    if (-not $linea) { return '' }
    return ($linea -replace "^$clave=", '').Trim('"')
}
function Fijar-Env([string]$clave, [string]$valor) {
    $texto = [System.IO.File]::ReadAllText($archivoEnv) -replace "`r`n", "`n"
    if ($valor -match '[\s#"$]') { $valor = '"' + ($valor -replace '"', '') + '"' }
    $linea = "$clave=$valor"
    if ($texto -match "(?m)^$clave=.*$") {
        $texto = [regex]::Replace($texto, "(?m)^$clave=.*$", [System.Text.RegularExpressions.MatchEvaluator] { param($m) $linea })
    } else {
        $texto = $texto.TrimEnd("`n") + "`n$linea`n"
    }
    [System.IO.File]::WriteAllText($archivoEnv, $texto, (New-Object System.Text.UTF8Encoding($false)))
}

# --- 1. Token del túnel (nunca se muestra) ---
if (-not $Token) { $Token = Leer-Env 'CLOUDFLARE_TUNNEL_TOKEN' }
if (-not $Token) {
    $seguro = Read-Host 'Pega el token del túnel de Cloudflare (no se mostrará)' -AsSecureString
    $Token = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($seguro))
}
$Token = $Token.Trim()
if ($Token -notmatch '^[A-Za-z0-9+/=_-]{40,}$') { Fallar 'el token no parece válido (es un texto largo que empieza con "eyJ").' }

# --- 2. Configuración de producción ---
Escribir-Paso 'Configurando modo producción'
$puerto = Leer-Env 'APP_PORT'
Fijar-Env 'APP_ENV' 'production'            # HTTPS en enlaces, cookies seguras, sin detalles de errores
Fijar-Env 'APP_DEBUG' 'false'
Fijar-Env 'APP_URL' "https://$Dominio"     # enlaces de los correos (apuntan a la entrada pública)
Fijar-Env 'SESSION_SECURE_COOKIE' 'true'
Fijar-Env 'APP_BIND' '127.0.0.1'            # la entrada interna solo en este equipo (Tailscale la publica)
# cloudflared y Tailscale llegan a nginx desde la red de Docker: se confía en ella para leer la IP real.
Fijar-Env 'TRUSTED_PROXIES' '172.16.0.0/12'
Fijar-Env 'CLOUDFLARE_TUNNEL_TOKEN' $Token
$perfiles = @((Leer-Env 'COMPOSE_PROFILES') -split ',' | Where-Object { $_ }) + 'tunel' | Select-Object -Unique
Fijar-Env 'COMPOSE_PROFILES' ($perfiles -join ',')
Write-Host "Dominio público: https://$Dominio"

# --- 3. Levantar con el túnel ---
Escribir-Paso 'Levantando los contenedores con Cloudflare Tunnel'
Ejecutar docker compose up -d
Ejecutar docker compose exec -T app php artisan config:clear
Ejecutar docker compose restart worker scheduler

# --- 4. Tailscale Serve (entrada interna con HTTPS en la red privada) ---
Escribir-Paso 'Publicando la entrada interna en Tailscale'
$tailscale = (Get-Command tailscale -ErrorAction SilentlyContinue).Source
if (-not $tailscale) { $tailscale = 'C:\Program Files\Tailscale\tailscale.exe' }
if (-not (Test-Path $tailscale)) { Fallar 'no se encontró Tailscale. Instálalo e inicia sesión: https://tailscale.com/download' }
& $tailscale serve --bg "http://127.0.0.1:$puerto"
if ($LASTEXITCODE -ne 0) {
    Write-Host 'Si Tailscale pidió habilitar HTTPS o Serve en la red, apruébalo en el enlace que mostró y vuelve a ejecutar este script.' -ForegroundColor Yellow
}
$nombreTs = ((& $tailscale status --json | ConvertFrom-Json).Self.DNSName).TrimEnd('.')

# --- 5. Comprobación ---
Escribir-Paso 'Comprobando las dos entradas'
function Codigo([string]$url) {
    try { return (Invoke-WebRequest $url -UseBasicParsing -TimeoutSec 15 -MaximumRedirection 0).StatusCode }
    catch { if ($_.Exception.Response) { return [int]$_.Exception.Response.StatusCode } return 0 }
}
$publicaOk = $false
foreach ($i in 1..20) {
    if ((Codigo "https://$Dominio/") -eq 200) { $publicaOk = $true; break }
    Start-Sleep -Seconds 3
}
$loginPublico = Codigo "https://$Dominio/login"
$loginInterno = Codigo "https://$nombreTs/login"

Write-Host ("Pública  https://$Dominio/        -> " + $(if ($publicaOk) { 'OK' } else { 'no responde aún' }))
Write-Host ("Pública  https://$Dominio/login   -> " + $(if ($loginPublico -eq 404) { 'bloqueado (correcto)' } else { "código $loginPublico (REVISAR)" }))
Write-Host ("Interna  https://$nombreTs/login -> " + $(if ($loginInterno -eq 200) { 'OK' } else { "código $loginInterno" }))

Write-Host "`n============================================================" -ForegroundColor Green
Write-Host " Apoderados (internet):  https://$Dominio" -ForegroundColor Green
Write-Host " Personal (Tailscale):   https://$nombreTs" -ForegroundColor Green
Write-Host ' El personal debe tener Tailscale instalado y estar invitado a tu red.'
Write-Host "============================================================`n" -ForegroundColor Green
