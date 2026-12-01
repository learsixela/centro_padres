<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

@php
    $enlaces = [];
    if (auth()->user()->esPersonal()) {
        // Las pantallas de administración se abren desde las tarjetas del panel.
        $enlaces[] = ['ruta' => 'panel', 'texto' => 'Panel'];
        $enlaces[] = ['ruta' => 'panel.buscar', 'texto' => 'Buscar'];
        $enlaces[] = ['ruta' => 'panel.transferencias', 'texto' => 'Transferencias'];
        $enlaces[] = ['ruta' => 'panel.por-validar', 'texto' => 'Por validar'];
        $enlaces[] = ['ruta' => 'panel.cuadre', 'texto' => 'Cuadre'];
        $enlaces[] = ['ruta' => 'panel.reportes', 'texto' => 'Reportes'];
        if (auth()->user()->esAdministrador()) {
            $enlaces[] = ['ruta' => 'admin.solicitudes', 'texto' => 'Solicitudes'];
        }
    }
@endphp

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('inicio') }}" wire:navigate aria-label="Inicio">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @foreach ($enlaces as $enlace)
                        <x-nav-link :href="route($enlace['ruta'])" :active="request()->routeIs($enlace['ruta'])" wire:navigate>
                            {{ $enlace['texto'] }}
                        </x-nav-link>
                    @endforeach
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile')" wire:navigate>Mi perfil</x-dropdown-link>
                        <x-dropdown-link :href="route('seguridad.dos-factores')" wire:navigate>Verificación en dos pasos</x-dropdown-link>
                        <button wire:click="logout" class="w-full text-start">
                            <x-dropdown-link>Cerrar sesión</x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" aria-label="Abrir menú" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @foreach ($enlaces as $enlace)
                <x-responsive-nav-link :href="route($enlace['ruta'])" :active="request()->routeIs($enlace['ruta'])" wire:navigate>
                    {{ $enlace['texto'] }}
                </x-responsive-nav-link>
            @endforeach
        </div>

        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="font-medium text-sm text-gray-500">{{ auth()->user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile')" wire:navigate>Mi perfil</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('seguridad.dos-factores')" wire:navigate>Verificación en dos pasos</x-responsive-nav-link>
                <button wire:click="logout" class="w-full text-start">
                    <x-responsive-nav-link>Cerrar sesión</x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>
