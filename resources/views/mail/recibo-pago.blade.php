<x-mail-layout>
    <p>Hola:</p>
    <p>Registramos un pago de <strong>{{ \App\Support\Formato::pesos($pago->monto) }}</strong> ({{ $pago->medio->etiqueta() }})
        por <strong>{{ $pago->concepto() }}</strong> del grupo familiar <strong>{{ $codigo }}</strong>.</p>
    <p>Estado {{ $de }}: <strong>{{ $resumen['estado']->etiqueta() }}</strong> · Saldo: {{ \App\Support\Formato::pesos($resumen['saldo']) }}.</p>
    <p>Adjuntamos el recibo {{ $pago->numeroRecibo() }} en PDF.</p>
</x-mail-layout>
