Hola:

Recibimos tu solicitud para comprar libros escolares.

@foreach ($grupos as $g)
Grupo familiar {{ $g['codigo'] }}
@if ($g['enlace'])
Elegir libros (enlace personal, vence en {{ $minutos }} minutos; no lo reenvíes):
{{ $g['enlace'] }}
@else
Por ahora no es posible comprar: {{ $g['bloqueo'] }}
@endif
@foreach ($g['pedidos'] as $p)
- {{ $p['numero'] }} · {{ $p['resumen']['estado']->etiqueta() }} · Total {{ \App\Support\Formato::pesos($p['resumen']['monto']) }} · Saldo {{ \App\Support\Formato::pesos($p['resumen']['saldo']) }}
@endforeach

@endforeach
Si no pediste este correo, puedes ignorarlo.

{{ config('cpp.responsable.nombre') }}
