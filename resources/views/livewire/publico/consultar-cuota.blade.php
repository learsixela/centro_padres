<div>
    <h1 class="text-lg font-semibold text-gray-900 mb-1">Consultar mi cuota</h1>

    @if ($enviado)
        <div class="rounded-md border border-green-300 bg-green-50 p-4 text-sm text-green-900" role="status">
            Si el correo corresponde a una familia registrada, te enviamos el estado de la cuota y los recibos a ese correo.
            Revisa también la carpeta de spam.
        </div>
        <a href="{{ route('home') }}" class="inline-block mt-4 text-sm underline" wire:navigate>Volver al inicio</a>
    @else
        <p class="text-sm text-gray-600 mb-4">
            Por seguridad no mostramos datos en pantalla: te enviaremos el estado de la cuota y los recibos al correo registrado.
        </p>

        <form wire:submit="consultar" class="space-y-4">
            <div>
                <x-input-label for="email" value="Correo con que registraste a tu familia" />
                <x-text-input id="email" type="email" wire:model="email" class="mt-1 block w-full" autocomplete="email" />
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <x-input-label for="tipo_documento" value="Documento" />
                    <select id="tipo_documento" wire:model.live="tipo_documento" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        @foreach ($tipos as $t)<option value="{{ $t->value }}">{{ $t->etiqueta() }}</option>@endforeach
                    </select>
                </div>
                <div class="col-span-2">
                    <x-input-label for="documento" value="Número (si lo registraste)" />
                    <x-text-input id="documento" wire:model="documento" class="mt-1 block w-full" autocomplete="off" />
                </div>
            </div>
            <x-input-error :messages="$errors->get('documento')" />

            <div class="flex justify-end">
                <x-primary-button wire:loading.attr="disabled">Enviarme el estado</x-primary-button>
            </div>
        </form>
    @endif
</div>
