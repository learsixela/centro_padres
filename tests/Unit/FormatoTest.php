<?php

use App\Support\Formato;

test('formatea pesos con punto de miles', function (int $monto, string $esperado) {
    expect(Formato::pesos($monto))->toBe($esperado);
})->with([
    [0, '$0'],
    [500, '$500'],
    [12000, '$12.000'],
    [1234567, '$1.234.567'],
    [-3000, '-$3.000'],
]);
