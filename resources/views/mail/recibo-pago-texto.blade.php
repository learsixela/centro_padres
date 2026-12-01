Hola:

Registramos un pago de {{ \App\Support\Formato::pesos($pago->monto) }} ({{ $pago->medio->etiqueta() }}) por {{ $pago->concepto() }} del grupo familiar {{ $codigo }}.

Estado {{ $de }}: {{ $resumen['estado']->etiqueta() }} · Saldo: {{ \App\Support\Formato::pesos($resumen['saldo']) }}.

Adjuntamos el recibo {{ $pago->numeroRecibo() }} en PDF.

{{ config('cpp.responsable.nombre') }} · {{ config('cpp.responsable.email') }}
