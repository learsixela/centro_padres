# Sistema de Cuotas — Centro de Padres 2027

Aplicación web para que el Centro de Padres controle la **cuota anual 2027** ($12.000 por grupo familiar) y la **compra de libros escolares**.

- **Stack:** Laravel 12 · PHP 8.3 · MySQL 8.4 · Livewire 3 · Tailwind · Breeze + Fortify (2FA) · maatwebsite/excel · dompdf · Pest · Docker Compose.
- **Documentos:**
  - Especificación (fuente de verdad): `docs/ESPECIFICACION.md`.
  - Decisiones de implementación: `docs/DECISIONES.md`.
  - Checklist de seguridad (§12): `docs/CHECKLIST_SEGURIDAD.md`.
  - Cobertura de tests: `docs/COBERTURA.md`.

## Quién usa qué

| Perfil | Cómo entra | Qué hace |
|---|---|---|
| **Apoderado** | Sin cuenta: formularios públicos | Registrar a su familia, informar transferencias, consultar la cuota, comprar libros, corregir datos y ejercer sus derechos (Mis datos). Los datos le llegan **solo al correo registrado**. |
| **Ejecutivo** | Login (+ 2FA si `CPP_EXIGIR_2FA=true`) | Buscar familias, ficha del grupo, registrar pagos, validar transferencias y apoderados, devoluciones, unir grupos, pedidos de libros, cuadre y reportes. |
| **Administrador** | Login (+ 2FA si `CPP_EXIGIR_2FA=true`) | Todo lo anterior y además: anular pagos, exenciones, importación, solicitudes de corrección y de derechos, parámetros, catálogo de libros, cursos, usuarios, auditoría y papelera. |

## Instalación en otro PC (Windows)

La guía paso a paso desde la clonación está en **`docs/INSTALACION.md`**. Resumen, con Git y Docker Desktop instalados:

```powershell
cd C:\
git clone https://github.com/learsixela/centro_padres.git
cd C:\centro_padres
powershell -ExecutionPolicy Bypass -File .\instalar.ps1
```

El script pregunta si es uso real o demostración y deja todo funcionando en http://localhost:8080. Para actualizar más adelante: `git pull` y volver a ejecutarlo.

## Despliegue en un servidor (VPS Linux, p. ej. Contabo)

Guía completa en **`docs/DESPLIEGUE_VPS.md`**. En un Ubuntu recién creado, como root:

```bash
apt-get update && apt-get install -y git
git clone https://github.com/learsixela/centro_padres.git /opt/centro_padres
cd /opt/centro_padres
bash desplegar-vps.sh --dominio cuotas.tudominio.cl
```

Apoderados por Cloudflare Tunnel, personal por Tailscale, y solo SSH abierto a internet.

## Instalación (desarrollo)

Requisitos: Docker Desktop (o Docker Engine + Compose v2) y `make` (opcional).

```bash
git clone <repositorio> centro_padres && cd centro_padres
bash docker/setup.sh          # o: make setup
```

`setup.sh` hace lo siguiente. Es idempotente:
1. Copia `.env.example` a `.env`.
2. Levanta los contenedores.
3. Ejecuta `composer install` y `npm ci && npm run build`.
4. Genera `APP_KEY` y `APP_HASH_KEY`.
5. Migra y siembra.

| Servicio | URL |
|---|---|
| Aplicación | http://localhost:8080 |
| Mailpit (correos de desarrollo) | http://localhost:8025 |

En `local`, el seeder crea **datos ficticios**:
- **Personal** (contraseña `password`; secreto TOTP para el autenticador: `JBSWY3DPEHPK3PXP`):
  - `admin@demo.test`, con 2FA.
  - `admin2@demo.test`, sin 2FA: al entrar se le exige configurarlo.
  - `ejecutivo@demo.test`, con 2FA.
- **Apoderados** (no tienen cuenta):
  - `apoderado@demo.test`, RUT `30.000.005-3`. Tiene la cuota pagada e hijos en kínder y 3° medio, para probar libros.
  - `pendiente@demo.test`, `madre@demo.test` / `padre@demo.test` (padres separados, para probar la unión de grupos) e `importado1..10@demo.test`.

### Comandos habituales

| Tarea | Comando |
|---|---|
| Levantar / bajar | `docker compose up -d` / `docker compose down` |
| Tests | `make test` (`docker compose exec app ./vendor/bin/pest`) |
| Formato | `make pint` |
| Reconstruir assets | `make build` |
| Base de desarrollo desde cero (borra todo) | `make fresh` |
| Consola | `make shell` |

## Puesta en producción

1. Prepara un servidor con Docker y clona el repositorio.
2. `cp .env.example .env` y completa:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tu-dominio`.
   - `SESSION_SECURE_COOKIE=true`.
   - `CPP_EXIGIR_2FA=true` (verificación en dos pasos obligatoria; solo se apaga para uso local).
   - `COMPOSE_PROFILES=` (vacío, para que no se levante Mailpit).
   - Contraseñas fuertes en `DB_PASSWORD` y `DB_ROOT_PASSWORD`.
   - SMTP real (`MAIL_*`) y remitente.
   - `CPP_RESPONSABLE_NOMBRE` y `CPP_RESPONSABLE_EMAIL`: el responsable del tratamiento.
   - `BACKUP_AGE_RECIPIENT`: ver "Respaldos".
   - `TRUSTED_PROXIES`: ver la sección de publicación.
3. Ejecuta `bash docker/setup.sh`. En producción solo se siembran los datos base: niveles, años, parámetros y catálogo de libros. **Nunca** se crean datos de prueba.
4. **Guarda una copia segura del `.env`.** `APP_KEY` descifra RUT y teléfonos, y `APP_HASH_KEY` permite buscar por RUT. Si se pierden, esos datos no se recuperan. No las rotes sin un plan de migración.

### Primer administrador

```bash
docker compose exec app php artisan cpp:crear-admin
```

Pide nombre, correo y contraseña (mínimo 12 caracteres, de forma oculta). Al entrar al panel se le exige configurar la verificación en dos pasos con una app autenticadora. Desde **Usuarios y roles** crea a los demás ejecutivos y administradores.

### Publicación con HTTPS

La app escucha en el puerto `APP_PORT` (8080) **sin TLS**. Pon delante una de estas dos opciones.

**Opción A — Cloudflare Tunnel** (sin abrir puertos):
1. Ejecuta lo siguiente:
   ```bash
   cloudflared tunnel login
   cloudflared tunnel create centro-padres
   cloudflared tunnel route dns centro-padres cuotas.tu-dominio.cl
   ```
2. Crea `~/.cloudflared/config.yml`:
   ```yaml
   tunnel: centro-padres
   credentials-file: /root/.cloudflared/<id>.json
   ingress:
     - hostname: cuotas.tu-dominio.cl
       service: http://localhost:8080
     - service: http_status:404
   ```
3. Ejecuta `cloudflared service install`.
4. En `.env`, pon `TRUSTED_PROXIES=*` (solo el túnel llega a la app). Para eso, publica 8080 únicamente en `127.0.0.1`: en `docker-compose.yml`, `"127.0.0.1:${APP_PORT:-8080}:80"`.

**Opción B — Reverse proxy con certificado** (Caddy, nginx + Let's Encrypt). Ejemplo con Caddy:
```
cuotas.tu-dominio.cl {
    reverse_proxy 127.0.0.1:8080
}
```
Pon en `TRUSTED_PROXIES` la IP del proxy (`127.0.0.1` si corre en el mismo host).

> `TRUSTED_PROXIES` importa porque los rate limits usan la IP del cliente. Si confías en cualquier origen sin un proxy delante, un atacante puede falsear `X-Forwarded-For`.

## Operación

### Año escolar, cuota y libros
En **Parámetros** el administrador:
- Define el año activo y el monto de la cuota.
- **Abre o cierra la compra de libros**.
- Ajusta la retención (`retencion_anios`), la versión de la política, el plazo de respuesta a derechos y los datos de la cuenta para transferencias.

En **Catálogo de libros** ajusta los precios del año. En **Cursos** crea los cursos (nombres de fantasía) y los asigna en bloque a los alumnos de cada nivel.

### Importación inicial (Excel de matrícula)
1. Copia los `.xlsx` reales a `storage/app/private/import/`. Esa ruta y `*.xlsx` están en `.gitignore`: **nunca se versionan**.
2. Simula primero. El resultado muestra solo totales:
   ```bash
   docker compose exec app php artisan cpp:importar storage/app/private/import/<archivo>.xlsx --dry-run
   ```
3. Si los totales coinciden con lo esperado, ejecuta lo mismo sin `--dry-run`. También se puede hacer desde **Panel → Importar matrícula** (solo administrador), que deja un informe CSV con totales y códigos de grupo.
4. Borra los Excel del servidor al terminar.

Detalles del formato y de las reglas: §9 de la especificación y decisiones 13–41.

### Pagos
- **Efectivo y POS:** los registra el ejecutivo desde la ficha. POS exige el número de voucher.
- **Transferencias:**
  - El apoderado las informa en `/informar-transferencia` (cuota o pedido de libros).
  - El ejecutivo las confirma o rechaza, revisando la cartola, en **Transferencias por validar**.
- **Recibo:** cada pago confirmado envía un recibo PDF interno a los correos del grupo.
- **Cuadre diario:** Panel → Cuadre.
- **Anulaciones** (solo administrador) y **devoluciones:** desde la ficha, siempre con motivo.

### Reportes
Panel → **Reportes**:
- Recaudación por nivel/curso.
- Morosos: ver el listado queda auditado y solo el administrador lo exporta.
- Devoluciones por rango de fechas.

Panel → **Consolidado de libros**: libros por nivel, curso y asignatura, para la editorial. Toda exportación a Excel queda en la auditoría.

### Derechos del titular (Ley 19.628 / 21.719)
1. El apoderado usa `/mis-datos` y recibe un acuse en su correo registrado.
2. Los administradores reciben aviso. El panel muestra las solicitudes pendientes y las **vencidas**.
3. En **Solicitudes de derechos** el administrador responde dentro del plazo (30 días corridos por defecto):
   - **Acceso o portabilidad:** puede adjuntar los datos del titular en JSON.
   - **Rectificación:** se corrige desde la ficha.
   - **Supresión:** puede anonimizar al titular en ese momento. Los montos se conservan.

### Retención
Se programa sola: cada 1 de marzo a las 03:00. Antes conviene revisar qué haría:

```bash
docker compose exec app php artisan cpp:retencion --dry-run   # solo totales, no cambia nada
docker compose exec app php artisan cpp:retencion             # aplicar
```

- **Qué se anonimiza:** grupos sin actividad (pagos, cuotas, pedidos o devoluciones) por más de `retencion_anios` años, 5 por defecto.
- **Cómo:** nombres → "Anonimizado"; correo, teléfono y RUT → vacío.
- **Qué se conserva:** montos, cuotas y pagos, por la contabilidad.
- **Excepción:** un apoderado que sigue en un grupo activo no se anonimiza.

### Respaldos

**Configuración (una vez):**
1. Genera el par de claves **en tu computador**, no en el servidor:
   ```bash
   age-keygen -o centro-padres-respaldos.key
   ```
2. Guarda el archivo `.key` (la clave privada) en un lugar seguro y fuera del servidor, por ejemplo un gestor de contraseñas. Sin él no se pueden leer los respaldos.
3. Copia la línea `# public key: age1...` a `.env`: `BACKUP_AGE_RECIPIENT=age1...`.
4. Reinicia el planificador: `docker compose restart scheduler`.

**Funcionamiento:**
- El contenedor `scheduler` ejecuta `docker/backup.sh` todos los días a las 02:30.
- Hace `mysqldump`, lo comprime con gzip y lo cifra con age. El resultado queda en `storage/backups/cpp-AAAAMMDD-HHMMSS.sql.gz.age`.
- Se borran los respaldos de más de `BACKUP_RETENTION_DAYS` días (30 por defecto).
- Si falta la clave pública, el script **falla en vez de escribir un respaldo sin cifrar**.

Respaldo manual: `docker compose exec app bash docker/backup.sh` (o `make backup`).

**Copia fuera del servidor (recomendado):** sincroniza `storage/backups/` con otro lugar (rclone, rsync, almacenamiento de objetos). Como los archivos van cifrados, el destino no necesita ser de confianza.

**Restaurar:**
```bash
# 1. Copia el respaldo y la clave privada a un lugar accesible desde el contenedor (p. ej. storage/app/private/)
# 2. Restaura sobre la base configurada (¡reemplaza los datos actuales!)
docker compose exec app bash -c 'age -d -i storage/app/private/centro-padres-respaldos.key storage/backups/cpp-AAAAMMDD-HHMMSS.sql.gz.age \
  | gunzip | MYSQL_PWD="$(grep ^DB_PASSWORD= .env | cut -d= -f2-)" mysql -h mysql -u cpp cpp'
# 3. Borra la clave privada del servidor
rm storage/app/private/centro-padres-respaldos.key
```
Para probar un respaldo sin tocar producción, restáuralo en otra base. Por ejemplo, crea `cpp_restaurada` con el usuario root y cambia el último argumento de `mysql`.

### Correos
- **En cola:** los procesa el contenedor `worker`. Si se reinicia el servidor, los contenedores vuelven solos (`restart: unless-stopped`).
- **Revisar un correo fallido:** `docker compose exec app php artisan queue:failed`.
- **Reintentar:** `php artisan queue:retry all`.

### Auditoría y papelera
- **Auditoría** (administrador): quién hizo qué y cuándo, sin datos personales en claro. La tabla es solo de inserción.
- **Papelera:** lista los registros eliminados (soft delete, con motivo) y permite restaurarlos con motivo. La app nunca borra físicamente.

## Desarrollo

- **Reglas no negociables:** `CLAUDE.md` (datos personales, cifrado, montos enteros, soft delete, policies…).
- **Lógica de negocio:** en `app/Services`. Livewire y los controladores solo orquestan.
- **Commits:** en español, convencionales (`feat:`, `fix:`, `test:`…).
- **Antes de un commit:** `make test` y `make pint-test` deben pasar.
- **Datos en seeders y tests:** solo ficticios. El Excel del importador se genera en `tests/Fixtures/MatriculaSintetica.php`.
