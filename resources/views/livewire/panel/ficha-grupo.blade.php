<div>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Grupo familiar <span class="font-mono">{{ $grupo->codigo }}</span></h2>
            @if ($grupo->trashed())
                <span class="rounded bg-red-100 text-red-800 px-2 py-0.5 text-xs font-medium">Eliminado</span>
            @endif
            @if ($grupo->revision_pendiente)
                <span class="rounded bg-amber-100 text-amber-800 px-2 py-0.5 text-xs font-medium">Revisión pendiente</span>
            @endif
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <x-auth-session-status :status="session('status')" />
            @if (session('error'))
                <p class="text-sm text-red-700">{{ session('error') }}</p>
            @endif

            @if ($grupo->trashed())
                <div class="rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-900">
                    Eliminado el {{ $grupo->deleted_at->format('d-m-Y H:i') }}. Motivo: {{ $grupo->delete_reason }}
                    <button type="button" class="ms-2 underline" wire:click="pedirMotivo('restaurar')">Restaurar</button>
                </div>
            @endif

            {{-- Motivo para acciones sensibles --}}
            @if ($pendiente)
                <form wire:submit="confirmar" class="bg-white shadow sm:rounded-lg p-4 border-2 border-amber-300 space-y-3">
                    <h3 class="font-semibold text-gray-900">
                        @switch($pendiente['tipo'])
                            @case('hijo') Eliminar hijo @break
                            @case('apoderado') Eliminar apoderado @break
                            @case('grupo') Eliminar grupo familiar @break
                            @case('restaurar') Restaurar grupo familiar @break
                            @case('unir') Unir otro grupo a este @break
                        @endswitch
                    </h3>
                    @if ($pendiente['tipo'] === 'unir')
                        <p class="text-sm text-gray-600">
                            Los hijos del grupo indicado pasarán a {{ $grupo->codigo }} y ese grupo quedará eliminado.
                            Si ambos pagaron la cuota, el sistema mostrará el exceso a devolver.
                        </p>
                        <div>
                            <x-input-label for="codigoOrigen" value="Código del grupo a unir (p. ej. GF-00123)" />
                            <x-text-input id="codigoOrigen" wire:model="codigoOrigen" class="mt-1 w-48 font-mono" />
                            <x-input-error :messages="$errors->get('codigoOrigen')" class="mt-1" />
                        </div>
                    @endif
                    <div>
                        <x-input-label for="motivo" value="Motivo (obligatorio, queda en la auditoría)" />
                        <x-text-input id="motivo" wire:model="motivo" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('motivo')" class="mt-1" />
                    </div>
                    <div class="flex gap-2">
                        <x-danger-button>Confirmar</x-danger-button>
                        <x-secondary-button type="button" wire:click="cancelar">Cancelar</x-secondary-button>
                    </div>
                </form>
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2 space-y-6">
                    {{-- Hijos --}}
                    <section class="bg-white shadow sm:rounded-lg p-5">
                        <h3 class="font-semibold text-gray-900 mb-3">Hijos</h3>
                        <ul class="divide-y text-sm">
                            @forelse ($hijos as $h)
                                <li class="py-2" wire:key="h-{{ $h->id }}">
                                    @if ($hijoEditando === $h->id)
                                        <form wire:submit="guardarHijo" class="flex flex-wrap gap-2 items-start">
                                            <x-text-input wire:model="hijo.nombre" class="flex-1 min-w-40" aria-label="Nombre" />
                                            <select wire:model.live="hijo.nivel_id" class="border-gray-300 rounded-md text-sm" aria-label="Nivel">
                                                <option value="">Nivel pendiente</option>
                                                @foreach ($niveles as $n)<option value="{{ $n->id }}">{{ $n->nombre }}</option>@endforeach
                                            </select>
                                            <select wire:model="hijo.curso_id" class="border-gray-300 rounded-md text-sm" aria-label="Curso">
                                                <option value="">Curso pendiente</option>
                                                @foreach ($cursos as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach
                                            </select>
                                            <x-primary-button>Guardar</x-primary-button>
                                            <x-secondary-button type="button" wire:click="$set('hijoEditando', null)">Cancelar</x-secondary-button>
                                            <x-input-error :messages="$errors->get('hijo.*')" class="w-full" />
                                        </form>
                                    @else
                                        <div class="flex flex-wrap justify-between gap-2">
                                            <span>{{ $h->nombre }}</span>
                                            <span class="text-gray-600">
                                                {{ $h->nivel?->nombre ?? 'Nivel pendiente' }} · {{ $h->curso?->nombre ?? 'curso pendiente' }}
                                                @unless ($grupo->trashed())
                                                    <button type="button" class="ms-2 underline text-indigo-700" wire:click="editarHijo({{ $h->id }})">Editar</button>
                                                    <button type="button" class="ms-1 underline text-red-700" wire:click="pedirMotivo('hijo', {{ $h->id }})">Eliminar</button>
                                                @endunless
                                            </span>
                                        </div>
                                    @endif
                                </li>
                            @empty
                                <li class="py-2 text-gray-500">Sin hijos.</li>
                            @endforelse
                        </ul>

                        @unless ($grupo->trashed())
                            <form wire:submit="agregarHijo" class="mt-3 flex flex-wrap gap-2 items-start border-t pt-3">
                                <x-text-input wire:model="nuevoHijoNombre" class="flex-1 min-w-40" placeholder="Nombre del nuevo hijo" aria-label="Nombre del nuevo hijo" />
                                <select wire:model="nuevoHijoNivel" class="border-gray-300 rounded-md text-sm" aria-label="Nivel">
                                    <option value="">Nivel (opcional)</option>
                                    @foreach ($niveles as $n)<option value="{{ $n->id }}">{{ $n->nombre }}</option>@endforeach
                                </select>
                                <x-secondary-button type="submit">Agregar hijo</x-secondary-button>
                                <x-input-error :messages="$errors->get('nuevoHijoNombre')" class="w-full" />
                            </form>
                        @endunless
                    </section>

                    {{-- Apoderados --}}
                    <section class="bg-white shadow sm:rounded-lg p-5">
                        <h3 class="font-semibold text-gray-900 mb-3">Apoderados vinculados</h3>
                        <div class="space-y-3">
                            @forelse ($apoderados as $a)
                                <div class="border rounded-md p-3 text-sm" wire:key="a-{{ $a->id }}">
                                    @if ($apoderadoEditando === $a->id)
                                        <form wire:submit="guardarApoderado" class="grid gap-2 sm:grid-cols-2">
                                            <div>
                                                <x-input-label value="Nombre" for="ap-nombre" />
                                                <x-text-input id="ap-nombre" wire:model="apoderado.nombre" class="w-full" />
                                            </div>
                                            <div>
                                                <x-input-label value="Correo" for="ap-email" />
                                                <x-text-input id="ap-email" type="email" wire:model="apoderado.email" class="w-full" />
                                            </div>
                                            <div>
                                                <x-input-label value="Celular" for="ap-tel" />
                                                <x-text-input id="ap-tel" wire:model="apoderado.telefono" class="w-full" />
                                            </div>
                                            <div class="flex gap-2">
                                                <div>
                                                    <x-input-label value="Tipo" for="ap-tipo" />
                                                    <select id="ap-tipo" wire:model="apoderado.tipo_documento" class="border-gray-300 rounded-md text-sm">
                                                        @foreach (\App\Enums\TipoDocumento::cases() as $t)<option value="{{ $t->value }}">{{ $t->etiqueta() }}</option>@endforeach
                                                    </select>
                                                </div>
                                                <div class="flex-1">
                                                    <x-input-label value="Nuevo documento (vacío = no cambiar)" for="ap-doc" />
                                                    <x-text-input id="ap-doc" wire:model="apoderado.documento" class="w-full" autocomplete="off" />
                                                </div>
                                            </div>
                                            <x-input-error :messages="$errors->get('apoderado.*')" class="sm:col-span-2" />
                                            <div class="sm:col-span-2 flex gap-2">
                                                <x-primary-button>Guardar</x-primary-button>
                                                <x-secondary-button type="button" wire:click="$set('apoderadoEditando', null)">Cancelar</x-secondary-button>
                                            </div>
                                        </form>
                                    @else
                                        <div class="flex flex-wrap justify-between gap-2">
                                            <div>
                                                <p class="font-medium">{{ $a->nombre }}
                                                    <span class="ms-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-700">{{ $a->estado->etiqueta() }}</span>
                                                </p>
                                                <p class="text-gray-600">{{ $a->email ?? 'Sin correo' }} · {{ \App\Support\Formato::telefono($a->telefono_cifrado) }}</p>
                                                <p class="text-gray-500">{{ $a->tipo_documento->etiqueta() }}: {{ \App\Support\Formato::documentoEnmascarado($a->documento_cifrado) }}
                                                    · Cuenta: {{ $a->user ? ($a->user->activo ? 'activa' : 'desactivada') : 'sin activar' }}</p>
                                            </div>
                                            @unless ($grupo->trashed())
                                                <div class="flex flex-wrap gap-2 items-start">
                                                    @if ($a->estado === \App\Enums\EstadoApoderado::PendienteValidacion)
                                                        <button type="button" class="underline text-green-700" wire:click="validarApoderado({{ $a->id }})">Validar</button>
                                                    @endif
                                                    @if (! $a->user_id && $a->email)
                                                        <button type="button" class="underline text-indigo-700" wire:click="enviarActivacion({{ $a->id }})" wire:confirm="¿Enviar el enlace de activación a {{ $a->email }}?">Enviar activación</button>
                                                    @endif
                                                    <button type="button" class="underline text-indigo-700" wire:click="editarApoderado({{ $a->id }})">Editar</button>
                                                    <button type="button" class="underline text-red-700" wire:click="pedirMotivo('apoderado', {{ $a->id }})">Eliminar</button>
                                                </div>
                                            @endunless
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-gray-500">Sin apoderados vigentes.</p>
                            @endforelse
                        </div>
                    </section>
                </div>

                <div class="space-y-6">
                    {{-- Cuota --}}
                    <section class="bg-white shadow sm:rounded-lg p-5 text-sm">
                        <h3 class="font-semibold text-gray-900 mb-2">Cuota {{ $anio?->anio }}</h3>
                        @if ($cuota)
                            <p>Monto: <strong>{{ \App\Support\Formato::pesos($cuota->monto) }}</strong></p>
                            <p>Estado: <strong>{{ $cuota->estado->etiqueta() }}</strong></p>
                            <p class="text-xs text-gray-500 mt-2">El registro de pagos llega en la fase 4.</p>
                        @else
                            <p class="text-gray-500">Sin cuota para el año activo.</p>
                        @endif
                    </section>

                    {{-- Notas y revisión --}}
                    <section class="bg-white shadow sm:rounded-lg p-5 text-sm space-y-2">
                        <h3 class="font-semibold text-gray-900">Notas internas</h3>
                        @if ($grupo->revision_pendiente)
                            <p class="text-amber-800">{{ $grupo->motivo_revision }}</p>
                            @unless ($grupo->trashed())
                                <button type="button" class="underline text-indigo-700" wire:click="resolverRevision">Marcar revisión como resuelta</button>
                            @endunless
                        @endif
                        <textarea wire:model="notas" rows="4" class="w-full border-gray-300 rounded-md text-sm" aria-label="Notas internas" @disabled($grupo->trashed())></textarea>
                        <x-input-error :messages="$errors->get('notas')" />
                        @unless ($grupo->trashed())
                            <x-secondary-button wire:click="guardarNotas">Guardar notas</x-secondary-button>
                        @endunless
                    </section>

                    @unless ($grupo->trashed())
                        <section class="bg-white shadow sm:rounded-lg p-5 text-sm space-y-2">
                            <h3 class="font-semibold text-gray-900">Acciones</h3>
                            <button type="button" class="block underline text-indigo-700" wire:click="pedirMotivo('unir')">Unir otro grupo a este (padres separados)</button>
                            <button type="button" class="block underline text-red-700" wire:click="pedirMotivo('grupo')">Eliminar grupo familiar</button>
                        </section>
                    @endunless
                </div>
            </div>
        </div>
    </div>
</div>
