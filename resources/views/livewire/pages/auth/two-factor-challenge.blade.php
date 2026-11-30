<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] #[Title('Verificación en dos pasos')] class extends Component
{
    public string $code = '';

    public string $recovery_code = '';

    public bool $usarRecuperacion = false;

    public function mount(): void
    {
        if (! $this->usuarioPendiente()) {
            $this->redirectRoute('login', navigate: true);
        }
    }

    public function alternar(): void
    {
        $this->usarRecuperacion = ! $this->usarRecuperacion;
        $this->reset('code', 'recovery_code');
        $this->resetErrorBag();
    }

    public function verificar(TwoFactorAuthenticationProvider $provider): void
    {
        $user = $this->usuarioPendiente();

        if (! $user) {
            $this->redirectRoute('login', navigate: true);

            return;
        }

        $clave = 'dos-factores|'.$user->getKey().'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Demasiados intentos. Intenta de nuevo en '.RateLimiter::availableIn($clave).' segundos.',
            ]);
        }

        if ($this->usarRecuperacion) {
            $this->validate(['recovery_code' => 'required|string']);

            $valido = collect($user->recoveryCodes())
                ->first(fn ($codigo) => hash_equals($codigo, trim($this->recovery_code)));

            if ($valido) {
                $user->replaceRecoveryCode($valido);
            }
        } else {
            $this->validate(['code' => 'required|string']);

            $valido = $provider->verify(
                Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
                preg_replace('/\s+/', '', $this->code),
            );
        }

        if (! $valido) {
            RateLimiter::hit($clave, 60);

            throw ValidationException::withMessages([
                $this->usarRecuperacion ? 'recovery_code' : 'code' => 'El código no es válido.',
            ]);
        }

        RateLimiter::clear($clave);

        $remember = (bool) Session::pull('login.remember', false);
        Session::forget(['login.id', 'login.expira']);

        Auth::guard('web')->login($user, $remember);
        Session::regenerate();

        $this->redirectIntended(default: route('inicio', absolute: false), navigate: true);
    }

    private function usuarioPendiente(): ?User
    {
        $id = Session::get('login.id');
        $expira = (int) Session::get('login.expira', 0);

        if (! $id || $expira < now()->getTimestamp()) {
            Session::forget(['login.id', 'login.remember', 'login.expira']);

            return null;
        }

        $user = User::find($id);

        return $user && $user->activo && $user->hasEnabledTwoFactorAuthentication() ? $user : null;
    }
}; ?>

<div>
    <h1 class="text-lg font-semibold text-gray-900 mb-2">Verificación en dos pasos</h1>

    <p class="mb-4 text-sm text-gray-600">
        @if ($usarRecuperacion)
            Ingresa uno de tus códigos de recuperación.
        @else
            Ingresa el código de 6 dígitos de tu aplicación autenticadora.
        @endif
    </p>

    <form wire:submit="verificar">
        @if ($usarRecuperacion)
            <div>
                <x-input-label for="recovery_code" value="Código de recuperación" />
                <x-text-input wire:model="recovery_code" id="recovery_code" class="block mt-1 w-full" type="text" autocomplete="one-time-code" autofocus />
                <x-input-error :messages="$errors->get('recovery_code')" class="mt-2" />
            </div>
        @else
            <div>
                <x-input-label for="code" value="Código" />
                <x-text-input wire:model="code" id="code" class="block mt-1 w-full" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus />
                <x-input-error :messages="$errors->get('code')" class="mt-2" />
            </div>
        @endif

        <div class="flex items-center justify-between mt-6 gap-3">
            <button type="button" wire:click="alternar" class="underline text-sm text-gray-600 hover:text-gray-900">
                {{ $usarRecuperacion ? 'Usar código de la aplicación' : 'Usar un código de recuperación' }}
            </button>

            <x-primary-button>Verificar</x-primary-button>
        </div>
    </form>
</div>
