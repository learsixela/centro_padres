<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Papelera</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-auth-session-status :status="session('status')" />

            <div class="flex gap-2 text-sm">
                @foreach (['grupos' => 'Grupos familiares', 'apoderados' => 'Apoderados', 'hijos' => 'Hijos'] as $valor => $etiqueta)
                    <button type="button" wire:click="$set('tipo', '{{ $valor }}')"
                        @class(['px-3 py-1.5 rounded-md', 'bg-gray-800 text-white' => $tipo === $valor, 'bg-white shadow' => $tipo !== $valor])>
                        {{ $etiqueta }}
                    </button>
                @endforeach
            </div>

            <div class="bg-white shadow sm:rounded-lg divide-y text-sm">
                @forelse ($registros as $r)
                    <div class="p-4 space-y-2" wire:key="r-{{ $tipo }}-{{ $r->id }}">
                        <div class="flex flex-wrap justify-between gap-2">
                            <div>
                                <p class="font-medium">
                                    @if ($tipo === 'grupos')
                                        <a href="{{ route('panel.grupo', $r->id) }}" class="font-mono underline" wire:navigate>{{ $r->codigo }}</a>
                                    @else
                                        {{ $r->nombre }}
                                    @endif
                                </p>
                                <p class="text-gray-600">
                                    Eliminado el {{ $r->deleted_at->format('d-m-Y H:i') }} por {{ $r->eliminadoPor?->name ?? 'sistema' }}.
                                    Motivo: {{ $r->delete_reason ?? '—' }}
                                </p>
                            </div>
                            @if ($restaurando !== $r->id)
                                <button type="button" class="underline text-indigo-700" wire:click="$set('restaurando', {{ $r->id }})">Restaurar</button>
                            @endif
                        </div>
                        @if ($restaurando === $r->id)
                            <form wire:submit="restaurar" class="flex flex-wrap gap-2 items-start">
                                <x-text-input wire:model="motivo" class="flex-1 min-w-60" placeholder="Motivo de la restauración" aria-label="Motivo" />
                                <x-primary-button>Confirmar</x-primary-button>
                                <x-secondary-button type="button" wire:click="$set('restaurando', null)">Cancelar</x-secondary-button>
                                <x-input-error :messages="$errors->get('motivo')" class="w-full" />
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="p-4 text-gray-500">La papelera está vacía.</p>
                @endforelse
            </div>

            {{ $registros->links() }}
        </div>
    </div>
</div>
