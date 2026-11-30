# Decisiones de implementación

Decisiones tomadas durante el desarrollo que no estaban explícitas en `ESPECIFICACION.md`. Ante ambigüedad se eligió la opción más conservadora en privacidad (CLAUDE.md).

## Fase 1 — Base

| # | Decisión | Motivo |
|---|---|---|
| 1 | **Laravel 12** en vez de Laravel 11. | Laravel 11 dejó de recibir parches de seguridad en marzo de 2026. Aprobado por el product owner (30-11-2026). |
| 2 | **Volt** (`livewire/volt`) instalado como dependencia del stack Livewire de Breeze. | Breeze lo usa para sus pantallas de autenticación. Las pantallas propias del sistema son componentes Livewire de clase (`app/Livewire`). |
| 3 | **Fortify solo para 2FA**: se ignoran sus rutas (`Fortify::ignoreRoutes()`) y se reutilizan sus acciones (habilitar, confirmar, códigos de recuperación) desde Livewire. El desafío del código es una página Volt propia. | Breeze y Fortify tienen cada uno su propio login; así hay un solo flujo, en español y sin rutas duplicadas. |
| 4 | Login en dos etapas: si el usuario tiene 2FA, la contraseña correcta solo guarda `login.id` en sesión por **10 minutos** y se pide el código. El desafío tiene rate limit de 5 intentos por minuto. | El usuario no queda autenticado hasta validar el código. |
| 5 | Ejecutivo y administrador **no pueden desactivar** su 2FA (solo regenerar los códigos de recuperación). El middleware `dos-factores` protege todo `/panel`. | §5: el 2FA es obligatorio para el personal. |
| 6 | Columna `users.activo` (no está en §6.1). Los usuarios no se borran: se desactivan. Un usuario inactivo no puede iniciar sesión y, si tenía una sesión abierta, se le expulsa. Un administrador no puede quitarse a sí mismo el rol ni desactivarse. | Regla 6 (no hay borrado físico) y para evitar que un administrador se bloquee el acceso por error. |
| 7 | Se deshabilitan el **registro genérico** de Breeze (`/register`) y el formulario **"Eliminar cuenta"** del perfil. | El autorregistro con RUT, consentimiento y validación por un ejecutivo es parte de la fase 3. La eliminación física está prohibida. |
| 8 | La auditoría registra como `"modificado"`, además de los campos con cast `encrypted*` y los ocultos (contraseña, secretos 2FA), los **datos personales en claro** que cada modelo declare en `$auditarEnmascarar` (en `User`: nombre y correo). | Regla 9: no escribir datos personales en `auditoria`. Para identificar el registro basta con `entidad` + `entidad_id`. |
| 9 | La auditoría no registra los cambios de `ultimo_acceso_at`, `updated_at` ni `remember_token`. | Son ruido. Además, el login no debe generar un registro de "editar". |
| 10 | Soft delete: el trait `EliminaConMotivo` guarda `deleted_by` y `delete_reason` **antes** de llamar a `delete()`, y el observer registra `eliminar` con el motivo. La restauración también exige motivo y limpia esas dos columnas. Hay una macro de migración, `$table->eliminacionConMotivo()`. | `SoftDeletes` solo actualiza `deleted_at`, así que el motivo no se guardaría por sí solo. |
| 11 | Los parámetros (`retencion_anios`, `version_politica_vigente`, `plazo_respuesta_derechos_dias` y los datos de la cuenta para transferencias) viven en la tabla `parametros` con un catálogo fijo de claves (`App\Services\Parametros::DEFINICIONES`). El año activo, el monto de la cuota y la apertura de libros viven en `anios_escolares`. | Pregunta abierta 11: los datos de la cuenta van en parámetros. |
| 12 | Se siembran los años **2026** (inactivo, año de origen de la importación) y **2027** (activo, $12.000, libros cerrados). | La importación necesita el año de origen. |
| 13 | Faker usa el locale **`es_ES`**. | `fakerphp/faker` no tiene un locale `es_CL`. Los RUT ficticios se generarán con un helper propio (fase 3). |
| 14 | `TRUSTED_PROXIES` va vacío por defecto. Se configura solo cuando hay Cloudflare Tunnel o un reverse proxy delante. | Confiar en cualquier proxy permitiría falsear la IP con `X-Forwarded-For` y saltarse los rate limits. |
| 15 | La recuperación de contraseña muestra el mismo mensaje exista o no el correo, y tiene rate limit de 5 por minuto por IP. | No revelar qué correos están registrados (mismo criterio que la regla 8). |
| 16 | La validación `email:rfc,dns` se puede desactivar con `CPP_VALIDAR_DNS_EMAIL=false`; solo `phpunit.xml` lo hace. | Los tests no dependen de la red. En producción la validación DNS queda activa. |
| 17 | La CSP permite `'unsafe-inline'` y `'unsafe-eval'` en scripts. Se eliminaron las fuentes externas (fonts.bunny.net). | Livewire/Alpine los necesitan. Sin recursos de terceros, la CSP puede ser `'self'` para todo lo demás y no se filtran IPs de los visitantes a terceros. |
| 18 | Sesión cifrada (`SESSION_ENCRYPT=true`) y cookie `secure` automática en producción. | §12. |
| 19 | Los tests corren contra MySQL (base `cpp_testing`, creada por `docker/mysql/init.sql`), no contra SQLite. | Mismo motor que en producción: ENUM, índices únicos y JSON se comportan igual. |
| 20 | Los usuarios del personal se crean desde **Admin → Usuarios** con una contraseña aleatoria, y se les envía el enlace de "restablecer contraseña" para que definan la suya. | Nadie conoce ni transmite la contraseña inicial. |
| 21 | `APP_HASH_KEY` se genera con `php artisan cpp:generar-hash-key`. El comando se niega a sobrescribir una clave existente. | Cambiar la clave invalida todos los `documento_hash`. |

## Fase 2 — Importador

| # | Decisión | Motivo |
|---|---|---|
| 22 | Las tablas `grupos_familiares`, `apoderados`, `hijos`, `apoderado_hijo` y `cuotas` se crean en esta fase, no en la 3. | El importador las necesita. Siguen el §6.1 tal como está. |
| 23 | Se agregan `grupos_familiares.revision_pendiente` (bool) y `motivo_revision`. | La regla §9.2.6 pide "marcar el caso para revisión" y el modelo no tenía dónde guardarlo. |
| 24 | `grupos_familiares.codigo` admite NULL: se asigna justo después del INSERT (`GF-` + id con 5 dígitos). | Así el código se deriva del id sin carreras entre transacciones. |
| 25 | El lector solo procesa las columnas A–T (0–19). La U (20, Observación) queda fuera del rango leído. De la fila solo se guardan en memoria nombre, RUT del alumno (normalizado, para deduplicar), curso, apoderado, teléfono, correo y la marca de retiro. | Regla 1 y §9.1: ni siquiera se carga en memoria la Observación. |
| 26 | Se considera retirado al alumno con valor en la columna 17, 18 **o** 19. | La tabla del §9.1 dice que las columnas 17–18 (día y mes) y la 19 (motivo) indican retiro. |
| 27 | Duplicados por RUT del alumno: si hay varias filas vigentes, queda la **última**. Las filas sin RUT no se deduplican. | §9.2.2 y la propuesta ("tomando el último curso"). |
| 28 | Un curso que no calza con ningún patrón se importa con **nivel pendiente** (`nivel_id` NULL), se cuenta en el informe y su grupo queda en la lista de revisión. | Es mejor no perder al alumno; un ejecutivo asigna el nivel después (§3: nivel y curso pueden quedar pendientes). |
| 29 | Un correo con formato inválido (`email:rfc`) se trata como vacío: el grupo se arma por nombre del apoderado y el caso se cuenta aparte. | §8: en la importación se valida solo `rfc`. |
| 30 | Grupo sin correo y sin nombre de apoderado: grupo propio por alumno. | Caso borde; no se mezcla a desconocidos. |
| 31 | Con dos apoderados en un mismo correo, cada uno queda vinculado **solo a los hijos de sus propias filas**, aunque compartan grupo (y cuota). | Lo más conservador mientras el caso está en revisión: un ejecutivo confirma si son padre y madre. |
| 32 | Teléfono: con dos números se toma el primero válido. "Teléfonos no normalizables" cuenta a los **apoderados** que tenían algún dato pero ninguno válido (los que no traían teléfono no se cuentan). | §9.2.9. |
| 33 | La importación crea registros **sin observers** (`Model::withoutEvents`) y deja **un solo** registro de auditoría `importar` con los totales. | Evita cientos de filas de auditoría, que además llevarían datos personales enmascarados sin aportar nada. |
| 34 | La importación real se niega a correr si el año destino ya tiene cuotas. La simulación siempre se permite. | Evita duplicar familias al importar dos veces. Una "importación adicional" de alumnos nuevos (pregunta abierta 19) requiere deduplicar contra la base y queda pendiente. |
| 35 | El informe (pantalla, CSV y consola) contiene **solo totales y códigos de grupo**: ningún nombre, correo, teléfono ni RUT. El CSV va separado por `;` y con BOM, para abrirlo en Excel en español. | Regla 9 y la instrucción de no mostrar datos reales en pantalla. |
| 36 | La pantalla guarda el informe en caché por 1 hora, por administrador, para descargar el CSV. La descarga queda auditada (`exportar`). | §9.2.9 y §10. |
| 37 | Las subidas temporales de Livewire van a `storage/app/private/import/livewire-tmp`. El Excel subido y su temporal se borran en un `finally`, aunque la importación falle. | §9.2.10. |
| 38 | El Excel sintético de pruebas **no se versiona** (`*.xlsx` está en `.gitignore`): se versiona su generador, `tests/Fixtures/MatriculaSintetica.php`, y los tests lo regeneran en cada ejecución. | No hay excepciones a "nunca versionar xlsx". |
| 39 | El lector usa PhpSpreadsheet directamente (dependencia de `maatwebsite/excel`) con `readDataOnly`. `maatwebsite/excel` queda para las exportaciones de la fase 6. | Lectura por rango de columnas, con control exacto de qué se lee. |

### Prueba de humo con los Excel reales (30-11-2026, `--dry-run`, solo totales)

| Concepto | Esperado (§9.2 / propuesta) | Obtenido |
|---|---|---|
| Filas con nombre | 860 | 860 |
| Descartados por retiro | 33 | 33 |
| Duplicados por cambio de curso | 4 | 4 |
| Alumnos vigentes únicos | 827 | 827 |
| Hijos proyectados a 2027 (tras egresar 12°) | ~759 | 759 (68 egresados) |
| Grupos familiares | ~600 | 607 (613 apoderados) |
| Correos compartidos por dos apoderados | 6 | 6 |
| Alumnos vigentes sin correo | 9 | 8 importados + 1 egresado de 4° medio = 9 |
| Cursos no reconocidos | — | 0 |
| Apoderados con teléfono no normalizable | — | 33 (para corregir a mano) |
