Hola:

Este es el estado de la cuota del Centro de Padres que pediste consultar.

@foreach ($cuotas as $item)
Grupo familiar {{ $item['grupo'] }} · Cuota {{ $item['anio'] }}
Estado: {{ $item['resumen']['estado']->etiqueta() }} · Monto: {{ \App\Support\Formato::pesos($item['resumen']['monto']) }} · Pagado: {{ \App\Support\Formato::pesos($item['resumen']['pagado']) }} · Saldo: {{ \App\Support\Formato::pesos($item['resumen']['saldo']) }}
@if ($item['por_confirmar'] > 0)
Transferencias pendientes de validación: {{ \App\Support\Formato::pesos($item['por_confirmar']) }}
@endif

@endforeach
@if ($adjuntos > 0)
Adjuntamos {{ $adjuntos }} recibo(s) en PDF.
@endif
@if ($datosTransferencia)
Para pagar por transferencia: {{ $datosTransferencia }}. Luego infórmala en {{ route('informar-transferencia') }}
@endif

{{ config('cpp.responsable.nombre') }}
