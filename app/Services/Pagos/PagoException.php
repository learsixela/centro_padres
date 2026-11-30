<?php

namespace App\Services\Pagos;

use RuntimeException;

/** Error de negocio en pagos; su mensaje se muestra al personal. */
class PagoException extends RuntimeException {}
