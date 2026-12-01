<?php

namespace App\Services;

use App\Models\Parametro;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Parámetros configurables por el administrador (tabla `parametros`).
 * El año activo, el monto de la cuota y la apertura de libros viven en
 * `anios_escolares`; aquí va todo lo demás.
 */
class Parametros
{
    private const CACHE = 'cpp.parametros';

    /**
     * Definición de las claves conocidas: etiqueta, tipo y valor por defecto.
     *
     * @var array<string, array{etiqueta: string, tipo: string, defecto: mixed, grupo: string}>
     */
    public const DEFINICIONES = [
        'retencion_anios' => ['etiqueta' => 'Retención de datos (años desde el último pago)', 'tipo' => 'entero', 'defecto' => 5, 'grupo' => 'Protección de datos'],
        'version_politica_vigente' => ['etiqueta' => 'Versión vigente de la política de privacidad', 'tipo' => 'texto', 'defecto' => 'v1', 'grupo' => 'Protección de datos'],
        'plazo_respuesta_derechos_dias' => ['etiqueta' => 'Plazo de respuesta a solicitudes de derechos (días corridos)', 'tipo' => 'entero', 'defecto' => 30, 'grupo' => 'Protección de datos'],
        'transferencia_banco' => ['etiqueta' => 'Banco', 'tipo' => 'texto', 'defecto' => '', 'grupo' => 'Datos para transferencias'],
        'transferencia_tipo_cuenta' => ['etiqueta' => 'Tipo de cuenta', 'tipo' => 'texto', 'defecto' => '', 'grupo' => 'Datos para transferencias'],
        'transferencia_numero_cuenta' => ['etiqueta' => 'Número de cuenta', 'tipo' => 'texto', 'defecto' => '', 'grupo' => 'Datos para transferencias'],
        'transferencia_titular' => ['etiqueta' => 'Titular', 'tipo' => 'texto', 'defecto' => '', 'grupo' => 'Datos para transferencias'],
        'transferencia_rut' => ['etiqueta' => 'RUT del titular', 'tipo' => 'texto', 'defecto' => '', 'grupo' => 'Datos para transferencias'],
        'transferencia_email' => ['etiqueta' => 'Correo para comprobantes', 'tipo' => 'texto', 'defecto' => '', 'grupo' => 'Datos para transferencias'],
    ];

    public function get(string $clave, mixed $defecto = null): mixed
    {
        $valores = $this->todos();

        if (array_key_exists($clave, $valores) && $valores[$clave] !== null) {
            return $this->convertir($clave, $valores[$clave]);
        }

        return $defecto ?? (self::DEFINICIONES[$clave]['defecto'] ?? null);
    }

    public function entero(string $clave): int
    {
        return (int) $this->get($clave);
    }

    public function set(string $clave, mixed $valor): void
    {
        if (! array_key_exists($clave, self::DEFINICIONES)) {
            throw new InvalidArgumentException("Parámetro desconocido: {$clave}");
        }

        $parametro = Parametro::query()->firstOrNew(['clave' => $clave]);
        $parametro->valor = $valor === null ? null : (string) $valor;
        $parametro->save();

        Cache::forget(self::CACHE);
    }

    /** @return array<string, string|null> */
    public function todos(): array
    {
        return Cache::rememberForever(self::CACHE, fn () => Parametro::query()->pluck('valor', 'clave')->all());
    }

    /** Datos de la cuenta para transferencias, en una línea (para correos). */
    public function datosTransferencia(): string
    {
        return collect([
            'transferencia_banco', 'transferencia_tipo_cuenta', 'transferencia_numero_cuenta',
            'transferencia_titular', 'transferencia_rut', 'transferencia_email',
        ])->map(fn ($clave) => $this->get($clave))->filter()->join(' · ');
    }

    public function olvidarCache(): void
    {
        Cache::forget(self::CACHE);
    }

    private function convertir(string $clave, mixed $valor): mixed
    {
        return (self::DEFINICIONES[$clave]['tipo'] ?? 'texto') === 'entero' ? (int) $valor : $valor;
    }
}
