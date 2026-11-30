<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Política de privacidad</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <form wire:submit="aceptar" class="bg-white shadow sm:rounded-lg p-6 space-y-4 text-sm text-gray-700">
                <p>Actualizamos nuestra política de privacidad (versión {{ $version }}). Para seguir usando el sistema, revísala y acéptala.</p>
                <p><a href="{{ route('privacidad') }}" target="_blank" class="underline text-indigo-700">Leer la política de privacidad</a></p>
                <label class="inline-flex items-start gap-2">
                    <input type="checkbox" wire:model="acepta" class="mt-0.5 rounded border-gray-300 text-indigo-600">
                    <span>Leí y acepto la política de privacidad.</span>
                </label>
                <x-input-error :messages="$errors->get('acepta')" />
                <x-primary-button>Aceptar y continuar</x-primary-button>
            </form>
        </div>
    </div>
</div>
