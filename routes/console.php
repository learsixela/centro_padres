<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas programadas (contenedor `scheduler`, zona America/Santiago).
*/

// §12 Retención: una vez al año (1 de marzo, 03:00), antes del inicio del año escolar.
Schedule::command('cpp:retencion')->yearlyOn(3, 1, '03:00')->withoutOverlapping();

// §12 Respaldos: todos los días a las 02:30, cifrados con age y con rotación.
Schedule::exec('bash '.base_path('docker/backup.sh'))->dailyAt('02:30')->withoutOverlapping();
