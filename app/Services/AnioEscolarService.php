<?php

namespace App\Services;

use App\Models\AnioEscolar;
use Illuminate\Support\Facades\DB;

class AnioEscolarService
{
    /** Deja `$anio` como el único año escolar activo. */
    public function activar(AnioEscolar $anio): void
    {
        DB::transaction(function () use ($anio) {
            AnioEscolar::query()
                ->where('activo', true)
                ->whereKeyNot($anio->getKey())
                ->get()
                ->each(fn (AnioEscolar $otro) => $otro->update(['activo' => false]));

            $anio->update(['activo' => true]);
        });
    }
}
