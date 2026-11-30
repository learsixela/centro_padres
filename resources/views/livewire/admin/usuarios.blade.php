<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Usuarios y roles</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-auth-session-status :status="session('status')" />

            <form wire:submit="crear" class="bg-white shadow sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-900 mb-4">Nuevo usuario del personal</h3>
                <div class="grid gap-4 sm:grid-cols-4 items-end">
                    <div class="sm:col-span-1">
                        <x-input-label for="nuevoNombre" value="Nombre" />
                        <x-text-input id="nuevoNombre" class="block w-full mt-1" wire:model="nuevoNombre" />
                        <x-input-error :messages="$errors->get('nuevoNombre')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-1">
                        <x-input-label for="nuevoEmail" value="Correo electrónico" />
                        <x-text-input id="nuevoEmail" type="email" class="block w-full mt-1" wire:model="nuevoEmail" />
                        <x-input-error :messages="$errors->get('nuevoEmail')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="nuevoRol" value="Rol" />
                        <select id="nuevoRol" wire:model="nuevoRol" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm">
                            @foreach ($roles as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-primary-button>Crear y enviar invitación</x-primary-button>
                    </div>
                </div>
            </form>

            <div class="bg-white shadow sm:rounded-lg p-6">
                <div class="flex flex-wrap gap-3 mb-4">
                    <x-text-input type="search" placeholder="Buscar por nombre o correo" class="w-full sm:w-72" wire:model.live.debounce.400ms="buscar" />
                    <select wire:model.live="rol" class="border-gray-300 rounded-md shadow-sm">
                        <option value="">Todos los roles</option>
                        @foreach ($roles as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="py-2 pr-4">Nombre</th>
                                <th class="py-2 pr-4">Correo</th>
                                <th class="py-2 pr-4">Rol</th>
                                <th class="py-2 pr-4">2FA</th>
                                <th class="py-2 pr-4">Último acceso</th>
                                <th class="py-2 pr-4">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($usuarios as $u)
                                <tr class="border-b" wire:key="u-{{ $u->id }}">
                                    <td class="py-2 pr-4">{{ $u->name }}</td>
                                    <td class="py-2 pr-4">{{ $u->email }}</td>
                                    <td class="py-2 pr-4">
                                        @can('cambiarAcceso', $u)
                                            <select class="border-gray-300 rounded-md text-sm py-1"
                                                wire:change="cambiarRol({{ $u->id }}, $event.target.value)">
                                                @foreach ($roles as $valor => $etiqueta)
                                                    <option value="{{ $valor }}" @selected($u->rol->value === $valor)>{{ $etiqueta }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            {{ $u->rol->etiqueta() }}
                                        @endcan
                                    </td>
                                    <td class="py-2 pr-4">{{ $u->hasEnabledTwoFactorAuthentication() ? 'Sí' : 'No' }}</td>
                                    <td class="py-2 pr-4">{{ $u->ultimo_acceso_at?->format('d-m-Y H:i') ?? '—' }}</td>
                                    <td class="py-2 pr-4">
                                        @can('cambiarAcceso', $u)
                                            <button type="button" class="underline text-xs {{ $u->activo ? 'text-red-700' : 'text-green-700' }}"
                                                wire:click="alternarActivo({{ $u->id }})"
                                                wire:confirm="{{ $u->activo ? '¿Desactivar esta cuenta?' : '¿Activar esta cuenta?' }}">
                                                {{ $u->activo ? 'Activo · desactivar' : 'Inactivo · activar' }}
                                            </button>
                                        @else
                                            {{ $u->activo ? 'Activo' : 'Inactivo' }}
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $usuarios->links() }}</div>
            </div>
        </div>
    </div>
</div>
