<x-mail-layout>
    <p>Hola:</p>
    <p>Registramos un pago de <strong>{{ \App\Support\Formato::pesos($pago->monto) }}</strong> ({{ $pago->medio->etiqueta() }})
        a la cuota {{ $pago->cuota->anioEscolar->anio }} del grupo familiar <strong>{{ $pago->cuota->grupoFamiliar->codigo }}</strong>.</p>
    <p>Estado de la cuota: <strong>{{ $resumen['estado']->etiqueta() }}</strong> · Saldo: {{ \App\Support\Formato::pesos($resumen['saldo']) }}.</p>
    <p>Adjuntamos el recibo {{ $pago->numeroRecibo() }} en PDF.</p>
</x-mail-layout>
