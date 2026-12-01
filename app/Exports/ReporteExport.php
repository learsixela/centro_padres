<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Exportación genérica de un reporte: encabezados + filas (ya sin datos innecesarios). */
class ReporteExport implements FromArray, WithHeadings
{
    /**
     * @param  list<string>  $encabezados
     * @param  list<array<string, mixed>>  $filas
     */
    public function __construct(private array $encabezados, private array $filas) {}

    public function array(): array
    {
        return array_map('array_values', $this->filas);
    }

    public function headings(): array
    {
        return $this->encabezados;
    }
}
