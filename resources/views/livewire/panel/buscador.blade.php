<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Buscar familia</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <div class="bg-white shadow sm:rounded-lg p-4 flex flex-wrap gap-2">
                <select wire:model.live="por" class="border-gray-300 rounded-md shadow-sm text-sm" aria-label="Buscar por">
                    <option value="apoderado">Nombre del apoderado</option>
                    <option value="hijo">Nombre del hijo</option>
                    <option value="documento">RUT o documento</option>
                    <option value="codigo">Código de grupo</option>
                </select>
                <x-text-input type="search" wire:model.live.debounce.500ms="q" class="flex-1 min-w-48" placeholder="Escribe al menos 2 caracteres" autofocus aria-label="Término de búsqueda" />
                <a href="{{ route('panel.registrar-familia') }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest">Registrar familia</a>
            </div>

            @if ($error)
                <p class="text-sm text-red-700">{{ $error }}</p>
            @endif

            @if (mb_strlen($termino) >= 2 && ! $error)
                <div class="bg-white shadow sm:rounded-lg divide-y">
                    @forelse ($grupos as $grupo)
                        <a href="{{ route('panel.grupo', $grupo) }}" wire:navigate wire:key="g-{{ $grupo->id }}" class="block p-4 hover:bg-gray-50">
                            <div class="flex items-center gap-2">
                                <span class="font-mono font-semibold">{{ $grupo->codigo }}</span>
                                @if ($grupo->revision_pendiente)
                                    <span class="rounded bg-amber-100 text-amber-800 px-2 py-0.5 text-xs">Revisión pendiente</span>
                                @endif
                            </div>
                            <div class="text-sm text-gray-700 mt-1">
                                Apoderados: {{ $apoderados[$grupo->id]->join(', ') ?: '—' }}
                            </div>
                            <div class="text-sm text-gray-500">
                                Hijos: {{ $grupo->hijos->map(fn ($h) => $h->nombre.' ('.($h->nivel?->nombre ?? 'nivel pendiente').')')->join(', ') ?: '—' }}
                            </div>
                        </a>
                    @empty
                        <p class="p-4 text-sm text-gray-500">Sin resultados.</p>
                    @endforelse
                </div>
            @endif
        </div>
    </div>
</div>
