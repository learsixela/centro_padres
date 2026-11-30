<div>
    <h1 class="text-lg font-semibold text-gray-900 mb-2">Activar cuenta</h1>

    @if (! $valido)
        <div class="rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-900" role="alert">
            El enlace no es válido, ya fue usado o venció. Pide uno nuevo al Centro de Padres
            ({{ config('cpp.responsable.email') }}).
        </div>
    @elseif ($duplicado)
        <div class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 space-y-3" role="alert">
            <p class="font-semibold">Este documento ya está registrado.</p>
            <p>Solicita una corrección y un administrador la revisará.</p>
            <a href="{{ route('solicitar-correccion') }}" wire:navigate
               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest">
                Solicitar corrección
            </a>
        </div>
    @else
        <p class="text-sm text-gray-600 mb-4">Hola, {{ $nombre }}. Para activar tu cuenta ingresa tu documento y crea una contraseña.</p>

        <form wire:submit="activar" class="space-y-4">
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <x-input-label for="tipo_documento" value="Documento" />
                    <select id="tipo_documento" wire:model.live="tipo_documento" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        @foreach ($tipos as $t)
                            <option value="{{ $t->value }}">{{ $t->etiqueta() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-span-2">
                    <x-input-label for="documento" :value="$tipo_documento === 'rut' ? 'RUT' : 'Número'" />
                    <x-text-input id="documento" wire:model="documento" class="mt-1 block w-full" autocomplete="off" />
                </div>
            </div>
            <x-input-error :messages="$errors->get('documento')" />

            <div class="grid sm:grid-cols-2 gap-2">
                <div>
                    <x-input-label for="password" value="Contraseña (mín. 10)" />
                    <x-text-input id="password" type="password" wire:model="password" class="mt-1 block w-full" autocomplete="new-password" />
                </div>
                <div>
                    <x-input-label for="password_confirmation" value="Repite la contraseña" />
                    <x-text-input id="password_confirmation" type="password" wire:model="password_confirmation" class="mt-1 block w-full" autocomplete="new-password" />
                </div>
            </div>
            <x-input-error :messages="$errors->get('password')" />

            <div>
                <label class="inline-flex items-start gap-2 text-sm">
                    <input type="checkbox" wire:model="acepta_politica" class="mt-0.5 rounded border-gray-300 text-indigo-600">
                    <span>Leí y acepto la <a href="{{ route('privacidad') }}" target="_blank" class="underline">política de privacidad</a>.</span>
                </label>
                <x-input-error :messages="$errors->get('acepta_politica')" class="mt-1" />
            </div>

            <div class="flex justify-end">
                <x-primary-button wire:loading.attr="disabled">Activar mi cuenta</x-primary-button>
            </div>
        </form>
    @endif
</div>
