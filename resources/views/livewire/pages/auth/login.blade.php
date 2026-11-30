<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] #[Title('Ingresar')] class extends Component
{
    public LoginForm $form;

    public function login(): void
    {
        $this->validate();

        if (! $this->form->authenticate()) {
            $this->redirectRoute('two-factor.login', navigate: true);

            return;
        }

        Session::regenerate();

        $this->redirectIntended(default: route('inicio', absolute: false), navigate: true);
    }
}; ?>

<div>
    <h1 class="text-lg font-semibold text-gray-900 mb-4">Ingresar</h1>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="login">
        <div>
            <x-input-label for="email" value="Correo electrónico" />
            <x-text-input wire:model="form.email" id="email" class="block mt-1 w-full" type="email" name="email" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Contraseña" />
            <x-text-input wire:model="form.password" id="password" class="block mt-1 w-full"
                            type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <div class="block mt-4">
            <label for="remember" class="inline-flex items-center">
                <input wire:model="form.remember" id="remember" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">Mantener la sesión iniciada</span>
            </label>
        </div>

        <div class="flex items-center justify-between mt-6 gap-3">
            <div class="flex flex-col gap-1">
                <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('password.request') }}" wire:navigate>¿Olvidaste tu contraseña?</a>
                <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('registro') }}" wire:navigate>Registrarme como apoderado</a>
            </div>

            <x-primary-button>
                Ingresar
            </x-primary-button>
        </div>
    </form>
</div>
