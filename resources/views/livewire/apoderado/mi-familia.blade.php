<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mi familia</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-auth-session-status :status="session('status')" />

            @if ($apoderado?->estado === \App\Enums\EstadoApoderado::PendienteValidacion)
                <div class="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
                    Tu registro está pendiente de validación por el Centro de Padres. Puedes revisar tu cuota e informar transferencias;
                    los pagos se confirmarán cuando tu registro esté validado.
                </div>
            @endif

            @forelse ($grupos as $grupo)
                @php $cuota = $grupo->cuotas->first(); @endphp
                <section class="bg-white shadow sm:rounded-lg p-5 space-y-4" wire:key="grupo-{{ $grupo->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold text-gray-900">Grupo familiar {{ $grupo->codigo }}</h3>
                        @if ($cuota)
                            <span @class([
                                'rounded px-2 py-0.5 text-xs font-medium',
                                'bg-green-100 text-green-800' => in_array($cuota->estado, [\App\Enums\EstadoCuota::Pagada, \App\Enums\EstadoCuota::Exenta]),
                                'bg-amber-100 text-amber-800' => $cuota->estado === \App\Enums\EstadoCuota::Parcial,
                                'bg-gray-100 text-gray-800' => $cuota->estado === \App\Enums\EstadoCuota::Pendiente,
                            ])>
                                Cuota {{ $anio?->anio }}: {{ $cuota->estado->etiqueta() }} · {{ \App\Support\Formato::pesos($cuota->monto) }}
                            </span>
                        @endif
                    </div>

                    <div>
                        <h4 class="text-sm font-medium text-gray-700 mb-1">Hijos</h4>
                        <ul class="divide-y text-sm">
                            @foreach ($grupo->hijos as $hijo)
                                <li class="py-2 flex justify-between gap-2" wire:key="hijo-{{ $hijo->id }}">
                                    <span>{{ $hijo->nombre }}</span>
                                    <span class="text-gray-600">
                                        {{ $hijo->nivel?->nombre ?? 'Nivel pendiente' }}{{ $hijo->curso ? ' · '.$hijo->curso->nombre : '' }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div>
                        <h4 class="text-sm font-medium text-gray-700 mb-1">Apoderados vinculados</h4>
                        <p class="text-sm text-gray-600">{{ $coApoderados[$grupo->id]->join(', ') }}</p>
                    </div>

                    @if ($grupoNuevoHijo === $grupo->id)
                        <form wire:submit="agregarHijo" class="flex flex-wrap gap-2 items-start border-t pt-3">
                            <div class="flex-1 min-w-48">
                                <label class="sr-only" for="nombreHijo">Nombre del hijo</label>
                                <x-text-input id="nombreHijo" wire:model="nombreHijo" class="block w-full" placeholder="Nombre y apellidos" />
                                <x-input-error :messages="$errors->get('nombreHijo')" class="mt-1" />
                            </div>
                            <select wire:model="nivelHijo" class="border-gray-300 rounded-md shadow-sm text-sm" aria-label="Nivel">
                                <option value="">Nivel (opcional)</option>
                                @foreach ($niveles as $nivel)
                                    <option value="{{ $nivel->id }}">{{ $nivel->nombre }}</option>
                                @endforeach
                            </select>
                            <x-primary-button>Agregar</x-primary-button>
                            <x-secondary-button type="button" wire:click="$set('grupoNuevoHijo', null)">Cancelar</x-secondary-button>
                        </form>
                    @else
                        <button type="button" class="text-sm underline text-indigo-700" wire:click="$set('grupoNuevoHijo', {{ $grupo->id }})">+ Agregar un hijo</button>
                    @endif
                </section>
            @empty
                <div class="bg-white shadow sm:rounded-lg p-6 text-gray-700">
                    No encontramos un grupo familiar asociado a tu cuenta. Escribe a {{ config('cpp.responsable.email') }}.
                </div>
            @endforelse
        </div>
    </div>
</div>
