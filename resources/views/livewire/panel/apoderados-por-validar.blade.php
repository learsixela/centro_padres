<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Apoderados por validar</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-auth-session-status :status="session('status')" />
            <p class="text-sm text-gray-600">
                Apoderados que se registraron solos. Revisa en la ficha que los hijos correspondan a alumnos del colegio
                (y si es una familia ya existente, únela) antes de validar.
            </p>

            <div class="bg-white shadow sm:rounded-lg divide-y">
                @forelse ($pendientes as $a)
                    <div class="p-4 flex flex-wrap items-center justify-between gap-3 text-sm" wire:key="p-{{ $a->id }}">
                        <div>
                            <p class="font-medium">{{ $a->nombre }}</p>
                            <p class="text-gray-600">{{ $a->email }} · registrado el {{ $a->created_at->format('d-m-Y H:i') }}</p>
                        </div>
                        <div class="flex gap-3">
                            @foreach ($grupos[$a->id] as $grupoId)
                                <a href="{{ route('panel.grupo', $grupoId) }}" class="underline text-indigo-700" wire:navigate>Ver ficha</a>
                            @endforeach
                            <button type="button" class="underline text-green-700" wire:click="validar({{ $a->id }})" wire:confirm="¿Validar a este apoderado?">Validar</button>
                        </div>
                    </div>
                @empty
                    <p class="p-4 text-sm text-gray-500">No hay apoderados pendientes.</p>
                @endforelse
            </div>

            {{ $pendientes->links() }}
        </div>
    </div>
</div>
