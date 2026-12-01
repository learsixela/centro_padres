<section class="bg-white shadow sm:rounded-lg p-5 text-sm space-y-4">
    <h3 class="font-semibold text-gray-900">Libros</h3>

    @if (session('error'))
        <p class="text-red-700">{{ session('error') }}</p>
    @endif

    {{-- Anulación con motivo --}}
    @if ($anulando)
        <form wire:submit="anular" class="rounded-md border-2 border-amber-300 p-3 space-y-2">
            <p class="font-semibold">{{ $anulando['tipo'] === 'pago' ? 'Anular pago del pedido' : 'Anular pedido' }}</p>
            <x-text-input wire:model="motivo" class="w-full" placeholder="Motivo (obligatorio)" aria-label="Motivo" />
            <x-input-error :messages="$errors->get('motivo')" />
            <div class="flex gap-2">
                <x-danger-button>Confirmar</x-danger-button>
                <x-secondary-button type="button" wire:click="cancelar">Cancelar</x-secondary-button>
            </div>
        </form>
    @endif

    {{-- Pedidos --}}
    @forelse ($pedidos as $pedido)
        @php $r = $resumenes[$pedido->id]; @endphp
        <div class="border rounded-md p-3 space-y-2" wire:key="pedido-{{ $pedido->id }}">
            <div class="flex justify-between gap-2">
                <span class="font-medium font-mono">{{ $pedido->numero() }}</span>
                <span class="text-xs rounded px-1.5 py-0.5 {{ match ($pedido->estado) {
                    \App\Enums\EstadoPedido::PendientePago => 'bg-amber-100 text-amber-800',
                    \App\Enums\EstadoPedido::Pagado => 'bg-green-100 text-green-800',
                    \App\Enums\EstadoPedido::Entregado => 'bg-blue-100 text-blue-800',
                    \App\Enums\EstadoPedido::Anulado => 'bg-gray-200 text-gray-700',
                } }}">{{ $pedido->estado->etiqueta() }}</span>
            </div>
            <ul class="text-xs text-gray-700">
                @foreach ($pedido->items as $item)
                    <li>{{ $item->hijo?->nombre }} · {{ $item->libro->nivel->nombre }} · {{ $item->libro->asignatura->etiqueta() }} · {{ \App\Support\Formato::pesos($item->precio_unitario) }}</li>
                @endforeach
            </ul>
            <p class="text-xs text-gray-600">
                Total {{ \App\Support\Formato::pesos($r['monto']) }} · Pagado {{ \App\Support\Formato::pesos($r['pagado']) }} · Saldo {{ \App\Support\Formato::pesos($r['saldo']) }}
                · creado {{ $pedido->created_at->format('d-m-Y') }} por {{ $pedido->creadoPor?->name ?? 'el apoderado (enlace)' }}
                @if ($pedido->entregadoPor) · entregado por {{ $pedido->entregadoPor->name }} el {{ $pedido->entregado_at->format('d-m-Y') }}@endif
            </p>
            @if ($pedido->motivo_anulacion)
                <p class="text-xs text-gray-600">Anulado por {{ $pedido->anuladoPor?->name }}: {{ $pedido->motivo_anulacion }}</p>
            @endif

            @if ($pedido->pagos->isNotEmpty())
                <ul class="divide-y text-xs">
                    @foreach ($pedido->pagos as $p)
                        <li class="py-1 flex flex-wrap justify-between gap-2" wire:key="pp-{{ $p->id }}">
                            <span @class(['line-through text-gray-400' => $p->estaAnulado() || $p->estado === \App\Enums\EstadoPago::Rechazado])>
                                {{ \App\Support\Formato::pesos($p->monto) }} · {{ $p->medio->etiqueta() }}
                                @if ($p->nro_comprobante)<span class="font-mono">#{{ $p->nro_comprobante }}</span>@endif
                                · {{ $p->estaAnulado() ? 'Anulado' : $p->estado->etiqueta() }}
                            </span>
                            @unless ($grupo->trashed())
                                <span class="flex gap-3">
                                    @if ($p->estado === $porConfirmar)
                                        <button type="button" class="underline text-green-700" wire:click="confirmarPago({{ $p->id }})" wire:confirm="¿Confirmar {{ \App\Support\Formato::pesos($p->monto) }}? Verifícala antes en la cartola.">Confirmar</button>
                                        <a href="{{ route('panel.transferencias') }}" class="underline text-red-700" wire:navigate>Rechazar en la bandeja</a>
                                    @endif
                                    @if ($p->cuenta())
                                        <a href="{{ route('panel.recibo', $p) }}" class="underline text-indigo-700">Recibo PDF</a>
                                        @can('anular', $p)
                                            <button type="button" class="underline text-red-700" wire:click="pedirAnulacionPago({{ $p->id }})">Anular</button>
                                        @endcan
                                    @endif
                                </span>
                            @endunless
                        </li>
                    @endforeach
                </ul>
            @endif

            @unless ($grupo->trashed())
                <div class="flex flex-wrap gap-3 text-xs">
                    @if ($pedido->estado === \App\Enums\EstadoPedido::PendientePago)
                        <button type="button" class="underline text-indigo-700" wire:click="$set('pagoPedidoId', {{ $pedido->id }})">Registrar pago</button>
                    @endif
                    @if ($pedido->estado === \App\Enums\EstadoPedido::Pagado)
                        <button type="button" class="underline text-indigo-700" wire:click="entregar({{ $pedido->id }})" wire:confirm="¿Marcar el pedido {{ $pedido->numero() }} como entregado?">Marcar entregado</button>
                    @endif
                    @if (in_array($pedido->estado, [\App\Enums\EstadoPedido::PendientePago, \App\Enums\EstadoPedido::Pagado], true))
                        <button type="button" class="underline text-red-700" wire:click="pedirAnulacion({{ $pedido->id }})">Anular pedido</button>
                    @endif
                </div>

                @if ($pagoPedidoId === $pedido->id)
                    <form wire:submit="registrarPago" class="border-t pt-2 space-y-2">
                        <div class="grid grid-cols-2 gap-2">
                            <select wire:model.live="medio" class="border-gray-300 rounded-md text-sm" aria-label="Medio de pago">
                                @foreach ($medios as $valor => $etiqueta)<option value="{{ $valor }}">{{ $etiqueta }}</option>@endforeach
                            </select>
                            <x-text-input type="number" min="1" step="1" wire:model="monto" placeholder="Monto ({{ $r['saldo'] }})" aria-label="Monto" />
                            <x-text-input type="date" wire:model="fecha" aria-label="Fecha del pago" />
                            @if ($medio !== 'efectivo')
                                <x-text-input wire:model="comprobante" :placeholder="$medio === 'transferencia' ? 'N.° de operación' : 'N.° de voucher'" aria-label="Comprobante" />
                            @endif
                        </div>
                        <x-input-error :messages="$errors->get('monto')" />
                        <x-input-error :messages="$errors->get('comprobante')" />
                        <x-input-error :messages="$errors->get('fecha')" />
                        <div class="flex gap-2">
                            <x-primary-button>Registrar</x-primary-button>
                            <x-secondary-button type="button" wire:click="$set('pagoPedidoId', null)">Cancelar</x-secondary-button>
                        </div>
                    </form>
                @endif
            @endunless
        </div>
    @empty
        <p class="text-gray-500">Sin pedidos de libros.</p>
    @endforelse

    {{-- Comprar en nombre del apoderado --}}
    @if ($bloqueo)
        <p class="text-gray-600 border-t pt-3">{{ $bloqueo }}</p>
    @else
        <form wire:submit="crearPedido" class="border-t pt-3 space-y-3">
            <h4 class="font-medium text-gray-900">Nuevo pedido</h4>
            @foreach ($opciones as $op)
                <div wire:key="op-{{ $op['hijo']->id }}">
                    <p class="font-medium">{{ $op['hijo']->nombre }} <span class="text-gray-500 font-normal">· {{ $op['hijo']->nivel?->nombre ?? 'sin nivel' }}</span></p>
                    @if ($op['estado'] === 'nivel_pendiente')
                        <p class="text-xs text-amber-700">Nivel pendiente: asígnale un nivel para pedir libros.</p>
                    @elseif ($op['estado'] === 'sin_libros')
                        <p class="text-xs text-gray-500">No compra libros en este nivel.</p>
                    @else
                        @foreach ($op['libros'] as $libro)
                            @php $ya = in_array($libro->id, $op['pedidos'], true); @endphp
                            <label class="flex items-center gap-2 text-xs" wire:key="sel-{{ $op['hijo']->id }}-{{ $libro->id }}">
                                <input type="checkbox" class="rounded border-gray-300 text-indigo-600" wire:model="seleccion.{{ $op['hijo']->id }}.{{ $libro->id }}" @disabled($ya)>
                                {{ $libro->asignatura->etiqueta() }} · {{ \App\Support\Formato::pesos($libro->precio) }}
                                @if ($ya)<span class="text-gray-500">(ya pedido)</span>@endif
                            </label>
                        @endforeach
                    @endif
                </div>
            @endforeach
            <x-input-error :messages="$errors->get('seleccion')" />
            <x-primary-button>Crear pedido</x-primary-button>
        </form>
    @endif
</section>
