<?php

namespace App\Livewire\Forms;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    /** Intentos permitidos por minuto (§12: rate limit en login 5/min). */
    public const MAX_INTENTOS = 5;

    /** Minutos que dura la etapa intermedia "contraseña OK, falta código 2FA". */
    public const MINUTOS_DESAFIO = 10;

    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    #[Validate('boolean')]
    public bool $remember = false;

    /**
     * Valida credenciales. Devuelve true si la sesión quedó iniciada, o false
     * si el usuario tiene 2FA y debe pasar por el desafío del código.
     *
     * @throws ValidationException
     */
    public function authenticate(): bool
    {
        $this->ensureIsNotRateLimited();

        $guard = Auth::guard('web');
        $credenciales = $this->only(['email', 'password']);
        $user = $guard->getProvider()->retrieveByCredentials($credenciales);

        if (! $user instanceof User || ! $guard->getProvider()->validateCredentials($user, $credenciales)) {
            event(new Failed('web', $user, $credenciales));
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'form.email' => trans('auth.failed'),
            ]);
        }

        if (! $user->activo) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages([
                'form.email' => 'Tu cuenta está desactivada. Contacta al Centro de Padres.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        if (User::dosFactoresExigidos() && $user->hasEnabledTwoFactorAuthentication()) {
            Session::put([
                'login.id' => $user->getKey(),
                'login.remember' => $this->remember,
                'login.expira' => now()->addMinutes(self::MINUTOS_DESAFIO)->getTimestamp(),
            ]);

            return false;
        }

        $guard->login($user, $this->remember);

        return true;
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_INTENTOS)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form.email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}
