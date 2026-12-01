# Resumen de cobertura de tests

La suite usa Pest y corre en Docker contra MySQL (`cpp_testing`): `make test`. Los datos son todos ficticios. El Excel del importador es sintético (`tests/Fixtures/MatriculaSintetica.php`).

> **Cobertura de líneas:** no se midió. Medirla requiere instalar `pcov` o `xdebug`, que no están en el stack declarado (decisión 101). Este documento es un **mapa de cobertura funcional**: qué reglas y requisitos verifica la suite y dónde.

## Totales por área

| Área | Archivos | Tests |
|---|---|---|
| Base: auth, 2FA, roles, seguridad, auditoría, parámetros, usuarios | `Auth/*`, `RolesTest`, `SeguridadTest`, `AuditoriaTest`, `ParametrosTest`, `Admin/UsuariosTest`, `ProfileTest` | 76 |
| Validadores y utilidades (unitarios) | `Unit/RutTelefonoTest`, `Unit/FormatoTest`, `Unit/MapeadorCursoTest` | 10 (con datasets) |
| Importador | `ImportadorTest` | 18 |
| Apoderados y grupos (fase 3) | `Fase3/*` | 31 |
| Cuotas y pagos (fase 4) | `Fase4/*` | 27 |
| Libros (fase 5) | `Fase5/*` | 32 |
| Cierre: derechos, retención, respaldos, reportes, logs (fase 6) | `Fase6/*` | 26 |
| **Total (última corrida)** | 31 archivos | **279 casos, 1089 aserciones, todos verdes** |

(Por archivo se cuentan las funciones `test()`; el total de Pest cuenta además cada dato de los datasets `->with()`, sobre todo en RUT/teléfono y formatos.)

## Pruebas mínimas de §14

| Requisito §14 | Test |
|---|---|
| Validador y normalizador de RUT y teléfono | `Unit/RutTelefonoTest` (formatos de §8, DV K y 0, rechazos, `+569…`) |
| Importador con Excel sintético: retirados, duplicado por cambio de curso, 12° egresado, correo compartido, correo vacío, teléfonos raros, Observación que no se persiste | `ImportadorTest` (18 casos, uno por borde) |
| Una cuota por grupo; dos hijos no generan dos cuotas | `ImportadorTest` › "dos hermanos no generan dos cuotas"; `RegistroTest` › "una sola cuota" |
| Recálculo con pagos confirmados, por confirmar, anulados y devoluciones | `Fase4/PagosTest` › "recálculo…" |
| Unión con exceso → exige devolución y deja $12.000 netos | `Fase4/UnionConExcesoTest` › "§14: unir grupos con pago doble…" |
| Libros bloqueados si la cuota no está pagada; 4° medio sin libros; 3° medio solo lenguaje | `Fase5/PedidosLibrosTest` › "§14: …" (dos tests) |
| Documento duplicado no revela datos y crea la solicitud y los correos | `Fase3/RegistroTest` › "regla 7…" (tres tests) |
| Policies: un apoderado no ve otro grupo; ejecutivo no anula pagos | `RolesTest` (no hay cuentas de apoderado), `LibrosPublicoTest` y `DerechosTest` (solo su grupo), `PanelLibrosTest` › "no permite operar pedidos de otro grupo", `PagosTest` › "regla 4" |
| Auditoría registra soft delete con motivo | `AuditoriaTest` › "el soft delete exige motivo y queda auditado" |

## Reglas de negocio (§7)

| Regla | Test |
|---|---|
| 1. Cuota al crear el grupo | `RegistroTest`, `ImportadorTest` |
| 2. Efectivo/POS nacen confirmados; voucher obligatorio | `PagosTest` › "POS exige voucher…", "el ejecutivo registra un pago desde la ficha" |
| 3. Transferencias por confirmar; bandeja; rechazo con motivo | `PagosTest`, `FormulariosPublicosTest`, `PedidosLibrosTest` |
| 4. Anulación solo administrador, con motivo; nunca se borra | `PagosTest` › "regla 4", "los pagos nunca se borran" |
| 5. Libros: condiciones, nivel pendiente, pagado al cubrir el total | `PedidosLibrosTest`, `LibrosPublicoTest`, `PanelLibrosTest` |
| 6. Catálogo 2027 | `PedidosLibrosTest` › "§7.6" |
| 7. Duplicados sin revelar datos, rate limit | `RegistroTest` |
| 8. Cambio de apoderado | `SolicitudesTest` › "regla 8" |
| 9. Unión de grupos (atómica, auditada) | `UnionGruposTest`, `UnionConExcesoTest`, `PedidosLibrosTest` (pedidos) |
| 10. Soft delete con motivo | `SoftDeleteYPoliciesTest`, `AuditoriaTest` |
| 11. Autorregistro pendiente; no se confirman pagos sin validar | `RegistroTest`, `PagosTest` › "regla 11" |

## Protección de datos (§12)

Cada punto de la checklist (`docs/CHECKLIST_SEGURIDAD.md`) indica su test. Lo principal:
- **Cifrado y hash:** `AuditoriaTest`, `SoftDeleteYPoliciesTest`, `DerechosTest`.
- **2FA, rate limits y cabeceras:** `DosFactoresTest`, `AuthenticationTest`, `SeguridadTest` y los tests de cada formulario público.
- **Derechos del titular:** `Fase6/DerechosTest`. Plazo y su parámetro, cifrado, respuesta genérica, bandeja solo del administrador, vencidas, JSON solo del titular, supresión.
- **Retención:** `Fase6/RetencionTest`. Anonimiza y conserva montos, `--dry-run`, parámetro, actividad reciente, apoderado compartido, idempotencia, programación anual.
- **Respaldos:** `Fase6/RespaldoTest`. Ejecuta `docker/backup.sh` de verdad: cifrado con age, descifrado, rotación de 30 días y negativa sin clave.
- **Reportes:** `Fase6/ReportesTest`. Contenido mínimo, auditoría de vistas y exportaciones, exportación de morosos solo del administrador.
- **Logs:** `Fase6/LogsTest`. Los errores de base de datos no registran valores.

## Lo que no cubren los tests automáticos
- **Pantallas en el navegador** (JavaScript de Livewire/Alpine): se revisaron a mano en cada fase. Los tests de componentes Livewire cubren la lógica del servidor.
- **Envío real por SMTP:** se usa `Mail::fake()`. La entrega se probó a mano con Mailpit y el worker (fase 4).
- **Publicación con Cloudflare Tunnel o reverse proxy:** está documentada en el README y depende del servidor.
