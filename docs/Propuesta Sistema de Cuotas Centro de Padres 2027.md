# Propuesta Sistema de Cuotas Centro de Padres 2027

Nov 28, 2026 · @Israel

## Resumen y alcance

Se propone una aplicación web monolítica (Laravel 11 + MySQL 8) desplegada en un servidor local del colegio o del centro de padres, que registra apoderados e hijos para el año 2027, controla la cuota anual de **$12.000 por grupo de hermanos** (la cuota se asocia a los hijos, no a quién sea su apoderado) y, solo cuando la cuota está pagada por completo, habilita la compra de libros a través del comité.

El punto de partida es la carga inicial de los tres Excel de matrícula 2026 (prebásica, básica y media): **827 alumnos vigentes** y unos **655 apoderados** distintos. Proyectando la promoción a 2027 y quitando a los egresados de 12°, quedan unos **759 alumnos y 600 apoderados**, lo que equivale a una recaudación esperada cercana a **$7,2 millones** en cuotas.

Queda dentro del alcance:

- Registro y validación de apoderados e hijos (por un administrador o por el propio apoderado).
- Detección de apoderado ya existente y flujo de corrección por correo (por ejemplo, cuando la tutoría pasa del padre a la madre).
- Registro de pagos de la cuota en efectivo, por POS (débito o crédito) y por transferencia, con pagos parciales.
- Pedido de libros según el curso 2027 de cada hijo.
- Edición y eliminación lógica (soft delete) por parte del administrador o ejecutivo, con bitácora de auditoría.
- Cumplimiento de la normativa de protección de datos personales.

Queda fuera de esta primera versión el cobro en línea (pasarela de pago). Un ejecutivo registra los pagos en efectivo y los hechos en el POS físico y confirma las transferencias contra la cartola.

## Lo que muestran los Excel

Los tres archivos sirven para la carga inicial, pero no tienen el RUT del apoderado, que es justo la clave que pide el sistema. Esto obliga a que cada apoderado complete o confirme su RUT en el primer ingreso.

| Hallazgo | Dato | Impacto en el diseño |
| --- | --- | --- |
| Sin RUT de apoderado | 0 de 860 filas lo traen | La carga inicial agrupa por correo. El RUT queda pendiente y se exige al activar la cuenta. |
| Hermanos | 150 correos aparecen con 2 o más alumnos (313 alumnos) | Confirma la relación 1 apoderado a N hijos y una sola cuota de $12.000. |
| Un correo, dos nombres | 6 correos compartidos por apoderados distintos (por ejemplo, padre y madre) | El correo no puede ser único por sí solo. Se revisan a mano en la carga. |
| Retirados y cambios de curso | 33 filas con motivo de retiro; 4 alumnos repetidos por cambio de curso | Se importan solo los vigentes, tomando el último curso. |
| Teléfonos | 768 con 9 dígitos; 59 vacíos, con prefijo 56 o con dos números | Se normalizan a +56 9 XXXX XXXX y los casos raros quedan para revisión. |
| Correos vacíos | 9 alumnos vigentes | Su apoderado no podrá recibir correos hasta que se complete el dato. |
| Nombres de curso | Texto libre: "9° Poplar", "6  Apple Tree", "Green", "Kinder Blue" | Tabla de cursos con nivel numérico + nombre de fantasía. 9° a 12° = 1° a 4° medio. |
| Columnas que no se necesitan | Fecha de nacimiento, sexo, domicilio, observaciones con terceros autorizados (327 filas) | **No se importan.** El sistema solo guarda nombre y curso del hijo, como pide el requerimiento. |

El último punto es clave para la protección de datos: las observaciones tienen nombres y teléfonos de abuelos y tíos, además de información judicial sobre el cuidado personal. Nada de eso debe entrar al sistema de cuotas.

## Reglas de negocio

**Cuota.** La cuota es de $12.000 por año y se asocia a los hijos, no al apoderado: un grupo de hermanos paga una sola cuota, sin importar cuántos sean ni quién sea su apoderado. Se aceptan abonos parciales en efectivo, por POS (débito o crédito) y por transferencia. La cuota queda **pagada** cuando la suma de los abonos confirmados llega a $12.000. El monto se guarda como parámetro por año, para que 2028 pueda tener otro valor sin tocar el código.

**Libros.** La opción de compra aparece solo si la cuota del año está pagada. Los libros dependen del curso 2027 de cada hijo; un hijo con curso pendiente no puede pedir libros hasta que se le asigne curso.

| Nivel 2027 | Matemáticas | Lenguaje | Total por hijo |
| --- | --- | --- | --- |
| Prekínder y Kínder | $23.070 | $23.070 | $46.140 |
| 1° básico a 2° medio (10°) | $38.020 | $38.020 | $76.040 |
| 3° medio (11°) | No aplica | $28.090 | $28.090 |
| 4° medio (12°) | No aplica | No aplica | Sin libros |

Los precios viven en una tabla de catálogo (nivel, asignatura, año y precio), no en el código. Se asume que el apoderado puede elegir cada libro por separado (por ejemplo, solo Lenguaje).

**Apoderado existente.** Al registrar, el sistema busca por RUT y, como respaldo, por correo. Si encuentra coincidencia, no crea un duplicado ni muestra los datos guardados a quien está registrando. En su lugar crea una *solicitud de corrección* y envía un correo al apoderado registrado y al administrador. El cambio se aplica solo cuando un administrador lo aprueba.

**Cambio de apoderado.** Si los hijos pasan de un apoderado a otro (por ejemplo, del padre a la madre), el vínculo antiguo se cierra con fecha y se crea uno nuevo. La cuota y los pedidos de libros pertenecen al grupo familiar, así que si la cuota ya estaba pagada, el nuevo apoderado la ve pagada y puede comprar libros sin volver a pagar.

**Padres separados.** Los hermanos pagan una sola cuota de $12.000 aunque tengan apoderados distintos. Si cada padre registra a un hijo por separado, un ejecutivo puede **unir los dos grupos familiares** en uno solo; desde ese momento hay una sola cuota y ambos apoderados la ven. La unión queda en la bitácora de auditoría. Si ambos padres ya habían pagado, se devuelve el exceso: el ejecutivo registra la devolución (monto, medio, fecha y quién la autorizó) y el grupo queda con $12.000 pagados.

**Validación de transferencias.** Toda transferencia queda `por confirmar` hasta que un ejecutivo la valida contra la cartola. Mientras no esté validada, no cuenta para la cuota ni habilita la compra de libros.

**Soft delete.** Nada se borra físicamente desde la aplicación. Eliminar marca `deleted_at` y deja registro de quién y por qué. La eliminación definitiva solo ocurre por el procedimiento de retención de datos (ver la sección de protección de datos).

## Arquitectura y stack

La opción más simple de mantener es un monolito con vistas en el servidor: una sola aplicación, una base de datos y un `docker compose up` para levantar todo. No se justifica una SPA separada ni microservicios para unos 600 usuarios.

| Capa | Tecnología | Por qué |
| --- | --- | --- |
| Backend y vistas | Laravel 11 (PHP 8.3) + Blade + Livewire | Autenticación, roles, colas de correo, validación, migraciones y soft delete vienen incluidos. Hay muchos desarrolladores PHP disponibles en Chile para mantenerlo. |
| Base de datos | MySQL 8 (InnoDB, utf8mb4) | Lo pedido. Soporta cifrado de tablas en reposo y claves foráneas. |
| Estilos | Tailwind CSS | Pantallas simples y usables en el celular, que es donde la mayoría de los apoderados entrará. |
| Correo | SMTP del colegio o un servicio transaccional (Brevo, Amazon SES) | Para invitaciones, solicitudes de corrección y comprobantes. |
| Importación y exportación | Laravel Excel | Carga de los Excel de matrícula y reportes de recaudación. |
| Despliegue | Docker Compose: nginx + php-fpm + mysql + worker de colas | Levanta igual en un PC del colegio, un mini servidor o un VPS. |
| HTTPS | Caddy o nginx con certificado (Let's Encrypt, o certificado interno si es solo red local) | Las contraseñas y datos nunca viajan en texto plano. |
| Respaldos | `mysqldump` diario cifrado con `age` o GPG, copia fuera del equipo | Un servidor local se puede perder o robar. |

Si el servidor es "local" pero los apoderados se registran desde su casa, hay que publicarlo en internet (dominio + HTTPS) o usar un túnel como Cloudflare Tunnel. Esto se pregunta al product owner más abajo.

Alternativa equivalente si el equipo prefiere JavaScript: Node.js con NestJS + Prisma + MySQL y un frontend en Next.js. Da más trabajo inicial porque autenticación, roles y colas se arman por separado.

## Modelo de datos MySQL

El modelo separa al apoderado, al hijo y un **grupo familiar** que reúne a los hermanos. La cuota cuelga del grupo familiar y del año, no del apoderado. Así el pago se mantiene cuando cambia el apoderado, y la regla de "$12.000 por grupo de hermanos" queda garantizada por la propia base de datos.

| Tabla | Contenido principal | Notas |
| --- | --- | --- |
| `anios_escolares` | año, monto\_cuota, activo | 2027 con $12.000. |
| `niveles` | código (PK, K, 1–12), nombre, orden | 9–12 = 1° a 4° medio. |
| `cursos` | año, nivel, nombre de fantasía | "Poplar", "Kinder Blue", etc. |
| `apoderados` | RUT, nombre, teléfono, correo, estado | RUT y teléfono cifrados. |
| `hijos` | nombre, curso\_id (puede ser nulo), grupo\_familiar\_id | Nulo = curso pendiente. |
| `apoderado_hijo` | apoderado, hijo, año, desde, hasta, motivo | Historial de tutoría. |
| `cuotas` | grupo familiar, año, monto, estado | Única por grupo familiar y año. |
| `pagos` | cuota, monto, medio (efectivo, POS débito, POS crédito, transferencia), fecha, comprobante, estado de confirmación | Se anulan, nunca se borran. |
| `libros_catalogo` | año, nivel, asignatura, precio | Tabla de precios editable. |
| `pedidos_libros` y `pedido_items` | grupo familiar, hijo, libro, precio unitario | El precio se copia al momento del pedido. |
| `solicitudes_correccion` | apoderado, datos propuestos (JSON), token, estado | Flujo de apoderado existente. |
| `users` | correo, contraseña, rol, apoderado\_id | Cuentas de acceso. |
| `consentimientos` | apoderado, versión de política, fecha, IP | Prueba del consentimiento. |
| `auditoria` | usuario, acción, entidad, cambios, IP, fecha | Quién hizo qué. |
| `grupos_familiares` | id, apoderado actual, notas internas | Reúne a los hermanos. Dueño de la cuota y de los pedidos. |
| `devoluciones` | cuota, pago de origen, monto, medio, fecha, autorizado\_por, motivo | Pago doble de padres separados. Se resta del total pagado. |

El "número de hijos" no se guarda como columna: se calcula contando los vínculos vigentes. Si se guardara, tarde o temprano no coincidiría con los hijos realmente asociados.

Núcleo del esquema:

```sql
CREATE TABLE apoderados (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  rut_cifrado   VARBINARY(255) NULL,          -- cifrado con la clave de la app
  rut_hash      CHAR(64) NULL UNIQUE,         -- HMAC-SHA256 del RUT normalizado, para buscar duplicados
  nombre        VARCHAR(150) NOT NULL,
  telefono_cifrado VARBINARY(255) NULL,
  email         VARCHAR(190) NULL,
  estado        ENUM('importado','activo','pendiente_rut','inactivo') NOT NULL DEFAULT 'importado',
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  deleted_at    TIMESTAMP NULL, deleted_by BIGINT UNSIGNED NULL, delete_reason VARCHAR(255) NULL,
  INDEX (email)
);

CREATE TABLE grupos_familiares (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL
);

CREATE TABLE hijos (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre            VARCHAR(150) NOT NULL,
  curso_id          BIGINT UNSIGNED NULL,     -- NULL = curso pendiente de registro
  grupo_familiar_id BIGINT UNSIGNED NOT NULL, -- hermanos comparten grupo
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, deleted_at TIMESTAMP NULL,
  FOREIGN KEY (curso_id) REFERENCES cursos(id),
  FOREIGN KEY (grupo_familiar_id) REFERENCES grupos_familiares(id)
);

CREATE TABLE apoderado_hijo (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  apoderado_id    BIGINT UNSIGNED NOT NULL,
  hijo_id         BIGINT UNSIGNED NOT NULL,
  anio_escolar_id BIGINT UNSIGNED NOT NULL,
  vigente_desde   DATE NOT NULL,
  vigente_hasta   DATE NULL,                  -- se cierra al cambiar de apoderado
  motivo_cierre   VARCHAR(255) NULL,
  FOREIGN KEY (apoderado_id) REFERENCES apoderados(id),
  FOREIGN KEY (hijo_id) REFERENCES hijos(id)
);

CREATE TABLE cuotas (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  grupo_familiar_id BIGINT UNSIGNED NOT NULL,
  anio_escolar_id   BIGINT UNSIGNED NOT NULL,
  monto             INT UNSIGNED NOT NULL,    -- pesos, sin decimales: 12000
  estado            ENUM('pendiente','parcial','pagada','exenta') NOT NULL DEFAULT 'pendiente',
  UNIQUE KEY uq_cuota (grupo_familiar_id, anio_escolar_id),  -- una cuota por grupo de hermanos y año
  FOREIGN KEY (grupo_familiar_id) REFERENCES grupos_familiares(id)
);

CREATE TABLE pagos (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cuota_id        BIGINT UNSIGNED NOT NULL,
  monto           INT UNSIGNED NOT NULL,
  medio           ENUM('efectivo','pos_debito','pos_credito','transferencia') NOT NULL,
  estado          ENUM('por_confirmar','confirmado','rechazado') NOT NULL DEFAULT 'por_confirmar',
  fecha_pago      DATETIME NOT NULL,
  nro_comprobante VARCHAR(50) NULL,           -- voucher POS o número de operación bancaria
  informado_por   BIGINT UNSIGNED NULL,       -- apoderado que informó la transferencia
  confirmado_por  BIGINT UNSIGNED NULL,       -- ejecutivo que registró o concilió
  confirmado_at   DATETIME NULL,
  anulado_at      DATETIME NULL, anulado_por BIGINT UNSIGNED NULL, motivo_anulacion VARCHAR(255) NULL,
  UNIQUE KEY uq_comprobante (medio, nro_comprobante),  -- evita registrar dos veces la misma transferencia
  FOREIGN KEY (cuota_id) REFERENCES cuotas(id)
);
```

Los montos se guardan como enteros en pesos, nunca como `FLOAT`. El estado de la cuota se recalcula, sumando solo los pagos confirmados, dentro de la misma transacción en que se confirma o anula un pago.

## Roles y permisos

Se proponen tres roles. El apoderado solo ve sus propios datos; el ejecutivo opera el día a día; el administrador además configura y aprueba cambios sensibles.

| Acción | Apoderado | Ejecutivo | Administrador |
| --- | --- | --- | --- |
| Registrarse y agregar sus hijos | Sí | Sí (en su nombre) | Sí (en su nombre) |
| Ver sus datos, cuota y pedidos | Solo los propios | Todos | Todos |
| Solicitar corrección de sus datos | Sí | Sí | Sí |
| Registrar pagos | No | Sí | Sí |
| Anular un pago | No | No | Sí, con motivo |
| Editar apoderados e hijos, asignar curso | No | Sí | Sí |
| Eliminar (soft delete) y restaurar | No | Sí, con motivo | Sí |
| Aprobar solicitudes de corrección y cambios de tutoría | No | No | Sí |
| Comprar libros | Sí, si la cuota está pagada | Sí (en su nombre) | Sí |
| Precios, monto de cuota, cursos, usuarios | No | No | Sí |
| Exportar listados con datos personales | No | No | Sí, queda registrado |

Las cuentas de ejecutivo y administrador usan segundo factor (TOTP con una app como Google Authenticator), porque acceden a los datos de todos los apoderados.

## Flujos principales

**1. Carga inicial desde los Excel (una vez, antes de marzo 2027)**

1. El administrador sube los tres archivos. El sistema descarta las filas con motivo de retiro y deja el último curso de los alumnos con cambio de curso.
2. Agrupa alumnos por correo del apoderado (cada grupo de hermanos queda como un grupo familiar con su cuota) y crea un apoderado por correo (estado `importado`, sin RUT).
3. Proyecta el curso 2027 (Kinder Blue pasa a 1° básico, 9° Poplar pasa a 10°, etc.) o lo deja pendiente si el colegio aún no define los cursos 2027.
4. Muestra un informe de casos a revisar: correos compartidos por dos nombres, correos vacíos y teléfonos inválidos.
5. Importa solo nombre y curso del alumno, y nombre, correo y teléfono del apoderado. Los Excel originales no se guardan en el servidor.

**2. Activación de cuenta del apoderado importado**

1. El apoderado recibe un correo con un enlace de un solo uso (vence en 72 horas).
2. Lee y acepta la política de privacidad, ingresa su RUT (se valida el dígito verificador) y crea su contraseña.
3. Confirma o corrige la lista de sus hijos. Si falta un hijo, lo agrega con curso pendiente.

**3. Registro nuevo (apoderado o administrador)**

1. Se ingresa el RUT. El sistema calcula su hash y busca coincidencias; si no hay, busca por correo.
2. **No existe:** se crea el apoderado, sus hijos (curso opcional) el grupo familiar y su cuota del año en estado `pendiente`.
3. **Existe:** la pantalla muestra solo "Este RUT ya está registrado", sin revelar ningún dato. Se ofrece "Solicitar corrección", donde quien registra escribe los datos nuevos y el motivo (por ejemplo, cambio de tutoría).
4. El sistema envía un correo al apoderado registrado avisando de la solicitud, y otro al administrador.
5. El administrador revisa, aprueba o rechaza. Si aprueba un cambio de tutoría, el vínculo antiguo se cierra y los hijos pasan al nuevo apoderado, conservando su grupo familiar y la cuota ya pagada.

**4. Pago de la cuota**

1. Efectivo o **POS:** el ejecutivo busca al alumno o al apoderado y registra el abono (monto, efectivo, débito o crédito, fecha y número de voucher si es con tarjeta). Queda confirmado de inmediato.
2. **Transferencia:** el apoderado transfiere a la cuenta del Centro de Padres e informa el pago en el sistema con fecha, monto y número de operación. Queda `por confirmar` hasta que un ejecutivo lo concilia con la cartola bancaria. El mismo número de operación no se puede registrar dos veces.
3. Al confirmarse un abono, el sistema recalcula la cuota del grupo familiar (`parcial` o `pagada`) y envía un comprobante por correo.
4. Al cierre del día, el ejecutivo obtiene un cuadre por medio de pago para compararlo con la caja, el POS y la cartola.

**5. Compra de libros**

1. Con la cuota `pagada`, aparece el botón "Comprar libros". Para cada hijo con curso asignado se muestran los libros de su nivel.
2. El apoderado marca los libros, confirma y el pedido queda `pendiente de pago`.
3. El ejecutivo registra el pago del pedido; el comité descarga un consolidado por curso para encargar y entregar los libros.

## Protección de datos personales (Ley 21.719)

La fecha de entrada en vigencia cambió hace pocos días. El Congreso despachó el 17 de noviembre de 2026 el proyecto que posterga la Ley 21.719 desde el 1 de diciembre de 2026 al **15 de octubre de 2027** ([Bezal](https://www.bezal.cl/blog/congreso-despacha-postergacion-ley-21719)), y una fuente informa que se publicó como Ley 21.855 el 23 de noviembre ([Impulsify](https://impulsify.cl/impulsos/ley-21719-datos-personales-entrada-en-vigencia)); conviene confirmarlo en el Diario Oficial. En cualquier caso, el sistema estará operando cuando la ley rija, así que se diseña cumpliéndola desde el inicio. Mientras tanto aplica la Ley 19.628.

Tres puntos pesan especialmente en este sistema:

- **Datos de menores.** El tratamiento de datos de menores de 16 años requiere el consentimiento de sus representantes legales, salvo excepciones legales ([BCN](https://www.bcn.cl/leychile/navegar?idNorma=1209272)). Aquí es casi todo el universo de alumnos.
- **Origen de los datos.** Los Excel son registros de matrícula del colegio. El Centro de Padres es el responsable de los datos del sistema, así que recibir los datos de matrícula del colegio es una comunicación o cesión entre dos entidades distintas, que necesita una base legal o un convenio firmado entre ambos.
- **Sanciones.** La ley crea una Agencia de Protección de Datos con capacidad de fiscalizar y multas que pueden llegar a 20.000 UTM ([Usercentrics](https://usercentrics.com/es/knowledge-hub/ley-proteccion-datos-chile/)).

Medidas que se incorporan al diseño:

| Principio | Medida concreta |
| --- | --- |
| Proporcionalidad (minimización) | Del hijo solo se guarda nombre y curso. No se importan RUT del alumno, fecha de nacimiento, sexo, domicilios ni observaciones. |
| Licitud y transparencia | Política de privacidad versionada y aceptación registrada (`consentimientos`) al activar la cuenta. Aviso claro de que el Centro de Padres es el responsable y para qué se usan los datos. |
| Finalidad | Datos usados solo para cuota y libros. Nada de compartir listados con terceros ni enviar publicidad. |
| Seguridad | HTTPS; contraseñas con bcrypt o argon2; RUT y teléfono cifrados en la base; segundo factor para el personal; respaldos cifrados; límite de intentos de inicio de sesión. |
| Confidencialidad | La búsqueda de duplicados no revela datos. El apoderado ve solo lo suyo. |
| Responsabilidad proactiva | Bitácora de auditoría de lecturas masivas, exportaciones, ediciones y eliminaciones. Registro de actividades de tratamiento en un documento aparte. |
| Derechos del titular | Pantalla "Mis datos" para ver, corregir, descargar (portabilidad) y pedir eliminación u oposición. Las solicitudes quedan registradas con su plazo de respuesta. |
| Conservación | El soft delete no basta: se define un plazo (por ejemplo, 5 años para los pagos por respaldo contable) y una tarea anual anonimiza o borra lo vencido. |
| Incidentes | Procedimiento escrito para detectar y reportar una vulneración de seguridad a la Agencia y a los afectados. |

No soy abogado: la base legal, el convenio con el colegio y la política de privacidad deberían revisarse con asesoría legal antes de cargar datos reales.

## Plan de desarrollo por fases

Con un desarrollador a tiempo completo, el sistema puede estar en producción en unas 9 semanas, antes del inicio de clases de marzo 2027. La fase 0 depende de las respuestas del product owner y del colegio.

| Fase | Semanas | Entregable | Listo cuando |
| --- | --- | --- | --- |
| 0. Definiciones | 1 | Respuestas del PO, convenio con el colegio, política de privacidad, servidor y dominio | Hay base legal para usar los datos de matrícula |
| 1. Base | 2 | Proyecto Laravel en Docker, autenticación, roles, 2FA, auditoría, cursos 2027, importador de Excel | Los 3 Excel cargan y el informe de casos a revisar sale limpio |
| 2. Apoderados e hijos | 2 | Activación de cuenta, registro nuevo, detección de duplicados, solicitudes de corrección, cambio de tutoría, soft delete | Un apoderado se registra desde el celular y un duplicado genera el correo |
| 3. Cuotas y pagos | 1,5 | Registro de abonos en efectivo y por POS, transferencias informadas por el apoderado y su conciliación, anulación, comprobante por correo, cuadre diario, reporte de morosidad por curso | El cuadre por medio de pago coincide con la caja de prueba |
| 4. Libros | 1,5 | Catálogo de precios, pedidos por hijo, pago del pedido, consolidado por curso | Solo un apoderado con cuota pagada puede comprar |
| 5. Cierre | 1 | Pantalla "Mis datos", respaldos cifrados, pruebas, piloto con un curso, capacitación | El piloto termina sin incidentes |

Se recomienda hacer el piloto con un solo curso en febrero y abrir el registro masivo la primera semana de clases.

## Preguntas para el product owner

Las respuestas del 30 de noviembre de 2026 ya están incorporadas en la propuesta. Quedan 23 preguntas y ninguna bloquea el diseño; se pueden resolver durante el desarrollo.

**Decisiones tomadas**

| Tema | Decisión |
| --- | --- |
| Responsable de los datos | Centro de Padres |
| A quién se asocia la cuota | A los hijos (grupo de hermanos). Da lo mismo quién sea el apoderado. |
| Monto | $12.000 por grupo de hermanos, no por cada hijo |
| Padres separados | Una sola cuota de $12.000 por grupo de hermanos, aunque tengan apoderados distintos |
| Medios de pago | Efectivo, POS (débito y crédito) y transferencia |
| Validación de transferencias | La valida un ejecutivo |
| Libros de 4° medio | No compra libros |
| Pago doble de padres separados | Se devuelve el exceso |

**Datos personales y aspectos legales**

1. ¿Existe o se firmará un convenio con el colegio para que entregue los datos de matrícula al Centro de Padres? ¿El Centro tiene personalidad jurídica?
2. ¿Quién redacta y aprueba la política de privacidad? ¿Hay un abogado o asesor que la revise?
3. ¿Cuánto tiempo se deben guardar los pagos y los datos de familias que dejan el colegio?
4. ¿Podemos enviar el correo de activación a los apoderados importados antes de que acepten la política, o el colegio debe avisarles primero?

**Apoderados e hijos**

5. ¿El RUT es obligatorio? ¿Qué documento se pide a un apoderado extranjero sin RUT (pasaporte u otro)?
6. En la solicitud de corrección por correo, ¿basta con que la apruebe el administrador, o también debe confirmar el apoderado registrado?
7. Cuando un apoderado se registra solo, ¿queda activo de inmediato o la directiva debe validar que el alumno es su hijo o pupilo?
8. ¿Qué datos mínimos se piden para un hijo nuevo con curso pendiente? ¿Solo el nombre basta?

**Cuota**

9. ¿Se aceptan abonos parciales o la cuota se paga en una sola vez? ¿Hay fecha límite?
10. ¿Existen exenciones o rebajas (alumnos becados, funcionarios, casos sociales)? ¿Quién las autoriza?
11. Para las transferencias: ¿a qué cuenta se deposita? ¿El apoderado informa el pago en el sistema, o el ejecutivo lo registra directamente al verlo en la cartola?
12. ¿Se debe emitir boleta u otro comprobante formal, o basta un recibo interno por correo?
13. Si un alumno se retira en marzo, ¿se devuelve la cuota?

**Libros**

14. Confirmar: ¿3° medio solo compra Lenguaje a $28.090?
15. ¿El apoderado puede comprar un libro por separado (solo Matemáticas) o es siempre el paquete completo?
16. ¿Los libros se pagan también por este sistema, con los mismos medios? ¿Hasta qué fecha y hay stock limitado?
17. ¿El curso "Green" corresponde a Prekínder? ¿Hay otros niveles (playgroup, medio mayor)?

**Cursos 2027**

18. ¿Cuándo entrega el colegio los cursos 2027? ¿Se proyectan automáticamente desde 2026, o los repitentes y cambios de curso los informa el colegio?
19. ¿El colegio entregará el listado de alumnos nuevos 2027 (por ejemplo, el nuevo Prekínder) o solo llegarán por autoregistro?

**Operación e infraestructura**

20. ¿Dónde se instala: un PC del colegio, un servidor propio o un VPS? ¿Los apoderados deben poder entrar desde su casa?
21. ¿Quiénes serán administradores y ejecutivos, y cuántos? ¿Quién da soporte cuando un apoderado no puede entrar?
22. ¿Desde qué correo se envían los mensajes (dominio del colegio, del Centro u otro)?
23. ¿Qué reportes necesita la directiva (recaudación por curso, morosos, pedidos de libros)? ¿Se exportan a Excel con datos personales? ¿Se quieren recordatorios de pago? ¿El sistema debe servir para 2028 en adelante?

## Fuentes

- [Bezal: el Congreso despachó la postergación de la Ley 21.719](https://www.bezal.cl/blog/congreso-despacha-postergacion-ley-21719)
- [Impulsify: Ley 21.719 postergada por la Ley 21.855](https://impulsify.cl/impulsos/ley-21719-datos-personales-entrada-en-vigencia)
- [BCN: Ley 19.628 modificada por la Ley 21.719](https://www.bcn.cl/leychile/navegar?idNorma=1209272)
- [Usercentrics: guía de la Ley 21.719](https://usercentrics.com/es/knowledge-hub/ley-proteccion-datos-chile/)
- Archivos REGISTRO\_ESCOLAR\_PREBASICA, REGISTRO\_ESCOLAR\_BASICA y REGISTRO\_ESCOLAR\_MEDIA (matrícula 2026)
