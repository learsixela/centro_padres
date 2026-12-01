<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Catálogo de libros {{ $anio?->anio }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-auth-session-status :status="session('status')" />

            <p class="text-sm text-gray-600">
                Compra de libros: <strong>{{ $anio?->abre_compra_libros ? 'abierta' : 'cerrada' }}</strong> (se cambia en Parámetros).
                Cambiar un precio no modifica los pedidos ya creados.
            </p>

            <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="p-3">Nivel</th>
                            <th class="p-3">Asignatura</th>
                            <th class="p-3">Precio (pesos)</th>
                            <th class="p-3">Se ofrece</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($catalogo as $libro)
                            <tr class="border-b" wire:key="libro-{{ $libro->id }}">
                                <td class="p-3">{{ $libro->nivel->nombre }}</td>
                                <td class="p-3">{{ $libro->asignatura->etiqueta() }}</td>
                                <td class="p-3">
                                    <x-text-input type="number" min="1" step="1" class="w-32" wire:model="libros.{{ $libro->id }}.precio" aria-label="Precio" />
                                    <x-input-error :messages="$errors->get('libros.'.$libro->id.'.precio')" />
                                </td>
                                <td class="p-3"><input type="checkbox" class="rounded border-gray-300 text-indigo-600" wire:model="libros.{{ $libro->id }}.activo" aria-label="Se ofrece"></td>
                                <td class="p-3"><button type="button" class="underline text-indigo-700" wire:click="guardar({{ $libro->id }})">Guardar</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-4 text-gray-500">No hay catálogo para el año activo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-gray-500">4° medio no compra libros; 3° medio solo Lenguaje (§7.6).</p>
        </div>
    </div>
</div>
