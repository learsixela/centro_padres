<?php

namespace App\Services;

use App\Enums\Asignatura;
use App\Enums\EstadoPedido;
use App\Models\AnioEscolar;
use Illuminate\Support\Facades\DB;

/**
 * Consolidado de pedidos de libros por nivel, curso y asignatura (§10),
 * para encargar a la editorial. Solo cantidades: sin nombres ni datos
 * de apoderados. Excluye pedidos anulados.
 */
class ConsolidadoLibrosService
{
    /**
     * @return list<array{nivel: string, curso: string, asignatura: string, pagados: int, pendientes: int, monto_pagados: int}>
     */
    public function filas(AnioEscolar $anio): array
    {
        $pagados = [EstadoPedido::Pagado->value, EstadoPedido::Entregado->value];
        $marcadores = implode(',', array_fill(0, count($pagados), '?'));

        return DB::table('pedido_items as i')
            ->join('pedidos_libros as p', 'p.id', '=', 'i.pedido_libros_id')
            ->join('libros_catalogo as l', 'l.id', '=', 'i.libro_catalogo_id')
            ->join('niveles as n', 'n.id', '=', 'l.nivel_id')
            ->join('hijos as h', 'h.id', '=', 'i.hijo_id')
            ->leftJoin('cursos as c', 'c.id', '=', 'h.curso_id')
            ->where('p.anio_escolar_id', $anio->id)
            ->whereNull('p.deleted_at')
            ->whereIn('p.estado', array_map(fn (EstadoPedido $e) => $e->value, EstadoPedido::vigentes()))
            ->groupBy('n.orden', 'n.nombre', 'c.nombre', 'l.asignatura')
            ->orderBy('n.orden')->orderBy('c.nombre')->orderBy('l.asignatura')
            ->selectRaw('n.nombre as nivel, c.nombre as curso, l.asignatura')
            ->selectRaw("SUM(p.estado IN ({$marcadores})) as pagados", $pagados)
            ->selectRaw('SUM(p.estado = ?) as pendientes', [EstadoPedido::PendientePago->value])
            ->selectRaw("SUM(CASE WHEN p.estado IN ({$marcadores}) THEN i.precio_unitario ELSE 0 END) as monto_pagados", $pagados)
            ->get()
            ->map(fn ($f) => [
                'nivel' => $f->nivel,
                'curso' => $f->curso ?? 'Curso pendiente',
                'asignatura' => Asignatura::from($f->asignatura)->etiqueta(),
                'pagados' => (int) $f->pagados,
                'pendientes' => (int) $f->pendientes,
                'monto_pagados' => (int) $f->monto_pagados,
            ])
            ->all();
    }
}
