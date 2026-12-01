<x-mail-layout>
    <p>Hola, {{ $solicitud?->solicitante_nombre }}:</p>
    @if ($solicitud?->estado === \App\Enums\EstadoSolicitud::Aprobada)
        <p>Tu solicitud n.° {{ $solicitudId }} fue <strong>aprobada</strong>.</p>
        @if ($solicitud->tipo === \App\Enums\TipoSolicitud::CambioApoderado)
            <p>Desde ahora puedes usar los formularios del sitio (informar transferencias, consultar la cuota, comprar libros) con este correo.</p>
        @endif
    @else
        <p>Tu solicitud n.° {{ $solicitudId }} fue <strong>rechazada</strong>.</p>
    @endif
    @if ($solicitud?->comentario_revision)
        <p>Comentario: {{ $solicitud->comentario_revision }}</p>
    @endif
</x-mail-layout>
