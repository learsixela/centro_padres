<?php

namespace App\Services\Importacion;

/**
 * Informe de la importación (§9.2.9). Contiene solo totales y códigos de
 * grupo: ningún nombre, correo, teléfono ni RUT.
 */
class InformeImportacion
{
    public bool $simulacion = false;

    public int $anioOrigen = 0;

    public int $anioDestino = 0;

    /** @var list<string> */
    public array $archivos = [];

    public int $filasLeidas = 0;

    public int $filasSinNombre = 0;

    public int $filasConNombre = 0;

    public int $descartadosRetiro = 0;

    public int $duplicadosResueltos = 0;

    public int $alumnosVigentesUnicos = 0;

    public int $egresados = 0;

    public int $hijosImportados = 0;

    public int $gruposCreados = 0;

    public int $apoderadosCreados = 0;

    public int $cuotasCreadas = 0;

    public int $emailsCompartidos = 0;

    public int $alumnosSinEmail = 0;

    public int $emailsInvalidos = 0;

    public int $telefonosNoNormalizables = 0;

    public int $cursosNoReconocidos = 0;

    /** @var array<string, int> código de nivel 2027 (o "pendiente") => cantidad */
    public array $hijosPorNivel = [];

    /** @var list<array{tipo: string, grupo: string}> casos para revisión manual */
    public array $revision = [];

    public function agregarRevision(string $tipo, string $grupo): void
    {
        $this->revision[] = ['tipo' => $tipo, 'grupo' => $grupo];
    }

    /** @return array<string, int> */
    public function totales(): array
    {
        return [
            'filas_leidas' => $this->filasLeidas,
            'filas_sin_nombre' => $this->filasSinNombre,
            'filas_con_nombre' => $this->filasConNombre,
            'descartados_por_retiro' => $this->descartadosRetiro,
            'duplicados_resueltos' => $this->duplicadosResueltos,
            'alumnos_vigentes_unicos' => $this->alumnosVigentesUnicos,
            'egresados_no_importados' => $this->egresados,
            'hijos_importados' => $this->hijosImportados,
            'grupos_creados' => $this->gruposCreados,
            'apoderados_creados' => $this->apoderadosCreados,
            'cuotas_creadas' => $this->cuotasCreadas,
            'emails_compartidos' => $this->emailsCompartidos,
            'alumnos_sin_email' => $this->alumnosSinEmail,
            'emails_invalidos' => $this->emailsInvalidos,
            'telefonos_no_normalizables' => $this->telefonosNoNormalizables,
            'cursos_no_reconocidos' => $this->cursosNoReconocidos,
        ];
    }

    /** @return array<string, string> etiquetas en español para pantalla y CSV */
    public static function etiquetas(): array
    {
        return [
            'filas_leidas' => 'Filas leídas',
            'filas_sin_nombre' => 'Filas sin nombre (descartadas)',
            'filas_con_nombre' => 'Filas con nombre',
            'descartados_por_retiro' => 'Descartados por retiro',
            'duplicados_resueltos' => 'Alumnos duplicados resueltos (cambio de curso)',
            'alumnos_vigentes_unicos' => 'Alumnos vigentes únicos',
            'egresados_no_importados' => 'Egresados de 4° medio (no se importan)',
            'hijos_importados' => 'Hijos proyectados al año destino',
            'grupos_creados' => 'Grupos familiares creados',
            'apoderados_creados' => 'Apoderados creados',
            'cuotas_creadas' => 'Cuotas creadas',
            'emails_compartidos' => 'Correos compartidos por apoderados distintos',
            'alumnos_sin_email' => 'Alumnos sin correo del apoderado',
            'emails_invalidos' => 'Correos con formato inválido',
            'telefonos_no_normalizables' => 'Apoderados con teléfono no normalizable',
            'cursos_no_reconocidos' => 'Cursos no reconocidos (nivel pendiente)',
        ];
    }

    public function toArray(): array
    {
        ksort($this->hijosPorNivel, SORT_NATURAL);

        return [
            'simulacion' => $this->simulacion,
            'anio_origen' => $this->anioOrigen,
            'anio_destino' => $this->anioDestino,
            'archivos' => $this->archivos,
            'totales' => $this->totales(),
            'hijos_por_nivel' => $this->hijosPorNivel,
            'revision' => $this->revision,
        ];
    }

    public static function aCsv(array $informe): string
    {
        $lineas = [['seccion', 'concepto', 'valor']];
        $lineas[] = ['general', 'Modo', $informe['simulacion'] ? 'Simulación (sin cambios)' : 'Importación real'];
        $lineas[] = ['general', 'Año origen', $informe['anio_origen']];
        $lineas[] = ['general', 'Año destino', $informe['anio_destino']];
        $lineas[] = ['general', 'Archivos', implode(' | ', $informe['archivos'])];

        foreach ($informe['totales'] as $clave => $valor) {
            $lineas[] = ['totales', self::etiquetas()[$clave] ?? $clave, $valor];
        }

        foreach ($informe['hijos_por_nivel'] as $nivel => $cantidad) {
            $lineas[] = ['hijos_por_nivel', (string) $nivel, $cantidad];
        }

        foreach ($informe['revision'] as $caso) {
            $lineas[] = ['revision', $caso['tipo'], $caso['grupo']];
        }

        $salida = fopen('php://temp', 'r+');
        fwrite($salida, "\xEF\xBB\xBF"); // BOM para que Excel lea UTF-8.
        foreach ($lineas as $linea) {
            fputcsv($salida, $linea, ';', '"', '');
        }
        rewind($salida);
        $csv = stream_get_contents($salida);
        fclose($salida);

        return $csv;
    }
}
