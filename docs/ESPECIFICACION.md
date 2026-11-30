# Especificación técnica — Sistema de Cuotas Centro de Padres 2027

Versión 1.0 · 30-11-2026 · Aprobada por el product owner.

## 1. Objetivo

Aplicación web para que el Centro de Padres (CdP) controle la cuota anual de padres y apoderados del año escolar 2027 y, cuando la cuota esté pagada, permita comprar los libros escolares a través del comité.

## 2. Decisiones del product owner (cerradas)

| Tema | Decisión |
|---|---|
| Responsable de los datos | Centro de Padres |
| A quién se asocia la cuota | A los hijos, agrupados en un **grupo familiar** (grupo de hermanos). Da lo mismo quién sea el apoderado. |
| Monto | **$12.000 por grupo de hermanos por año**, no por hijo |
| Padres separados | Una sola cuota de $12.000 por grupo de hermanos, aunque tengan apoderados distintos |
| Pago doble (padres separados que pagaron ambos) | Se devuelve el exceso |
| Medios de pago | Efectivo, POS débito, POS crédito, transferencia |
| Validación de transferencias | La valida un ejecutivo contra la cartola |
| Libros 4° medio | No compra libros |
| Cobro en línea (Webpay, etc.) | Fuera de alcance |

## 3. Supuestos por defecto (preguntas abiertas no bloqueantes)

Implementar así y dejarlos configurables o fáciles de cambiar. Están listados en `docs/PREGUNTAS_ABIERTAS.md`.

- Se aceptan abonos parciales.
- Estado `exenta` existe; solo un administrador puede marcar una cuota como exenta, con motivo.
- El comprobante es un recibo interno enviado por correo (no boleta SII).
- RUT obligatorio para activar la cuenta. Se permite tipo de documento `pasaporte`/`otro` para extranjeros.
- Las solicitudes de corrección las aprueba un administrador.
- Un apoderado que se autorregistra queda `pendiente_validacion` hasta que un ejecutivo lo valida.
- Para un hijo nuevo basta el nombre; nivel y curso pueden quedar pendientes.
- Los libros se eligen por asignatura (no paquete obligatorio) y se pagan por el sistema con los mismos medios que la cuota.
- El curso "Green" es Prekínder.
- Retención de datos: 5 años desde el último pago (parámetro).

## 4. Stack

| Capa | Tecnología |
|---|---|
| Lenguaje | PHP 8.3 |
| Framework | Laravel 11 |
| UI | Blade + Livewire 3 + Tailwind CSS (mobile first) |
| Auth | Laravel Breeze (Livewire) + Laravel Fortify para 2FA TOTP |
| BD | MySQL 8, InnoDB, utf8mb4_unicode_ci |
| Excel | maatwebsite/excel |
| PDF de recibos | barryvdh/laravel-dompdf |
| Colas | driver `database` + worker en contenedor |
| Correo | SMTP configurable; Mailpit en desarrollo |
| Tests | Pest |
| Despliegue | Docker Compose: `nginx`, `app` (php-fpm), `worker`, `scheduler`, `mysql`, `mailpit` (solo dev) |

Sin SPA, sin microservicios. Interfaz completa en español de Chile. Zona horaria `America/Santiago`. Montos en pesos enteros (`INT UNSIGNED`), nunca `FLOAT`. Formato de miles con punto: `$12.000`.

## 5. Roles y permisos

Roles: `apoderado`, `ejecutivo`, `administrador`. Implementar con Policies y Gates de Laravel (no hace falta un paquete de permisos).

| Acción | Apoderado | Ejecutivo | Administrador |
|---|---|---|---|
| Registrarse y agregar sus hijos | Sí | Sí (en su nombre) | Sí |
| Ver datos, cuota y pedidos | Solo su grupo familiar | Todos | Todos |
| Solicitar corrección de sus datos | Sí | Sí | Sí |
| Informar una transferencia | Sí | Sí | Sí |
| Registrar pagos efectivo/POS | No | Sí | Sí |
| Validar o rechazar transferencias | No | Sí | Sí |
| Anular un pago | No | No | Sí, con motivo |
| Registrar devoluciones | No | Sí | Sí |
| Editar apoderados e hijos, asignar nivel/curso | No | Sí | Sí |
| Unir grupos familiares | No | Sí | Sí |
| Validar apoderados autorregistrados | No | Sí | Sí |
| Soft delete y restaurar | No | Sí, con motivo | Sí |
| Aprobar solicitudes de corrección y cambios de apoderado | No | No | Sí |
| Marcar cuota exenta | No | No | Sí |
| Comprar libros | Sí, si la cuota está pagada | Sí (en su nombre) | Sí |
| Precios, monto de cuota, niveles, cursos, usuarios | No | No | Sí |
| Importar Excel | No | No | Sí |
| Exportar listados con datos personales | No | No | Sí (queda auditado) |

Ejecutivo y administrador deben tener 2FA activo para acceder al panel (middleware que obliga a configurarlo).

## 6. Modelo de datos

Todas las tablas de negocio llevan `created_at`, `updated_at`. Las marcadas con (SD) usan `SoftDeletes` más `deleted_by` y `delete_reason`.

### 6.1 Tablas

**anios_escolares**: `id`, `anio` (SMALLINT, único), `monto_cuota` (INT), `activo` (bool, solo uno activo), `abre_compra_libros` (bool).

**niveles**: `id`, `codigo` (único: `PK`, `K`, `1`…`12`), `nombre` ("Prekínder", "Kínder", "1° básico"… "8° básico", "1° medio"… "4° medio"), `orden` (SMALLINT). Seed fijo. Los códigos 9–12 corresponden a 1°–4° medio.

**cursos**: `id`, `anio_escolar_id`, `nivel_id`, `nombre` (nombre de fantasía: "Poplar", "Kinder Blue"…), único (`anio_escolar_id`, `nivel_id`, `nombre`).

**grupos_familiares** (SD): `id`, `codigo` (string corto legible, p. ej. `GF-00123`, único), `notas` (TEXT nullable, uso interno).

**apoderados** (SD):
- `id`, `user_id` (nullable, FK users)
- `tipo_documento` ENUM(`rut`,`pasaporte`,`otro`) default `rut`
- `documento_cifrado` (TEXT nullable, cast `encrypted`)
- `documento_hash` CHAR(64) nullable UNIQUE — HMAC-SHA256 del documento normalizado con la clave `APP_HASH_KEY` (no la `APP_KEY`)
- `nombre` VARCHAR(150)
- `telefono_cifrado` (TEXT nullable, cast `encrypted`)
- `email` VARCHAR(190) nullable, índice (no único: hay correos compartidos)
- `estado` ENUM(`importado`,`pendiente_validacion`,`activo`,`inactivo`)

**hijos** (SD): `id`, `grupo_familiar_id` (FK, NOT NULL), `nombre` VARCHAR(150), `nivel_id` (nullable = nivel pendiente), `curso_id` (nullable = curso pendiente). No se guarda RUT, fecha de nacimiento, sexo ni domicilio del alumno.

**apoderado_hijo**: `id`, `apoderado_id`, `hijo_id`, `anio_escolar_id`, `vigente_desde` DATE, `vigente_hasta` DATE nullable, `motivo_cierre` nullable. Un hijo puede tener más de un vínculo vigente (padre y madre separados ven el mismo grupo).

**cuotas**: `id`, `grupo_familiar_id`, `anio_escolar_id`, `monto` INT, `estado` ENUM(`pendiente`,`parcial`,`pagada`,`exenta`), `motivo_exencion` nullable. UNIQUE (`grupo_familiar_id`, `anio_escolar_id`).

**pagos**: `id`, `cuota_id` nullable, `pedido_libros_id` nullable (exactamente uno de los dos), `monto` INT, `medio` ENUM(`efectivo`,`pos_debito`,`pos_credito`,`transferencia`), `estado` ENUM(`por_confirmar`,`confirmado`,`rechazado`), `fecha_pago` DATETIME, `nro_comprobante` nullable (voucher POS o n° operación), `informado_por` (user nullable), `confirmado_por` (user nullable), `confirmado_at`, `motivo_rechazo`, `anulado_at`, `anulado_por`, `motivo_anulacion`. UNIQUE (`medio`, `nro_comprobante`) para no duplicar transferencias o vouchers (NULL permitido para efectivo).

**devoluciones**: `id`, `cuota_id`, `pago_id` (pago de origen), `monto`, `medio`, `fecha`, `autorizado_por`, `motivo`.

**libros_catalogo**: `id`, `anio_escolar_id`, `nivel_id`, `asignatura` ENUM(`matematicas`,`lenguaje`), `precio` INT, `activo`. UNIQUE (`anio_escolar_id`, `nivel_id`, `asignatura`).

**pedidos_libros** (SD): `id`, `grupo_familiar_id`, `anio_escolar_id`, `estado` ENUM(`pendiente_pago`,`pagado`,`entregado`,`anulado`), `total` INT, `creado_por`.

**pedido_items**: `id`, `pedido_libros_id`, `hijo_id`, `libro_catalogo_id`, `precio_unitario` (copiado al crear el pedido). UNIQUE (`hijo_id`, `libro_catalogo_id`) entre pedidos no anulados (validar en aplicación).

**solicitudes_correccion**: `id`, `apoderado_id` (el registrado), `solicitante_nombre`, `solicitante_email`, `datos_propuestos` JSON, `motivo`, `tipo` ENUM(`correccion_datos`,`cambio_apoderado`), `estado` ENUM(`pendiente`,`aprobada`,`rechazada`), `revisado_por`, `revisado_at`, `comentario_revision`.

**users**: tabla estándar de Laravel + `rol` ENUM(`apoderado`,`ejecutivo`,`administrador`), columnas de 2FA de Fortify, `ultimo_acceso_at`.

**consentimientos**: `id`, `apoderado_id`, `version_politica` (string), `aceptado_at`, `ip`, `user_agent`.

**solicitudes_derechos**: `id`, `apoderado_id`, `tipo` ENUM(`acceso`,`rectificacion`,`supresion`,`oposicion`,`portabilidad`,`bloqueo`), `detalle`, `estado`, `plazo_respuesta` DATE, `respondida_at`, `respuesta`.

**auditoria**: `id`, `user_id` nullable, `accion` (string: `crear`, `editar`, `eliminar`, `restaurar`, `exportar`, `importar`, `unir_grupos`, `anular_pago`, `ver_listado`…), `entidad`, `entidad_id`, `cambios` JSON (antes/después, **sin** valores de campos cifrados: solo indicar que cambiaron), `ip`, `created_at`. Solo inserción; nunca se edita ni borra desde la app.

**parametros**: `clave`, `valor` (p. ej. `retencion_anios`=5, `version_politica_vigente`).

### 6.2 Reglas que garantiza el modelo

- Una cuota por grupo familiar y año (índice único).
- El "número de hijos" de un apoderado no se guarda: se calcula con los vínculos vigentes.
- Total pagado de una cuota = suma de pagos `confirmado` no anulados − suma de devoluciones.
- El estado de la cuota se recalcula en un servicio (`CuotaService::recalcular`) dentro de la misma transacción en que se confirma, rechaza o anula un pago, o se registra una devolución. `pagada` si total ≥ monto; `parcial` si 0 < total < monto; `pendiente` si 0. `exenta` no se recalcula.

## 7. Reglas de negocio

1. **Cuota**: al crear un grupo familiar para el año activo se crea su cuota con el `monto_cuota` del año.
2. **Pagos efectivo/POS**: los registra un ejecutivo y nacen `confirmado`. Voucher obligatorio para POS.
3. **Transferencias**: las informa el apoderado (o un ejecutivo) con fecha, monto y n° de operación; nacen `por_confirmar`. Un ejecutivo las confirma o rechaza (con motivo) desde una bandeja de "Transferencias por validar". Mientras no estén confirmadas no cuentan.
4. **Anulación**: solo administrador, con motivo. Nunca se borra un pago.
5. **Libros**: el botón "Comprar libros" aparece solo si la cuota del año está `pagada` o `exenta` y `abre_compra_libros` está activo. Para cada hijo con `nivel_id` se listan los libros de su nivel; un hijo sin nivel muestra "Nivel pendiente". Un pedido nace `pendiente_pago`; pasa a `pagado` cuando la suma de sus pagos confirmados cubre el total.
6. **Catálogo 2027 (seed)**:

   | Nivel | Matemáticas | Lenguaje |
   |---|---|---|
   | PK, K | 23070 | 23070 |
   | 1 a 10 (1° básico a 2° medio) | 38020 | 38020 |
   | 11 (3° medio) | — | 28090 |
   | 12 (4° medio) | — | — |

7. **Detección de apoderado existente**: al registrar, normalizar el documento (RUT sin puntos, con guion, DV en mayúscula), calcular su hash y buscar. Si no hay coincidencia, buscar por email. Si existe: **no revelar ningún dato**; mostrar "Este documento ya está registrado" y ofrecer "Solicitar corrección", que crea una `solicitud_correccion` y envía un correo al email registrado del apoderado y a los administradores. Aplicar rate limit a esta búsqueda (5 por minuto por IP) para evitar enumeración.
8. **Cambio de apoderado**: al aprobar una solicitud `cambio_apoderado`, cerrar los vínculos anteriores (`vigente_hasta`, `motivo_cierre`) y crear los nuevos. La cuota y los pedidos se quedan en el grupo familiar: si ya estaba pagada, el nuevo apoderado la ve pagada.
9. **Unir grupos familiares** (padres separados): el ejecutivo elige un grupo destino y uno origen. Los hijos y vínculos del origen pasan al destino; los pagos de la cuota del origen se reasignan a la cuota del destino; se recalcula. Si el total supera el monto, el sistema muestra el exceso y pide registrar la **devolución**. El grupo origen queda soft-deleted. Todo en una transacción y auditado.
10. **Soft delete**: ninguna eliminación física desde la UI. Toda eliminación pide motivo.
11. **Autorregistro**: el apoderado queda `pendiente_validacion`; puede ver su cuota e informar transferencias, pero un ejecutivo debe validarlo para que se puedan confirmar pagos a su grupo.

## 8. Validaciones

- RUT chileno: módulo 11, acepta `12.345.678-5`, `12345678-5`, `123456785`; guarda normalizado `12345678-5`.
- Teléfono: normalizar a `+569XXXXXXXX`. Aceptar 9 dígitos que empiezan con 9, 11 dígitos que empiezan con 569, o con `+`. Lo demás se rechaza en formularios.
- Email: `email:rfc,dns` en formularios; en la importación solo `rfc`.
- Montos: enteros > 0. Un abono no puede dejar el total por sobre el monto de la cuota (salvo en la unión de grupos, que genera devolución).

## 9. Importación inicial de Excel

Comando `php artisan cpp:importar {archivos*} --anio-origen=2026 --anio-destino=2027 --dry-run` y pantalla equivalente para el administrador.

### 9.1 Formato de entrada

Tres archivos (`REGISTRO_ESCOLAR_PREBASICA.xlsx`, `REGISTRO_ESCOLAR_BASICA.xlsx`, `REGISTRO_ESCOLAR_MEDIA.xlsx`), una hoja, encabezado en fila 1. Columnas (índice base 0):

| Col | Encabezado | Uso |
|---|---|---|
| 0 | Nro. Matr. | Ignorar |
| 1 | Nombres y Apellidos | Nombre del hijo |
| 2 | R.U.T | **Solo en memoria** para deduplicar alumnos; no se guarda |
| 3–6 | Sexo, fecha nacimiento | Ignorar |
| 7 | Curso | Nivel 2026 y nombre de curso |
| 8–12 | Local, fecha matrícula, domicilio | Ignorar |
| 13 | Apoderado | Nombre del apoderado |
| 14 | Fono | Teléfono (puede venir como float, con 56, vacío o con dos números) |
| 15 | Email Apoderado | Email |
| 16 | Domicilio Apoderado | Ignorar |
| 17–18 | Día, Mes (retiro) | Si hay valor, el alumno se retiró |
| 19 | Motivo | Si hay valor, el alumno se retiró ("cambio de colegio", "cambio de curso") |
| 20 | Observación | **Ignorar siempre** (contiene datos de terceros e información judicial) |

### 9.2 Reglas de importación

1. Descartar filas sin nombre y filas con retiro (col 17 o 19 con valor).
2. Si un RUT de alumno aparece más de una vez, quedarse con la fila sin retiro (casos de cambio de curso).
3. Mapear curso a nivel 2026 con expresiones regulares tolerantes a espacios dobles y "°":
   - `Green` → PK
   - `Kinder …` → K
   - Empieza con número `N` (p. ej. `1° Básico Araucaria`, `6  Apple Tree`, `9° Poplar`, `12° Shamrock`) → nivel `N`
   - Nombre de fantasía = el texto tras quitar número, "°", "básico/Básico" y la letra de sección suelta, recortado.
4. Proyectar nivel 2027: PK→K, K→1, N→N+1; nivel 12 egresa y **no se importa**. `curso_id` 2027 queda nulo (el colegio aún no define cursos 2027); `nivel_id` queda con el nivel proyectado.
5. Agrupar alumnos por email del apoderado en minúsculas y sin espacios → un apoderado y un grupo familiar por email. Sin email: agrupar por nombre normalizado del apoderado.
6. Si un mismo email aparece con dos nombres de apoderado distintos, importar ambos apoderados vinculados al mismo grupo y marcar el caso para revisión.
7. Apoderados importados: `estado = importado`, sin documento.
8. Crear la cuota 2027 de cada grupo.
9. Generar un informe (pantalla + CSV descargable solo para admin) con: totales leídos, descartados por retiro, duplicados resueltos, egresados, grupos creados, hijos por nivel 2027, emails compartidos, emails vacíos, teléfonos no normalizables.
10. Los Excel subidos por la UI se procesan desde `storage/app/private/import` y **se borran al terminar**. Nunca se versionan.
11. `--dry-run` hace todo dentro de una transacción y la revierte, mostrando el informe.

Valores esperados con los archivos de noviembre 2026 (para test de humo): 860 filas con nombre, 827 alumnos vigentes únicos, unos 759 hijos proyectados a 2027 tras egresar 12°, unos 600 grupos familiares.

## 10. Pantallas

**Públicas**: inicio con explicación y política de privacidad; registro; activación de cuenta por enlace (token de un solo uso, 72 h); login; recuperar contraseña; formulario "Solicitar corrección".

**Apoderado** (mobile first):
- Mi familia: hijos con nivel/curso, apoderados vinculados.
- Mi cuota: estado, abonos, botón "Informar transferencia", descarga de recibos PDF.
- Libros: catálogo por hijo, carrito, pedido, estado del pedido.
- Mis datos: ver y corregir datos de contacto, descargar mis datos (JSON), ejercer derechos (acceso, rectificación, supresión, oposición, portabilidad, bloqueo).

**Ejecutivo**:
- Buscador por nombre de apoderado, nombre de hijo, documento o código de grupo.
- Ficha de grupo familiar: hijos, apoderados, cuota, pagos, pedidos, acciones (registrar pago, unir grupo, editar, soft delete, devolución).
- Bandeja de transferencias por validar.
- Bandeja de apoderados por validar.
- Cuadre diario: totales por medio de pago y por usuario que registró, para un rango de fechas.

**Administrador**: todo lo anterior más importación, solicitudes de corrección, parámetros (año activo, monto cuota, apertura de libros, retención, versión de política), catálogo de libros, niveles/cursos 2027 y asignación masiva de curso por nivel, usuarios y roles, papelera (registros soft-deleted con restaurar), auditoría con filtros, solicitudes de derechos.

**Reportes** (exportables a Excel, cada exportación queda auditada): recaudación por nivel/curso, morosos, pedidos de libros consolidados por nivel/curso y asignatura (para encargar a la editorial), devoluciones.

## 11. Correos (en cola)

Activación de cuenta, solicitud de corrección recibida (al apoderado registrado y a admins), resolución de la solicitud, recibo de pago, transferencia confirmada/rechazada, pedido de libros creado y pagado. Todos con texto plano + HTML simple, remitente configurable, sin datos sensibles innecesarios en el cuerpo (no incluir RUT ni teléfono).

## 12. Protección de datos (Ley 19.628 modificada por Ley 21.719)

La Ley 21.719 entrará en vigencia en 2027 (el Congreso aprobó postergarla al 15-10-2027). El sistema debe cumplirla desde el inicio.

- **Minimización**: del hijo solo nombre, nivel y curso. Columnas extra de los Excel nunca se persisten.
- **Consentimiento y transparencia**: política de privacidad versionada (`resources/views/legal/privacidad-v1.blade.php`, texto placeholder marcado como "PENDIENTE DE REVISIÓN LEGAL"). Al activar cuenta o registrarse se registra el consentimiento. Si cambia la versión, pedir nueva aceptación en el siguiente login.
- **Responsable**: el Centro de Padres; mostrarlo en la política y en el pie de página.
- **Cifrado**: documento y teléfono con cast `encrypted`. Búsqueda por documento solo vía `documento_hash`.
- **Seguridad**: HTTPS obligatorio en producción (`URL::forceScheme`), cookies `secure` y `httponly`, bcrypt/argon2, rate limit en login (5/min) y búsquedas, 2FA para personal, cabeceras de seguridad (CSP básica, X-Frame-Options, Referrer-Policy) vía middleware.
- **Confidencialidad**: Policies en todos los modelos; un apoderado nunca ve otro grupo. La detección de duplicados no revela datos.
- **Auditoría**: observer genérico para modelos de negocio + registro explícito de exportaciones, importaciones, uniones de grupos, anulaciones y vistas de listados completos.
- **Derechos del titular**: pantalla "Mis datos" y bandeja admin con plazo de respuesta (30 días corridos por defecto, parametrizable).
- **Retención**: comando programado anual `cpp:retencion` que anonimiza (nombre → "Anonimizado", email/teléfono/documento → null) los grupos sin actividad por más de `retencion_anios`, manteniendo montos para la contabilidad. Con `--dry-run`.
- **Respaldos**: script `docker/backup.sh` con `mysqldump` comprimido y cifrado con `age` (clave pública en `.env`), rotación de 30 días. Documentar cómo restaurar.
- **Logs**: no escribir datos personales en `storage/logs`.

## 13. Despliegue local

- `docker compose up -d` levanta todo; `make setup` (o script) ejecuta `composer install`, `npm ci && npm run build`, `php artisan key:generate`, migraciones y seeders.
- `.env.example` completo y comentado, incluyendo `APP_HASH_KEY`, `BACKUP_AGE_RECIPIENT`, SMTP y `APP_TIMEZONE=America/Santiago`.
- Seeder de desarrollo con datos **ficticios** (Faker es_CL); jamás datos reales en seeders ni tests.
- `README.md` con instalación, primer administrador (`php artisan cpp:crear-admin`), importación, respaldo/restauración y publicación con Cloudflare Tunnel o reverse proxy con certificado.

## 14. Pruebas mínimas (Pest)

- Validador y normalizador de RUT y teléfono.
- Importador con un Excel de prueba **sintético** que reproduzca: retirados, duplicado por cambio de curso, 12° egresado, email compartido, email vacío, teléfonos raros, columna Observación con texto que no debe persistir.
- Una cuota por grupo; dos hijos no generan dos cuotas.
- Recalculo de estado con pagos confirmados, por confirmar, anulados y devoluciones.
- Unión de grupos con exceso → exige devolución y deja la cuota en $12.000 netos.
- Compra de libros bloqueada si la cuota no está pagada; 4° medio sin libros; 3° medio solo lenguaje.
- Duplicado de documento no revela datos y crea la solicitud + correos.
- Policies: un apoderado no puede ver otro grupo; ejecutivo no puede anular pagos.
- Auditoría registra soft delete con motivo.

## 15. Plan por fases

| Fase | Entregable | Criterio de término |
|---|---|---|
| 1. Base | Proyecto Laravel en Docker, auth, roles, 2FA, auditoría, niveles, parámetros, seeders | `docker compose up` + login admin con 2FA |
| 2. Importador | Comando + pantalla + informe | Test del importador verde; dry-run con los Excel reales coincide con valores esperados |
| 3. Apoderados y grupos | Registro, activación, duplicados, solicitudes, cambio de apoderado, unión de grupos, soft delete | Tests de reglas 7–11 verdes |
| 4. Cuotas y pagos | Pagos, transferencias, anulación, devoluciones, recibos, cuadre | Tests de recálculo verdes |
| 5. Libros | Catálogo, pedidos, pago de pedidos, consolidado | Tests de libros verdes |
| 6. Cierre | Mis datos, derechos, retención, respaldos, reportes, README | Suite completa verde y checklist de seguridad revisada |
