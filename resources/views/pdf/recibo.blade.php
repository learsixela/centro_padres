<!DOCTYPE html>
<html lang="es-CL">
<head>
    <meta charset="utf-8">
    <title>Recibo {{ $pago->numeroRecibo() }}</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        td { padding: 5px 4px; border-bottom: 1px solid #e5e7eb; }
        td.valor { text-align: right; font-weight: bold; }
        .nota { margin-top: 16px; font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
    <h1>{{ config('cpp.responsable.nombre') }}</h1>
    <p class="muted">Recibo interno de pago · No constituye boleta ni factura</p>

    <table>
        <tr><td>N.° de recibo</td><td class="valor">{{ $pago->numeroRecibo() }}</td></tr>
        <tr><td>Concepto</td><td class="valor">Cuota Centro de Padres {{ $cuota->anioEscolar->anio }}</td></tr>
        <tr><td>Grupo familiar</td><td class="valor">{{ $grupo->codigo }}</td></tr>
        <tr><td>Fecha del pago</td><td class="valor">{{ $pago->fecha_pago->format('d-m-Y') }}</td></tr>
        <tr><td>Medio de pago</td><td class="valor">{{ $pago->medio->etiqueta() }}</td></tr>
        @if ($pago->nro_comprobante)
            <tr><td>{{ $pago->medio->esPos() ? 'Voucher' : 'N.° de operación' }}</td><td class="valor">{{ $pago->nro_comprobante }}</td></tr>
        @endif
        <tr><td>Monto pagado</td><td class="valor">{{ \App\Support\Formato::pesos($pago->monto) }}</td></tr>
    </table>

    <table>
        <tr><td>Monto de la cuota</td><td class="valor">{{ \App\Support\Formato::pesos($resumen['monto']) }}</td></tr>
        <tr><td>Total pagado a la fecha</td><td class="valor">{{ \App\Support\Formato::pesos($resumen['pagado']) }}</td></tr>
        <tr><td>Saldo</td><td class="valor">{{ \App\Support\Formato::pesos($resumen['saldo']) }}</td></tr>
        <tr><td>Estado de la cuota</td><td class="valor">{{ $resumen['estado']->etiqueta() }}</td></tr>
    </table>

    <p class="nota">
        Emitido el {{ $emitido->format('d-m-Y H:i') }}.
        Consultas: {{ config('cpp.responsable.email') }}.
    </p>
</body>
</html>
