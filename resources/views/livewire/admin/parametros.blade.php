<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Parámetros</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-auth-session-status :status="session('status')" />

            <section class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 mb-4">Años escolares</h3>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="py-2 pr-4">Año</th>
                                <th class="py-2 pr-4">Cuota (pesos)</th>
                                <th class="py-2 pr-4">Compra de libros</th>
                                <th class="py-2 pr-4">Estado</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($listaAnios as $a)
                                <tr class="border-b" wire:key="anio-{{ $a->id }}">
                                    <td class="py-2 pr-4 font-medium">{{ $a->anio }}</td>
                                    <td class="py-2 pr-4">
                                        <x-text-input type="number" min="1" step="1" class="w-32" wire:model="anios.{{ $a->id }}.monto_cuota" />
                                        <x-input-error :messages="$errors->get('anios.'.$a->id.'.monto_cuota')" class="mt-1" />
                                    </td>
                                    <td class="py-2 pr-4">
                                        <label class="inline-flex items-center gap-2">
                                            <input type="checkbox" class="rounded border-gray-300 text-indigo-600" wire:model="anios.{{ $a->id }}.abre_compra_libros">
                                            <span>Abierta</span>
                                        </label>
                                    </td>
                                    <td class="py-2 pr-4">
                                        @if ($a->activo)
                                            <span class="inline-block rounded bg-green-100 text-green-800 px-2 py-0.5 text-xs font-medium">Activo</span>
                                        @else
                                            <button type="button" class="text-indigo-700 underline text-xs" wire:click="activarAnio({{ $a->id }})" wire:confirm="¿Activar el año {{ $a->anio }}? El año activo actual quedará inactivo.">Activar</button>
                                        @endif
                                    </td>
                                    <td class="py-2 text-right">
                                        <x-secondary-button wire:click="guardarAnio({{ $a->id }})">Guardar</x-secondary-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <form wire:submit="crearAnio" class="mt-6 flex flex-wrap items-end gap-3">
                    <div>
                        <x-input-label for="nuevoAnio" value="Nuevo año" />
                        <x-text-input id="nuevoAnio" type="number" class="w-28 mt-1" wire:model="nuevoAnio" />
                        <x-input-error :messages="$errors->get('nuevoAnio')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="nuevoMonto" value="Cuota (pesos)" />
                        <x-text-input id="nuevoMonto" type="number" class="w-32 mt-1" wire:model="nuevoMonto" />
                        <x-input-error :messages="$errors->get('nuevoMonto')" class="mt-1" />
                    </div>
                    <x-primary-button>Crear año</x-primary-button>
                </form>
            </section>

            <form wire:submit="guardarParametros" class="bg-white shadow sm:rounded-lg p-6 space-y-6">
                @foreach ($grupos as $grupo => $definiciones)
                    <fieldset>
                        <legend class="font-semibold text-gray-900 mb-3">{{ $grupo }}</legend>
                        <div class="grid gap-4 sm:grid-cols-2">
                            @foreach ($definiciones as $clave => $def)
                                <div wire:key="param-{{ $clave }}">
                                    <x-input-label :for="$clave" :value="$def['etiqueta']" />
                                    <x-text-input :id="$clave" class="block w-full mt-1"
                                        :type="$def['tipo'] === 'entero' ? 'number' : 'text'"
                                        wire:model="valores.{{ $clave }}" />
                                    <x-input-error :messages="$errors->get('valores.'.$clave)" class="mt-1" />
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach

                <x-primary-button>Guardar parámetros</x-primary-button>
            </form>
        </div>
    </div>
</div>
