<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Auditoría</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg p-6">
                <div class="grid gap-3 sm:grid-cols-5 mb-4">
                    <select wire:model.live="accion" class="border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">Todas las acciones</option>
                        @foreach ($acciones as $a)
                            <option value="{{ $a }}">{{ $a }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="entidad" class="border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">Todas las entidades</option>
                        @foreach ($entidades as $e)
                            <option value="{{ $e }}">{{ $e }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="usuario" class="border-gray-300 rounded-md shadow-sm text-sm">
                        <option value="">Todos los usuarios</option>
                        @foreach ($usuarios as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                    <div>
                        <label class="sr-only" for="desde">Desde</label>
                        <x-text-input id="desde" type="date" class="w-full text-sm" wire:model.live="desde" />
                    </div>
                    <div>
                        <label class="sr-only" for="hasta">Hasta</label>
                        <x-text-input id="hasta" type="date" class="w-full text-sm" wire:model.live="hasta" />
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-gray-500 border-b">
                                <th class="py-2 pr-4">Fecha</th>
                                <th class="py-2 pr-4">Usuario</th>
                                <th class="py-2 pr-4">Acción</th>
                                <th class="py-2 pr-4">Entidad</th>
                                <th class="py-2 pr-4">IP</th>
                                <th class="py-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($registros as $r)
                                <tr class="border-b align-top" wire:key="a-{{ $r->id }}">
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $r->created_at->format('d-m-Y H:i:s') }}</td>
                                    <td class="py-2 pr-4">{{ $r->user?->name ?? 'Sistema' }}</td>
                                    <td class="py-2 pr-4 font-mono">{{ $r->accion }}</td>
                                    <td class="py-2 pr-4">{{ $r->entidad }}{{ $r->entidad_id ? ' #'.$r->entidad_id : '' }}</td>
                                    <td class="py-2 pr-4 font-mono text-xs">{{ $r->ip }}</td>
                                    <td class="py-2 text-right">
                                        @if ($r->cambios)
                                            <button type="button" class="underline text-xs text-indigo-700" wire:click="verDetalle({{ $r->id }})">
                                                {{ $detalle === $r->id ? 'Ocultar' : 'Ver cambios' }}
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                                @if ($detalle === $r->id)
                                    <tr wire:key="a-d-{{ $r->id }}">
                                        <td colspan="6" class="pb-3">
                                            <pre class="bg-gray-50 border rounded p-3 text-xs overflow-x-auto">{{ json_encode($r->cambios, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr><td colspan="6" class="py-6 text-center text-gray-500">Sin registros.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $registros->links() }}</div>
            </div>
        </div>
    </div>
</div>
