# Instalación en otro PC (paso a paso)

Esta guía instala el sistema en un PC con **Windows 10/11** desde cero, partiendo de la clonación del repositorio. Hay dos caminos:
- **Recomendado:** el script `instalar.ps1`, que hace todo.
- **Manual:** los pasos uno por uno (sección 8). Sirve también para Linux/Mac.

## 1. Requisitos del PC

- Windows 10/11 de 64 bits, **8 GB de RAM** o más y unos **10 GB libres** en disco.
- Virtualización activada en la BIOS. Casi siempre ya viene activada: lo verás en el Administrador de tareas → Rendimiento → CPU → "Virtualización: Habilitado".
- Conexión a internet durante la instalación, porque se descargan las imágenes y dependencias.

## 2. Instalar los programas

1. **Git para Windows:** https://git-scm.com/download/win. Instala con las opciones por defecto.
2. **Docker Desktop:** https://www.docker.com/products/docker-desktop/
   - En la instalación deja marcada la opción **"Use WSL 2"**.
   - Reinicia el PC si lo pide.
   - Ábrelo y espera a que abajo a la izquierda diga **"Engine running"**.
   - En *Settings → General*, activa **"Start Docker Desktop when you sign in"** para que el sistema esté disponible al prender el PC.

## 3. Clonar el proyecto

Abre **PowerShell**: menú Inicio → escribe "PowerShell".

```powershell
cd C:\
git clone https://github.com/learsixela/centro_padres.git
cd C:\centro_padres
```

- Si el repositorio es privado, Git abrirá una ventana para iniciar sesión en GitHub.
- Usa una carpeta **fuera de OneDrive**, como `C:\centro_padres`. Las carpetas sincronizadas causan errores con Docker.

## 4. Ejecutar el instalador

En la misma ventana de PowerShell, dentro de `C:\centro_padres`:

```powershell
powershell -ExecutionPolicy Bypass -File .\instalar.ps1
```

El script pregunta:

1. **Cómo instalar:**
   - `1) Uso real`: sin datos de prueba. Es la opción para trabajar con datos reales.
   - `2) Demostración`: carga familias y usuarios ficticios (`admin@demo.test` / `password`).
2. **Responsable de los datos:** nombre y correo de contacto del Centro de Padres. Aparecen en la política de privacidad y en los correos. Puedes dejarlo vacío y completarlo después en `.env`.
3. **Primer administrador** (solo en uso real): nombre, correo y contraseña de **mínimo 12 caracteres**. La contraseña no se ve mientras la escribes.

La primera vez tarda **10 a 20 minutos**. Al final muestra `Listo. Abre: http://localhost:8080`.

Opciones del script:

| Opción | Para qué |
|---|---|
| `-Modo real` o `-Modo demo` | No preguntar el modo |
| `-Puerto 8090` | Usar otro puerto si el 8080 está ocupado |
| `-Con2FA` | Exigir la verificación en dos pasos al personal (por defecto queda desactivada) |

### Qué hace el script
1. Revisa que Docker esté funcionando.
2. Crea `.env`: modo local, sin errores en pantalla en uso real, contraseñas de base de datos aleatorias y la verificación en dos pasos desactivada.
3. Construye y levanta los contenedores: aplicación, base de datos, servidor web, cola de correos y planificador.
4. Instala las dependencias y compila la interfaz.
5. Genera las claves `APP_KEY` y `APP_HASH_KEY`. Estas cifran los RUT y teléfonos, y **nunca se regeneran**.
6. Crea las tablas y carga los datos base: niveles, año 2027, parámetros y catálogo de libros.
7. Genera la clave de **respaldos** y guarda la clave privada en `Documentos\centro-padres-respaldos.key`.
8. Crea el primer administrador y comprueba que la aplicación responda.

## 5. Después de instalar (importante)

1. **Guarda dos archivos en un pendrive o gestor de contraseñas, fuera del PC:**
   - `C:\centro_padres\.env`: tiene las claves que descifran RUT y teléfonos. Si se pierde, esos datos no se recuperan.
   - `Documentos\centro-padres-respaldos.key`: sin él no se pueden restaurar los respaldos. Después de copiarlo puedes borrarlo del PC.
2. Entra a http://localhost:8080/login con el administrador que creaste.
3. En **Panel → Parámetros** revisa:
   - El año activo y el monto de la cuota.
   - Los **datos de la cuenta para transferencias**.
   - La apertura de la compra de libros, cuando corresponda.
4. En **Usuarios y roles** crea a los ejecutivos.
5. Importa la matrícula (README, "Importación inicial"): copia los Excel a `C:\centro_padres\storage\app\private\import\` y usa **Panel → Importar matrícula**. Primero simula y después importa.

Si el administrador no se creó durante la instalación:
```powershell
cd C:\centro_padres
docker compose exec app php artisan cpp:crear-admin
```

## 6. Configuraciones opcionales

### Enviar los correos de verdad
Mientras no se configure un servidor de correo, los correos (recibos, avisos) **no salen**: se ven en http://localhost:8025.

Para enviarlos, edita `C:\centro_padres\.env` con el Bloc de notas. Ejemplo con una cuenta de Gmail, que necesita una "contraseña de aplicación" (Cuenta de Google → Seguridad → Verificación en 2 pasos → Contraseñas de aplicaciones):

```
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=null
MAIL_USERNAME=centrodepadres@gmail.com
MAIL_PASSWORD="la contraseña de aplicación de 16 letras"
MAIL_FROM_ADDRESS=centrodepadres@gmail.com
COMPOSE_PROFILES=
```

Luego, en PowerShell:
```powershell
cd C:\centro_padres
docker compose up -d --remove-orphans
docker compose exec app php artisan config:clear
docker compose restart worker
```

### Usarlo desde otros equipos de la misma red
1. Averigua la IP del PC con `ipconfig`. Busca "Dirección IPv4", por ejemplo `192.168.1.50`.
2. En `.env`, cambia `APP_URL=http://192.168.1.50:8080`.
3. Ejecuta `docker compose exec app php artisan config:clear`.
4. Permite el puerto en el firewall de Windows. En PowerShell **como administrador**:
   ```powershell
   New-NetFirewallRule -DisplayName "Centro de Padres" -Direction Inbound -Protocol TCP -LocalPort 8080 -Action Allow -Profile Private
   ```
5. Desde los otros equipos, abre `http://192.168.1.50:8080`.

> La conexión dentro de la red es sin cifrar (http). Úsalo solo en una red de confianza. Para publicarlo en internet, sigue "Puesta en producción" en el README: HTTPS, `APP_ENV=production` y `CPP_EXIGIR_2FA=true`.

### Activar la verificación en dos pasos
En `.env`, pon `CPP_EXIGIR_2FA=true` y ejecuta `docker compose exec app php artisan config:clear`. Al entrar al panel, cada persona deberá configurarla con una app autenticadora.

## 7. Uso diario y mantenimiento

| Tarea | Cómo |
|---|---|
| Encender | Prende el PC y abre Docker Desktop (si quedó con inicio automático, no hay que hacer nada). Los contenedores se levantan solos. |
| Apagar | Basta con apagar el PC. Los datos quedan guardados. |
| **Actualizar** a una versión nueva | `cd C:\centro_padres`, luego `git pull`, luego `powershell -ExecutionPolicy Bypass -File .\instalar.ps1`. No borra datos. |
| Respaldo manual | `docker compose exec app bash docker/backup.sh` (también se hace solo todos los días a las 02:30, si el PC está prendido) |
| Dónde quedan los respaldos | `C:\centro_padres\storage\backups\`. Cópialos periódicamente a un pendrive o a la nube: van cifrados. |
| Restaurar un respaldo | README, sección "Respaldos" |
| Ver errores | `docker compose logs app --tail 50` |

## 8. Instalación manual (sin el script, o en Linux/Mac)

```bash
git clone https://github.com/learsixela/centro_padres.git
cd centro_padres
cp .env.example .env            # en Windows: copy .env.example .env
```

Edita `.env`:

| Variable | Uso real | Demostración |
|---|---|---|
| `APP_ENV` | `local` | `local` |
| `APP_DEBUG` | `false` | `true` |
| `CPP_DATOS_DEMO` | `false` | `true` |
| `CPP_EXIGIR_2FA` | `false` (o `true`) | `false` |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | contraseñas largas (antes del primer `up`) | se pueden dejar |
| `CPP_RESPONSABLE_NOMBRE`, `CPP_RESPONSABLE_EMAIL` | datos reales | se pueden dejar |

Luego:

```bash
docker compose up -d --build
docker compose exec -T app composer install --no-interaction --optimize-autoloader
docker compose exec -T app npm ci
docker compose exec -T app npm run build
docker compose exec -T app php artisan key:generate
docker compose exec -T app php artisan cpp:generar-hash-key
docker compose exec -T app php artisan migrate --seed --force
docker compose exec -T app php artisan storage:link
docker compose exec -T app age-keygen          # copia la línea "# public key: age1..." a BACKUP_AGE_RECIPIENT en .env
                                                # y guarda TODO lo que imprimió en un archivo seguro, fuera del PC
docker compose restart worker scheduler nginx
docker compose exec app php artisan cpp:crear-admin   # solo en uso real
```

En Linux/Mac también sirve `bash docker/setup.sh`. Hace lo mismo, salvo los valores de `.env` y la clave de respaldos.

## 9. Problemas comunes

| Síntoma | Solución |
|---|---|
| "Docker Desktop no está en ejecución" | Abre Docker Desktop y espera a "Engine running". |
| `No se puede cargar el archivo instalar.ps1 porque la ejecución de scripts está deshabilitada` | Ejecútalo como se indica: `powershell -ExecutionPolicy Bypass -File .\instalar.ps1` |
| El puerto 8080 está ocupado | `.\instalar.ps1 -Puerto 8090` en la primera instalación, o cambia `APP_PORT` y `APP_URL` en `.env` y ejecuta `docker compose up -d` |
| La página muestra "Error del servidor" o "502" justo después de instalar | Espera un minuto y recarga. Si persiste: `docker compose restart app nginx`. |
| Error al clonar dentro de OneDrive o carpetas lentas | Clona en `C:\centro_padres`. |
| Olvidé la contraseña del administrador | Crea otro con `docker compose exec app php artisan cpp:crear-admin` y, desde él, desactiva o reemplaza el anterior en **Usuarios y roles**. |

## 10. Publicar: apoderados por internet y personal por Tailscale

Esquema:
- **Apoderados:** `https://cuotas.<dominio>`, por Cloudflare Tunnel. Ven solo los formularios públicos; `/login` y `/panel` responden "no encontrado".
- **Personal:** `https://<equipo>.<red>.ts.net`, por Tailscale. Ahí están el login y el panel, solo para dispositivos de tu red Tailscale.

Pasos:
1. **Cloudflare** (el dominio debe estar en tu cuenta):
   1. Ve a *Networking → Tunnels → Create Tunnel*, ponle de nombre `centro-padres` y elige el entorno **Docker**.
   2. Copia el token: es el texto largo después de `--token`.
   3. En el túnel, abre *Routes → Add route → Published application*.
   4. Subdominio `cuotas`, tu dominio, y en *Service URL* escribe `http://nginx:8081`. Es la entrada pública: **no** uses el puerto 80.
2. **Tailscale:**
   1. Instala Tailscale en el PC e inicia sesión.
   2. La primera vez, habilita **Serve/HTTPS** en tu red. El script muestra el enlace para hacerlo.
3. En la carpeta de la instalación:
   ```powershell
   powershell -ExecutionPolicy Bypass -File .\publicar.ps1 -Dominio cuotas.tudominio.cl
   ```
   El script pide el token sin mostrarlo. Luego:
   - Deja la instalación en modo producción.
   - Levanta el túnel.
   - Publica el panel en Tailscale.
   - Comprueba las dos entradas.
4. **Personal:** cada persona instala Tailscale y la **invitas a tu red** desde https://login.tailscale.com/admin/users. Entra con la dirección `https://<equipo>.<red>.ts.net`.

Notas:
- Con `APP_ENV=production` la aplicación exige HTTPS. Usa siempre las dos direcciones `https://`, también desde el mismo PC. `http://localhost:<puerto>` ya no sirve para iniciar sesión.
- Los avisos por correo a los administradores llevan enlaces a la dirección pública, donde el panel no existe. Ábrelos reemplazando el dominio por la dirección de Tailscale.
- Para dejar de publicar: en `.env`, quita `tunel` de `COMPOSE_PROFILES`, ejecuta `docker compose up -d --remove-orphans` y luego `tailscale serve reset`.
