<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Reportes {{ $anio?->anio }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="flex flex-wrap items-end gap-3 text-sm">
                @foreach (['recaudacion' => 'Recaudación por nivel/curso', 'morosos' => 'Morosos', 'devoluciones' => 'Devoluciones'] as $valor => $etiqueta)
                    <button type="button" wire:click="$set('tipo', '{{ $valor }}')"
                        @class(['px-3 py-1 rounded-md border', 'bg-gray-800 text-white' => $tipo === $valor])>{{ $etiqueta }}</button>
                @endforeach

                @if ($tipo === 'morosos')
                    <select wire:model.live="nivelId" class="border-gray-300 rounded-md text-sm" aria-label="Filtrar por nivel">
                        <option value="">Todos los niveles</option>
                        @foreach ($niveles as $n)<option value="{{ $n->id }}">{{ $n->nombre }}</option>@endforeach
                    </select>
                @endif

                @if ($tipo === 'devoluciones')
                    <label>Desde <x-text-input type="date" wire:model.live="desde" /></label>
                    <label>Hasta <x-text-input type="date" wire:model.live="hasta" /></label>
                @endif

                @if ($tipo !== 'morosos' || auth()->user()->esAdministrador())
                    <x-primary-button type="button" wire:click="exportar" class="ms-auto">Exportar a Excel</x-primary-button>
                @endif
            </div>

            @if ($tipo === 'morosos')
                <p class="text-xs text-gray-600">Este listado contiene datos personales: su consulta queda registrada en la auditoría. Úsalo solo para la cobranza de la cuota.</p>
            @endif

            @if ($totales)
                <div class="bg-white shadow sm:rounded-lg p-4 text-sm grid gap-2 sm:grid-cols-4">
                    <p>Cuotas (neto): <strong>{{ \App\Support\Formato::pesos($totales['cuotas']) }}</strong></p>
                    <p>Devoluciones: <strong>{{ \App\Support\Formato::pesos($totales['devoluciones']) }}</strong></p>
                    <p>Libros: <strong>{{ \App\Support\Formato::pesos($totales['libros']) }}</strong></p>
                    <p>Grupos al día: <strong>{{ $totales['grupos_al_dia'] }} de {{ $totales['grupos'] }}</strong></p>
                </div>
            @endif

            <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            @foreach ($encabezados as $e)<th class="p-3">{{ $e }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filas as $fila)
                            <tr class="border-b align-top">
                                @foreach ($fila as $clave => $valor)
                                    <td class="p-3">{{ in_array($clave, ['saldo', 'monto'], true) ? \App\Support\Formato::pesos($valor) : $valor }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ max(1, count($encabezados)) }}" class="p-4 text-gray-500">Sin datos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
