# Checklist de seguridad y protección de datos (§12)

Revisada punto por punto al cierre de la fase 6. Para cada punto se indica **dónde** se implementa y **qué test** lo verifica. Leyenda: ✅ cumplido · ⚠️ cumplido con adaptación (ver nota) · 🔲 queda para quien despliega.

## Minimización
- ✅ Del alumno solo se guardan **nombre, nivel y curso** (`hijos`: sin RUT, fecha de nacimiento, sexo ni domicilio). — `ImportadorTest` › "la columna Observación, RUT, fechas de nacimiento y domicilios no se persisten".
- ✅ El importador lee solo las columnas A–T y nunca persiste "Observación". — `LectorMatricula`, mismo test.
- ✅ Reportes, informes y exportaciones solo con lo necesario: el consolidado de libros no trae nombres; morosos no trae RUT, teléfono ni nombres de alumnos. — `PanelLibrosTest`, `ReportesTest`.
- ✅ Correos sin RUT ni teléfono; en el detalle de pedidos, el hijo solo con su primer nombre. — `PagosTest`, `SolicitudesTest`, decisión 85.

## Consentimiento y transparencia
- ✅ Política de privacidad versionada en `resources/views/legal/privacidad-v1.blade.php`, marcada **"PENDIENTE DE REVISIÓN LEGAL"**. — `SeguridadTest`.
- ⚠️ Registro del consentimiento: los apoderados **no tienen cuenta** (decisión 60), así que no hay "siguiente login". Cada formulario público (registro, informar transferencia, mis datos) exige aceptar la política y registra el consentimiento de la **versión vigente** (`version_politica_vigente`) si el apoderado aún no lo tiene. Al cambiar la versión, la siguiente interacción vuelve a pedirlo. — `RegistroTest`, `FormulariosPublicosTest`, `DerechosTest`.
- ✅ Responsable visible en la política, en el pie de página y en todos los correos. — `SeguridadTest`.

## Cifrado
- ✅ Documento y teléfono con cast `encrypted`; el detalle de las solicitudes de derechos y los datos propuestos en correcciones también van cifrados. — `AuditoriaTest`, `DerechosTest` › "el detalle se guarda cifrado".
- ✅ Búsqueda por documento solo vía `documento_hash` (HMAC con `APP_HASH_KEY`, distinta de `APP_KEY`). — `SoftDeleteYPoliciesTest` › "el documento_hash usa APP_HASH_KEY".
- ✅ Respaldos cifrados con `age`; el script se niega a escribir un respaldo sin cifrar. — `RespaldoTest`.
- ✅ El correo con los datos del titular (acceso/portabilidad) viaja en la cola **cifrado** (`ShouldBeEncrypted`).

## Seguridad
- ✅ HTTPS obligatorio en producción (`URL::forceScheme('https')` + HSTS). — `AppServiceProvider`, `CabecerasSeguridad`.
- ✅ Cookies `secure` en producción y `httponly`, sesión cifrada. — `SeguridadTest` › "la sesión usa cookies httponly y cifradas".
- ✅ Contraseñas con bcrypt (12 rondas); mínimo 12 caracteres para administradores creados por consola. — `SeguridadTest` (`cpp:crear-admin`).
- ✅ Rate limit: login 5/min, desafío 2FA, buscador, detección de duplicados 5/min por IP, cada formulario público 5/min por IP y 1 correo cada 10 min por dirección, enlace de libros 30/min. — `AuthenticationTest`, `DosFactoresTest`, `RegistroTest`, `FormulariosPublicosTest`, `LibrosPublicoTest`, `DerechosTest`.
- ⚠️ 2FA (TOTP) **obligatorio** para todo el personal; no se puede desactivar desde la app; códigos de recuperación de un solo uso. Existe el interruptor `CPP_EXIGIR_2FA` para uso local (decisión 102): **debe estar en `true` en producción**. — `DosFactoresTest`.
- ✅ Cabeceras de seguridad por middleware: CSP básica, `X-Frame-Options: DENY`, `Referrer-Policy`, `X-Content-Type-Options`, `Permissions-Policy`. — `SeguridadTest` › "las respuestas incluyen las cabeceras de seguridad".
- ✅ Usuarios desactivados son expulsados aunque tengan sesión abierta. — `AuthenticationTest`.
- ✅ Enlaces públicos con datos (compra de libros): firmados, con vencimiento de 60 min, `Cache-Control: no-store, private`. — `LibrosPublicoTest`.
- 🔲 Al desplegar: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES` correcto (ver README).

## Confidencialidad
- ✅ Policies en todos los modelos de negocio (grupo, apoderado, hijo, cuota, pago, pedido, catálogo, curso, solicitudes, auditoría, parámetros, usuarios). — `SoftDeleteYPoliciesTest`, `RolesTest`, `PagosTest`.
- ⚠️ "Un apoderado nunca ve otro grupo": los apoderados **no tienen cuenta** (decisión 60). Toda la información de un grupo se envía **solo al correo registrado**, y la única pantalla pública con datos (enlace de libros) es para un solo grupo, firmada y bloqueada. — `FormulariosPublicosTest`, `LibrosPublicoTest`, `DerechosTest` › "el JSON adjunto trae solo los datos del titular".
- ✅ Un ejecutivo no puede anular pagos ni marcar exenciones. — `PagosTest` › "regla 4".
- ✅ La detección de duplicados no revela datos del registro existente, y todos los formularios públicos responden igual haya o no coincidencia. — `RegistroTest` › "regla 7", `FormulariosPublicosTest`, `LibrosPublicoTest`, `DerechosTest`.

## Auditoría
- ✅ Observer genérico (`Auditable`) en los modelos de negocio, con antes/después y **sin valores cifrados ni personales** (solo "modificado"). — `AuditoriaTest`.
- ✅ Registro explícito de: exportaciones (`exportar`), importaciones (`importar`), uniones (`unir_grupos`), anulaciones (`anular_pago`, `anular_pedido`), vistas de listados completos (`ver_listado` de morosos), respuestas a derechos (`responder_derecho`), anonimizaciones (`anonimizar`) y asignación masiva de cursos (`asignar_curso`). — `ImportadorTest`, `UnionGruposTest`, `PagosTest`, `PedidosLibrosTest`, `PanelLibrosTest`, `ReportesTest`, `DerechosTest`, `RetencionTest`.
- ✅ La tabla `auditoria` es solo de inserción. — `AuditoriaTest` › "la auditoría no se puede editar ni borrar".
- ✅ Soft delete con motivo queda auditado. — `AuditoriaTest`, `SoftDeleteYPoliciesTest`.

## Derechos del titular
- ⚠️ Pantalla "Mis datos" (`/mis-datos`): formulario público (sin cuenta) para acceso, rectificación, supresión, oposición, portabilidad y bloqueo; acuse y respuesta solo al correo registrado. — `DerechosTest`.
- ✅ Bandeja de administrador con **plazo de respuesta** (30 días corridos por defecto, parámetro `plazo_respuesta_derechos_dias`), marca de vencidas y aviso en el panel. — `DerechosTest`.
- ✅ Acceso/portabilidad: datos del titular en JSON adjunto. Supresión: anonimización inmediata opcional, conservando montos. — `DerechosTest`.

## Retención
- ✅ Comando `cpp:retencion` con `--dry-run`: anonimiza (nombre → "Anonimizado"; correo, teléfono y documento → null) los grupos sin actividad por más de `retencion_anios`, **manteniendo montos**. Programado una vez al año (1 de marzo, 03:00). Idempotente; solo muestra totales. — `RetencionTest`.

## Respaldos
- ✅ `docker/backup.sh`: `mysqldump` → `gzip` → `age` (clave pública `BACKUP_AGE_RECIPIENT` en `.env`), rotación de 30 días, programado a diario a las 02:30. — `RespaldoTest` (respaldo real, descifrado y rotación).
- ✅ Restauración documentada en el README.
- 🔲 Quien despliega debe generar el par de claves `age`, **guardar la clave privada fuera del servidor** y copiar los respaldos a otro lugar.

## Logs
- ✅ El código nunca escribe datos personales en `storage/logs`. Los errores de base de datos se registran con el SQL con `?`, sin los valores. — `LogsTest`.
- ✅ El importador y la retención muestran solo totales. — `ImportadorTest`, `RetencionTest`.
- ✅ Los formularios no reenvían documento ni teléfono a la sesión cuando hay errores (`dontFlash`).

## Pendientes fuera del código
- 🔲 Revisión legal del texto de la política (está marcado como placeholder).
- 🔲 Registrar al responsable y su correo reales en `.env` (`CPP_RESPONSABLE_*`).
