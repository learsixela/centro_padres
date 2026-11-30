<?php

namespace App\Services;

use App\Enums\EstadoSolicitud;
use App\Enums\Rol;
use App\Enums\TipoDocumento;
use App\Enums\TipoSolicitud;
use App\Mail\SolicitudCorreccionRecibida;
use App\Mail\SolicitudCorreccionResuelta;
use App\Models\Apoderado;
use App\Models\SolicitudCorreccion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/**
 * Solicitudes de corrección y de cambio de apoderado. Las aprueba un
 * administrador (§3). Los correos no incluyen RUT ni teléfono (§11).
 */
class SolicitudCorreccionService
{
    /** Campos que una corrección puede aplicar al apoderado registrado. */
    public const CAMPOS = ['nombre', 'email', 'telefono', 'documento'];

    public function __construct(
        private DocumentoHasher $hasher,
        private RegistroApoderadoService $registro,
        private CambioApoderadoService $cambio,
    ) {}

    /**
     * Crea la solicitud y avisa al correo registrado del apoderado y a los
     * administradores. Si no hay apoderado (p. ej. el correo era de otro
     * tipo de usuario) no crea nada: la pantalla responde igual.
     *
     * @param  array{nombre?: string, email?: string, telefono?: ?string, tipo_documento?: string, documento?: string}  $propuestos
     */
    public function crear(
        ?Apoderado $registrado,
        string $solicitanteNombre,
        string $solicitanteEmail,
        array $propuestos,
        string $motivo,
        TipoSolicitud $tipo,
    ): ?SolicitudCorreccion {
        if ($registrado === null) {
            return null;
        }

        $solicitud = SolicitudCorreccion::create([
            'apoderado_id' => $registrado->id,
            'solicitante_nombre' => mb_substr($solicitanteNombre, 0, 150),
            'solicitante_email' => mb_strtolower(trim($solicitanteEmail)),
            'datos_propuestos' => array_filter($propuestos, fn ($v) => $v !== null && $v !== ''),
            'motivo' => mb_substr($motivo, 0, 2000),
            'tipo' => $tipo,
            'estado' => EstadoSolicitud::Pendiente,
        ]);

        if ($registrado->email) {
            Mail::to($registrado->email)->queue(new SolicitudCorreccionRecibida($solicitud->id, paraAdministrador: false));
        }

        User::query()
            ->where('rol', Rol::Administrador)
            ->where('activo', true)
            ->pluck('email')
            ->each(fn (string $email) => Mail::to($email)->queue(new SolicitudCorreccionRecibida($solicitud->id, paraAdministrador: true)));

        return $solicitud;
    }

    /**
     * @param  list<string>  $campos  campos de datos_propuestos a aplicar (corrección)
     */
    public function aprobar(SolicitudCorreccion $solicitud, User $admin, array $campos = [], ?string $comentario = null): void
    {
        $this->asegurarPendiente($solicitud);

        DB::transaction(function () use ($solicitud, $admin, $campos, $comentario) {
            if ($solicitud->tipo === TipoSolicitud::CambioApoderado) {
                $this->cambio->ejecutar($solicitud, $admin);
            } else {
                $this->aplicarCorreccion($solicitud, $campos);
            }

            $solicitud->update([
                'estado' => EstadoSolicitud::Aprobada,
                'revisado_por' => $admin->id,
                'revisado_at' => now(),
                'comentario_revision' => $comentario,
            ]);
        });

        $this->notificarResolucion($solicitud);
        $this->cambio->enviarActivacionPendiente();
    }

    public function rechazar(SolicitudCorreccion $solicitud, User $admin, string $comentario): void
    {
        $this->asegurarPendiente($solicitud);

        $solicitud->update([
            'estado' => EstadoSolicitud::Rechazada,
            'revisado_por' => $admin->id,
            'revisado_at' => now(),
            'comentario_revision' => $comentario,
        ]);

        $this->notificarResolucion($solicitud);
    }

    private function aplicarCorreccion(SolicitudCorreccion $solicitud, array $campos): void
    {
        $apoderado = $solicitud->apoderado;
        $propuestos = $solicitud->datos_propuestos ?? [];
        $cambios = [];

        foreach (array_intersect($campos, self::CAMPOS) as $campo) {
            if ($campo === 'documento') {
                if (empty($propuestos['documento'])) {
                    continue;
                }

                $tipo = TipoDocumento::tryFrom($propuestos['tipo_documento'] ?? 'rut') ?? TipoDocumento::Rut;
                $normalizado = $this->hasher->normalizar($tipo, $propuestos['documento'])
                    ?? throw new InvalidArgumentException('El documento propuesto no es válido.');

                $this->registro->verificarNoRegistrado($tipo, $normalizado, null, excepto: $apoderado->id);

                $cambios += [
                    'tipo_documento' => $tipo,
                    'documento_cifrado' => $normalizado,
                    'documento_hash' => $this->hasher->hash($tipo, $normalizado),
                ];

                continue;
            }

            if (! array_key_exists($campo, $propuestos)) {
                continue;
            }

            match ($campo) {
                'nombre' => $cambios['nombre'] = $propuestos['nombre'],
                'email' => $cambios['email'] = mb_strtolower(trim($propuestos['email'])),
                'telefono' => $cambios['telefono_cifrado'] = Telefono::normalizar($propuestos['telefono']),
            };
        }

        if ($cambios === []) {
            return;
        }

        if (isset($cambios['email']) && $apoderado->user) {
            if (User::query()->where('email', $cambios['email'])->whereKeyNot($apoderado->user_id)->exists()) {
                throw new InvalidArgumentException('El correo propuesto ya está en uso por otra cuenta.');
            }

            $apoderado->user->forceFill(['email' => $cambios['email']])->save();
        }

        $apoderado->update($cambios);
    }

    private function notificarResolucion(SolicitudCorreccion $solicitud): void
    {
        Mail::to($solicitud->solicitante_email)->queue(new SolicitudCorreccionResuelta($solicitud->id));
    }

    private function asegurarPendiente(SolicitudCorreccion $solicitud): void
    {
        if ($solicitud->estado !== EstadoSolicitud::Pendiente) {
            throw new InvalidArgumentException('La solicitud ya fue resuelta.');
        }
    }
}
