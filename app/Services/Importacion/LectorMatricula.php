<?php

namespace App\Services\Importacion;

use App\Services\Rut;
use App\Support\Texto;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

/**
 * Lee un REGISTRO_ESCOLAR_*.xlsx (§9.1): una hoja, encabezado en la fila 1.
 * Solo extrae las columnas necesarias; la columna 20 (Observación) y los
 * datos sensibles del alumno no se leen nunca.
 */
class LectorMatricula
{
    public const COL_NOMBRE = 1;

    public const COL_RUT = 2;

    public const COL_CURSO = 7;

    public const COL_APODERADO = 13;

    public const COL_FONO = 14;

    public const COL_EMAIL = 15;

    public const COL_RETIRO_DIA = 17;

    public const COL_RETIRO_MES = 18;

    public const COL_RETIRO_MOTIVO = 19;

    /** Encabezados esperados (fragmento, sin tildes, en minúsculas) por columna. */
    private const ENCABEZADOS = [
        self::COL_NOMBRE => 'nombre',
        self::COL_CURSO => 'curso',
        self::COL_APODERADO => 'apoderado',
        self::COL_EMAIL => 'email',
    ];

    /** @return list<FilaMatricula> */
    public function leer(string $ruta): array
    {
        $archivo = basename($ruta);

        try {
            $lector = IOFactory::createReaderForFile($ruta);
            $lector->setReadDataOnly(true);
            $libro = $lector->load($ruta);
        } catch (Throwable) {
            throw new ImportacionException("No se pudo leer el archivo {$archivo}. ¿Es un .xlsx válido?");
        }

        $hoja = $libro->getSheet(0);
        $ultimaFila = $hoja->getHighestDataRow();
        $columnas = range(0, self::COL_RETIRO_MOTIVO);

        $this->validarEncabezado($hoja->rangeToArray('A1:T1', null, false, false, false)[0] ?? [], $archivo);

        $filas = [];

        for ($fila = 2; $fila <= $ultimaFila; $fila++) {
            // Solo columnas A..T (0..19): la U (20, Observación) queda fuera del rango leído.
            $valores = $hoja->rangeToArray("A{$fila}:T{$fila}", null, false, false, false)[0] ?? [];
            $valores = array_replace(array_fill_keys($columnas, null), $valores);

            if ($this->filaVacia($valores)) {
                continue;
            }

            $rutAlumno = Texto::limpiar($valores[self::COL_RUT]);

            $filas[] = new FilaMatricula(
                archivo: $archivo,
                numeroFila: $fila,
                nombre: Texto::limpiar($valores[self::COL_NOMBRE]),
                claveAlumno: Rut::normalizar($rutAlumno) ?? ($rutAlumno !== '' ? 'rut:'.Texto::clave($rutAlumno) : "fila:{$archivo}:{$fila}"),
                curso: Texto::limpiar($valores[self::COL_CURSO]),
                apoderado: Texto::limpiar($valores[self::COL_APODERADO]),
                fono: is_string($valores[self::COL_FONO]) ? Texto::limpiar($valores[self::COL_FONO]) : $valores[self::COL_FONO],
                email: Texto::limpiar($valores[self::COL_EMAIL]),
                retirado: $this->tieneValor($valores[self::COL_RETIRO_DIA])
                    || $this->tieneValor($valores[self::COL_RETIRO_MES])
                    || $this->tieneValor($valores[self::COL_RETIRO_MOTIVO]),
            );
        }

        $libro->disconnectWorksheets();
        unset($libro);

        return $filas;
    }

    private function validarEncabezado(array $encabezado, string $archivo): void
    {
        foreach (self::ENCABEZADOS as $columna => $esperado) {
            if (! str_contains(Texto::clave($encabezado[$columna] ?? ''), $esperado)) {
                throw new ImportacionException(
                    "El archivo {$archivo} no tiene el formato esperado: la columna ".($columna + 1)." debería ser «{$esperado}»."
                );
            }
        }
    }

    private function tieneValor(mixed $valor): bool
    {
        return Texto::limpiar($valor) !== '';
    }

    private function filaVacia(array $valores): bool
    {
        foreach ([self::COL_NOMBRE, self::COL_RUT, self::COL_CURSO, self::COL_APODERADO, self::COL_EMAIL] as $columna) {
            if ($this->tieneValor($valores[$columna])) {
                return false;
            }
        }

        return true;
    }
}
