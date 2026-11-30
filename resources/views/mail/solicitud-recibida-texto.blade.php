@if ($paraAdministrador)
Hay una nueva solicitud de {{ mb_strtolower($solicitud?->tipo?->etiqueta() ?? 'corrección') }} (n.° {{ $solicitudId }}) pendiente de revisión.

Revisar: {{ $url }}
@else
Hola:

Recibimos una solicitud para corregir o actualizar los datos asociados a este correo en el Centro de Padres.

Un administrador la revisará. Si no reconoces esta solicitud, responde a {{ config('cpp.responsable.email') }}.
@endif

{{ config('cpp.responsable.nombre') }}
