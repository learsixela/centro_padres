<div>
    <h1 class="text-lg font-semibold text-gray-900 mb-1">Informar transferencia</h1>

    @if ($enviado)
        <div class="rounded-md border border-green-300 bg-green-50 p-4 text-sm text-green-900 space-y-2" role="status">
            <p class="font-semibold">Recibimos la información.</p>
            <p>Si los datos corresponden a un apoderado registrado, validaremos la transferencia contra la cartola
                y te enviaremos el recibo al correo registrado.</p>
        </div>
        <div class="mt-4 flex gap-4 text-sm">
            <button type="button" class="underline" wire:click="$set('enviado', false)">Informar otra</button>
            <a href="{{ route('home') }}" class="underline" wire:navigate>Volver al inicio</a>
        </div>
    @else
        @if ($cuenta->isNotEmpty())
            <div class="rounded-md bg-gray-50 border p-3 text-sm text-gray-700 mb-4">
                <p class="font-medium mb-1">Datos para transferir{{ $monto ? ' la cuota de '.\App\Support\Formato::pesos($monto) : '' }}</p>
                @foreach ($cuenta as $etiqueta => $valor)
                    <p>{{ $etiqueta }}: {{ $valor }}</p>
                @endforeach
            </div>
        @endif

        <form wire:submit="informar" class="space-y-4">
            <fieldset>
                <legend class="block font-medium text-sm text-gray-700">¿Qué pagaste?</legend>
                <div class="mt-1 flex gap-4 text-sm">
                    <label class="inline-flex items-center gap-2"><input type="radio" value="cuota" wire:model="concepto" class="border-gray-300 text-indigo-600"> Cuota del Centro de Padres</label>
                    <label class="inline-flex items-center gap-2"><input type="radio" value="libros" wire:model="concepto" class="border-gray-300 text-indigo-600"> Pedido de libros</label>
                </div>
                <x-input-error :messages="$errors->get('concepto')" class="mt-1" />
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
                        @foreach ($tipos as $t)<option value="{{ $t->value }}">{{ $t->etiqueta() }}</option>@endforeach
                    </select>
                </div>
                <div class="col-span-2">
                    <x-input-label for="documento" value="Número (si lo registraste)" />
                    <x-text-input id="documento" wire:model="documento" class="mt-1 block w-full" autocomplete="off" />
                </div>
            </div>
            <x-input-error :messages="$errors->get('documento')" />

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <x-input-label for="fecha" value="Fecha de la transferencia" />
                    <x-text-input id="fecha" type="date" wire:model="fecha" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('fecha')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="monto" value="Monto (pesos)" />
                    <x-text-input id="monto" type="number" min="1" step="1" inputmode="numeric" wire:model="monto" class="mt-1 block w-full" />
                    <x-input-error :messages="$errors->get('monto')" class="mt-1" />
                </div>
            </div>

            <div>
                <x-input-label for="nro_operacion" value="N.° de operación (del comprobante del banco)" />
                <x-text-input id="nro_operacion" wire:model="nro_operacion" class="mt-1 block w-full" autocomplete="off" />
                <x-input-error :messages="$errors->get('nro_operacion')" class="mt-1" />
            </div>

            <div>
                <label class="inline-flex items-start gap-2 text-sm">
                    <input type="checkbox" wire:model="acepta_politica" class="mt-0.5 rounded border-gray-300 text-indigo-600">
                    <span>Acepto la <a href="{{ route('privacidad') }}" target="_blank" class="underline">política de privacidad</a>.</span>
                </label>
                <x-input-error :messages="$errors->get('acepta_politica')" class="mt-1" />
            </div>

            <div class="flex justify-end">
                <x-primary-button wire:loading.attr="disabled">Informar</x-primary-button>
            </div>
        </form>
    @endif
</div>
