<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Cursos {{ $anio?->anio }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-auth-session-status :status="session('status')" />

            <div class="bg-white shadow sm:rounded-lg p-5 text-sm space-y-3">
                <label for="nivel" class="block font-medium text-gray-700">Nivel</label>
                <select id="nivel" wire:model.live="nivelId" class="border-gray-300 rounded-md text-sm">
                    <option value="">Elige un nivel…</option>
                    @foreach ($niveles as $n)<option value="{{ $n->id }}">{{ $n->nombre }}</option>@endforeach
                </select>
            </div>

            @if ($nivelId)
                <div class="grid gap-4 md:grid-cols-3">
                    <section class="bg-white shadow sm:rounded-lg p-5 text-sm space-y-3">
                        <h3 class="font-semibold text-gray-900">Cursos del nivel</h3>
                        <ul class="divide-y">
                            @forelse ($cursos as $c)
                                <li class="py-1 flex justify-between" wire:key="c-{{ $c->id }}">{{ $c->nombre }} <span class="text-gray-500">{{ $c->hijos_count }} alumno(s)</span></li>
                            @empty
                                <li class="py-1 text-gray-500">Aún no hay cursos.</li>
                            @endforelse
                        </ul>
                        <form wire:submit="crearCurso" class="flex gap-2">
                            <x-text-input wire:model="nuevoCurso" class="flex-1" placeholder="Nombre (p. ej. Poplar)" aria-label="Nombre del curso" />
                            <x-primary-button>Crear</x-primary-button>
                        </form>
                        <x-input-error :messages="$errors->get('nuevoCurso')" />
                    </section>

                    <section class="bg-white shadow sm:rounded-lg p-5 text-sm space-y-3 md:col-span-2">
                        <h3 class="font-semibold text-gray-900">Asignación masiva</h3>
                        <p class="text-gray-600">Marca los alumnos y elige el curso. Por defecto se marcan los que aún no tienen curso.</p>
                        <div class="flex gap-2 items-center">
                            <select wire:model="cursoId" class="border-gray-300 rounded-md text-sm" aria-label="Curso a asignar">
                                <option value="">Curso…</option>
                                @foreach ($cursos as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach
                            </select>
                            <x-primary-button type="button" wire:click="asignar" wire:confirm="¿Asignar el curso a los {{ count($seleccionados) }} alumno(s) marcados?">Asignar a {{ count($seleccionados) }}</x-primary-button>
                        </div>
                        <x-input-error :messages="$errors->get('cursoId')" />
                        <ul class="divide-y max-h-96 overflow-y-auto">
                            @forelse ($hijos as $h)
                                <li class="py-1" wire:key="h-{{ $h->id }}">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" value="{{ $h->id }}" wire:model.live="seleccionados" class="rounded border-gray-300 text-indigo-600">
                                        {{ $h->nombre }} <span class="text-gray-500">· {{ $h->curso?->nombre ?? 'Curso pendiente' }}</span>
                                    </label>
                                </li>
                            @empty
                                <li class="py-1 text-gray-500">No hay alumnos en este nivel.</li>
                            @endforelse
                        </ul>
                    </section>
                </div>
            @endif
        </div>
    </div>
</div>
