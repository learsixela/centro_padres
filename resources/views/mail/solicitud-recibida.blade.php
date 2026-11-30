<x-mail-layout>
    @if ($paraAdministrador)
        <p>Hay una nueva solicitud de {{ mb_strtolower($solicitud?->tipo?->etiqueta() ?? 'corrección') }} (n.° {{ $solicitudId }}) pendiente de revisión.</p>
        <p><a href="{{ $url }}">Revisar solicitudes</a></p>
    @else
        <p>Hola:</p>
        <p>Recibimos una solicitud para corregir o actualizar los datos asociados a este correo en el Centro de Padres.</p>
        <p>Un administrador la revisará. Si no reconoces esta solicitud, responde a {{ config('cpp.responsable.email') }}.</p>
    @endif
</x-mail-layout>
