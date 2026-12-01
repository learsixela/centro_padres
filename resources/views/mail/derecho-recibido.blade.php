<x-mail-layout>
    @if ($url)
        <p>Hay una nueva solicitud de <strong>{{ mb_strtolower($solicitud->tipo->etiqueta()) }}</strong> (n.° {{ $solicitud->id }}).
            Plazo de respuesta: <strong>{{ $solicitud->plazo_respuesta->format('d-m-Y') }}</strong>.</p>
        <p><a href="{{ $url }}">Revisar solicitudes de derechos</a></p>
    @else
        <p>Hola:</p>
        <p>Recibimos tu solicitud de <strong>{{ mb_strtolower($solicitud->tipo->etiqueta()) }}</strong> de datos personales (n.° {{ $solicitud->id }}).
            Te responderemos a este correo a más tardar el <strong>{{ $solicitud->plazo_respuesta->format('d-m-Y') }}</strong>.</p>
        <p>Si no la hiciste tú, responde a {{ config('cpp.responsable.email') }}.</p>
    @endif
</x-mail-layout>
