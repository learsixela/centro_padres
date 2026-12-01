<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Consolidado de libros para la editorial: solo cantidades, sin datos personales. */
class ConsolidadoLibrosExport implements FromArray, WithHeadings
{
    /** @param  list<array<string, string|int>>  $filas */
    public function __construct(private array $filas) {}

    public function array(): array
    {
        return array_map(fn ($f) => [
            $f['nivel'], $f['curso'], $f['asignatura'], $f['pagados'], $f['pendientes'], $f['monto_pagados'],
        ], $this->filas);
    }

    public function headings(): array
    {
        return ['Nivel', 'Curso', 'Asignatura', 'Libros pagados', 'Libros pendientes de pago', 'Monto pagado'];
    }
}
