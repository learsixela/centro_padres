<x-mail-layout>
    <p>Hola:</p>
    <p>Respondemos tu solicitud de <strong>{{ mb_strtolower($solicitud->tipo->etiqueta()) }}</strong> (n.° {{ $solicitud->id }}):</p>
    <p style="white-space: pre-line;">{{ $solicitud->respuesta }}</p>
    @if ($conDatos)
        <p>Adjuntamos tus datos en el archivo <strong>mis-datos.json</strong>. Guárdalo en un lugar seguro.</p>
    @endif
</x-mail-layout>
