<?php

namespace App\Services;

use App\Enums\EstadoPago;
use App\Enums\MedioPago;
use App\Models\Devolucion;
use App\Models\Pago;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Cuadre diario (§10): pagos confirmados en el rango (por fecha de
 * confirmación), totales por medio y por usuario que registró/confirmó,
 * anulaciones y devoluciones del período.
 */
class CuadreService
{
    public function calcular(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $inicio = $desde->copy()->startOfDay();
        $fin = $hasta->copy()->endOfDay();

        $pagos = Pago::query()
            ->where('estado', EstadoPago::Confirmado)
            ->whereBetween('confirmado_at', [$inicio, $fin])
            ->get(['id', 'monto', 'medio', 'confirmado_por', 'anulado_at']);

        $vigentes = $pagos->whereNull('anulado_at');
        $usuarios = User::query()->whereIn('id', $vigentes->pluck('confirmado_por')->filter()->unique())->pluck('name', 'id');

        $porMedio = [];
        foreach (MedioPago::cases() as $medio) {
            $delMedio = $vigentes->where('medio', $medio);
            $porMedio[$medio->value] = ['etiqueta' => $medio->etiqueta(), 'cantidad' => $delMedio->count(), 'total' => (int) $delMedio->sum('monto')];
        }

        $porUsuario = $vigentes->groupBy('confirmado_por')->map(fn ($grupo, $userId) => [
            'usuario' => $usuarios[$userId] ?? 'Sin usuario',
            'cantidad' => $grupo->count(),
            'total' => (int) $grupo->sum('monto'),
            'por_medio' => collect(MedioPago::cases())->mapWithKeys(fn (MedioPago $m) => [$m->value => (int) $grupo->where('medio', $m)->sum('monto')])->all(),
        ])->sortBy('usuario')->values()->all();

        $anulados = Pago::query()->whereNotNull('anulado_at')->whereBetween('anulado_at', [$inicio, $fin])->get(['monto']);

        $devoluciones = Devolucion::query()->whereBetween('fecha', [$inicio, $fin])->get(['monto', 'medio']);

        return [
            'desde' => $inicio,
            'hasta' => $fin,
            'por_medio' => $porMedio,
            'por_usuario' => $porUsuario,
            'total' => (int) $vigentes->sum('monto'),
            'cantidad' => $vigentes->count(),
            'anulados' => ['cantidad' => $anulados->count(), 'total' => (int) $anulados->sum('monto')],
            'devoluciones' => [
                'cantidad' => $devoluciones->count(),
                'total' => (int) $devoluciones->sum('monto'),
                'efectivo' => (int) $devoluciones->where('medio', MedioPago::Efectivo)->sum('monto'),
            ],
            // Efectivo que debería haber en caja: recibido menos devuelto en efectivo.
            'efectivo_neto' => $porMedio[MedioPago::Efectivo->value]['total'] - (int) $devoluciones->where('medio', MedioPago::Efectivo)->sum('monto'),
        ];
    }
}
