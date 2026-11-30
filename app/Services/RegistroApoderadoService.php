<?php

namespace App\Services;

use App\Enums\EstadoApoderado;
use App\Enums\Rol;
use App\Enums\TipoDocumento;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\ApoderadoHijo;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\User;
use App\Services\Apoderados\ApoderadoYaRegistrado;
use App\Services\Apoderados\DatosRegistro;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Registro de apoderados y familias (reglas 7 y 11).
 */
class RegistroApoderadoService
{
    public function __construct(
        private DocumentoHasher $hasher,
        private CuotaService $cuotas,
        private ConsentimientoService $consentimientos,
    ) {}

    /**
     * Regla 7: busca por hash del documento y, si no hay coincidencia, por
     * correo (apoderados y usuarios). Incluye registros eliminados.
     *
     * @throws ApoderadoYaRegistrado
     */
    public function verificarNoRegistrado(TipoDocumento $tipo, string $documentoNormalizado, ?string $email, ?int $excepto = null): void
    {
        $porDocumento = Apoderado::withTrashed()
            ->where('documento_hash', $this->hasher->hash($tipo, $documentoNormalizado))
            ->when($excepto, fn ($q) => $q->whereKeyNot($excepto))
            ->first();

        if ($porDocumento) {
            throw new ApoderadoYaRegistrado($porDocumento);
        }

        if ($email === null || $email === '') {
            return;
        }

        $email = mb_strtolower(trim($email));

        $porEmail = Apoderado::withTrashed()
            ->where('email', $email)
            ->when($excepto, fn ($q) => $q->whereKeyNot($excepto))
            ->orderBy('id')
            ->first();

        if ($porEmail) {
            throw new ApoderadoYaRegistrado($porEmail);
        }

        $usuario = User::query()->where('email', $email)->first();

        if ($usuario) {
            throw new ApoderadoYaRegistrado($usuario->apoderado);
        }
    }

    /**
     * Autorregistro (sin $ejecutivo): crea usuario, apoderado
     * `pendiente_validacion`, grupo, cuota del año activo, hijos y
     * consentimiento. Registro por un ejecutivo: el apoderado queda `activo`
     * sin usuario; se le envía después el enlace de activación.
     *
     * @throws ApoderadoYaRegistrado
     */
    public function registrar(DatosRegistro $datos, ?User $ejecutivo = null): Apoderado
    {
        $autorregistro = $ejecutivo === null;

        if ($autorregistro && ($datos->password === null || $datos->password === '')) {
            throw new InvalidArgumentException('El autorregistro requiere contraseña.');
        }

        $documento = $this->hasher->normalizar($datos->tipoDocumento, $datos->documento)
            ?? throw new InvalidArgumentException('Documento inválido.');
        $email = mb_strtolower(trim($datos->email));

        $anio = AnioEscolar::activo() ?? throw new RuntimeException('No hay un año escolar activo.');

        $this->verificarNoRegistrado($datos->tipoDocumento, $documento, $email);

        try {
            $apoderado = DB::transaction(function () use ($datos, $documento, $email, $anio, $autorregistro) {
                $user = null;

                if ($autorregistro) {
                    $user = User::create([
                        'name' => $datos->nombre,
                        'email' => $email,
                        'password' => $datos->password,
                        'rol' => Rol::Apoderado,
                        'activo' => true,
                    ]);
                }

                $apoderado = Apoderado::create([
                    'user_id' => $user?->id,
                    'tipo_documento' => $datos->tipoDocumento,
                    'documento_cifrado' => $documento,
                    'documento_hash' => $this->hasher->hash($datos->tipoDocumento, $documento),
                    'nombre' => $datos->nombre,
                    'telefono_cifrado' => $datos->telefono,
                    'email' => $email,
                    'estado' => $autorregistro ? EstadoApoderado::PendienteValidacion : EstadoApoderado::Activo,
                ]);

                $grupo = GrupoFamiliar::create([]);
                $this->cuotas->crearParaGrupo($grupo, $anio);

                foreach ($datos->hijos as $hijo) {
                    $this->crearHijo($grupo, [$apoderado], $hijo['nombre'], $hijo['nivel_id'] ?? null, $anio);
                }

                if ($autorregistro) {
                    $this->consentimientos->registrar($apoderado);
                }

                return $apoderado;
            });
        } catch (QueryException $e) {
            // Carrera con otro registro del mismo documento/correo (índice único).
            if (($e->errorInfo[0] ?? null) === '23000') {
                throw new ApoderadoYaRegistrado(null);
            }

            throw $e;
        }

        if ($autorregistro) {
            $apoderado->user->sendEmailVerificationNotification();
        }

        return $apoderado;
    }

    /**
     * Agrega un hijo al grupo, vinculado a los apoderados indicados.
     * Para un hijo nuevo basta el nombre (§3).
     *
     * @param  iterable<Apoderado>  $apoderados
     */
    public function crearHijo(GrupoFamiliar $grupo, iterable $apoderados, string $nombre, ?int $nivelId = null, ?AnioEscolar $anio = null): Hijo
    {
        $anio ??= AnioEscolar::activo() ?? throw new RuntimeException('No hay un año escolar activo.');

        return DB::transaction(function () use ($grupo, $apoderados, $nombre, $nivelId, $anio) {
            $hijo = Hijo::create([
                'grupo_familiar_id' => $grupo->id,
                'nombre' => $nombre,
                'nivel_id' => $nivelId,
            ]);

            foreach ($apoderados as $apoderado) {
                ApoderadoHijo::create([
                    'apoderado_id' => $apoderado->id,
                    'hijo_id' => $hijo->id,
                    'anio_escolar_id' => $anio->id,
                    'vigente_desde' => now()->toDateString(),
                ]);
            }

            return $hijo;
        });
    }

    /**
     * Edición de datos por el personal. El documento solo cambia si se
     * entrega uno nuevo; se verifica que no pertenezca a otro apoderado.
     *
     * @param  array{nombre: string, email: ?string, telefono: ?string, tipo_documento?: ?string, documento?: ?string}  $datos
     *
     * @throws ApoderadoYaRegistrado
     */
    public function actualizarDatos(Apoderado $apoderado, array $datos): void
    {
        $email = isset($datos['email']) && $datos['email'] !== '' ? mb_strtolower(trim($datos['email'])) : null;

        $cambios = [
            'nombre' => trim($datos['nombre']),
            'email' => $email,
            'telefono_cifrado' => isset($datos['telefono']) && $datos['telefono'] !== '' ? Telefono::normalizar($datos['telefono']) : null,
        ];

        if (! empty($datos['documento'])) {
            $tipo = TipoDocumento::from($datos['tipo_documento'] ?? 'rut');
            $normalizado = $this->hasher->normalizar($tipo, $datos['documento'])
                ?? throw new InvalidArgumentException('Documento inválido.');

            $this->verificarNoRegistrado($tipo, $normalizado, null, excepto: $apoderado->id);

            $cambios += [
                'tipo_documento' => $tipo,
                'documento_cifrado' => $normalizado,
                'documento_hash' => $this->hasher->hash($tipo, $normalizado),
            ];
        }

        DB::transaction(function () use ($apoderado, $cambios, $email) {
            if ($apoderado->user && $email !== null && $email !== $apoderado->user->email) {
                if (User::query()->where('email', $email)->whereKeyNot($apoderado->user_id)->exists()) {
                    throw new InvalidArgumentException('Ese correo ya lo usa otra cuenta.');
                }

                $apoderado->user->forceFill(['email' => $email])->save();
            }

            $apoderado->update($cambios);
        });
    }

    /** Un ejecutivo valida a un apoderado autorregistrado (regla 11). */
    public function validar(Apoderado $apoderado): void
    {
        if ($apoderado->estado !== EstadoApoderado::PendienteValidacion) {
            return;
        }

        $apoderado->update(['estado' => EstadoApoderado::Activo]);
    }
}
