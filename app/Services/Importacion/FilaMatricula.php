<?php

namespace App\Services\Importacion;

/**
 * Solo los campos de una fila del Excel que el sistema necesita. El resto
 * (sexo, fecha de nacimiento, domicilios, Observación…) nunca se lee.
 * El RUT del alumno vive solo en memoria para deduplicar: no se persiste.
 */
final readonly class FilaMatricula
{
    public function __construct(
        public string $archivo,
        public int $numeroFila,
        public string $nombre,
        public string $claveAlumno,
        public string $curso,
        public string $apoderado,
        public mixed $fono,
        public string $email,
        public bool $retirado,
    ) {}
}
