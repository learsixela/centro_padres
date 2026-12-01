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

## Fase 3 — Apoderados y grupos

| # | Decisión | Motivo |
|---|---|---|
| 40 | `documento_hash` = HMAC-SHA256 de `"tipo:documento_normalizado"` con `APP_HASH_KEY`. Pasaportes y "otro" se normalizan a alfanumérico en mayúsculas (5–20 caracteres). | Evita colisiones entre tipos de documento; la búsqueda sigue siendo exacta. |
| 41 | La detección de duplicados (regla 7) incluye apoderados **eliminados** y **usuarios** del personal con el mismo correo. Siempre responde "Este documento ya está registrado", aunque la coincidencia haya sido por correo. | No revelar si coincidió el documento o el correo (regla 8). |
| 42 | El apoderado existente se guarda solo en la **sesión del servidor** (cifrada) para dirigir la solicitud de corrección, por 30 minutos. Nunca va al navegador ni al snapshot de Livewire (hay un test que lo comprueba). | Regla 8. |
| 43 | El formulario público "Solicitar corrección" sin contexto busca por documento o correo y **siempre** responde "Recibimos tu solicitud". Si no hubo coincidencia, no crea nada. | Evita enumerar quién está registrado. |
| 44 | `solicitudes_correccion.datos_propuestos` se guarda como **JSON cifrado** (`encrypted:array`), no como JSON plano. | Puede traer RUT y teléfono del solicitante. |
| 45 | Autorregistro: crea un `User` sin verificar y Laravel le envía la verificación de correo (`MustVerifyEmail`). Las rutas del apoderado exigen correo verificado y la política vigente aceptada. Los que activan por enlace y el personal creado por un admin quedan verificados. | El enlace de activación ya prueba que el correo es suyo; el autorregistro no. |
| 46 | Activación: tabla `tokens_activacion` (aprobada en el plan) con solo el **hash SHA-256** del token, 72 h y un solo uso. Reenviar invalida el enlace anterior. Si el ejecutivo ya había registrado el documento, el que se ingresa al activar debe coincidir. | §10 y control de identidad. |
| 47 | Al activar, un apoderado `importado` pasa a `activo`. Los apoderados `importado` cuentan como validados para la regla 11. | Sus datos vienen del colegio. |
| 48 | El envío masivo de activaciones lo dispara un admin (Admin → Activación de cuentas). Omite los correos compartidos por más de un apoderado (`users.email` es único: se resuelven a mano) y a quienes ya tienen un enlace vigente. Queda auditado (`envio_activaciones`). | Pregunta abierta 4. |
| 49 | Cambio de apoderado aprobado: se crea un apoderado **nuevo** (`activo`, ya validado por el admin) con los datos propuestos; se cierran los vínculos vigentes del anterior con `motivo_cierre` y se crean los del nuevo; se le envía la activación **después del commit**. Si el documento propuesto es el del apoderado actual, se rechaza (corresponde una corrección), igual que si pertenece a un tercero. | Regla 8. |
| 50 | Corrección aprobada: el admin marca qué campos aplicar (nombre, correo, celular, documento). Si cambia el correo de un apoderado con cuenta, también cambia el correo de su usuario (validando que sea único). | §3: aprueba el admin. |
| 51 | Unión de grupos: los hijos cambian de `grupo_familiar_id` (sus vínculos los acompañan). Si el destino no tenía cuota ese año, la del origen se traspasa. Si ambos tenían, la del origen queda con el grupo eliminado y **sus pagos se reasignan en la fase 4** (método `reasignarPagos`, que devuelve el exceso a devolver). El origen se elimina con el motivo "Unido a GF-…". Todo en una transacción con bloqueo de filas. | Regla 9; los pagos llegan en la fase 4. |
| 52 | Con dos apoderados en el mismo correo, el hijo que agrega un ejecutivo desde la ficha se vincula a **todos** los apoderados vigentes del grupo; el que agrega un apoderado desde "Mi familia", **solo a él**. | Coherente con la decisión 31. |
| 53 | Eliminar un apoderado desactiva su cuenta; restaurarlo desde la papelera la reactiva. Un hijo no se restaura si su grupo sigue eliminado. | Regla 10 sin dejar accesos huérfanos. |
| 54 | La papelera es para ejecutivos y administradores (§5: ambos pueden restaurar, con motivo), no solo para el admin como sugiere el §10. | La tabla de permisos del §5 lo permite al ejecutivo. |
| 55 | En pantalla, el documento se muestra **enmascarado** incluso al personal (`••••678-5`). Para cambiarlo se ingresa uno nuevo; nunca se muestra completo. | Minimización: para operar basta el hash. |
| 56 | El buscador tiene rate limit de 30 búsquedas por minuto por usuario; la búsqueda por documento prueba todos los tipos de documento sobre el hash. | §12: rate limit en búsquedas. |
| 57 | Las pantallas de administración se abren desde tarjetas del panel; el menú superior queda con Panel, Buscar, Por validar y (admin) Solicitudes. | Menú usable en móvil. |
| 58 | Pendiente para una fase posterior (no está asignado en el §15): la pantalla de **cursos 2027** y su asignación masiva por nivel. La ficha ya permite elegir curso si existen cursos para el nivel y el año activo. | Se propone incluirla en la fase 5 o en la 6. |
| 59 | `DesarrolloSeeder` crea 14 familias ficticias: una con cuenta (`apoderado@demo.test`), una pendiente de validación (`pendiente@demo.test`, contraseña `password-demo`), dos "padres separados" con el mismo hijo y diez importadas sin cuenta. Los RUT son generados al azar con DV válido. | Probar a mano las reglas 7–11. |

## Cambio del product owner (30-11-2026): los apoderados no tienen cuenta

| # | Decisión | Motivo |
|---|---|---|
| 60 | **Los apoderados nunca tienen cuenta ni contraseña.** El registro es un formulario público directo: crea al apoderado `pendiente_validacion` con su grupo, la cuota, los hijos y el consentimiento, y muestra "Recibimos tu registro". **Reemplaza las decisiones 45–48** (verificación de correo, activación por enlace, envío masivo) y la parte de cuentas de la 53. | Instrucción del product owner. |
| 61 | Se eliminaron: `tokens_activacion`, activación de cuenta, envío masivo de activaciones, "Mi familia", re-aceptación de la política al iniciar sesión, `apoderados.user_id` y el rol `apoderado`. `users` queda solo para el personal (`ejecutivo`, `administrador`), siempre con 2FA para el panel. El login pasa a llamarse "Ingreso del personal". | Consecuencia de la 60. |
| 62 | Todo lo que §5 y §10 atribuían al apoderado con cuenta pasa a **formularios públicos identificados con documento + correo registrado, que nunca muestran datos en pantalla**: la respuesta es siempre genérica y la información (estado de cuota, recibos, resolución) llega **solo al correo registrado**. Se aplica en la fase 4 (informar transferencia, consultar cuota), la fase 5 (libros) y la fase 6 (derechos del titular). | Sin cuenta no hay sesión que proteja los datos; el correo registrado es el canal confiable (regla 8, §12). |
| 63 | El consentimiento se registra al enviar el formulario de registro. Si cambia la versión de la política, ya no se puede pedir en un login: se registrará al próximo formulario que envíe el apoderado (fase 4 en adelante). | Consecuencia de la 60. |
| 64 | Seeder: "Apoderado Demo" usa el RUT ficticio fijo `30.000.005-3` y el correo `apoderado@demo.test`, para probar a mano los formularios públicos. | Pruebas manuales. |

## Fase 4 — Cuotas y pagos

| # | Decisión | Motivo |
|---|---|---|
| 65 | **Identificación en formularios públicos**: la llave es el **correo registrado**. Si el apoderado tiene documento registrado, además debe coincidir; los importados (sin RUT) se identifican solo con el correo. La pantalla responde siempre lo mismo y todo dato (estado, recibos) va **solo al correo registrado**. | Decisiones 60–62: sin cuenta, el correo es el canal confiable; nada se revela en pantalla (regla 8). |
| 66 | "Informar transferencia" crea el pago `por_confirmar` solo si la identificación calza con **exactamente un grupo** con cuota del año activo; si no, no guarda nada (misma respuesta). Rate limit 5/min por IP. | Evita asignar transferencias a la familia equivocada. |
| 67 | "Consultar mi cuota" envía como máximo **un correo cada 10 minutos por dirección** (además del rate limit por IP), con el estado, las transferencias por validar, los datos de la cuenta para transferir y los recibos PDF adjuntos. | Evita usar el formulario para inundar el correo de un tercero. |
| 68 | El personal puede registrar como pago confirmado una **transferencia que ya vio en la cartola** (con su n.° de operación), además de efectivo y POS. | Pregunta abierta 11: "ambos caminos permitidos". |
| 69 | Índice único (`medio`, `nro_comprobante`): si se vuelve a informar un n.° de operación **rechazado de la misma cuota**, se **reabre** ese pago (vuelve a `por_confirmar` con el nuevo monto y fecha) en vez de crear otro. En cualquier otro caso de duplicado se rechaza. Los comprobantes se normalizan (sin espacios, en mayúsculas). | Resuelve el conflicto planteado en el plan (punto 2). |
| 70 | Un pago solo se confirma (o se registra confirmado) si: la cuota no está exenta, el grupo no está eliminado, **hay al menos un apoderado vigente validado** (`activo` o `importado`, regla 11) y el monto **no supera el saldo** (§8). Con el saldo en cero, la ficha ya no muestra el formulario de pago. | Reglas 2, 3, 11 y §8. |
| 71 | Anular: solo administrador, con motivo, y solo pagos **confirmados** (los por confirmar se rechazan). No se puede anular un pago que tiene devoluciones asociadas. Queda auditado (`anular_pago`). Los pagos y las devoluciones lanzan excepción si se intenta borrarlos. | Regla 4 y regla 6. |
| 72 | Devolución: siempre asociada a un pago confirmado y vigente de la cuota; no puede superar lo que queda por devolver de ese pago ni el total pagado. Medio: efectivo o transferencia. La registra el personal (§5). | §6.1 (`devoluciones.pago_id`). |
| 73 | Unión de grupos: los pagos **y devoluciones** de la cuota del origen pasan a la del destino; se recalculan ambas. Si queda **exceso**, la ficha muestra una alerta permanente ("Hay un exceso pagado…") hasta que se registre la devolución, y el formulario de devolución propone el monto del exceso. | Regla 9 y §14 ("exige devolución"). |
| 74 | Correos (en cola): **recibo de pago** con el PDF adjunto (también sirve como "transferencia confirmada"), **transferencia rechazada** con el motivo y el enlace para reinformarla, y **estado de cuota**. Se envían a todos los correos de los apoderados vigentes del grupo. Sin RUT ni teléfono. | §11. |
| 75 | El recibo PDF (A5, dompdf) usa la fuente **Helvetica** de PDF en vez de DejaVu: cubre el español y pesa ~2 KB en vez de ~1 MB. Número de recibo `R-` + id del pago. Lo descarga el personal desde la ficha. | Correos livianos. |
| 76 | Cuadre diario: por **fecha de confirmación** (no por fecha de pago) en el rango elegido, totales por medio y por usuario que registró/confirmó; aparte, anulaciones y devoluciones del período y el **efectivo esperado en caja** (efectivo recibido − devoluciones en efectivo). | §10; es lo que la persona tiene en caja ese día. |
| 77 | `pagos.pedido_libros_id` existe desde ya, pero su FK se agrega en la fase 5; el CHECK "exactamente uno de cuota o pedido" ya está activo (MySQL 8). Hay otro CHECK con `monto > 0` en pagos y devoluciones. | §6.1. |

## Fase 5 — Libros

| # | Decisión | Motivo |
|---|---|---|
| 78 | **Compra pública por enlace firmado.** El formulario "Comprar libros" (`/libros`) identifica al apoderado igual que los otros formularios (correo registrado + documento si lo tiene) y responde siempre lo mismo. Al correo registrado llega un **enlace firmado y temporal (60 min)** por grupo, o el motivo por el que aún no puede comprar, más el estado de sus pedidos. La página del enlace muestra nombre y nivel de los hijos para elegir libros: es la única pantalla pública con datos y solo la abre quien controla el correo registrado. | Sin cuenta no hay otra forma de elegir libros por hijo sin mostrar datos a cualquiera (amplía la decisión 62). |
| 79 | El enlace usa `URL::temporarySignedRoute` (firma con `APP_KEY`, sin tabla de tokens). El componente guarda grupo y vencimiento como `#[Locked]`: las acciones Livewire posteriores no pueden cambiar de grupo ni extender el plazo. La página va con `Cache-Control: no-store, private`, `throttle:30,1`, y el formulario con 5 intentos por minuto por IP y 1 correo por dirección cada 10 minutos. | Mínimo privilegio y anti-enumeración. |
| 80 | El personal también compra **en nombre del apoderado** desde la ficha (§5), con las mismas reglas (cuota pagada o exenta y compra abierta). `creado_por` queda nulo cuando lo crea el apoderado por el enlace. | §5 "Comprar libros: Sí (en su nombre)". |
| 81 | Un pedido puede tener **abonos parciales**: sigue `pendiente_pago` hasta cubrir el total y no se acepta pagar por sobre el saldo. Si se anula un pago y deja de cubrir el total, vuelve a `pendiente_pago` (salvo que ya esté `entregado`). | Regla 5; misma lógica que la cuota. |
| 82 | **Anular pedido**: lo puede hacer el personal, con motivo y auditoría (`anular_pedido`), solo si no tiene pagos vigentes ni por confirmar (primero el administrador anula los pagos o se rechazan las transferencias). No hay devoluciones de pedidos: la tabla `devoluciones` es de cuotas (§6.1). Los pedidos llevan SoftDeletes + motivo por la regla 6, pero la app no los elimina: los anula. | Conservador con el dinero; respeta el modelo de §6.1. |
| 83 | Unicidad (hijo, libro) entre pedidos no anulados: se valida en la aplicación con bloqueo del grupo (`lockForUpdate`) para evitar carreras; además hay un índice único dentro del mismo pedido. Se valida que el hijo sea del grupo, tenga nivel, y que el libro sea del año activo, de su nivel y esté activo. | §6.1. |
| 84 | **Pagos de pedidos** reutilizan `PagoService` (cuota o pedido como destino): mismos medios, comprobantes únicos, regla 11 (apoderado validado), bandeja de transferencias, recibo PDF y cuadre. En "Informar transferencia" se elige el concepto (cuota o pedido de libros); si es libros, se imputa al **pedido pendiente más antiguo** del grupo. La FK `pagos.pedido_libros_id` es RESTRICT. | Reutilizar la lógica ya probada; §3 "mismos medios que la cuota". |
| 85 | Correos de libros: **pedido creado** (detalle, total y cómo pagar), **pedido pagado** y el **recibo** de cada pago. En el detalle del pedido el hijo aparece solo con su **primer nombre** más nivel y asignatura. | §11 y minimización. |
| 86 | Al **unir grupos**, los pedidos del origen pasan al destino (sus pagos los siguen). | Regla 9: todo lo del grupo sigue a los hijos. |
| 87 | **Cursos 2027** (pendiente de fases anteriores): pantalla de administrador para crear cursos por nivel en el año activo (nombre único por nivel, sin distinguir mayúsculas) y **asignación masiva** a los hijos del nivel (por defecto, los que no tienen curso). Solo se asignan hijos del mismo nivel del curso; una entrada de auditoría `asignar_curso` con cantidad e ids. | §10. |
| 88 | **Consolidado de libros** por nivel, curso ("Curso pendiente" si no tiene) y asignatura, con libros pagados/entregados y pendientes de pago (sin anulados) y monto pagado. Lo ve todo el personal porque no tiene datos personales; la exportación a Excel queda auditada (`exportar`, `consolidado_libros`). | §10 Reportes. |
| 89 | Catálogo editable solo por el administrador (precio y si se ofrece), auditado por el observer. Cambiar un precio no afecta pedidos ya creados (precio copiado). El seed del catálogo es idempotente y no pisa precios editados. | §7.6, §10. |
| 90 | En desarrollo (`DesarrolloSeeder`) la compra de libros parte **abierta** y "Apoderado Demo" tiene la cuota pagada y hijos en kínder y 3° medio. En producción la base sigue con la compra cerrada (decisión 12). | Probar a mano sin pasos previos. |

## Fase 6 — Cierre

| # | Decisión | Motivo |
|---|---|---|
| 91 | **"Mis datos" sin cuenta** (`/mis-datos`): formulario público para los seis derechos, identificado como los demás (correo registrado + documento si lo tiene), con respuesta genérica en pantalla. Acuse y respuesta van solo al correo registrado. "Descargar mis datos (JSON)" se cumple con el JSON **adjunto a la respuesta** de acceso/portabilidad, no con descarga directa. | Decisiones 60 y 62: sin cuenta, el correo registrado es el canal confiable. |
| 92 | Tabla `solicitudes_derechos` según §6.1, con estado `pendiente`/`respondida`, `respondida_por` y el **detalle cifrado** (texto libre del titular). El plazo se calcula al crear (`plazo_respuesta_derechos_dias`, 30 por defecto). Solo el administrador ve la bandeja; el panel muestra pendientes y vencidas. | §10, §12. |
| 93 | El correo de respuesta con los datos del titular implementa `ShouldBeEncrypted`: el JSON (que incluye RUT y teléfono) viaja cifrado en la tabla `jobs`. | Evitar datos personales en claro fuera de las columnas cifradas. |
| 94 | **Supresión**: al responder, el administrador puede anonimizar al titular en ese momento (irreversible; montos intactos). Los hijos se anonimizan solo si en el grupo no queda otro apoderado con datos (el otro padre). Rectificación, oposición y bloqueo se resuelven caso a caso y se responden con texto. | Lo más protector sin romper la contabilidad ni los datos de terceros. |
| 95 | **Retención**: "actividad" = la fecha más reciente entre creación/eliminación del grupo, creación de cuotas y pedidos, pagos (de cuota o de libros) y devoluciones. Se anonimizan los grupos (incluidos los eliminados) sin actividad hace más de `retencion_anios`. Un apoderado se anonimiza solo si **todos** sus grupos quedan anonimizados. También se limpian IP/navegador de sus consentimientos, los datos de sus solicitudes de corrección y el detalle de sus solicitudes de derechos. Se marca `anonimizado_at` (grupo y apoderado), con una sola auditoría `anonimizar` por grupo, sin datos personales. | §12. |
| 96 | `cpp:retencion` se programa el **1 de marzo a las 03:00** (anual), antes del inicio del año escolar. | §12 "programado anual"; fecha conservadora. |
| 97 | **Respaldos**: `docker/backup.sh` corre dentro del contenedor `app`/`scheduler` (trae `mysqldump` y `age`), todos los días a las 02:30. Lee la configuración del entorno o de `.env`, pasa la contraseña por `MYSQL_PWD` (no en la línea de comandos), escribe con `umask 077` y en un archivo `.parcial` que solo se renombra si todo salió bien, y **se niega a respaldar sin clave pública**. Rotación por antigüedad (`BACKUP_RETENTION_DAYS`, 30). | §12. |
| 98 | **Recaudación por nivel/curso** cuenta **alumnos** según el estado de la cuota de su grupo (al día, parcial, pendiente), no pesos: la cuota es del grupo y sumar montos por curso contaría dos veces a los hermanos. Los pesos se muestran en los totales del año (cuotas netas de devoluciones, libros). | Regla 4: la cuota es del grupo. |
| 99 | **Morosos**: código del grupo, estado, saldo, apoderados vigentes con su correo y niveles/cursos de los hijos (sin nombres de alumnos, RUT ni teléfono). Verlo queda auditado (`ver_listado`); **exportarlo es solo del administrador**. Recaudación y devoluciones los exporta cualquier miembro del personal. Toda exportación queda auditada. | §10, §12 (vistas de listados completos). |
| 100 | Los errores de base de datos se registran en el log **sin los valores** (solo código y SQL con `?`), porque el mensaje de `QueryException` los incluiría. | §12 Logs. |
| 101 | **Cobertura**: no se instaló un driver de cobertura (pcov/xdebug) porque no está en el stack declarado. El resumen de cobertura (`docs/COBERTURA.md`) mapea los tests a las reglas y requisitos. Para medir líneas, basta agregar `pcov` a `docker/php/Dockerfile` y correr `pest --coverage` (requiere aprobación). | PROMPT: no instalar paquetes fuera del stack sin preguntar. |

## Ajustes posteriores

| # | Decisión | Motivo |
|---|---|---|
| 102 | Interruptor **`CPP_EXIGIR_2FA`** (por defecto `true`). Con `false` no se pide el código al entrar ni se obliga a configurar la verificación en dos pasos; sin aviso en el panel (pedido del product owner). Los secretos 2FA ya configurados se conservan, así que al volver a `true` todo sigue funcionando. Los tests fijan `true`. | Pedido del product owner para uso local por ahora. §12 exige 2FA: debe volver a `true` antes de publicar el sistema. |
| 103 | **Instalador para Windows** (`instalar.ps1`, idempotente: sirve para instalar y actualizar). Instala con `APP_ENV=local` porque `production` fuerza HTTPS y en un PC local se usa http. En modo "uso real" deja `APP_DEBUG=false`, contraseñas de base de datos aleatorias, sin datos demo (nuevo interruptor `CPP_DATOS_DEMO`), genera la clave de respaldos y crea el primer administrador. | Pedido de despliegue en otro PC. |
| 104 | nginx resuelve `app` con el DNS interno de Docker (`resolver 127.0.0.11`): al recrearse el contenedor `app` (actualización) cambia su IP y nginx devolvía 502 con la IP en caché. Detectado al probar el instalador. | Robustez de las actualizaciones. |
| 105 | **Dos entradas**: nginx escucha en `:80` (interna: login y panel) y `:8081` (pública: solo formularios de apoderados, Livewire y `/up`). La entrada se pasa a PHP como parámetro FastCGI `CPP_ENTRADA` (no cabecera, no falsificable) y el middleware global `EntradaPublica` responde 404 a todo lo demás, incluso con sesión iniciada; también bloquea subir archivos a Livewire. La portada pública no muestra el enlace de ingreso del personal. | Publicar en internet solo lo que usan los apoderados. |
| 106 | **Publicación en este PC**: Cloudflare Tunnel (contenedor `cloudflared`, perfil `tunel`) conectado solo a `nginx:8081`; Tailscale Serve publica la entrada interna (`127.0.0.1:APP_PORT`) con HTTPS dentro de la red privada. `publicar.ps1` pasa la instalación a `APP_ENV=production`, cookies seguras, `TRUSTED_PROXIES=172.16.0.0/12` (red de Docker) y `APP_BIND=127.0.0.1`. Con el panel fuera de internet, mantener `CPP_EXIGIR_2FA=false` (decisión 102) es un riesgo acotado a quien ya está en la red Tailscale. Los enlaces de los correos usan `APP_URL` (dominio público), así que los avisos a administradores llevan a la dirección pública, donde el panel no existe: se abren por Tailscale. | Pedido del product owner. |
| 107 | `instalar.ps1` acepta `-Proyecto`, `-PuertoDB` y `-PuertoCorreo` para tener en el mismo PC una instalación de desarrollo y otra real con contenedores y volúmenes separados (`COMPOSE_PROJECT_NAME` en `.env`). | Convivencia de instalaciones. |
| 108 | **Corrección**: `TRUSTED_PROXIES` se leía con `env()` en `bootstrap/app.php`, que en las peticiones web se evalúa antes de cargar el `.env`, así que llegaba vacío: detrás de Cloudflare todos los apoderados compartían la IP del contenedor del túnel (y un mismo límite de intentos), y la app no detectaba HTTPS detrás de Tailscale. Ahora se lee de `config/trustedproxy.php`. | Detectado al publicar el demo por Tailscale. |
