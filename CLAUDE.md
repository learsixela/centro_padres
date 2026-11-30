# CLAUDE.md — Sistema de Cuotas Centro de Padres

## Contexto
Sistema web para que el Centro de Padres controle la cuota anual 2027 ($12.000 por grupo de hermanos) y la compra de libros escolares. La especificación completa y aprobada está en `docs/ESPECIFICACION.md`; es la fuente de verdad. Los supuestos para preguntas abiertas están en `docs/PREGUNTAS_ABIERTAS.md`.

## Stack
Laravel 11 · PHP 8.3 · MySQL 8 · Livewire 3 · Tailwind · Breeze + Fortify (2FA) · maatwebsite/excel · dompdf · Pest · Docker Compose.

## Comandos
- Levantar: `docker compose up -d`
- Artisan: `docker compose exec app php artisan …`
- Tests: `docker compose exec app ./vendor/bin/pest`
- Formato: `docker compose exec app ./vendor/bin/pint`
- Frontend: `docker compose exec app npm run build`

## Reglas no negociables
1. **Datos personales**: nunca guardar del alumno nada más que nombre, nivel y curso. Nunca persistir la columna "Observación" ni RUT/fecha de nacimiento/domicilio de los Excel.
2. **Nunca versionar datos reales**: los `.xlsx` reales van en `storage/app/private/import/` (en `.gitignore`). Seeders y tests usan solo datos ficticios.
3. Documento (RUT) y teléfono del apoderado con cast `encrypted`; búsqueda por `documento_hash` (HMAC con `APP_HASH_KEY`).
4. La cuota pertenece al **grupo familiar**, no al apoderado ni al hijo individual. Índice único (grupo, año).
5. Montos en pesos enteros. Nada de `float`.
6. No borrar físicamente desde la app: `SoftDeletes` + motivo + auditoría. Pagos se anulan, no se borran.
7. Toda autorización vía Policies. Un apoderado jamás ve datos de otro grupo.
8. La detección de apoderado duplicado no revela datos del registro existente.
9. No escribir datos personales en logs ni en la tabla `auditoria` (para campos cifrados, registrar solo "modificado").
10. Toda la UI y los mensajes en español de Chile; zona horaria `America/Santiago`.

## Convenciones
- Lógica de negocio en `app/Services` (p. ej. `CuotaService`, `ImportadorMatricula`, `UnionGrupoService`), no en componentes Livewire ni controladores.
- Operaciones que tocan dinero o vínculos dentro de `DB::transaction`.
- Enums PHP (`app/Enums`) para estados y medios de pago.
- Nombres de tablas y columnas en español, snake_case, como en la especificación.
- Cada fase termina con tests verdes y un commit (mensaje en español, convencional: `feat:`, `fix:`, `test:`…).
- Si algo de la especificación es ambiguo, elegir la opción más conservadora en privacidad, dejarla anotada en `docs/DECISIONES.md` y seguir.
