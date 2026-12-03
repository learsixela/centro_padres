# Despliegue en un servidor VPS (Contabo)

Esta guía deja el sistema funcionando en un servidor Linux arrendado, por ejemplo un **Cloud VPS de Contabo**. Usa el script `desplegar-vps.sh`, que hace casi todo.

Resultado:
- **Apoderados:** `https://cuotas.tudominio.cl`, por Cloudflare Tunnel. Solo ven los formularios públicos; `/login` y `/panel` responden "no encontrado".
- **Personal:** `https://<servidor>.<red>.ts.net`, por Tailscale. Ahí están el login y el panel, solo para dispositivos de tu red Tailscale.
- El servidor **no abre ningún puerto web** a internet. El firewall solo deja pasar SSH.

## 1. Contratar el servidor

En contabo.com → *Cloud VPS*:
- El plan más chico (4 vCPU, 8 GB de RAM) sobra para este sistema.
- **Región:** la más cercana a Chile que ofrezca (normalmente *United States (East)*).
- **Imagen:** **Ubuntu 24.04**.
- **Acceso:** pon una contraseña de root larga. Si sabes usar llaves SSH, agrega la tuya; es más seguro.

Contabo envía por correo la **IP** del servidor. Puede tardar desde unos minutos hasta algunas horas.

## 2. Preparar Cloudflare (dominio de los apoderados)

Usa un túnel **nuevo**: si reutilizas el del PC, Cloudflare reparte las visitas entre el PC y el servidor, y cada uno tiene su propia base de datos.

1. En Cloudflare, ve a *Networking → Tunnels → Create Tunnel*. Ponle de nombre `centro-padres-vps` y elige el entorno **Docker**.
2. Copia el **token**: es el texto largo que aparece después de `--token`, y empieza con `eyJ`.
3. En el túnel, abre *Routes → Add route → Published application*. Pon el subdominio (por ejemplo `cuotas`), tu dominio y en *Service URL* escribe **`http://nginx:8081`**.
   - Si el subdominio ya lo usa el túnel del PC, primero quítale esa ruta al túnel antiguo y apágalo en el PC:
     ```powershell
     cd D:\centro_padres_real; docker compose stop cloudflared
     ```

## 3. Entrar al servidor

Desde PowerShell en tu PC (cambia la IP por la de tu servidor):

```powershell
ssh root@123.45.67.89
```

La primera vez responde `yes` y luego escribe la contraseña de root. La contraseña no se ve mientras la escribes.

## 4. Instalar

Ya dentro del servidor:

```bash
apt-get update && apt-get install -y git
git clone https://github.com/learsixela/centro_padres.git /opt/centro_padres
cd /opt/centro_padres
bash desplegar-vps.sh --dominio cuotas.tudominio.cl
```

Si el repositorio es privado, `git clone` pide un usuario de GitHub y un **token personal** (GitHub → *Settings → Developer settings → Personal access tokens*), no tu contraseña.

El script tarda de 10 a 15 minutos y en el camino te pide algunas cosas:

| Pregunta | Qué responder |
|---|---|
| Enlace de Tailscale | Ábrelo en tu navegador e inicia sesión con tu cuenta de Tailscale. Así el servidor queda en tu red. |
| Responsable de los datos y su correo | Nombre del Centro de Padres y su correo de contacto. Aparecen en la política de privacidad. |
| Servidor SMTP | Los datos de tu proveedor de correo (ver la sección 6). Si presionas Enter, los correos quedan retenidos y no salen hasta que lo configures. |
| Token del túnel | El token que copiaste en el paso 2. No se ve al pegarlo. |
| Primer administrador | Nombre, correo y contraseña de tu usuario administrador. |
| Enlace para habilitar Serve/HTTPS | Solo aparece si nunca lo activaste en tu red Tailscale. Apruébalo y vuelve a ejecutar el script. |

Al final, el script comprueba las dos entradas y muestra las direcciones.

Además, el script:
- Actualiza el sistema operativo y deja activos los parches de seguridad automáticos.
- Instala Docker y Tailscale.
- Activa el firewall (solo SSH) y crea memoria de intercambio si el servidor tiene poca RAM.
- Deja la instalación en modo producción: sin datos de demostración, verificación en dos pasos obligatoria y contraseñas de base de datos aleatorias.

## 5. Después de instalar (importante)

1. **Clave de los respaldos.** El script la guardó en `/root/centro-padres-respaldos.key`. Muéstrala, cópiala en un gestor de contraseñas y luego bórrala del servidor:
   ```bash
   cat /root/centro-padres-respaldos.key
   rm /root/centro-padres-respaldos.key
   ```
   - Sin esta clave no se pueden restaurar los respaldos.
   - Si se queda en el servidor, quien acceda a él puede descifrarlos.
2. **Copia del `.env`.** Guarda también, en el mismo gestor, el contenido de `/opt/centro_padres/.env`. Tiene las claves que cifran los RUT y los teléfonos: sin ellas, un respaldo no sirve.
3. **Respaldos fuera del servidor.** Se generan todos los días en `/opt/centro_padres/storage/backups`, cifrados. Si el servidor se pierde, se pierden con él. Activa los *Snapshots* o el *Auto Backup* de Contabo, o descárgalos de vez en cuando desde tu PC:
   ```powershell
   scp -r root@123.45.67.89:/opt/centro_padres/storage/backups .\respaldos
   ```
4. **Personal.** Cada persona instala Tailscale en su equipo o celular. Luego la **invitas a tu red** desde https://login.tailscale.com/admin/users. Entra con la dirección `https://<servidor>.<red>.ts.net` que mostró el script.
   - La primera vez que inicie sesión, el sistema le pedirá configurar la verificación en dos pasos con una app como Google Authenticator.

### Lo que NO viaja con `git clone`

El repositorio tiene todo el código, pero los datos reales nunca se versionan. Quedan solo en tu PC y hay que pasarlos a mano:

**a) Excel de matrícula** (`storage/app/private/import/*.xlsx` en tu PC). Lo más simple y seguro es subirlos desde el panel, sin copiar archivos por SSH:
1. Entra por Tailscale como administrador → **Panel → Importar matrícula** (`/panel/admin/importacion`).
2. Sube los tres Excel, marca **Solo simular** y revisa el informe.
3. Si está bien, desmarca la simulación e importa.
4. Borra los Excel de tu PC (y de Descargas, papelera, etc.) cuando ya no los necesites.

Si prefieres la consola:
```powershell
scp "storage\app\private\import\*.xlsx" root@123.45.67.89:/opt/centro_padres/storage/app/private/import/
```
```bash
cd /opt/centro_padres && chown -R 33:33 storage/app/private/import
docker compose exec app php artisan cpp:importar "REGISTRO ESCOLAR PREBASICA.xlsx" "REGISTRO ESCOLAR BASICA.xlsx" "REGISTRO ESCOLAR MEDIA.xlsx" --dry-run
# Si el resumen está bien, repite sin --dry-run. Después:
rm storage/app/private/import/*.xlsx
```

**b) Base de datos de tu PC (solo si ya registraste pagos u otros datos reales en ella).** Si tu instalación local solo tiene datos de demostración, sáltate esto: el servidor empieza limpio. Si tiene datos reales, hay que llevar la base **y las mismas claves**, porque los RUT y teléfonos están cifrados con ellas:
1. En tu PC, exporta la base:
   ```powershell
   docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump -u cpp --single-transaction --no-tablespaces cpp' > cpp.sql
   ```
2. Copia `APP_KEY` y `APP_HASH_KEY` de tu `.env` local al `.env` del servidor (reemplazando las que generó el script). Solo esas dos: el resto del `.env` local es de desarrollo.
3. Sube y restaura (reemplaza todo lo que haya en la base del servidor):
   ```powershell
   scp cpp.sql root@123.45.67.89:/root/cpp.sql
   ```
   ```bash
   cd /opt/centro_padres
   docker compose exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u cpp cpp' < /root/cpp.sql
   rm /root/cpp.sql
   docker compose exec app php artisan migrate --force
   docker compose restart app worker scheduler
   ```
4. Borra `cpp.sql` de tu PC. Ojo: en ese caso los usuarios de la base local (y sus contraseñas y 2FA) pasan al servidor; revisa que no queden usuarios de demostración en **Panel → Usuarios y roles**.

## 6. Correo de salida (SMTP)

Sin SMTP, los correos a los apoderados no salen; quedan retenidos en Mailpit. Con **Brevo** (gratis hasta 300 correos al día):

1. Crea la cuenta en brevo.com y verifica tu dominio o el correo remitente.
2. En *SMTP & API → SMTP*, copia el usuario y genera una **clave SMTP**.
3. Responde las preguntas del script con estos datos:
   - Servidor: `smtp-relay.brevo.com`
   - Puerto: `587`
   - Usuario y clave: los que copiaste en el paso anterior.
   - Remitente: el correo verificado.

Si ya instalaste sin SMTP, edita `/opt/centro_padres/.env` con `nano`:
1. Completa `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` y `MAIL_FROM_ADDRESS`.
2. Deja vacío `COMPOSE_PROFILES`, o con solo `tunel` si usas el túnel.
3. Aplica los cambios:
   ```bash
   cd /opt/centro_padres && docker compose up -d --remove-orphans && docker compose restart app worker scheduler
   ```

## 7. Uso diario

Todo se ejecuta dentro del servidor, en `/opt/centro_padres`:

| Tarea | Comando |
|---|---|
| Actualizar a la última versión | `git pull && bash desplegar-vps.sh` |
| Crear otro administrador | `docker compose exec app php artisan cpp:crear-admin` |
| Ver errores | `docker compose logs app --tail 50` |
| Estado de los contenedores | `docker compose ps` |
| Respaldo manual | `docker compose exec app bash docker/backup.sh` |

Si el servidor se reinicia, los contenedores y Tailscale vuelven a levantarse solos.

## 8. Más seguridad (opcional)

Cuando ya entres al servidor por Tailscale, puedes cerrar SSH a internet:
```bash
tailscale up --ssh          # SSH por Tailscale: ssh root@<servidor>
ufw delete allow OpenSSH    # internet ya no ve ningún puerto abierto
```
Si pierdes el acceso a Tailscale, entra por la *VNC console* del panel de Contabo.

## 9. Problemas comunes

| Síntoma | Solución |
|---|---|
| La dirección pública no responde | En Cloudflare, revisa que el túnel esté *Healthy* y que la ruta apunte a `http://nginx:8081`. En el servidor, ejecuta `docker compose logs cloudflared --tail 20`. |
| `/login` responde en la dirección pública | La ruta del túnel apunta a `nginx:80`. Cámbiala a `http://nginx:8081`. |
| La dirección de Tailscale no abre | Tu equipo debe tener Tailscale conectado a la misma red. En el servidor, ejecuta `tailscale serve status`. |
| "Permission denied" en los logs | Ejecuta `bash desplegar-vps.sh` de nuevo: vuelve a dejar los archivos como propiedad de `www-data`. |
