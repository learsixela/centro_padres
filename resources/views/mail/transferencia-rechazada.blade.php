<x-mail-layout>
    <p>Hola:</p>
    <p>No pudimos validar la transferencia de <strong>{{ \App\Support\Formato::pesos($pago->monto) }}</strong>
        (operación {{ $pago->nro_comprobante }}, del {{ $pago->fecha_pago->format('d-m-Y') }}) informada para {{ $pago->concepto() }} del grupo familiar {{ $codigo }}.</p>
    <p>Motivo: {{ $pago->motivo_rechazo }}</p>
    <p>Puedes volver a informarla con los datos corregidos en <a href="{{ route('informar-transferencia') }}">{{ route('informar-transferencia') }}</a>.</p>
</x-mail-layout>
