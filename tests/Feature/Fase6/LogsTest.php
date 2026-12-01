<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

test('§12: un error de base de datos se registra sin los valores (datos personales)', function () {
    sembrarBase();
    Log::spy();

    try {
        DB::table('apoderados')->insert(['nombre' => 'Nombre Secreto Ficticio', 'email' => 'secreto@example.com', 'estado' => 'no-existe']);
    } catch (QueryException $e) {
        report($e);
    }

    Log::shouldHaveReceived('error')->withArgs(function ($mensaje, $contexto) {
        $texto = $mensaje.json_encode($contexto);

        return $mensaje === 'Error de base de datos'
            && ! str_contains($texto, 'Secreto')
            && ! str_contains($texto, 'secreto@example.com');
    })->once();
});
