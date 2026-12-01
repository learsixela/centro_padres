<#
.SYNOPSIS
    Instala (o actualiza) el Sistema de Cuotas del Centro de Padres en un PC con Windows.

.DESCRIPTION
    Requiere Git y Docker Desktop (en ejecución). Se ejecuta desde la carpeta del proyecto:

        powershell -ExecutionPolicy Bypass -File .\instalar.ps1

    Es idempotente: volver a ejecutarlo después de "git pull" actualiza el sistema
    (dependencias, assets y migraciones) sin borrar datos.

.PARAMETER Modo
    "real"  : uso real, sin datos de prueba; crea el primer administrador.
    "demo"  : datos ficticios de demostración (admin@demo.test / password).
    Si se omite, se pregunta (solo en la primera instalación).

.PARAMETER Puerto
    Puerto local de la aplicación (por defecto 8080).

.PARAMETER Con2FA
    Exige la verificación en dos pasos al personal. Por defecto queda desactivada
    (uso local en un equipo de confianza).

.PARAMETER Proyecto
    Nombre del proyecto de Docker (por defecto "centro_padres"). Usa otro nombre para
    tener una segunda instalación en el mismo PC, p. ej. una de pruebas y otra real.

.PARAMETER PuertoDB
    Puerto local de MySQL (por defecto 33060). Cámbialo en una segunda instalación.

.PARAMETER PuertoCorreo
    Puerto local de Mailpit (por defecto 8025). Cámbialo en una segunda instalación.
#>
[CmdletBinding()]
param(
    [ValidateSet('real', 'demo')]
    [string]$Modo,
    [int]$Puerto = 8080,
    [switch]$Con2FA,
    [ValidatePattern('^[a-z0-9][a-z0-9_-]*$')]
    [string]$Proyecto = 'centro_padres',
    [int]$PuertoDB = 33060,
    [int]$PuertoCorreo = 8025
)

# Los comandos nativos se verifican con $LASTEXITCODE (en Windows PowerShell 5.1,
# "Stop" convierte cualquier salida a stderr de docker en un error).
$ErrorActionPreference = 'Continue'
Set-Location -Path $PSScriptRoot

function Escribir-Paso([string]$texto) { Write-Host "`n==> $texto" -ForegroundColor Cyan }
function Fallar([string]$texto) { Write-Host "ERROR: $texto" -ForegroundColor Red; exit 1 }

# Ejecuta un comando nativo y se detiene si falla.
function Ejecutar {
    $programa = $args[0]
    $resto = @($args | Select-Object -Skip 1)
    & $programa @resto
    if ($LASTEXITCODE -ne 0) { Fallar "falló: $($args -join ' ')" }
}

# --- .env: leer y escribir valores (UTF-8 sin BOM, fin de línea LF) ---
$archivoEnv = Join-Path $PSScriptRoot '.env'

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

function Clave-Aleatoria([int]$largo = 24) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789'.ToCharArray()
    $bytes = New-Object byte[] $largo
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    return -join ($bytes | ForEach-Object { $chars[$_ % $chars.Length] })
}

# --- 1. Requisitos ---
Escribir-Paso 'Verificando requisitos'
if (-not (Get-Command docker -ErrorAction SilentlyContinue)) { Fallar 'no se encontró Docker. Instala Docker Desktop: https://www.docker.com/products/docker-desktop/' }
docker info *> $null
if ($LASTEXITCODE -ne 0) { Fallar 'Docker Desktop no está en ejecución. Ábrelo, espera a que diga "Engine running" y vuelve a ejecutar el script.' }
docker compose version *> $null
if ($LASTEXITCODE -ne 0) { Fallar 'falta "docker compose" (v2). Actualiza Docker Desktop.' }
Write-Host 'Docker OK.'

# --- 2. Configuración (.env) solo en la primera instalación ---
$primeraVez = -not (Test-Path $archivoEnv)

if ($primeraVez) {
    Escribir-Paso 'Creando la configuración (.env)'

    if (-not $Modo) {
        Write-Host '¿Cómo quieres instalar?'
        Write-Host '  1) Uso real   (sin datos de prueba; se crea el primer administrador)'
        Write-Host '  2) Demostración (datos ficticios, usuarios admin@demo.test / password)'
        $Modo = if ((Read-Host 'Elige 1 o 2') -eq '2') { 'demo' } else { 'real' }
    }

    Copy-Item '.env.example' $archivoEnv
    Fijar-Env 'APP_ENV' 'local'                 # "production" fuerza HTTPS; en un PC local se usa http.
    Fijar-Env 'COMPOSE_PROJECT_NAME' $Proyecto  # contenedores y volúmenes propios de esta instalación
    Fijar-Env 'DB_FORWARD_PORT' "$PuertoDB"
    Fijar-Env 'MAILPIT_PORT' "$PuertoCorreo"
    Fijar-Env 'APP_PORT' "$Puerto"
    Fijar-Env 'APP_URL' "http://localhost:$Puerto"
    Fijar-Env 'CPP_EXIGIR_2FA' ($(if ($Con2FA) { 'true' } else { 'false' }))

    if ($Modo -eq 'real') {
        Fijar-Env 'APP_DEBUG' 'false'             # nunca mostrar errores con datos en pantalla
        Fijar-Env 'CPP_DATOS_DEMO' 'false'
        # Contraseñas de base de datos propias de esta instalación (antes de crear el volumen de MySQL).
        Fijar-Env 'DB_PASSWORD' (Clave-Aleatoria)
        Fijar-Env 'DB_ROOT_PASSWORD' (Clave-Aleatoria)

        $nombre = Read-Host 'Nombre del responsable de los datos (Enter = "Centro de Padres y Apoderados")'
        if ($nombre) { Fijar-Env 'CPP_RESPONSABLE_NOMBRE' $nombre }
        $correo = Read-Host 'Correo de contacto del responsable (Enter para completarlo después en .env)'
        if ($correo) { Fijar-Env 'CPP_RESPONSABLE_EMAIL' $correo }
    } else {
        Fijar-Env 'APP_DEBUG' 'true'
        Fijar-Env 'CPP_DATOS_DEMO' 'true'
    }
    Write-Host "Modo: $Modo. Configuración guardada en .env (no se versiona)."
} else {
    Write-Host "`nYa existe .env: se actualiza la instalación sin cambiar la configuración."
    $Modo = if ((Leer-Env 'CPP_DATOS_DEMO') -eq 'false') { 'real' } else { 'demo' }
    $Puerto = [int](Leer-Env 'APP_PORT')
}

# --- 3. Contenedores ---
Escribir-Paso 'Construyendo y levantando los contenedores (la primera vez tarda varios minutos)'
Ejecutar docker compose up -d --build

# --- 4. Dependencias y assets ---
Escribir-Paso 'Instalando dependencias PHP (composer)'
Ejecutar docker compose exec -T app composer install --no-interaction --prefer-dist --optimize-autoloader

Escribir-Paso 'Instalando dependencias y compilando el frontend (npm)'
Ejecutar docker compose exec -T app npm ci --no-audit --no-fund
Ejecutar docker compose exec -T app npm run build

# --- 5. Claves (solo si faltan; NUNCA se regeneran: cifran RUT y teléfonos) ---
if (-not (Leer-Env 'APP_KEY')) {
    Escribir-Paso 'Generando APP_KEY'
    Ejecutar docker compose exec -T app php artisan key:generate --force
}
if (-not (Leer-Env 'APP_HASH_KEY')) {
    Escribir-Paso 'Generando APP_HASH_KEY'
    Ejecutar docker compose exec -T app php artisan cpp:generar-hash-key
}

# --- 6. Base de datos ---
Escribir-Paso 'Migrando la base de datos y cargando los datos base'
Ejecutar docker compose exec -T app php artisan config:clear
Ejecutar docker compose exec -T app php artisan migrate --seed --force
docker compose exec -T app php artisan storage:link *> $null

# --- 7. Clave de respaldos (solo si falta) ---
if (-not (Leer-Env 'BACKUP_AGE_RECIPIENT')) {
    Escribir-Paso 'Generando la clave para cifrar los respaldos'
    $destino = Join-Path ([Environment]::GetFolderPath('MyDocuments')) 'centro-padres-respaldos.key'
    if (Test-Path $destino) { Fallar "ya existe $destino. Muévelo o pon su clave pública en BACKUP_AGE_RECIPIENT y vuelve a ejecutar." }
    $clave = docker compose exec -T app age-keygen 2>$null
    if ($LASTEXITCODE -ne 0 -or -not $clave) { Fallar 'no se pudo generar la clave age.' }
    [System.IO.File]::WriteAllText($destino, (($clave -join "`n") + "`n"), (New-Object System.Text.UTF8Encoding($false)))
    $publica = (($clave | Where-Object { $_ -match '^# public key: ' }) -replace '^# public key: ', '').Trim()
    Fijar-Env 'BACKUP_AGE_RECIPIENT' $publica
    Write-Host "Clave PRIVADA guardada en: $destino" -ForegroundColor Yellow
    Write-Host 'Cópiala a un pendrive o gestor de contraseñas: sin ella no se pueden restaurar los respaldos.' -ForegroundColor Yellow
}

# --- 8. Reiniciar worker y planificador para que tomen código y .env nuevos ---
Escribir-Paso 'Reiniciando la cola de correos, el planificador y el servidor web'
Ejecutar docker compose restart worker scheduler nginx

# --- 9. Primer administrador (uso real, si aún no hay usuarios) ---
if ($Modo -eq 'real') {
    $usuarios = (docker compose exec -T app php artisan tinker '--execute=echo App\Models\User::count();' 2>$null | Select-Object -Last 1)
    if ("$usuarios".Trim() -eq '0') {
        Escribir-Paso 'Creando el primer administrador'
        docker compose exec app php artisan cpp:crear-admin
        if ($LASTEXITCODE -ne 0) { Write-Host 'Puedes crearlo después con: docker compose exec app php artisan cpp:crear-admin' -ForegroundColor Yellow }
    }
}

# --- 10. Esperar a que la aplicación responda ---
# Recién instaladas las dependencias, Docker Desktop en Windows puede tardar unos
# segundos en servir bien los archivos de la carpeta compartida.
Escribir-Paso 'Comprobando que la aplicación responde'
$ok = $false
foreach ($intento in 1..30) {
    try {
        $r = Invoke-WebRequest "http://localhost:$Puerto/" -UseBasicParsing -TimeoutSec 10
        if ($r.StatusCode -eq 200) { $ok = $true; break }
    } catch { }
    Start-Sleep -Seconds 3
}
if (-not $ok) {
    Write-Host "La aplicación aún no responde en http://localhost:$Puerto. Espera un minuto y recarga;" -ForegroundColor Yellow
    Write-Host 'si sigue igual, revisa: docker compose logs app --tail 50' -ForegroundColor Yellow
}

# --- Listo ---
Write-Host "`n============================================================" -ForegroundColor Green
Write-Host " Listo. Abre: http://localhost:$Puerto" -ForegroundColor Green
if ($Modo -eq 'demo') {
    Write-Host ' Usuarios de prueba: admin@demo.test / ejecutivo@demo.test (contraseña: password)'
}
if ((Leer-Env 'MAIL_HOST') -eq 'mailpit') {
    Write-Host ' Correos: aún no salen a internet; se ven en http://localhost:8025 (configura MAIL_* en .env para enviarlos de verdad).'
}
Write-Host ' Para actualizar en el futuro: git pull  y vuelve a ejecutar este script.'
Write-Host "============================================================`n" -ForegroundColor Green
