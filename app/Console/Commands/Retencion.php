<?php

namespace App\Console\Commands;

use App\Services\AnonimizacionService;
use Illuminate\Console\Command;

/**
 * Retención (§12): anonimiza los grupos sin actividad por más de
 * `retencion_anios`, conservando los montos. Programado una vez al año.
 * Solo muestra totales, nunca nombres.
 */
class Retencion extends Command
{
    protected $signature = 'cpp:retencion {--dry-run : Solo informa qué se anonimizaría, sin cambiar nada}';

    protected $description = 'Anonimiza los grupos familiares sin actividad por más de retencion_anios';

    public function handle(AnonimizacionService $anonimizacion): int
    {
        $plan = $anonimizacion->planRetencion();

        $this->info('Sin actividad desde antes del '.$plan['corte']->format('d-m-Y').'.');
        $this->line('Grupos a anonimizar: '.$plan['grupos']->count());
        $this->line('Apoderados a anonimizar: '.$plan['apoderados']->count());
        $this->line('Hijos a anonimizar: '.$plan['hijos']);

        if ($this->option('dry-run')) {
            $this->comment('Simulación: no se cambió nada.');

            return self::SUCCESS;
        }

        $resultado = $anonimizacion->aplicarRetencion();
        $this->info("Listo: {$resultado['grupos']} grupo(s) anonimizado(s). Los montos se conservan.");

        return self::SUCCESS;
    }
}
