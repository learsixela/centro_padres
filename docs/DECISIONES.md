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
