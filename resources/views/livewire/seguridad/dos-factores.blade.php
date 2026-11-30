<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Verificación en dos pasos</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg p-6 space-y-4">
                <x-auth-session-status :status="session('status')" />

                @if ($activo)
                    <p class="text-sm text-green-700 font-medium">La verificación en dos pasos está activa en tu cuenta.</p>
                @elseif ($pendienteConfirmar)
                    <p class="text-sm text-gray-700">
                        1. Escanea este código con tu aplicación autenticadora (Google Authenticator, Microsoft Authenticator, 1Password, etc.).
                    </p>
                    <div class="inline-block p-3 bg-white border rounded">{!! $user->twoFactorQrCodeSvg() !!}</div>
                    <p class="text-xs text-gray-500">
                        ¿No puedes escanear? Ingresa esta clave manualmente:
                        <code class="font-mono select-all">{{ decrypt($user->two_factor_secret) }}</code>
                    </p>

                    <form wire:submit="confirmar" class="space-y-3">
                        <div>
                            <x-input-label for="codigo" value="2. Ingresa el código de 6 dígitos que muestra la aplicación" />
                            <x-text-input wire:model="codigo" id="codigo" class="block mt-1 w-full sm:w-48" inputmode="numeric" autocomplete="one-time-code" />
                            <x-input-error :messages="$errors->get('codigo')" class="mt-2" />
                        </div>
                        <div class="flex gap-3">
                            <x-primary-button>Confirmar</x-primary-button>
                            <x-secondary-button type="button" wire:click="deshabilitar">Cancelar</x-secondary-button>
                        </div>
                    </form>
                @else
                    <p class="text-sm text-gray-700">
                        La verificación en dos pasos agrega un código temporal desde tu teléfono al ingresar.
                        @if ($user->esPersonal())
                            <strong>Es obligatoria para ejecutivos y administradores.</strong>
                        @endif
                    </p>
                    <x-primary-button wire:click="habilitar">Activar</x-primary-button>
                @endif

                @if ($activo)
                    @if ($mostrarCodigosRecuperacion)
                        <div class="rounded-md bg-gray-50 border p-4">
                            <p class="text-sm text-gray-700 mb-2">
                                Guarda estos códigos de recuperación en un lugar seguro. Cada uno sirve una sola vez si pierdes tu teléfono.
                            </p>
                            <ul class="grid grid-cols-2 gap-1 font-mono text-sm">
                                @foreach ($user->recoveryCodes() as $codigoRecuperacion)
                                    <li>{{ $codigoRecuperacion }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="flex flex-wrap gap-3">
                        <x-secondary-button wire:click="regenerarCodigos">Generar nuevos códigos de recuperación</x-secondary-button>
                        @unless ($user->esPersonal())
                            <x-danger-button wire:click="deshabilitar" wire:confirm="¿Desactivar la verificación en dos pasos?">Desactivar</x-danger-button>
                        @endunless
                    </div>

                    @if ($user->esPersonal())
                        <a href="{{ route('panel') }}" class="inline-block text-sm underline text-indigo-700" wire:navigate>Ir al panel</a>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
