<div>
    <h1 class="text-lg font-semibold text-gray-900 mb-1">Registro de familia</h1>
    <p class="text-sm text-gray-600 mb-4">
        Completa tus datos y los de tus hijos. No necesitas crear una cuenta: el Centro de Padres validará el registro.
    </p>

    @if ($registrado)
        <div class="rounded-md border border-green-300 bg-green-50 p-4 text-sm text-green-900 space-y-2" role="status">
            <p class="font-semibold">¡Recibimos tu registro!</p>
            <p>El Centro de Padres lo validará y te escribirá al correo que indicaste.</p>
        </div>
        <a href="{{ route('home') }}" class="inline-block mt-4 text-sm underline" wire:navigate>Volver al inicio</a>
    @elseif ($duplicado)
        <div class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 space-y-3" role="alert">
            <p class="font-semibold">Este documento ya está registrado.</p>
            <p>Si crees que es un error o necesitas actualizar los datos, solicita una corrección. Un administrador la revisará.</p>
            <a href="{{ route('solicitar-correccion') }}" wire:navigate
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                Solicitar corrección
            </a>
        </div>
    @else
        <form wire:submit="registrar" class="space-y-4">
            <fieldset class="space-y-3">
                <legend class="font-medium text-gray-900">Tus datos</legend>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <x-input-label for="tipo_documento" value="Documento" />
                        <select id="tipo_documento" wire:model.live="tipo_documento" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                            @foreach ($tipos as $tipo)
                                <option value="{{ $tipo->value }}">{{ $tipo->etiqueta() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <x-input-label for="documento" :value="$tipo_documento === 'rut' ? 'RUT' : 'Número'" />
                        <x-text-input id="documento" wire:model="documento" class="mt-1 block w-full" autocomplete="off"
                            :placeholder="$tipo_documento === 'rut' ? '12.345.678-5' : ''" />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('documento')" />

                <div>
                    <x-input-label for="nombre" value="Nombre completo" />
                    <x-text-input id="nombre" wire:model="nombre" class="mt-1 block w-full" autocomplete="name" />
                    <x-input-error :messages="$errors->get('nombre')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="email" value="Correo electrónico" />
                    <x-text-input id="email" type="email" wire:model="email" class="mt-1 block w-full" autocomplete="email" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="telefono" value="Celular (opcional)" />
                    <x-text-input id="telefono" type="tel" wire:model="telefono" class="mt-1 block w-full" placeholder="9 1234 5678" autocomplete="tel" />
                    <x-input-error :messages="$errors->get('telefono')" class="mt-1" />
                </div>
            </fieldset>

            <fieldset class="space-y-3">
                <legend class="font-medium text-gray-900">Tus hijos en el colegio</legend>
                <p class="text-xs text-gray-500">Basta el nombre; el nivel lo puede completar el Centro de Padres.</p>

                @foreach ($hijos as $i => $hijo)
                    <div class="flex gap-2 items-start" wire:key="hijo-{{ $i }}">
                        <div class="flex-1">
                            <label class="sr-only" for="hijo-nombre-{{ $i }}">Nombre del hijo</label>
                            <x-text-input id="hijo-nombre-{{ $i }}" wire:model="hijos.{{ $i }}.nombre" class="block w-full" placeholder="Nombre y apellidos" />
                            <x-input-error :messages="$errors->get('hijos.'.$i.'.nombre')" class="mt-1" />
                        </div>
                        <div>
                            <label class="sr-only" for="hijo-nivel-{{ $i }}">Nivel</label>
                            <select id="hijo-nivel-{{ $i }}" wire:model="hijos.{{ $i }}.nivel_id" class="border-gray-300 rounded-md shadow-sm text-sm">
                                <option value="">Nivel 2027…</option>
                                @foreach ($niveles as $nivel)
                                    <option value="{{ $nivel->id }}">{{ $nivel->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if (count($hijos) > 1)
                            <button type="button" wire:click="quitarHijo({{ $i }})" class="text-red-700 text-sm px-2 py-2" aria-label="Quitar hijo">✕</button>
                        @endif
                    </div>
                @endforeach
                <button type="button" wire:click="agregarHijo" class="text-sm underline text-indigo-700">+ Agregar otro hijo</button>
            </fieldset>

            <div>
                <label class="inline-flex items-start gap-2 text-sm">
                    <input type="checkbox" wire:model="acepta_politica" class="mt-0.5 rounded border-gray-300 text-indigo-600">
                    <span>Leí y acepto la <a href="{{ route('privacidad') }}" target="_blank" class="underline">política de privacidad</a>.</span>
                </label>
                <x-input-error :messages="$errors->get('acepta_politica')" class="mt-1" />
            </div>

            <div class="flex justify-end">
                <x-primary-button wire:loading.attr="disabled">Enviar registro</x-primary-button>
            </div>
        </form>
    @endif
</div>
