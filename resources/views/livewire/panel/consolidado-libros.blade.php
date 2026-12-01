<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Consolidado de libros {{ $anio?->anio }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="flex justify-between items-center gap-4">
                <p class="text-sm text-gray-600">Cantidad de libros por nivel, curso y asignatura (sin pedidos anulados), para encargar a la editorial.</p>
                <x-primary-button type="button" wire:click="exportar">Exportar a Excel</x-primary-button>
            </div>

            <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="p-3">Nivel</th>
                            <th class="p-3">Curso</th>
                            <th class="p-3">Asignatura</th>
                            <th class="p-3 text-right">Pagados</th>
                            <th class="p-3 text-right">Pendientes de pago</th>
                            <th class="p-3 text-right">Monto pagado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filas as $f)
                            <tr class="border-b">
                                <td class="p-3">{{ $f['nivel'] }}</td>
                                <td class="p-3">{{ $f['curso'] }}</td>
                                <td class="p-3">{{ $f['asignatura'] }}</td>
                                <td class="p-3 text-right font-medium">{{ $f['pagados'] }}</td>
                                <td class="p-3 text-right">{{ $f['pendientes'] }}</td>
                                <td class="p-3 text-right">{{ \App\Support\Formato::pesos($f['monto_pagados']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-4 text-gray-500">Aún no hay pedidos de libros.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($filas)
                        <tfoot>
                            <tr class="font-semibold">
                                <td class="p-3" colspan="3">Total</td>
                                <td class="p-3 text-right">{{ collect($filas)->sum('pagados') }}</td>
                                <td class="p-3 text-right">{{ collect($filas)->sum('pendientes') }}</td>
                                <td class="p-3 text-right">{{ \App\Support\Formato::pesos(collect($filas)->sum('monto_pagados')) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>
