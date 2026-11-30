<div>
    <h1 class="text-lg font-semibold text-gray-900 mb-1">Solicitar corrección</h1>

    @if ($enviada)
        <div class="rounded-md border border-green-300 bg-green-50 p-4 text-sm text-green-900" role="status">
            Recibimos tu solicitud. Si corresponde a un registro existente, un administrador la revisará y te responderá por correo.
        </div>
        <a href="{{ route('home') }}" class="inline-block mt-4 text-sm underline" wire:navigate>Volver al inicio</a>
    @else
        <p class="text-sm text-gray-600 mb-4">
            Cuéntanos qué hay que corregir. Por seguridad no mostramos los datos registrados: un administrador revisará tu solicitud.
        </p>

        <form wire:submit="enviar" class="space-y-4">
            <div>
                <x-input-label for="nombre" value="Tu nombre" />
                <x-text-input id="nombre" wire:model="nombre" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('nombre')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="email" value="Tu correo (te responderemos aquí)" />
                <x-text-input id="email" type="email" wire:model="email" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            @unless ($conContexto)
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <x-input-label for="tipo_documento" value="Documento" />
                        <select id="tipo_documento" wire:model.live="tipo_documento" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                            @foreach ($tiposDocumento as $t)
                                <option value="{{ $t->value }}">{{ $t->etiqueta() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <x-input-label for="documento" value="Número" />
                        <x-text-input id="documento" wire:model="documento" class="mt-1 block w-full" autocomplete="off" />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('documento')" />
            @endunless

            <div>
                <x-input-label for="tipo" value="¿Qué necesitas?" />
                <select id="tipo" wire:model="tipo" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                    <option value="correccion_datos">Corregir mis datos (correo, teléfono, documento…)</option>
                    <option value="cambio_apoderado">Soy el nuevo apoderado de los alumnos</option>
                </select>
            </div>

            <div>
                <x-input-label for="motivo" value="Explica el motivo" />
                <textarea id="motivo" wire:model="motivo" rows="4" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm"></textarea>
                <x-input-error :messages="$errors->get('motivo')" class="mt-1" />
            </div>

            <div class="flex justify-end">
                <x-primary-button wire:loading.attr="disabled">Enviar solicitud</x-primary-button>
            </div>
        </form>
    @endif
</div>
