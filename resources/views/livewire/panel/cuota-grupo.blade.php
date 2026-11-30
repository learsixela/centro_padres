<section class="bg-white shadow sm:rounded-lg p-5 text-sm space-y-4">
    <h3 class="font-semibold text-gray-900">Cuota {{ $anio?->anio }}</h3>

    @if (session('error'))
        <p class="text-red-700">{{ session('error') }}</p>
    @endif

    @if (! $cuota)
        <p class="text-gray-500">Sin cuota para el año activo.</p>
    @else
        <dl class="grid grid-cols-2 gap-x-3 gap-y-1">
            <dt class="text-gray-600">Monto</dt><dd class="text-right font-medium">{{ \App\Support\Formato::pesos($resumen['monto']) }}</dd>
            <dt class="text-gray-600">Pagado</dt><dd class="text-right font-medium">{{ \App\Support\Formato::pesos($resumen['pagado']) }}</dd>
            <dt class="text-gray-600">Saldo</dt><dd class="text-right font-medium">{{ \App\Support\Formato::pesos($resumen['saldo']) }}</dd>
            <dt class="text-gray-600">Estado</dt><dd class="text-right font-semibold">{{ $resumen['estado']->etiqueta() }}</dd>
        </dl>

        @if ($exenta)
            <p class="rounded bg-blue-50 border border-blue-200 p-2 text-blue-900">Exenta: {{ $cuota->motivo_exencion }}</p>
        @endif

        @if ($resumen['exceso'] > 0)
            <div class="rounded-md border border-red-300 bg-red-50 p-3 text-red-900" role="alert">
                Hay un exceso pagado de <strong>{{ \App\Support\Formato::pesos($resumen['exceso']) }}</strong>.
                Registra la devolución desde el pago correspondiente.
            </div>
        @endif

        {{-- Acción con motivo --}}
        @if ($accion)
            <form wire:submit="ejecutar" class="rounded-md border-2 border-amber-300 p-3 space-y-2">
                <p class="font-semibold">
                    @switch($accion['tipo'])
                        @case('rechazar') Rechazar transferencia @break
                        @case('anular') Anular pago @break
                        @case('devolver') Registrar devolución @break
                        @case('exentar') Marcar cuota exenta @break
                    @endswitch
                </p>
                @if ($accion['tipo'] === 'devolver')
                    <div class="flex gap-2">
                        <x-text-input type="number" min="1" wire:model="montoDevolucion" class="w-32" placeholder="Monto" aria-label="Monto a devolver" />
                        <select wire:model="medioDevolucion" class="border-gray-300 rounded-md text-sm" aria-label="Medio de devolución">
                            <option value="transferencia">Transferencia</option>
                            <option value="efectivo">Efectivo</option>
                        </select>
                    </div>
                    <x-input-error :messages="$errors->get('montoDevolucion')" />
                @endif
                <x-text-input wire:model="motivo" class="w-full" placeholder="Motivo (obligatorio)" aria-label="Motivo" />
                <x-input-error :messages="$errors->get('motivo')" />
                <div class="flex gap-2">
                    <x-danger-button>Confirmar</x-danger-button>
                    <x-secondary-button type="button" wire:click="cancelar">Cancelar</x-secondary-button>
                </div>
            </form>
        @endif

        {{-- Pagos --}}
        <div>
            <h4 class="font-medium text-gray-900 mb-1">Pagos</h4>
            <ul class="divide-y">
                @forelse ($pagos as $p)
                    <li class="py-2 space-y-1" wire:key="pago-{{ $p->id }}">
                        <div class="flex justify-between gap-2">
                            <span @class(['line-through text-gray-400' => $p->estaAnulado() || $p->estado === \App\Enums\EstadoPago::Rechazado])>
                                {{ \App\Support\Formato::pesos($p->monto) }} · {{ $p->medio->etiqueta() }}
                                @if ($p->nro_comprobante)<span class="font-mono text-xs">#{{ $p->nro_comprobante }}</span>@endif
                            </span>
                            <span class="text-xs rounded px-1.5 py-0.5
                                {{ $p->estaAnulado() ? 'bg-gray-200 text-gray-700' : match ($p->estado) {
                                    \App\Enums\EstadoPago::Confirmado => 'bg-green-100 text-green-800',
                                    \App\Enums\EstadoPago::PorConfirmar => 'bg-amber-100 text-amber-800',
                                    \App\Enums\EstadoPago::Rechazado => 'bg-red-100 text-red-800',
                                } }}">
                                {{ $p->estaAnulado() ? 'Anulado' : $p->estado->etiqueta() }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500">
                            {{ $p->fecha_pago->format('d-m-Y') }}
                            · informado por {{ $p->informadoPor?->name ?? 'el apoderado (formulario)' }}
                            @if ($p->confirmadoPor) · {{ $p->estado === \App\Enums\EstadoPago::Rechazado ? 'rechazado' : 'confirmado' }} por {{ $p->confirmadoPor->name }}@endif
                            @if ($p->devoluciones_sum_monto) · devuelto {{ \App\Support\Formato::pesos((int) $p->devoluciones_sum_monto) }}@endif
                        </p>
                        @if ($p->motivo_rechazo)<p class="text-xs text-red-700">Rechazo: {{ $p->motivo_rechazo }}</p>@endif
                        @if ($p->estaAnulado())<p class="text-xs text-gray-600">Anulado por {{ $p->anuladoPor?->name }}: {{ $p->motivo_anulacion }}</p>@endif

                        @unless ($grupo?->trashed())
                            <div class="flex flex-wrap gap-3 text-xs">
                                @if ($p->estado === \App\Enums\EstadoPago::PorConfirmar)
                                    <button type="button" class="underline text-green-700" wire:click="confirmar({{ $p->id }})" wire:confirm="¿Confirmar la transferencia de {{ \App\Support\Formato::pesos($p->monto) }}? Verifícala antes en la cartola.">Confirmar</button>
                                    <button type="button" class="underline text-red-700" wire:click="pedir('rechazar', {{ $p->id }})">Rechazar</button>
                                @endif
                                @if ($p->cuenta())
                                    <a href="{{ route('panel.recibo', $p) }}" class="underline text-indigo-700">Recibo PDF</a>
                                    <button type="button" class="underline text-indigo-700" wire:click="pedir('devolver', {{ $p->id }})">Devolución</button>
                                    @can('anular', $p)
                                        <button type="button" class="underline text-red-700" wire:click="pedir('anular', {{ $p->id }})">Anular</button>
                                    @endcan
                                @endif
                            </div>
                        @endunless
                    </li>
                @empty
                    <li class="py-2 text-gray-500">Sin pagos.</li>
                @endforelse
            </ul>
        </div>

        @if ($devoluciones->isNotEmpty())
            <div>
                <h4 class="font-medium text-gray-900 mb-1">Devoluciones</h4>
                <ul class="divide-y text-xs">
                    @foreach ($devoluciones as $d)
                        <li class="py-1">{{ $d->fecha->format('d-m-Y') }} · {{ \App\Support\Formato::pesos($d->monto) }} ({{ $d->medio->etiqueta() }}) · {{ $d->autorizadoPor?->name }} · {{ $d->motivo }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Registrar pago --}}
        @unless ($grupo?->trashed() || $exenta || $resumen['saldo'] === 0)
            <form wire:submit="registrar" class="border-t pt-3 space-y-2">
                <h4 class="font-medium text-gray-900">Registrar pago</h4>
                <div class="grid grid-cols-2 gap-2">
                    <select wire:model.live="medio" class="border-gray-300 rounded-md text-sm" aria-label="Medio de pago">
                        @foreach ($medios as $valor => $etiqueta)<option value="{{ $valor }}">{{ $etiqueta }}</option>@endforeach
                    </select>
                    <x-text-input type="number" min="1" step="1" wire:model="monto" placeholder="Monto" aria-label="Monto" />
                    <x-text-input type="date" wire:model="fecha" aria-label="Fecha del pago" />
                    @if ($medio !== 'efectivo')
                        <x-text-input wire:model="comprobante" :placeholder="$medio === 'transferencia' ? 'N.° de operación' : 'N.° de voucher'" aria-label="Comprobante" />
                    @endif
                </div>
                <x-input-error :messages="$errors->get('monto')" />
                <x-input-error :messages="$errors->get('comprobante')" />
                <x-input-error :messages="$errors->get('fecha')" />
                <x-primary-button>Registrar</x-primary-button>
            </form>
        @endunless

        @can('exentar', $cuota)
            <div class="border-t pt-3 text-xs">
                @if ($exenta)
                    <button type="button" class="underline text-indigo-700" wire:click="quitarExencion" wire:confirm="¿Quitar la exención?">Quitar exención</button>
                @elseif (! $grupo?->trashed())
                    <button type="button" class="underline text-indigo-700" wire:click="pedir('exentar')">Marcar cuota exenta</button>
                @endif
            </div>
        @endcan
    @endif
</section>
