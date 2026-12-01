<div>
    <h1 class="text-lg font-semibold text-gray-900 mb-1">Mis datos</h1>

    @if ($enviado)
        <div class="rounded-md border border-green-300 bg-green-50 p-4 text-sm text-green-900" role="status">
            Si los datos corresponden a un apoderado registrado, recibirás en el correo registrado un acuse de recibo y,
            dentro de {{ $plazo }} días corridos, la respuesta. Revisa también la carpeta de spam.
        </div>
        <a href="{{ route('home') }}" class="inline-block mt-4 text-sm underline" wire:navigate>Volver al inicio</a>
    @else
        <p class="text-sm text-gray-600 mb-4">
            Puedes ejercer tus derechos sobre tus datos personales (Ley 19.628, modificada por la Ley 21.719).
            Por seguridad no mostramos datos en pantalla: respondemos solo al correo registrado, en un plazo de {{ $plazo }} días corridos.
            Para corregir un dato puntual también puedes usar <a href="{{ route('solicitar-correccion') }}" class="underline" wire:navigate>Corregir mis datos</a>.
        </p>

        <form wire:submit="enviar" class="space-y-4">
            <fieldset>
                <legend class="block font-medium text-sm text-gray-700">¿Qué quieres hacer?</legend>
                <div class="mt-1 space-y-2">
                    @foreach ($derechos as $d)
                        <label class="flex items-start gap-2 text-sm">
                            <input type="radio" value="{{ $d->value }}" wire:model="tipo" class="mt-0.5 border-gray-300 text-indigo-600">
                            <span><strong>{{ $d->etiqueta() }}</strong>: {{ $d->descripcion() }}</span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('tipo')" class="mt-1" />
            </fieldset>

            <div>
                <x-input-label for="email" value="Correo con que registraste a tu familia" />
                <x-text-input id="email" type="email" wire:model="email" class="mt-1 block w-full" autocomplete="email" />
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <div class="grid grid-cols-3 gap-2">
                <div>
                    <x-input-label for="tipo_documento" value="Documento" />
                    <select id="tipo_documento" wire:model.live="tipo_documento" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                        @foreach ($tiposDocumento as $t)<option value="{{ $t->value }}">{{ $t->etiqueta() }}</option>@endforeach
                    </select>
                </div>
                <div class="col-span-2">
                    <x-input-label for="documento" value="Número (si lo registraste)" />
                    <x-text-input id="documento" wire:model="documento" class="mt-1 block w-full" autocomplete="off" />
                </div>
            </div>
            <x-input-error :messages="$errors->get('documento')" />

            <div>
                <x-input-label for="detalle" value="Detalle (opcional)" />
                <textarea id="detalle" wire:model="detalle" rows="3" maxlength="2000" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm"></textarea>
                <x-input-error :messages="$errors->get('detalle')" class="mt-1" />
            </div>

            <div>
                <label class="inline-flex items-start gap-2 text-sm">
                    <input type="checkbox" wire:model="acepta_politica" class="mt-0.5 rounded border-gray-300 text-indigo-600">
                    <span>Acepto la <a href="{{ route('privacidad') }}" target="_blank" class="underline">política de privacidad</a>.</span>
                </label>
                <x-input-error :messages="$errors->get('acepta_politica')" class="mt-1" />
            </div>

            <div class="flex justify-end">
                <x-primary-button wire:loading.attr="disabled">Enviar solicitud</x-primary-button>
            </div>
        </form>
    @endif
</div>
