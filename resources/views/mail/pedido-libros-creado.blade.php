<x-mail-layout>
    <p>Hola:</p>
    <p>Registramos el pedido de libros <strong>{{ $pedido->numero() }}</strong> del grupo familiar <strong>{{ $pedido->grupoFamiliar->codigo }}</strong>:</p>
    <ul>
        @foreach ($pedido->items as $item)
            <li>{{ \Illuminate\Support\Str::before($item->hijo->nombre, ' ') ?: $item->hijo->nombre }} · {{ $item->libro->nivel->nombre }} · {{ $item->libro->asignatura->etiqueta() }} · {{ \App\Support\Formato::pesos($item->precio_unitario) }}</li>
        @endforeach
    </ul>
    <p>Total: <strong>{{ \App\Support\Formato::pesos($pedido->total) }}</strong>. El pedido queda pendiente de pago.</p>
    @if ($datosTransferencia)
        <p>Para pagar por transferencia: {{ $datosTransferencia }}. Luego infórmala en
            <a href="{{ route('informar-transferencia') }}">{{ route('informar-transferencia') }}</a> eligiendo "Pedido de libros".</p>
    @endif
    <p>También puedes pagar en efectivo o con tarjeta en la oficina del Centro de Padres.</p>
</x-mail-layout>
