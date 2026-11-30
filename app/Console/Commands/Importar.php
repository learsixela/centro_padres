<?php

namespace App\Console\Commands;

use App\Models\AnioEscolar;
use App\Services\Importacion\ImportacionException;
use App\Services\Importacion\InformeImportacion;
use App\Services\ImportadorMatricula;
use Illuminate\Console\Command;

/**
 * Importación inicial de matrícula (§9). Solo muestra totales: nunca
 * imprime nombres, correos ni teléfonos.
 */
class Importar extends Command
{
    protected $signature = 'cpp:importar
                            {archivos* : Archivos .xlsx (ruta, o nombre dentro de storage/app/private/import)}
                            {--anio-origen=2026 : Año de la matrícula de los Excel}
                            {--anio-destino=2027 : Año al que se proyectan los alumnos}
                            {--dry-run : Simula todo en una transacción que se revierte}
                            {--csv= : Guarda el informe CSV en storage/app/private/informes/<nombre>}';

    protected $description = 'Importa los Excel de matrícula y crea grupos familiares, apoderados, hijos y cuotas.';

    public function handle(ImportadorMatricula $importador): int
    {
        $origen = AnioEscolar::query()->where('anio', (int) $this->option('anio-origen'))->first();
        $destino = AnioEscolar::query()->where('anio', (int) $this->option('anio-destino'))->first();

        if (! $origen || ! $destino) {
            $this->error('El año de origen y el de destino deben existir en Parámetros → Años escolares.');

            return self::FAILURE;
        }

        $rutas = array_map(fn (string $archivo) => $this->resolver($archivo), $this->argument('archivos'));
        $simular = (bool) $this->option('dry-run');

        try {
            $informe = $importador->importar($rutas, $origen, $destino, $simular);
        } catch (ImportacionException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $datos = $informe->toArray();

        $this->info($simular ? 'SIMULACIÓN (dry-run): no se guardó ningún cambio.' : 'Importación completada.');
        $this->table(
            ['Concepto', 'Total'],
            collect($datos['totales'])->map(fn ($v, $k) => [InformeImportacion::etiquetas()[$k] ?? $k, $v])->values()->all(),
        );
        $this->table(
            ["Nivel {$destino->anio}", 'Hijos'],
            collect($datos['hijos_por_nivel'])->map(fn ($v, $k) => [$k, $v])->values()->all(),
        );
        $this->line('Casos para revisión: '.count($datos['revision']).($simular ? ' (los códigos de grupo de una simulación no existen)' : ''));

        if ($nombre = $this->option('csv')) {
            $ruta = storage_path('app/private/informes/'.basename($nombre));
            @mkdir(dirname($ruta), 0770, true);
            file_put_contents($ruta, InformeImportacion::aCsv($datos));
            $this->line("Informe CSV: {$ruta}");
        }

        return self::SUCCESS;
    }

    private function resolver(string $archivo): string
    {
        if (is_file($archivo)) {
            return $archivo;
        }

        return storage_path('app/private/import/'.basename($archivo));
    }
}
