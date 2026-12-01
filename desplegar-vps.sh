#!/usr/bin/env bash
# =====================================================================
#  Despliegue en un servidor Linux (VPS: Contabo, DigitalOcean, etc.)
#  Probado para Ubuntu 22.04 / 24.04 y Debian 12. Ejecutar como root:
#
#    apt-get update && apt-get install -y git
#    git clone https://github.com/learsixela/centro_padres.git /opt/centro_padres
#    cd /opt/centro_padres
#    bash desplegar-vps.sh --dominio cuotas.tudominio.cl
#
#  Resultado:
#    - Apoderados: https://<dominio>  (Cloudflare Tunnel; solo formularios)
#    - Personal:   https://<servidor>.<red>.ts.net  (Tailscale; login y panel)
#    - El servidor no abre ningún puerto web a internet: solo SSH.
#
#  Es idempotente: para ACTUALIZAR, en la misma carpeta:
#    git pull && bash desplegar-vps.sh
#
#  Opciones:
#    --dominio X      dominio público de los apoderados (Cloudflare Tunnel).
#                     Sin él, el sistema queda solo en Tailscale.
#    --puerto N       puerto interno (solo 127.0.0.1) de la app. Por defecto 8080.
#    --sin-2fa        no exigir verificación en dos pasos al personal.
#    --sin-tailscale  no instalar ni configurar Tailscale.
#    --sin-sistema    no tocar el sistema operativo (paquetes, firewall, swap).
#  El token del túnel se pide oculto, o se pasa en la variable CLOUDFLARE_TUNNEL_TOKEN.
# =====================================================================
set -euo pipefail

RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$RAIZ"

DOMINIO=""
PUERTO=8080
CON_2FA=true
CON_TAILSCALE=true
CON_SISTEMA=true

while [ $# -gt 0 ]; do
    case "$1" in
        --dominio) DOMINIO="${2:-}"; shift 2 ;;
        --puerto) PUERTO="${2:-}"; shift 2 ;;
        --sin-2fa) CON_2FA=false; shift ;;
        --sin-tailscale) CON_TAILSCALE=false; shift ;;
        --sin-sistema) CON_SISTEMA=false; shift ;;
        -h|--help) sed -n '2,30p' "$0"; exit 0 ;;
        *) echo "Opción desconocida: $1 (usa --help)"; exit 1 ;;
    esac
done

paso() { printf '\n\033[36m==> %s\033[0m\n' "$1"; }
aviso() { printf '\033[33m%s\033[0m\n' "$1"; }
fallar() { printf '\033[31mERROR: %s\033[0m\n' "$1"; exit 1; }

[ "$(id -u)" -eq 0 ] || fallar "ejecuta el script como root (o con sudo)."
[ -z "$DOMINIO" ] || [[ "$DOMINIO" =~ ^[a-z0-9.-]+\.[a-z]{2,}$ ]] || fallar "dominio no válido: $DOMINIO"
[[ "$PUERTO" =~ ^[0-9]+$ ]] || fallar "puerto no válido: $PUERTO"

# --- .env: leer y escribir valores sin interpretar caracteres especiales ---
leer_env() {
    [ -f .env ] || return 0
    grep -E "^$1=" .env | tail -n 1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//" || true
}

fijar_env() {
    local clave="$1" valor="$2"
    if [[ "$valor" == *"'"* ]]; then fallar "el valor de $clave no puede contener comillas simples."; fi
    # Comillas simples: literales para Laravel y para docker compose (sin expandir $).
    if [[ "$valor" =~ [[:space:]\#\"\$\\] ]]; then valor="'$valor'"; fi
    CLAVE="$clave" LINEA="$clave=$valor" awk '
        BEGIN { c = ENVIRON["CLAVE"] "="; l = ENVIRON["LINEA"]; hecho = 0 }
        index($0, c) == 1 { print l; hecho = 1; next }
        { print }
        END { if (!hecho) print l }
    ' .env > .env.nuevo
    cat .env.nuevo > .env   # conserva dueño y permisos de .env
    rm -f .env.nuevo
}

clave_aleatoria() { head -c 48 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | cut -c1-32; }

dc() { docker compose "$@"; }

# --- 1. Sistema operativo ---
if $CON_SISTEMA; then
    command -v apt-get >/dev/null || fallar "este script usa apt (Ubuntu/Debian). Usa --sin-sistema si ya preparaste el servidor."

    paso "Actualizando el sistema e instalando utilidades"
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -y
    apt-get upgrade -y
    apt-get install -y ca-certificates curl git ufw unattended-upgrades
    # Parches de seguridad automáticos.
    dpkg-reconfigure -f noninteractive unattended-upgrades || true

    # Memoria de intercambio: compilar el frontend con poca RAM puede fallar.
    if [ "$(swapon --show --noheadings | wc -l)" -eq 0 ] && [ "$(awk '/MemTotal/ {print $2}' /proc/meminfo)" -lt 4000000 ]; then
        paso "Creando 2 GB de memoria de intercambio (swap)"
        fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
        grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
    fi

    if ! command -v docker >/dev/null || ! docker compose version >/dev/null 2>&1; then
        paso "Instalando Docker (script oficial de get.docker.com)"
        curl -fsSL https://get.docker.com | sh
    fi
    systemctl enable --now docker

    # Firewall: solo SSH desde internet. Los puertos de Docker quedan en 127.0.0.1
    # (Docker se salta ufw con los puertos publicados en 0.0.0.0, por eso APP_BIND).
    paso "Configurando el firewall (solo SSH abierto)"
    ufw default deny incoming
    ufw default allow outgoing
    ufw allow OpenSSH
    ufw allow in on tailscale0
    ufw --force enable
fi

command -v docker >/dev/null || fallar "no se encontró Docker."
docker compose version >/dev/null 2>&1 || fallar "falta 'docker compose' (v2)."

# git (como root) sobre una carpeta de www-data.
git config --global --add safe.directory "$RAIZ" 2>/dev/null || true

# --- 2. Tailscale ---
NOMBRE_TS=""
if $CON_TAILSCALE; then
    if ! command -v tailscale >/dev/null; then
        paso "Instalando Tailscale (script oficial de tailscale.com)"
        curl -fsSL https://tailscale.com/install.sh | sh
    fi
    if ! tailscale status >/dev/null 2>&1; then
        paso "Conectando el servidor a tu red Tailscale"
        aviso "Abre en tu navegador el enlace que aparece abajo e inicia sesión con tu cuenta de Tailscale."
        tailscale up
    fi
    NOMBRE_TS="$(tailscale status --json | grep -m1 -o '"DNSName": *"[^"]*"' | sed -e 's/.*"\([^"]*\)"$/\1/' -e 's/\.$//')"
    [ -n "$NOMBRE_TS" ] || fallar "no se pudo leer el nombre del servidor en Tailscale."
    echo "Nombre en Tailscale: $NOMBRE_TS"
fi

# --- 3. Configuración (.env) solo en la primera instalación ---
if [ ! -f .env ]; then
    paso "Creando la configuración (.env)"
    cp .env.example .env
    chmod 600 .env

    fijar_env COMPOSE_FILE "docker-compose.yml:docker-compose.vps.yml"
    fijar_env APP_ENV production          # HTTPS en enlaces, cookies seguras, sin detalles de errores
    fijar_env APP_DEBUG false
    fijar_env CPP_DATOS_DEMO false
    fijar_env CPP_EXIGIR_2FA "$CON_2FA"
    fijar_env APP_PORT "$PUERTO"
    fijar_env APP_BIND 127.0.0.1          # nada se publica en la IP del servidor
    fijar_env SESSION_SECURE_COOKIE true
    # cloudflared y Tailscale Serve llegan a nginx desde la red de Docker.
    fijar_env TRUSTED_PROXIES 172.16.0.0/12
    fijar_env DB_PASSWORD "$(clave_aleatoria)"
    fijar_env DB_ROOT_PASSWORD "$(clave_aleatoria)"

    if [ -n "$DOMINIO" ]; then
        fijar_env APP_URL "https://$DOMINIO"
    elif [ -n "$NOMBRE_TS" ]; then
        fijar_env APP_URL "https://$NOMBRE_TS"
    else
        fijar_env APP_URL "http://localhost:$PUERTO"
    fi

    read -r -p 'Nombre del responsable de los datos (Enter = "Centro de Padres y Apoderados"): ' nombre || true
    [ -z "${nombre:-}" ] || fijar_env CPP_RESPONSABLE_NOMBRE "$nombre"
    read -r -p 'Correo de contacto del responsable (Enter para completarlo después en .env): ' correo || true
    [ -z "${correo:-}" ] || fijar_env CPP_RESPONSABLE_EMAIL "$correo"

    echo
    echo "Correo de salida (SMTP), p. ej. Brevo: smtp-relay.brevo.com, puerto 587."
    read -r -p 'Servidor SMTP (Enter para configurarlo después; mientras, los correos quedan en Mailpit): ' smtp_host || true
    if [ -n "${smtp_host:-}" ]; then
        read -r -p 'Puerto SMTP [587]: ' smtp_puerto || true
        read -r -p 'Usuario SMTP: ' smtp_usuario || true
        read -r -s -p 'Contraseña SMTP (no se mostrará): ' smtp_clave || true; echo
        read -r -p 'Remitente (correo verificado en tu proveedor): ' smtp_remitente || true
        fijar_env MAIL_HOST "$smtp_host"
        fijar_env MAIL_PORT "${smtp_puerto:-587}"
        fijar_env MAIL_USERNAME "$smtp_usuario"
        fijar_env MAIL_PASSWORD "$smtp_clave"
        [ -z "${smtp_remitente:-}" ] || fijar_env MAIL_FROM_ADDRESS "$smtp_remitente"
        fijar_env COMPOSE_PROFILES ""
    else
        fijar_env COMPOSE_PROFILES dev     # Mailpit, para que la cola de correos no falle
    fi
    echo "Configuración guardada en $RAIZ/.env (no se versiona)."
else
    echo
    echo "Ya existe .env: se actualiza la instalación sin cambiar la configuración."
    [ -n "$(leer_env COMPOSE_FILE)" ] || fijar_env COMPOSE_FILE "docker-compose.yml:docker-compose.vps.yml"
    PUERTO="$(leer_env APP_PORT)"; PUERTO="${PUERTO:-8080}"
fi

# --- 4. Cloudflare Tunnel (si hay dominio) ---
if [ -n "$DOMINIO" ]; then
    TOKEN="${CLOUDFLARE_TUNNEL_TOKEN:-$(leer_env CLOUDFLARE_TUNNEL_TOKEN)}"
    if [ -z "$TOKEN" ]; then
        read -r -s -p 'Pega el token del túnel de Cloudflare (no se mostrará): ' TOKEN; echo
    fi
    TOKEN="$(printf '%s' "$TOKEN" | tr -d '[:space:]')"
    [[ "$TOKEN" =~ ^[A-Za-z0-9+/=_-]{40,}$ ]] || fallar 'el token no parece válido (es un texto largo que empieza con "eyJ").'
    fijar_env CLOUDFLARE_TUNNEL_TOKEN "$TOKEN"
    fijar_env APP_URL "https://$DOMINIO"
    perfiles="$(leer_env COMPOSE_PROFILES)"
    [[ ",$perfiles," == *",tunel,"* ]] || fijar_env COMPOSE_PROFILES "${perfiles:+$perfiles,}tunel"
    unset TOKEN
fi

# --- 5. Permisos: todo corre como www-data (docker-compose.vps.yml) ---
chown -R 33:33 "$RAIZ"
chmod 600 .env

# --- 6. Contenedores, dependencias y assets ---
paso "Construyendo y levantando los contenedores (la primera vez tarda varios minutos)"
dc up -d --build --remove-orphans

paso "Instalando dependencias PHP (composer)"
dc exec -T app composer install --no-interaction --prefer-dist --optimize-autoloader

paso "Compilando el frontend (npm)"
dc exec -T app npm ci --no-audit --no-fund
dc exec -T app npm run build

# --- 7. Claves (solo si faltan; NUNCA se regeneran: cifran RUT y teléfonos) ---
if [ -z "$(leer_env APP_KEY)" ]; then
    paso "Generando APP_KEY"
    dc exec -T app php artisan key:generate --force
fi
if [ -z "$(leer_env APP_HASH_KEY)" ]; then
    paso "Generando APP_HASH_KEY"
    dc exec -T app php artisan cpp:generar-hash-key
fi

# --- 8. Base de datos ---
paso "Migrando la base de datos y cargando los datos base"
dc exec -T app php artisan config:clear
dc exec -T app php artisan migrate --seed --force
dc exec -T app php artisan storage:link >/dev/null 2>&1 || true

# --- 9. Clave de respaldos (solo si falta) ---
if [ -z "$(leer_env BACKUP_AGE_RECIPIENT)" ]; then
    paso "Generando la clave para cifrar los respaldos"
    destino=/root/centro-padres-respaldos.key
    [ ! -e "$destino" ] || fallar "ya existe $destino. Muévelo o pon su clave pública en BACKUP_AGE_RECIPIENT y vuelve a ejecutar."
    ( umask 077; dc exec -T app age-keygen 2>/dev/null > "$destino" )
    publica="$(grep -m1 '^# public key: ' "$destino" | sed 's/^# public key: //')"
    [ -n "$publica" ] || fallar "no se pudo generar la clave age."
    fijar_env BACKUP_AGE_RECIPIENT "$publica"
    aviso "Clave PRIVADA de los respaldos guardada en: $destino"
    aviso "Cópiala FUERA del servidor (gestor de contraseñas) y luego bórrala de aquí:"
    aviso "  sin ella no se pueden restaurar, y si queda en el servidor, quien lo robe puede descifrarlos."
fi

# --- 10. Reiniciar para tomar código y .env nuevos ---
paso "Reiniciando la cola de correos, el planificador y el servidor web"
dc up -d --remove-orphans
dc restart app worker scheduler nginx

# --- 11. Primer administrador (si aún no hay usuarios) ---
usuarios="$(dc exec -T app php artisan tinker --execute='echo App\Models\User::count();' 2>/dev/null | tail -n 1 | tr -d '[:space:]' || true)"
if [ "$usuarios" = "0" ]; then
    paso "Creando el primer administrador"
    if [ -t 0 ]; then
        dc exec app php artisan cpp:crear-admin || aviso "Puedes crearlo después con: docker compose exec app php artisan cpp:crear-admin"
    else
        aviso "Créalo con: cd $RAIZ && docker compose exec app php artisan cpp:crear-admin"
    fi
fi

# --- 12. Tailscale Serve: el panel con HTTPS dentro de la red privada ---
if $CON_TAILSCALE; then
    paso "Publicando la entrada interna (login y panel) en Tailscale"
    if ! tailscale serve --bg "http://127.0.0.1:$PUERTO"; then
        aviso "Si Tailscale pidió habilitar HTTPS/Serve en tu red, apruébalo en el enlace que mostró y vuelve a ejecutar el script."
    fi
fi

# --- 13. Comprobación ---
paso "Comprobando que la aplicación responde"
codigo() { curl -s -o /dev/null -w '%{http_code}' --max-time 15 "$1" || true; }
ok=false
for _ in $(seq 1 30); do
    if [ "$(codigo "http://127.0.0.1:$PUERTO/up")" = "200" ]; then ok=true; break; fi
    sleep 3
done
$ok && echo "Aplicación: OK" || aviso "La aplicación aún no responde. Revisa: docker compose logs app --tail 50"

if [ -n "$DOMINIO" ]; then
    publica_ok="no responde aún (revisa la ruta del túnel en Cloudflare)"
    for _ in $(seq 1 20); do
        if [ "$(codigo "https://$DOMINIO/")" = "200" ]; then publica_ok="OK"; break; fi
        sleep 3
    done
    login_publico="$(codigo "https://$DOMINIO/login")"
    echo "Pública  https://$DOMINIO/       -> $publica_ok"
    if [ "$login_publico" = "404" ]; then
        echo "Pública  https://$DOMINIO/login  -> bloqueado (correcto)"
    else
        aviso "Pública  https://$DOMINIO/login  -> código $login_publico (REVISAR: debe ser 404)"
    fi
fi
if [ -n "$NOMBRE_TS" ]; then
    echo "Interna  https://$NOMBRE_TS/login -> código $(codigo "https://$NOMBRE_TS/login")"
fi

printf '\n\033[32m============================================================\033[0m\n'
[ -z "$DOMINIO" ] || echo " Apoderados (internet):  https://$DOMINIO"
[ -z "$NOMBRE_TS" ] || echo " Personal (Tailscale):   https://$NOMBRE_TS"
[ "$(leer_env MAIL_HOST)" != "mailpit" ] || aviso " Correos: aún no salen a internet (configura MAIL_* en .env)."
echo " Actualizar:  cd $RAIZ && git pull && bash desplegar-vps.sh"
printf '\033[32m============================================================\033[0m\n\n'
