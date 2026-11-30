# Preguntas abiertas (no bloqueantes)

Cada una tiene un supuesto por defecto ya implementado (ver `ESPECIFICACION.md` §3). Si el product owner responde distinto, ajustar.

| # | Pregunta | Supuesto implementado |
|---|---|---|
| 1 | ¿Existe convenio con el colegio para entregar los datos de matrícula al CdP? ¿El CdP tiene personalidad jurídica? | Se asume que sí antes de cargar datos reales |
| 2 | ¿Quién redacta y aprueba la política de privacidad? | Texto placeholder marcado "PENDIENTE DE REVISIÓN LEGAL" |
| 3 | ¿Cuánto tiempo se guardan pagos y datos de familias que se van? | 5 años (parámetro) |
| 4 | ¿Se puede enviar la activación antes de que el colegio avise? | El envío masivo lo dispara manualmente un admin |
| 5 | ¿RUT obligatorio? ¿Documento para extranjeros? | Obligatorio; se permite pasaporte u otro |
| 6 | ¿La corrección la aprueba solo el admin? | Sí |
| 7 | ¿El autorregistro queda activo de inmediato? | No: `pendiente_validacion` |
| 8 | Datos mínimos de un hijo nuevo | Solo nombre |
| 9 | ¿Abonos parciales? ¿Fecha límite? | Abonos sí; sin fecha límite |
| 10 | ¿Exenciones o rebajas? | Estado `exenta` solo por admin con motivo |
| 11 | ¿A qué cuenta se transfiere? ¿El apoderado informa o el ejecutivo registra al ver la cartola? | Ambos caminos permitidos; datos de cuenta en parámetros |
| 12 | ¿Boleta o recibo interno? | Recibo interno PDF por correo |
| 13 | ¿Devolución si el alumno se retira en marzo? | No automatizado; se puede registrar devolución manual |
| 14 | ¿3° medio solo Lenguaje a $28.090? | Sí |
| 15 | ¿Libros por asignatura o paquete? | Por asignatura |
| 16 | ¿Libros se pagan por el sistema? ¿Fecha límite/stock? | Sí, mismos medios; sin stock |
| 17 | ¿"Green" es Prekínder? ¿Otros niveles? | Green = Prekínder; no hay otros |
| 18 | ¿Cuándo llegan los cursos 2027? | Nivel proyectado automático; curso se asigna después |
| 19 | ¿Listado de alumnos nuevos 2027? | Autoregistro + importación adicional posible |
| 20 | ¿Dónde se instala y si es accesible desde internet? | Docker; documentar Cloudflare Tunnel |
| 21 | ¿Cuántos admins/ejecutivos? ¿Soporte? | Sin límite |
| 22 | ¿Remitente de correos? | Configurable por `.env` |
| 23 | Reportes, recordatorios, uso en 2028 | Reportes del §10; sin recordatorios; multi-año soportado |
