<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Solicitudes de corrección</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-auth-session-status :status="session('status')" />

            <select wire:model.live="estado" class="border-gray-300 rounded-md shadow-sm text-sm" aria-label="Estado">
                <option value="">Todas</option>
                @foreach ($estados as $e)<option value="{{ $e->value }}">{{ $e->etiqueta() }}</option>@endforeach
            </select>

            <div class="bg-white shadow sm:rounded-lg divide-y text-sm">
                @forelse ($solicitudes as $s)
                    @php $propuestos = $s->datos_propuestos ?? []; @endphp
                    <div class="p-4 space-y-3" wire:key="s-{{ $s->id }}">
                        <div class="flex flex-wrap justify-between gap-2">
                            <div>
                                <p class="font-medium">#{{ $s->id }} · {{ $s->tipo->etiqueta() }} · {{ $s->estado->etiqueta() }}</p>
                                <p class="text-gray-600">De {{ $s->solicitante_nombre }} ({{ $s->solicitante_email }}) · {{ $s->created_at->format('d-m-Y H:i') }}</p>
                            </div>
                            <button type="button" class="underline text-indigo-700" wire:click="abrir({{ $s->id }})">{{ $abierta === $s->id ? 'Cerrar' : 'Revisar' }}</button>
                        </div>

                        @if ($abierta === $s->id)
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="rounded-md bg-gray-50 p-3">
                                    <p class="font-medium mb-1">Apoderado registrado</p>
                                    <p>{{ $s->apoderado?->nombre }} @if ($s->apoderado?->trashed())<span class="text-red-700">(eliminado)</span>@endif</p>
                                    <p>{{ $s->apoderado?->email ?? 'Sin correo' }} · {{ \App\Support\Formato::telefono($s->apoderado?->telefono_cifrado) }}</p>
                                    <p>{{ $s->apoderado?->tipo_documento?->etiqueta() }}: {{ \App\Support\Formato::documentoEnmascarado($s->apoderado?->documento_cifrado) }}</p>
                                    @foreach ($grupos[$s->id] as $gid)
                                        <a href="{{ route('panel.grupo', $gid) }}" class="underline text-indigo-700" wire:navigate>Ver grupo</a>
                                    @endforeach
                                </div>
                                <div class="rounded-md bg-amber-50 p-3">
                                    <p class="font-medium mb-1">Datos propuestos</p>
                                    @foreach (['nombre' => 'Nombre', 'email' => 'Correo', 'telefono' => 'Celular', 'documento' => 'Documento'] as $campo => $etiqueta)
                                        @if (! empty($propuestos[$campo]))
                                            <label class="flex items-center gap-2">
                                                @if ($s->estado === \App\Enums\EstadoSolicitud::Pendiente && $s->tipo === \App\Enums\TipoSolicitud::CorreccionDatos)
                                                    <input type="checkbox" value="{{ $campo }}" wire:model="campos" class="rounded border-gray-300">
                                                @endif
                                                <span>{{ $etiqueta }}:
                                                    {{ $campo === 'documento' ? \App\Support\Formato::documentoEnmascarado($propuestos[$campo]) : ($campo === 'telefono' ? \App\Support\Formato::telefono($propuestos[$campo]) : $propuestos[$campo]) }}
                                                </span>
                                            </label>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            <div class="rounded-md border p-3">
                                <p class="font-medium mb-1">Motivo</p>
                                <p class="whitespace-pre-line">{{ $s->motivo }}</p>
                            </div>

                            @if ($s->estado === \App\Enums\EstadoSolicitud::Pendiente)
                                @if ($s->tipo === \App\Enums\TipoSolicitud::CambioApoderado)
                                    <p class="text-amber-800">
                                        Al aprobar se crea un apoderado nuevo con los datos propuestos, se cierran los vínculos del apoderado actual
                                        y se le envía al nuevo el enlace de activación. La cuota y los pedidos siguen en el grupo.
                                    </p>
                                @else
                                    <p class="text-gray-600">Marca los datos que quieres aplicar al apoderado registrado.</p>
                                @endif
                                <div>
                                    <x-input-label for="comentario-{{ $s->id }}" value="Comentario para el solicitante (obligatorio al rechazar)" />
                                    <textarea id="comentario-{{ $s->id }}" wire:model="comentario" rows="2" class="mt-1 w-full border-gray-300 rounded-md text-sm"></textarea>
                                    <x-input-error :messages="$errors->get('comentario')" class="mt-1" />
                                </div>
                                <div class="flex gap-2">
                                    <x-primary-button wire:click="aprobar" wire:confirm="¿Aprobar la solicitud #{{ $s->id }}?">Aprobar</x-primary-button>
                                    <x-danger-button wire:click="rechazar">Rechazar</x-danger-button>
                                </div>
                            @else
                                <p class="text-gray-600">Resuelta por {{ $s->revisor?->name }} el {{ $s->revisado_at?->format('d-m-Y H:i') }}. {{ $s->comentario_revision }}</p>
                            @endif
                        @endif
                    </div>
                @empty
                    <p class="p-4 text-gray-500">No hay solicitudes.</p>
                @endforelse
            </div>

            {{ $solicitudes->links() }}
        </div>
    </div>
</div>
