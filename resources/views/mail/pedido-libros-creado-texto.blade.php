Hola:

Registramos el pedido de libros {{ $pedido->numero() }} del grupo familiar {{ $pedido->grupoFamiliar->codigo }}:

@foreach ($pedido->items as $item)
- {{ \Illuminate\Support\Str::before($item->hijo->nombre, ' ') ?: $item->hijo->nombre }} · {{ $item->libro->nivel->nombre }} · {{ $item->libro->asignatura->etiqueta() }} · {{ \App\Support\Formato::pesos($item->precio_unitario) }}
@endforeach

Total: {{ \App\Support\Formato::pesos($pedido->total) }}. El pedido queda pendiente de pago.
@if ($datosTransferencia)

Para pagar por transferencia: {{ $datosTransferencia }}. Luego infórmala en {{ route('informar-transferencia') }} eligiendo "Pedido de libros".
@endif

También puedes pagar en efectivo o con tarjeta en la oficina del Centro de Padres.

{{ config('cpp.responsable.nombre') }}
