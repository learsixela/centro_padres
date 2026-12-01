<div>
    <h1 class="text-lg font-semibold text-gray-900 mb-1">Comprar libros</h1>

    @if ($enviado)
        <div class="rounded-md border border-green-300 bg-green-50 p-4 text-sm text-green-900" role="status">
            Si los datos corresponden a una familia registrada, te enviamos al correo registrado un enlace personal
            para elegir los libros (vence en {{ \App\Mail\AccesoLibros::MINUTOS }} minutos). Revisa también la carpeta de spam.
        </div>
        <a href="{{ route('home') }}" class="inline-block mt-4 text-sm underline" wire:navigate>Volver al inicio</a>
    @else
        <p class="text-sm text-gray-600 mb-4">
            Los libros se pueden comprar cuando la cuota del año está pagada. Por seguridad no mostramos datos en pantalla:
            te enviaremos un enlace al correo registrado.
        </p>

        <form wire:submit="solicitar" class="space-y-4">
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
                <x-primary-button wire:loading.attr="disabled">Enviarme el enlace</x-primary-button>
            </div>
        </form>
    @endif
</div>
