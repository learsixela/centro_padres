Hola, {{ $solicitud?->solicitante_nombre }}:

Tu solicitud n.° {{ $solicitudId }} fue {{ $solicitud?->estado === \App\Enums\EstadoSolicitud::Aprobada ? 'APROBADA' : 'RECHAZADA' }}.
@if ($solicitud?->estado === \App\Enums\EstadoSolicitud::Aprobada && $solicitud->tipo === \App\Enums\TipoSolicitud::CambioApoderado)
Desde ahora puedes usar los formularios del sitio (informar transferencias, consultar la cuota, comprar libros) con este correo.
@endif
@if ($solicitud?->comentario_revision)

Comentario: {{ $solicitud->comentario_revision }}
@endif

{{ config('cpp.responsable.nombre') }}
