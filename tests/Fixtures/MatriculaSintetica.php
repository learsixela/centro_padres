<?php

namespace Tests\Fixtures;

use App\Services\Rut;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Genera con PhpSpreadsheet tres .xlsx SINTÉTICOS con el formato de §9.1
 * (21 columnas, encabezado en la fila 1) y todos los casos borde de §14.
 * Todos los datos son ficticios.
 *
 * Los .xlsx están en .gitignore: se regeneran en cada ejecución de los tests.
 */
class MatriculaSintetica
{
    public const ENCABEZADO = [
        'Nro. Matr.', 'Nombres y Apellidos', 'R.U.T', 'Sexo', 'F. Nacimiento', 'Edad', 'Nacionalidad',
        'Curso', 'Local', 'Fecha Matrícula', 'Comuna', 'Domicilio', 'Fono Alumno',
        'Apoderado', 'Fono', 'Email Apoderado', 'Domicilio Apoderado', 'Día', 'Mes', 'Motivo', 'Observación',
    ];

    /** Textos que jamás deben aparecer en la base de datos. */
    public const OBSERVACION_SECRETA = 'Retira el tío Rodolfo Ficticio, fono 977777777, causa RIT C-0000-2026';

    public const DOMICILIO_SECRETO = 'Calle Secreta Ficticia 123';

    public const FECHA_NACIMIENTO_SECRETA = '2015-03-01';

    /** Totales esperados del informe con estos archivos. */
    public const ESPERADO = [
        'filas_leidas' => 17,
        'filas_sin_nombre' => 1,
        'filas_con_nombre' => 16,
        'descartados_por_retiro' => 3,
        'duplicados_resueltos' => 1,
        'alumnos_vigentes_unicos' => 13,
        'egresados_no_importados' => 2,
        'hijos_importados' => 11,
        'grupos_creados' => 8,
        'apoderados_creados' => 9,
        'cuotas_creadas' => 8,
        'emails_compartidos' => 1,
        'alumnos_sin_email' => 4,
        'emails_invalidos' => 1,
        'telefonos_no_normalizables' => 2,
        'cursos_no_reconocidos' => 1,
    ];

    public const ESPERADO_POR_NIVEL = [
        '1' => 2, '2' => 1, '4' => 1, '5' => 1, '7' => 1, '8' => 1, '10' => 1, '12' => 1, 'K' => 1, 'pendiente' => 1,
    ];

    /**
     * @return array{prebasica: string, basica: string, media: string}
     */
    public static function generar(?string $directorio = null): array
    {
        $directorio ??= __DIR__;

        $archivos = [
            'prebasica' => $directorio.'/REGISTRO_ESCOLAR_PREBASICA_SINTETICO.xlsx',
            'basica' => $directorio.'/REGISTRO_ESCOLAR_BASICA_SINTETICO.xlsx',
            'media' => $directorio.'/REGISTRO_ESCOLAR_MEDIA_SINTETICO.xlsx',
        ];

        self::escribir($archivos['prebasica'], [
            // Hermanos: mismo correo con mayúsculas/espacios distintos; teléfono como float y con 56.
            self::fila(1, 'Ana Prueba Uno', 'Green', 'Carla Madre Uno', 912345678.0, ' Familia.Uno@Example.com '),
            self::fila(2, 'Benja Prueba Uno', 'Kinder Blue', 'Carla Madre Uno', '56912345678', 'familia.uno@example.com'),
            // Fila sin nombre: se descarta.
            self::fila(3, '', 'Kinder Blue', 'Alguien Sin Hijo', '912340000', 'sin.nombre@example.com'),
            // Sin correo: se agrupa por nombre del apoderado (espacios dobles en el curso).
            self::fila(4, 'Dante Prueba Dos', 'Kinder  Red', 'Pedro Padre Dos', '', ''),
        ]);

        self::escribir($archivos['basica'], [
            // Mismo apoderado sin correo, nombre con otra capitalización y espacios.
            self::fila(5, 'Elisa Prueba Dos', '1° Básico Araucaria', 'PEDRO  PADRE DOS', null, ''),
            // Correo compartido por dos apoderados con nombres distintos → revisión.
            self::fila(6, 'Fabián Prueba Tres', '6  Apple Tree', 'Laura Tres', '+56 9 8765 4321', 'compartido@example.com'),
            self::fila(7, 'Gabriela Prueba Tres', '4° Básico Oak', 'Marcos Tres', '9 1111 2222 / 9 3333 4444', 'compartido@example.com'),
            // Retirados: por día/mes y por motivo.
            self::fila(8, 'Hugo Retirado', '2° Básico Pine', 'Ximena Retiro', '911112222', 'retiro1@example.com', dia: 15, mes: 4),
            self::fila(9, 'Irene Retirada', '5° Básico Elm', 'Yolanda Retiro', '911113333', 'retiro2@example.com', motivo: 'cambio de colegio'),
            // Duplicado por cambio de curso: la fila retirada se descarta, queda la vigente.
            self::fila(10, 'Julio Duplicado', '3° Básico A Oak', 'Nora Cuatro', '944445555', 'familia.cuatro@example.com', motivo: 'cambio de curso', rutCuerpo: 21000010),
            self::fila(11, 'Julio Duplicado', '3° Básico B Pine', 'Nora Cuatro', '944445555', 'familia.cuatro@example.com', rutCuerpo: 21000010),
            // Teléfono fijo (no normalizable) y Observación con datos de terceros.
            self::fila(12, 'Karla Prueba Cinco', '7° Básico Birch', 'Olga Cinco', '22345678', 'familia.cinco@example.com', observacion: self::OBSERVACION_SECRETA),
        ]);

        self::escribir($archivos['media'], [
            self::fila(13, 'Luis Prueba Seis', '9° Poplar', 'Pablo Seis', '+56 9 5555 6666', 'familia.seis@example.com'),
            // 4° medio egresa: no se importa.
            self::fila(14, 'Mía Egresada', '12° Shamrock', 'Pablo Seis', '+56 9 5555 6666', 'familia.seis@example.com'),
            // Correo en blanco y teléfono con texto.
            self::fila(15, 'Nico Prueba Siete', '11° Maple', 'Rosa Siete', 'abc', '   '),
            // Familia cuyo único hijo egresa: no se crea el grupo.
            self::fila(16, 'Olivia Sola Egresada', '12 ° Willow', 'Sergio Ocho', '977778888', 'familia.ocho@example.com'),
            // Curso irreconocible y correo inválido.
            self::fila(17, 'Pía Curso Raro', 'Taller Especial', 'Tomás Nueve', 987654321.0, 'correo-invalido@'),
        ]);

        return $archivos;
    }

    private static function fila(
        int $n,
        string $nombre,
        string $curso,
        string $apoderado,
        mixed $fono,
        string $email,
        ?int $dia = null,
        ?int $mes = null,
        ?string $motivo = null,
        ?string $observacion = null,
        ?int $rutCuerpo = null,
    ): array {
        $cuerpo = (string) ($rutCuerpo ?? 21000000 + $n);
        $rut = number_format((int) $cuerpo, 0, ',', '.').'-'.Rut::digitoVerificador($cuerpo);

        return [
            1000 + $n, $nombre, $rut, 'F', self::FECHA_NACIMIENTO_SECRETA, 11, 'Chilena',
            $curso, 'Sede Única', '2025-12-10', 'Comuna Ficticia', self::DOMICILIO_SECRETO, '933330000',
            $apoderado, $fono, $email, 'Pasaje Ficticio 45', $dia, $mes, $motivo, $observacion ?? 'OBS-SECRETA-'.$n,
        ];
    }

    private static function escribir(string $ruta, array $filas): void
    {
        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet();
        $hoja->fromArray(self::ENCABEZADO, null, 'A1');
        $hoja->fromArray($filas, null, 'A2', true);

        (new Xlsx($libro))->save($ruta);
        $libro->disconnectWorksheets();
    }
}
