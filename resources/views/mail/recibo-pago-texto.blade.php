Hola:

Registramos un pago de {{ \App\Support\Formato::pesos($pago->monto) }} ({{ $pago->medio->etiqueta() }}) a la cuota {{ $pago->cuota->anioEscolar->anio }} del grupo familiar {{ $pago->cuota->grupoFamiliar->codigo }}.

Estado de la cuota: {{ $resumen['estado']->etiqueta() }} · Saldo: {{ \App\Support\Formato::pesos($resumen['saldo']) }}.

Adjuntamos el recibo {{ $pago->numeroRecibo() }} en PDF.

{{ config('cpp.responsable.nombre') }} · {{ config('cpp.responsable.email') }}
