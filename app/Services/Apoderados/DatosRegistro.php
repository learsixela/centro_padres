<?php

namespace App\Services\Apoderados;

use App\Enums\TipoDocumento;

/**
 * Datos ya validados del formulario de registro.
 */
final readonly class DatosRegistro
{
    /**
     * @param  list<array{nombre: string, nivel_id: ?int}>  $hijos
     */
    public function __construct(
        public TipoDocumento $tipoDocumento,
        public string $documento,
        public string $nombre,
        public string $email,
        public ?string $telefono,
        public array $hijos,
        public ?string $password = null,
    ) {}
}
