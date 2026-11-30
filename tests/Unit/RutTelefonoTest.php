<?php

use App\Services\Rut;
use App\Services\Telefono;

describe('RUT', function () {
    test('acepta los formatos de §8 y normaliza a 12345678-5', function (string $entrada) {
        expect(Rut::esValido($entrada))->toBeTrue()
            ->and(Rut::normalizarValido($entrada))->toBe('12345678-5');
    })->with(['12.345.678-5', '12345678-5', '123456785', ' 12.345.678 - 5 ']);

    test('el DV K se guarda en mayúscula', function () {
        // 10.000.013-K es válido por módulo 11.
        expect(Rut::digitoVerificador('10000013'))->toBe('K')
            ->and(Rut::normalizarValido('10.000.013-k'))->toBe('10000013-K');
    });

    test('el DV 0 se calcula bien', function () {
        $cuerpo = collect(range(1000000, 1000100))->first(fn ($c) => Rut::digitoVerificador((string) $c) === '0');

        expect(Rut::esValido($cuerpo.'-0'))->toBeTrue();
    });

    test('rechaza RUT con DV incorrecto o mal formados', function (?string $entrada) {
        expect(Rut::esValido($entrada))->toBeFalse()
            ->and(Rut::normalizarValido($entrada))->toBeNull();
    })->with(['12.345.678-9', '12345678', 'abc', '', null, '123.456.789.012-3', '0-0']);

    test('formatea con puntos para mostrar', function () {
        expect(Rut::formatear('12345678-5'))->toBe('12.345.678-5');
    });
});

describe('Teléfono', function () {
    test('normaliza a +569XXXXXXXX', function (mixed $entrada) {
        expect(Telefono::normalizar($entrada))->toBe('+56912345678');
    })->with([
        '912345678',
        '9 1234 5678',
        '9-1234-5678',
        '56912345678',
        '+56912345678',
        '+56 9 1234 5678',
        '(+56) 9 1234 5678',
        912345678.0,
        912345678,
        56912345678.0,
    ]);

    test('rechaza lo que no es un móvil chileno', function (mixed $entrada) {
        expect(Telefono::normalizar($entrada))->toBeNull();
    })->with(['22345678', '812345678', '5691234567', '+1 555 123 4567', 'abc', '', null, '9123456789', '912345678 anexo 2']);

    test('con dos números toma el primero válido', function () {
        expect(Telefono::primeroValido('9 1111 2222 / 9 3333 4444'))->toBe('+56911112222')
            ->and(Telefono::primeroValido('22345678 / 9 3333 4444'))->toBe('+56933334444')
            ->and(Telefono::primeroValido('933334444 y 955556666'))->toBe('+56933334444')
            ->and(Telefono::primeroValido('22345678'))->toBeNull();
    });
});
