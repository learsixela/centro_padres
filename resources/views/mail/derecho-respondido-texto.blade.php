Hola:

Respondemos tu solicitud de {{ mb_strtolower($solicitud->tipo->etiqueta()) }} (n.° {{ $solicitud->id }}):

{{ $solicitud->respuesta }}
@if ($conDatos)

Adjuntamos tus datos en el archivo mis-datos.json. Guárdalo en un lugar seguro.
@endif

{{ config('cpp.responsable.nombre') }}
