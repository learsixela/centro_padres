<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Cuadre diario</h2>
    </x-slot>

    @php $p = fn (int $m) => \App\Support\Formato::pesos($m); @endphp

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow sm:rounded-lg p-4 flex flex-wrap items-end gap-3 text-sm">
                <div>
                    <x-input-label for="desde" value="Desde" />
                    <x-text-input id="desde" type="date" wire:model.live="desde" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="hasta" value="Hasta" />
                    <x-text-input id="hasta" type="date" wire:model.live="hasta" class="mt-1" />
                </div>
                <x-input-error :messages="$errors->get('hasta')" />
                <p class="text-gray-500">Pagos confirmados en el período (por fecha de confirmación).</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="bg-white shadow sm:rounded-lg p-4">
                    <p class="text-sm text-gray-600">Total recaudado</p>
                    <p class="text-2xl font-semibold tabular-nums">{{ $p($datos['total']) }}</p>
                    <p class="text-xs text-gray-500">{{ $datos['cantidad'] }} pago(s)</p>
                </div>
                <div class="bg-white shadow sm:rounded-lg p-4">
                    <p class="text-sm text-gray-600">Efectivo esperado en caja</p>
                    <p class="text-2xl font-semibold tabular-nums">{{ $p($datos['efectivo_neto']) }}</p>
                    <p class="text-xs text-gray-500">Efectivo recibido menos devoluciones en efectivo</p>
                </div>
                <div class="bg-white shadow sm:rounded-lg p-4 text-sm">
                    <p>Anulaciones: {{ $datos['anulados']['cantidad'] }} · {{ $p($datos['anulados']['total']) }}</p>
                    <p>Devoluciones: {{ $datos['devoluciones']['cantidad'] }} · {{ $p($datos['devoluciones']['total']) }}</p>
                </div>
            </div>

            <section class="bg-white shadow sm:rounded-lg p-4">
                <h3 class="font-semibold text-gray-900 mb-2">Por medio de pago</h3>
                <table class="min-w-full text-sm">
                    <tbody>
                        @foreach ($datos['por_medio'] as $fila)
                            <tr class="border-b">
                                <td class="py-1.5">{{ $fila['etiqueta'] }}</td>
                                <td class="py-1.5 text-right text-gray-500">{{ $fila['cantidad'] }}</td>
                                <td class="py-1.5 text-right font-medium tabular-nums">{{ $p($fila['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <section class="bg-white shadow sm:rounded-lg p-4 overflow-x-auto">
                <h3 class="font-semibold text-gray-900 mb-2">Por usuario que registró o confirmó</h3>
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="py-1.5">Usuario</th>
                            @foreach ($datos['por_medio'] as $fila)<th class="py-1.5 text-right">{{ $fila['etiqueta'] }}</th>@endforeach
                            <th class="py-1.5 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($datos['por_usuario'] as $fila)
                            <tr class="border-b">
                                <td class="py-1.5">{{ $fila['usuario'] }}</td>
                                @foreach ($fila['por_medio'] as $monto)<td class="py-1.5 text-right tabular-nums">{{ $p($monto) }}</td>@endforeach
                                <td class="py-1.5 text-right font-medium tabular-nums">{{ $p($fila['total']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-3 text-gray-500">Sin pagos en el período.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</div>
