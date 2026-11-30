<x-mail-layout>
    <p>Hola:</p>
    <p>Este es el estado de la cuota del Centro de Padres que pediste consultar.</p>
    @foreach ($cuotas as $item)
        <p style="margin-bottom: 4px;"><strong>Grupo familiar {{ $item['grupo'] }} · Cuota {{ $item['anio'] }}</strong></p>
        <p style="margin-top: 0;">
            Estado: <strong>{{ $item['resumen']['estado']->etiqueta() }}</strong> ·
            Monto: {{ \App\Support\Formato::pesos($item['resumen']['monto']) }} ·
            Pagado: {{ \App\Support\Formato::pesos($item['resumen']['pagado']) }} ·
            Saldo: {{ \App\Support\Formato::pesos($item['resumen']['saldo']) }}
        </p>
        @if ($item['por_confirmar'] > 0)
            <p style="margin-top: 0;">Transferencias informadas pendientes de validación: {{ \App\Support\Formato::pesos($item['por_confirmar']) }}.</p>
        @endif
    @endforeach
    @if ($adjuntos > 0)
        <p>Adjuntamos {{ $adjuntos }} recibo(s) en PDF.</p>
    @endif
    @if ($datosTransferencia)
        <p>Para pagar por transferencia: {{ $datosTransferencia }}. Luego infórmala en <a href="{{ route('informar-transferencia') }}">{{ route('informar-transferencia') }}</a>.</p>
    @endif
</x-mail-layout>
