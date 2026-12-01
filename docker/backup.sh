#!/usr/bin/env bash
# Respaldo de la base (§12): mysqldump → gzip → cifrado con age (clave
# pública BACKUP_AGE_RECIPIENT). Nunca escribe un respaldo sin cifrar.
# Rotación: borra los respaldos de más de BACKUP_RETENTION_DAYS días.
#
# Uso (dentro del contenedor app, que trae mysqldump y age):
#   docker compose exec app bash docker/backup.sh
# Lo ejecuta todos los días el contenedor `scheduler` (routes/console.php).
#
# Las variables se toman del entorno y, si no están definidas, de .env.
# Restaurar: ver README.md, sección "Respaldos".

set -euo pipefail
umask 077

RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

# Lee VAR desde el entorno o, si no está definida, desde .env.
leer() {
    local nombre="$1" defecto="${2:-}"
    if [ -n "${!nombre+x}" ]; then
        printf '%s' "${!nombre}"
        return
    fi
    local valor=""
    if [ -f "$RAIZ/.env" ]; then
        valor="$(grep -E "^${nombre}=" "$RAIZ/.env" | tail -n 1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//")"
    fi
    printf '%s' "${valor:-$defecto}"
}

DESTINATARIO="$(leer BACKUP_AGE_RECIPIENT)"
DIAS="$(leer BACKUP_RETENTION_DAYS 30)"
DIR="$(leer BACKUP_DIR "$RAIZ/storage/backups")"
DB_HOST="$(leer DB_HOST mysql)"
DB_PORT="$(leer DB_PORT 3306)"
DB_DATABASE="$(leer DB_DATABASE cpp)"
DB_USERNAME="$(leer DB_USERNAME cpp)"
DB_PASSWORD="$(leer DB_PASSWORD)"

if [ -z "$DESTINATARIO" ]; then
    echo "ERROR: falta BACKUP_AGE_RECIPIENT (clave pública age). No se escribe un respaldo sin cifrar." >&2
    exit 1
fi

if ! [[ "$DIAS" =~ ^[0-9]+$ ]] || [ "$DIAS" -lt 1 ]; then
    echo "ERROR: BACKUP_RETENTION_DAYS debe ser un entero positivo." >&2
    exit 1
fi

mkdir -p "$DIR"
ARCHIVO="$DIR/cpp-$(date +%Y%m%d-%H%M%S).sql.gz.age"
PARCIAL="$ARCHIVO.parcial"
trap 'rm -f "$PARCIAL"' EXIT

# La contraseña va por variable de entorno, no en la línea de comandos.
MYSQL_PWD="$DB_PASSWORD" mysqldump \
    --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USERNAME" \
    --single-transaction --quick --routines --triggers --no-tablespaces \
    --default-character-set=utf8mb4 \
    "$DB_DATABASE" \
    | gzip -9 \
    | age --encrypt --recipient "$DESTINATARIO" --output "$PARCIAL"

mv "$PARCIAL" "$ARCHIVO"
echo "Respaldo creado: $(basename "$ARCHIVO") ($(du -h "$ARCHIVO" | cut -f1))"

# Rotación.
find "$DIR" -maxdepth 1 -type f -name 'cpp-*.sql.gz.age' -mtime +"$((DIAS - 1))" -print -delete \
    | sed 's#.*/#Borrado por rotación: #'
