<div>
    <h1 class="text-lg font-semibold text-gray-900 mb-1">Elegir libros</h1>
    <p class="text-sm text-gray-600 mb-4">Grupo familiar <span class="font-mono">{{ $grupo->codigo }}</span></p>

    @if ($creado)
        <div class="rounded-md border border-green-300 bg-green-50 p-4 text-sm text-green-900 space-y-2" role="status">
            <p class="font-semibold">Pedido {{ $creado['numero'] }} registrado por {{ \App\Support\Formato::pesos($creado['total']) }}.</p>
            <p>Queda pendiente de pago. Te enviamos el detalle al correo registrado.</p>
            @if ($datosTransferencia)
                <p>Para pagar por transferencia: {{ $datosTransferencia }}.</p>
            @endif
            <p>Luego infórmala en <a href="{{ route('informar-transferencia') }}" class="underline">Informar transferencia</a> eligiendo "Pedido de libros".</p>
        </div>
        <button type="button" class="mt-4 text-sm underline" wire:click="otroPedido">Hacer otro pedido</button>
    @elseif ($bloqueo)
        <div class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
            Por ahora no es posible comprar: {{ $bloqueo }}
        </div>
    @else
        <form wire:submit="confirmar" class="space-y-4">
            @foreach ($opciones as $op)
                <fieldset class="border rounded-md p-3" wire:key="hijo-{{ $op['hijo']->id }}">
                    <legend class="px-1 text-sm font-medium text-gray-900">
                        {{ $op['hijo']->nombre }}
                        <span class="text-gray-500 font-normal">· {{ $op['hijo']->nivel?->nombre ?? 'sin nivel' }}</span>
                    </legend>

                    @if ($op['estado'] === 'nivel_pendiente')
                        <p class="text-sm text-amber-700">Nivel pendiente: escríbenos para actualizarlo antes de pedir libros.</p>
                    @elseif ($op['estado'] === 'sin_libros')
                        <p class="text-sm text-gray-500">No compra libros en este nivel.</p>
                    @else
                        <div class="space-y-1">
                            @foreach ($op['libros'] as $libro)
                                @php $yaPedido = in_array($libro->id, $op['pedidos'], true); @endphp
                                <label class="flex items-center justify-between gap-2 text-sm" wire:key="l-{{ $op['hijo']->id }}-{{ $libro->id }}">
                                    <span class="inline-flex items-center gap-2">
                                        <input type="checkbox" class="rounded border-gray-300 text-indigo-600"
                                            wire:model.live="seleccion.{{ $op['hijo']->id }}.{{ $libro->id }}" @disabled($yaPedido)>
                                        {{ $libro->asignatura->etiqueta() }}
                                        @if ($yaPedido)<span class="text-xs text-gray-500">(ya pedido)</span>@endif
                                    </span>
                                    <span>{{ \App\Support\Formato::pesos($libro->precio) }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </fieldset>
            @endforeach

            <x-input-error :messages="$errors->get('seleccion')" />

            <div class="flex items-center justify-between">
                <p class="text-sm">Total: <strong>{{ \App\Support\Formato::pesos($total) }}</strong></p>
                <x-primary-button wire:loading.attr="disabled">Confirmar pedido</x-primary-button>
            </div>
        </form>
    @endif
</div>
