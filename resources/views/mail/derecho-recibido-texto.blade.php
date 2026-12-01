@if ($url)
Hay una nueva solicitud de {{ mb_strtolower($solicitud->tipo->etiqueta()) }} (n.° {{ $solicitud->id }}). Plazo de respuesta: {{ $solicitud->plazo_respuesta->format('d-m-Y') }}.

Revisar: {{ $url }}
@else
Hola:

Recibimos tu solicitud de {{ mb_strtolower($solicitud->tipo->etiqueta()) }} de datos personales (n.° {{ $solicitud->id }}). Te responderemos a este correo a más tardar el {{ $solicitud->plazo_respuesta->format('d-m-Y') }}.

Si no la hiciste tú, responde a {{ config('cpp.responsable.email') }}.
@endif

{{ config('cpp.responsable.nombre') }}
