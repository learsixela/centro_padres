<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Solicitudes de derechos</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-auth-session-status :status="session('status')" />

            <div class="flex gap-2 text-sm">
                @foreach ([...$estados, 'todas'] as $e)
                    @php $valor = is_string($e) ? $e : $e->value; @endphp
                    <button type="button" wire:click="$set('estado', '{{ $valor }}')"
                        @class(['px-3 py-1 rounded-md border', 'bg-gray-800 text-white' => $estado === $valor])>
                        {{ is_string($e) ? 'Todas' : $e->etiqueta() }}
                    </button>
                @endforeach
            </div>

            <div class="bg-white shadow sm:rounded-lg divide-y">
                @forelse ($solicitudes as $s)
                    <div class="p-4 text-sm space-y-2" wire:key="d-{{ $s->id }}">
                        <div class="flex flex-wrap justify-between gap-2">
                            <span>
                                <strong>N.° {{ $s->id }} · {{ $s->tipo->etiqueta() }}</strong>
                                · {{ $s->apoderado?->anonimizado_at ? 'Titular anonimizado' : $s->apoderado?->nombre }}
                                · recibida {{ $s->created_at->format('d-m-Y') }}
                            </span>
                            <span @class(['text-xs rounded px-1.5 py-0.5',
                                'bg-red-100 text-red-800' => $s->vencida(),
                                'bg-amber-100 text-amber-800' => ! $s->vencida() && $s->estado === \App\Enums\EstadoDerecho::Pendiente,
                                'bg-green-100 text-green-800' => $s->estado === \App\Enums\EstadoDerecho::Respondida])>
                                @if ($s->vencida())
                                    Vencida ({{ $s->plazo_respuesta->format('d-m-Y') }})
                                @elseif ($s->estado === \App\Enums\EstadoDerecho::Pendiente)
                                    Plazo {{ $s->plazo_respuesta->format('d-m-Y') }}
                                @else
                                    Respondida {{ $s->respondida_at->format('d-m-Y') }} por {{ $s->respondidaPor?->name }}
                                @endif
                            </span>
                        </div>

                        @if ($abierta === $s->id)
                            <div class="rounded-md bg-gray-50 border p-3 space-y-2">
                                <p><span class="text-gray-600">Detalle del titular:</span> {{ $s->detalle ?? '(sin detalle)' }}</p>
                                @if ($s->estado === \App\Enums\EstadoDerecho::Respondida)
                                    <p class="whitespace-pre-line"><span class="text-gray-600">Respuesta:</span> {{ $s->respuesta }}</p>
                                @else
                                    <form wire:submit="responder" class="space-y-2">
                                        <textarea wire:model="respuesta" rows="4" class="w-full border-gray-300 rounded-md text-sm" placeholder="Respuesta al titular (se envía a su correo registrado)" aria-label="Respuesta"></textarea>
                                        <x-input-error :messages="$errors->get('respuesta')" />
                                        @if ($s->tipo->admiteDatos())
                                            <label class="flex items-center gap-2"><input type="checkbox" wire:model="adjuntarDatos" class="rounded border-gray-300 text-indigo-600"> Adjuntar sus datos (JSON)</label>
                                        @endif
                                        @if ($s->tipo === \App\Enums\TipoDerecho::Supresion)
                                            <label class="flex items-center gap-2 text-red-800"><input type="checkbox" wire:model="anonimizar" class="rounded border-gray-300 text-red-600"> Anonimizar al titular ahora (irreversible; los montos se conservan)</label>
                                        @endif
                                        @if ($s->tipo === \App\Enums\TipoDerecho::Rectificacion)
                                            <p class="text-xs text-gray-600">Corrige los datos desde la ficha del grupo antes de responder.</p>
                                        @endif
                                        <x-primary-button>Responder</x-primary-button>
                                    </form>
                                @endif
                            </div>
                        @endif
                        <button type="button" class="text-xs underline text-indigo-700" wire:click="abrir({{ $s->id }})">{{ $abierta === $s->id ? 'Cerrar' : 'Ver' }}</button>
                    </div>
                @empty
                    <p class="p-4 text-sm text-gray-500">No hay solicitudes.</p>
                @endforelse
            </div>

            {{ $solicitudes->links() }}
        </div>
    </div>
</div>
