<?php

namespace App\Services;

use App\Enums\EstadoApoderado;
use App\Enums\TipoDocumento;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\ApoderadoHijo;
use App\Models\SolicitudCorreccion;
use App\Models\User;
use App\Services\Apoderados\ApoderadoYaRegistrado;
use InvalidArgumentException;

/**
 * Regla 8: al aprobar un cambio de apoderado se cierran los vínculos
 * vigentes del anterior y se crean los del nuevo. La cuota y los pedidos
 * siguen en el grupo familiar: si estaba pagada, el nuevo la ve pagada.
 */
class CambioApoderadoService
{
    /** Apoderados creados en esta petición a los que falta enviar la activación (tras el commit). */
    private array $porActivar = [];

    public function __construct(
        private DocumentoHasher $hasher,
        private RegistroApoderadoService $registro,
        private AuditoriaService $auditoria,
    ) {}

    /** Debe llamarse dentro de una transacción. */
    public function ejecutar(SolicitudCorreccion $solicitud, User $admin): Apoderado
    {
        $anterior = $solicitud->apoderado;
        $propuestos = $solicitud->datos_propuestos ?? [];

        $email = mb_strtolower(trim($propuestos['email'] ?? $solicitud->solicitante_email));
        $tipo = TipoDocumento::tryFrom($propuestos['tipo_documento'] ?? 'rut') ?? TipoDocumento::Rut;
        $documento = isset($propuestos['documento']) ? $this->hasher->normalizar($tipo, $propuestos['documento']) : null;
        $hash = $documento ? $this->hasher->hash($tipo, $documento) : null;

        if ($hash !== null && $hash === $anterior->documento_hash) {
            throw new InvalidArgumentException('El documento es el del apoderado actual: corresponde una corrección de datos, no un cambio de apoderado.');
        }

        if ($documento !== null) {
            try {
                $this->registro->verificarNoRegistrado($tipo, $documento, null);
            } catch (ApoderadoYaRegistrado) {
                throw new InvalidArgumentException('El documento propuesto pertenece a otro apoderado registrado.');
            }
        }

        $nuevo = Apoderado::create([
            'tipo_documento' => $tipo,
            'documento_cifrado' => $documento,
            'documento_hash' => $hash,
            'nombre' => $propuestos['nombre'] ?? $solicitud->solicitante_nombre,
            'telefono_cifrado' => isset($propuestos['telefono']) ? Telefono::normalizar($propuestos['telefono']) : null,
            'email' => $email,
            // Lo aprobó un administrador: queda validado.
            'estado' => EstadoApoderado::Activo,
        ]);

        $anioActivo = AnioEscolar::activo();
        $vinculos = $anterior->vinculosVigentes()->get();

        foreach ($vinculos as $vinculo) {
            $vinculo->update([
                'vigente_hasta' => now()->toDateString(),
                'motivo_cierre' => "Cambio de apoderado (solicitud #{$solicitud->id})",
            ]);

            ApoderadoHijo::create([
                'apoderado_id' => $nuevo->id,
                'hijo_id' => $vinculo->hijo_id,
                'anio_escolar_id' => $anioActivo?->id ?? $vinculo->anio_escolar_id,
                'vigente_desde' => now()->toDateString(),
            ]);
        }

        $this->auditoria->registrar('cambio_apoderado', $nuevo, [
            'solicitud_id' => $solicitud->id,
            'apoderado_anterior_id' => $anterior->id,
            'vinculos_traspasados' => $vinculos->count(),
        ]);

        $this->porActivar[] = $nuevo->id;

        return $nuevo;
    }

    /** Envía el enlace de activación a los apoderados nuevos (después del commit). */
    public function enviarActivacionPendiente(): void
    {
        $ids = $this->porActivar;
        $this->porActivar = [];

        foreach (Apoderado::query()->whereIn('id', $ids)->whereNull('user_id')->whereNotNull('email')->get() as $apoderado) {
            if (User::query()->where('email', $apoderado->email)->exists()) {
                continue; // Un ejecutivo debe asignarle otro correo antes de activar.
            }

            app(ActivacionService::class)->enviar($apoderado);
        }
    }
}
