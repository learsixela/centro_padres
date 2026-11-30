<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Registrar familia</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <form wire:submit="registrar" class="bg-white shadow sm:rounded-lg p-6 space-y-4">
                <fieldset class="space-y-3">
                    <legend class="font-medium text-gray-900">Apoderado</legend>
                    <div class="grid grid-cols-3 gap-2">
                        <select wire:model.live="tipo_documento" class="border-gray-300 rounded-md shadow-sm text-sm" aria-label="Tipo de documento">
                            @foreach ($tipos as $t)<option value="{{ $t->value }}">{{ $t->etiqueta() }}</option>@endforeach
                        </select>
                        <x-text-input wire:model="documento" class="col-span-2" placeholder="Documento" aria-label="Documento" autocomplete="off" />
                    </div>
                    <x-input-error :messages="$errors->get('documento')" />
                    <x-text-input wire:model="nombre" class="w-full" placeholder="Nombre completo" aria-label="Nombre" />
                    <x-input-error :messages="$errors->get('nombre')" />
                    <x-text-input wire:model="email" type="email" class="w-full" placeholder="Correo electrónico" aria-label="Correo" />
                    <x-input-error :messages="$errors->get('email')" />
                    <x-text-input wire:model="telefono" class="w-full" placeholder="Celular (opcional)" aria-label="Celular" />
                    <x-input-error :messages="$errors->get('telefono')" />
                </fieldset>

                <fieldset class="space-y-2">
                    <legend class="font-medium text-gray-900">Hijos</legend>
                    @foreach ($hijos as $i => $h)
                        <div class="flex gap-2" wire:key="rh-{{ $i }}">
                            <x-text-input wire:model="hijos.{{ $i }}.nombre" class="flex-1" placeholder="Nombre y apellidos" aria-label="Nombre del hijo" />
                            <select wire:model="hijos.{{ $i }}.nivel_id" class="border-gray-300 rounded-md text-sm" aria-label="Nivel">
                                <option value="">Nivel…</option>
                                @foreach ($niveles as $n)<option value="{{ $n->id }}">{{ $n->nombre }}</option>@endforeach
                            </select>
                            @if (count($hijos) > 1)
                                <button type="button" wire:click="quitarHijo({{ $i }})" class="text-red-700 px-2" aria-label="Quitar">✕</button>
                            @endif
                        </div>
                        <x-input-error :messages="$errors->get('hijos.'.$i.'.nombre')" />
                    @endforeach
                    <button type="button" wire:click="agregarHijo" class="text-sm underline text-indigo-700">+ Otro hijo</button>
                </fieldset>

                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="enviarActivacion" class="rounded border-gray-300 text-indigo-600">
                    Enviar enlace de activación al correo
                </label>

                <div class="flex justify-end">
                    <x-primary-button>Registrar</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</div>
