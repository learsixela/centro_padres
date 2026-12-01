<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Transferencias por validar</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-auth-session-status :status="session('status')" />
            @if (session('error'))<p class="text-sm text-red-700">{{ session('error') }}</p>@endif

            <p class="text-sm text-gray-600">Verifica cada una en la cartola del banco antes de confirmarla. Mientras no se confirme, no cuenta para la cuota.</p>

            <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500 border-b">
                            <th class="p-3">Fecha</th>
                            <th class="p-3">N.° operación</th>
                            <th class="p-3 text-right">Monto</th>
                            <th class="p-3">Concepto</th>
                            <th class="p-3">Grupo</th>
                            <th class="p-3">Informada por</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pagos as $p)
                            <tr class="border-b align-top" wire:key="t-{{ $p->id }}">
                                <td class="p-3 whitespace-nowrap">{{ $p->fecha_pago->format('d-m-Y') }}</td>
                                <td class="p-3 font-mono">{{ $p->nro_comprobante }}</td>
                                <td class="p-3 text-right font-medium">{{ \App\Support\Formato::pesos($p->monto) }}</td>
                                <td class="p-3">{{ $p->esDeLibros() ? 'Libros '.$p->pedido->numero() : 'Cuota' }}</td>
                                <td class="p-3"><a href="{{ route('panel.grupo', $p->grupoFamiliarId()) }}" class="underline font-mono" wire:navigate>{{ $p->destino()->grupoFamiliar?->codigo ?? 'eliminado' }}</a></td>
                                <td class="p-3">{{ $p->informadoPor?->name ?? 'Apoderado (formulario)' }}</td>
                                <td class="p-3 whitespace-nowrap">
                                    @if ($rechazando === $p->id)
                                        <form wire:submit="rechazar" class="flex flex-col gap-1">
                                            <x-text-input wire:model="motivo" placeholder="Motivo del rechazo" aria-label="Motivo" />
                                            <x-input-error :messages="$errors->get('motivo')" />
                                            <div class="flex gap-2">
                                                <x-danger-button>Rechazar</x-danger-button>
                                                <x-secondary-button type="button" wire:click="$set('rechazando', null)">Cancelar</x-secondary-button>
                                            </div>
                                        </form>
                                    @else
                                        <button type="button" class="underline text-green-700" wire:click="confirmar({{ $p->id }})" wire:confirm="¿Confirmar {{ \App\Support\Formato::pesos($p->monto) }}, operación {{ $p->nro_comprobante }}?">Confirmar</button>
                                        <button type="button" class="ms-2 underline text-red-700" wire:click="$set('rechazando', {{ $p->id }})">Rechazar</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-4 text-gray-500">No hay transferencias pendientes.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $pagos->links() }}
        </div>
    </div>
</div>
