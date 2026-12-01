Hola:

No pudimos validar la transferencia de {{ \App\Support\Formato::pesos($pago->monto) }} (operación {{ $pago->nro_comprobante }}, del {{ $pago->fecha_pago->format('d-m-Y') }}) informada para {{ $pago->concepto() }} del grupo familiar {{ $codigo }}.

Motivo: {{ $pago->motivo_rechazo }}

Puedes volver a informarla con los datos corregidos en {{ route('informar-transferencia') }}

{{ config('cpp.responsable.nombre') }}
