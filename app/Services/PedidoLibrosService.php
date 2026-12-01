<?php

namespace App\Services;

use App\Enums\EstadoCuota;
use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Mail\PedidoLibrosCreado;
use App\Models\AnioEscolar;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\LibroCatalogo;
use App\Models\Pago;
use App\Models\PedidoItem;
use App\Models\PedidoLibros;
use App\Models\User;
use App\Services\Pedidos\PedidoException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Compra de libros (§7, regla 5). Se compra por asignatura, para cada hijo
 * con nivel, solo si la cuota del año está pagada o exenta y el año abre
 * la compra. El precio se copia al crear el pedido. Un pedido nace
 * `pendiente_pago` y pasa a `pagado` cuando sus pagos confirmados cubren
 * el total.
 */
class PedidoLibrosService
{
    public function __construct(private AuditoriaService $auditoria) {}

    /** Motivo por el que el grupo no puede comprar libros, o null si puede. */
    public function bloqueoCompra(GrupoFamiliar $grupo): ?string
    {
        if ($grupo->trashed()) {
            return 'El grupo familiar está eliminado.';
        }

        $anio = AnioEscolar::activo();

        if (! $anio) {
            return 'No hay un año escolar activo.';
        }

        if (! $anio->abre_compra_libros) {
            return 'La compra de libros está cerrada por ahora.';
        }

        $cuota = $grupo->cuotaDe($anio);

        if (! $cuota || ! in_array($cuota->estado, [EstadoCuota::Pagada, EstadoCuota::Exenta], true)) {
            return 'La cuota del año debe estar pagada para comprar libros.';
        }

        return null;
    }

    /**
     * Libros que se ofrecen a cada hijo del grupo. `estado`: ok,
     * nivel_pendiente o sin_libros (4° medio); `pedidos`: ids de libros ya
     * pedidos para ese hijo en pedidos vigentes.
     *
     * @return Collection<int, array{hijo: Hijo, estado: string, libros: Collection<int, LibroCatalogo>, pedidos: list<int>}>
     */
    public function opciones(GrupoFamiliar $grupo): Collection
    {
        $anio = AnioEscolar::activo();
        $hijos = $grupo->hijos()->with(['nivel', 'curso'])->orderBy('nombre')->get();

        $catalogo = $anio
            ? LibroCatalogo::query()->where('anio_escolar_id', $anio->id)->where('activo', true)
                ->whereIn('nivel_id', $hijos->pluck('nivel_id')->filter())
                ->orderBy('asignatura')->get()->groupBy('nivel_id')
            : collect();

        $yaPedidos = $this->itemsVigentes($hijos->pluck('id')->all())->groupBy('hijo_id');

        return $hijos->map(function (Hijo $hijo) use ($catalogo, $yaPedidos) {
            if ($hijo->nivel_id === null) {
                return ['hijo' => $hijo, 'estado' => 'nivel_pendiente', 'libros' => collect(), 'pedidos' => []];
            }

            $libros = $catalogo->get($hijo->nivel_id, collect())->values();

            return [
                'hijo' => $hijo,
                'estado' => $libros->isEmpty() ? 'sin_libros' : 'ok',
                'libros' => $libros,
                'pedidos' => $yaPedidos->get($hijo->id, collect())->pluck('libro_catalogo_id')->all(),
            ];
        });
    }

    /**
     * @param  array<int|string, array<int|string>>  $seleccion  [hijo_id => [libro_catalogo_id, …]]
     * @param  User|null  $usuario  null si lo crea el apoderado desde el enlace público
     */
    public function crear(GrupoFamiliar $grupo, array $seleccion, ?User $usuario): PedidoLibros
    {
        $seleccion = collect($seleccion)
            ->map(fn ($libros) => collect($libros)->map(fn ($id) => (int) $id)->filter()->unique()->values())
            ->filter(fn ($libros) => $libros->isNotEmpty());

        if ($seleccion->isEmpty()) {
            throw new PedidoException('Selecciona al menos un libro.');
        }

        $pedido = DB::transaction(function () use ($grupo, $seleccion, $usuario) {
            // Serializa los pedidos del grupo para validar duplicados sin carreras.
            $grupo = GrupoFamiliar::query()->lockForUpdate()->findOrFail($grupo->id);

            if ($bloqueo = $this->bloqueoCompra($grupo)) {
                throw new PedidoException($bloqueo);
            }

            $anio = AnioEscolar::activo();
            $hijos = Hijo::query()->where('grupo_familiar_id', $grupo->id)->whereIn('id', $seleccion->keys()->map(fn ($id) => (int) $id))->get()->keyBy('id');

            if ($hijos->count() !== $seleccion->count()) {
                throw new PedidoException('Hay hijos que no pertenecen a este grupo familiar.');
            }

            $libros = LibroCatalogo::query()
                ->where('anio_escolar_id', $anio->id)
                ->where('activo', true)
                ->whereIn('id', $seleccion->flatten()->unique())
                ->get()->keyBy('id');

            $yaPedidos = $this->itemsVigentes($hijos->keys()->all())
                ->map(fn (PedidoItem $i) => $i->hijo_id.':'.$i->libro_catalogo_id)
                ->flip();

            $items = [];
            foreach ($seleccion as $hijoId => $libroIds) {
                $hijo = $hijos[(int) $hijoId];

                if ($hijo->nivel_id === null) {
                    throw new PedidoException('Un hijo tiene el nivel pendiente: no se le pueden pedir libros.');
                }

                foreach ($libroIds as $libroId) {
                    $libro = $libros->get($libroId);

                    if (! $libro || $libro->nivel_id !== $hijo->nivel_id) {
                        throw new PedidoException('Uno de los libros no corresponde al nivel del hijo o no está disponible.');
                    }

                    if ($yaPedidos->has($hijo->id.':'.$libro->id)) {
                        throw new PedidoException('Uno de los libros ya fue pedido para ese hijo en otro pedido vigente.');
                    }

                    $items[] = ['hijo_id' => $hijo->id, 'libro_catalogo_id' => $libro->id, 'precio_unitario' => $libro->precio];
                }
            }

            $pedido = PedidoLibros::create([
                'grupo_familiar_id' => $grupo->id,
                'anio_escolar_id' => $anio->id,
                'estado' => EstadoPedido::PendientePago,
                'total' => array_sum(array_column($items, 'precio_unitario')),
                'creado_por' => $usuario?->id,
            ]);

            $pedido->items()->createMany($items);

            return $pedido;
        });

        foreach ($grupo->correosApoderados() as $email) {
            Mail::to($email)->queue(new PedidoLibrosCreado($pedido->id));
        }

        return $pedido->load('items');
    }

    public function totalPagado(PedidoLibros $pedido): int
    {
        return (int) Pago::query()->where('pedido_libros_id', $pedido->id)->vigentes()->sum('monto');
    }

    public function saldo(PedidoLibros $pedido): int
    {
        return max(0, $pedido->total - $this->totalPagado($pedido));
    }

    /**
     * Recalcula el estado dentro de la transacción del pago. Devuelve true
     * si el pedido acaba de quedar pagado (para avisar al apoderado).
     */
    public function recalcular(PedidoLibros $pedido): bool
    {
        $pedido->refresh();

        if (in_array($pedido->estado, [EstadoPedido::Anulado, EstadoPedido::Entregado], true)) {
            return false;
        }

        $estado = $this->totalPagado($pedido) >= $pedido->total ? EstadoPedido::Pagado : EstadoPedido::PendientePago;

        if ($pedido->estado === $estado) {
            return false;
        }

        $pedido->update(['estado' => $estado]);

        return $estado === EstadoPedido::Pagado;
    }

    /** Resumen para pantallas, recibos y correos (sin datos personales). */
    public function resumen(PedidoLibros $pedido): array
    {
        $pagado = $this->totalPagado($pedido);

        return [
            'monto' => $pedido->total,
            'pagado' => $pagado,
            'saldo' => max(0, $pedido->total - $pagado),
            'exceso' => max(0, $pagado - $pedido->total),
            'estado' => $pedido->estado,
        ];
    }

    /** Anula con motivo. No se puede si tiene pagos vigentes o por confirmar. */
    public function anular(PedidoLibros $pedido, User $usuario, string $motivo): void
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw new PedidoException('La anulación requiere un motivo.');
        }

        DB::transaction(function () use ($pedido, $usuario, $motivo) {
            $pedido = PedidoLibros::query()->lockForUpdate()->findOrFail($pedido->id);

            if (! in_array($pedido->estado, [EstadoPedido::PendientePago, EstadoPedido::Pagado], true)) {
                throw new PedidoException('Solo se anulan pedidos pendientes de pago o pagados.');
            }

            $conPagos = Pago::query()->where('pedido_libros_id', $pedido->id)
                ->whereNull('anulado_at')
                ->whereIn('estado', [EstadoPago::Confirmado, EstadoPago::PorConfirmar])
                ->exists();

            if ($conPagos) {
                throw new PedidoException('El pedido tiene pagos vigentes o por confirmar: anúlalos o recházalos antes.');
            }

            $pedido->update([
                'estado' => EstadoPedido::Anulado,
                'anulado_at' => now(),
                'anulado_por' => $usuario->id,
                'motivo_anulacion' => mb_substr($motivo, 0, 500),
            ]);

            $this->auditoria->registrar('anular_pedido', $pedido, ['total' => $pedido->total, 'motivo' => $motivo]);
        });
    }

    public function entregar(PedidoLibros $pedido, User $usuario): void
    {
        DB::transaction(function () use ($pedido, $usuario) {
            $pedido = PedidoLibros::query()->lockForUpdate()->findOrFail($pedido->id);

            if ($pedido->estado !== EstadoPedido::Pagado) {
                throw new PedidoException('Solo se entregan pedidos pagados.');
            }

            $pedido->update([
                'estado' => EstadoPedido::Entregado,
                'entregado_at' => now(),
                'entregado_por' => $usuario->id,
            ]);
        });
    }

    /** Pedido pendiente de pago más antiguo del grupo en el año activo (para transferencias públicas). */
    public function pendienteDelGrupo(int $grupoId): ?PedidoLibros
    {
        $anio = AnioEscolar::activo();

        return $anio
            ? PedidoLibros::query()->where('grupo_familiar_id', $grupoId)->where('anio_escolar_id', $anio->id)
                ->where('estado', EstadoPedido::PendientePago)->orderBy('id')->first()
            : null;
    }

    /** Ítems de pedidos vigentes (no anulados) de estos hijos. */
    private function itemsVigentes(array $hijoIds): Collection
    {
        if ($hijoIds === []) {
            return collect();
        }

        return PedidoItem::query()
            ->whereIn('hijo_id', $hijoIds)
            ->whereHas('pedido', fn ($q) => $q->whereIn('estado', EstadoPedido::vigentes()))
            ->get(['hijo_id', 'libro_catalogo_id']);
    }
}
