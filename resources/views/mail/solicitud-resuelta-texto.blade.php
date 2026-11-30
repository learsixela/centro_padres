Hola, {{ $solicitud?->solicitante_nombre }}:

Tu solicitud n.° {{ $solicitudId }} fue {{ $solicitud?->estado === \App\Enums\EstadoSolicitud::Aprobada ? 'APROBADA' : 'RECHAZADA' }}.
@if ($solicitud?->estado === \App\Enums\EstadoSolicitud::Aprobada && $solicitud->tipo === \App\Enums\TipoSolicitud::CambioApoderado)
Si aún no tienes cuenta, te llegará un correo aparte con el enlace para activarla.
@endif
@if ($solicitud?->comentario_revision)

Comentario: {{ $solicitud->comentario_revision }}
@endif

{{ config('cpp.responsable.nombre') }}
