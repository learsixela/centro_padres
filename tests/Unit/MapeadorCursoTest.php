<?php

use App\Services\Importacion\MapeadorCurso;

test('mapea cursos de texto libre a nivel y nombre de fantasía', function (string $curso, ?string $nivel, string $nombre) {
    expect((new MapeadorCurso)->mapear($curso))->toBe(['nivel' => $nivel, 'nombre' => $nombre]);
})->with([
    ['Green', 'PK', 'Green'],
    ['green', 'PK', 'green'],
    ['Kinder Blue', 'K', 'Kinder Blue'],
    ['Kínder  Red', 'K', 'Kínder Red'],
    ['Prekinder Sun', 'PK', 'Prekinder Sun'],
    ['1° Básico Araucaria', '1', 'Araucaria'],
    ['1º básico Araucaria', '1', 'Araucaria'],
    ['6  Apple Tree', '6', 'Apple Tree'],
    ['3° Básico A Oak', '3', 'Oak'],
    ['3° Basico B  Pine', '3', 'Pine'],
    ['9° Poplar', '9', 'Poplar'],
    ['12° Shamrock', '12', 'Shamrock'],
    ['12 ° Willow', '12', 'Willow'],
    ['10° Medio Cedar', '10', 'Cedar'],
    ['Taller Especial', null, 'Taller Especial'],
    ['13° Raro', null, '13° Raro'],
    ['0 Cero', null, '0 Cero'],
]);
