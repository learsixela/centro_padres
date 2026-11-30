# Prompt para Claude Code

Copia los archivos de esta carpeta (`CLAUDE.md` y `docs/`) en la raíz de un directorio vacío, abre la terminal ahí, ejecuta `claude` y pega el siguiente texto.

---

Actúa como arquitecto y desarrollador senior de Laravel. Vas a construir desde cero el **Sistema de Cuotas del Centro de Padres 2027**.

**Antes de escribir código:**
1. Lee completos `CLAUDE.md`, `docs/ESPECIFICACION.md` y `docs/PREGUNTAS_ABIERTAS.md`. La especificación es la fuente de verdad y ya está aprobada por el product owner.
2. Muéstrame un plan breve: estructura de carpetas, lista de migraciones en orden, servicios, componentes Livewire y paquetes de Composer/npm. Espera mi OK antes de empezar la fase 1.

**Cómo trabajar:**
- Avanza por las 6 fases de la sección 15 de la especificación, en orden. No empieces una fase sin terminar la anterior.
- En cada fase: escribe primero los tests Pest de las reglas de esa fase, luego el código, y ejecuta la suite completa dentro de Docker. Corrige hasta que todo esté verde y `pint` no reporte cambios.
- Al cerrar cada fase haz `git commit` y muéstrame: qué se hizo, cómo probarlo a mano (URLs y usuarios de prueba) y cualquier decisión tomada que no estuviera en la especificación (anótala también en `docs/DECISIONES.md`). Luego espera mi OK para seguir.
- Usa solo datos ficticios en seeders y tests. Para el importador, genera con PhpSpreadsheet un `.xlsx` sintético en `tests/Fixtures` con el mismo formato de columnas descrito en §9.1, incluyendo todos los casos borde del §14.
- Los Excel reales los copiaré yo a `storage/app/private/import/`. Asegúrate de que esa ruta y `*.xlsx` estén en `.gitignore` antes del primer commit. En la fase 2, cuando te lo indique, ejecuta `php artisan cpp:importar … --dry-run` con ellos y compara el informe con los valores esperados del §9.2; no muestres en pantalla nombres, correos ni teléfonos reales, solo totales.
- No instales paquetes fuera del stack declarado sin preguntarme.
- Nunca guardes datos del alumno distintos de nombre, nivel y curso, ni la columna "Observación".

**Al terminar la fase 6** entrega: `README.md` de instalación y operación, checklist de seguridad de §12 marcada punto por punto, y el resumen de cobertura de tests.

Empieza leyendo los documentos y proponiendo el plan.
