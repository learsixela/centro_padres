<x-mail-layout>
    <p>Hola:</p>
    <p>Recibimos tu solicitud para comprar libros escolares.</p>
    @foreach ($grupos as $g)
        <p style="margin-bottom: 4px;"><strong>Grupo familiar {{ $g['codigo'] }}</strong></p>
        @if ($g['enlace'])
            <p style="margin-top: 0;">
                <a href="{{ $g['enlace'] }}" style="display: inline-block; background: #1f2937; color: #ffffff; padding: 8px 14px; border-radius: 6px; text-decoration: none;">Elegir libros</a><br>
                <span style="font-size: 12px; color: #6b7280;">El enlace es personal y vence en {{ $minutos }} minutos. No lo reenvíes.</span>
            </p>
        @else
            <p style="margin-top: 0;">Por ahora no es posible comprar: {{ $g['bloqueo'] }}</p>
        @endif
        @if ($g['pedidos']->isNotEmpty())
            <p style="margin: 0;">Tus pedidos:</p>
            <ul style="margin-top: 0;">
                @foreach ($g['pedidos'] as $p)
                    <li>{{ $p['numero'] }} · {{ $p['resumen']['estado']->etiqueta() }} · Total {{ \App\Support\Formato::pesos($p['resumen']['monto']) }} · Saldo {{ \App\Support\Formato::pesos($p['resumen']['saldo']) }}</li>
                @endforeach
            </ul>
        @endif
    @endforeach
    <p>Si no pediste este correo, puedes ignorarlo.</p>
</x-mail-layout>
