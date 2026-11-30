<?php

namespace App\Services;

use App\Enums\EstadoApoderado;
use App\Enums\Rol;
use App\Enums\TipoDocumento;
use App\Mail\ActivacionCuenta;
use App\Models\Apoderado;
use App\Models\TokenActivacion;
use App\Models\User;
use App\Services\Apoderados\ApoderadoYaRegistrado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Activación de cuenta por enlace de un solo uso (72 h). Al activar, el
 * apoderado ingresa su documento (obligatorio) y una contraseña, y acepta
 * la política de privacidad.
 */
class ActivacionService
{
    public const HORAS_VIGENCIA = 72;

    public function __construct(
        private DocumentoHasher $hasher,
        private RegistroApoderadoService $registro,
        private ConsentimientoService $consentimientos,
        private AuditoriaService $auditoria,
    ) {}

    /** Genera un token nuevo (invalida los anteriores) y envía el correo. */
    public function enviar(Apoderado $apoderado, ?User $enviadoPor = null): void
    {
        if (! $apoderado->email) {
            throw new InvalidArgumentException('El apoderado no tiene correo.');
        }

        if ($apoderado->user_id) {
            throw new InvalidArgumentException('El apoderado ya activó su cuenta.');
        }

        $plano = Str::random(64);

        DB::transaction(function () use ($apoderado, $plano, $enviadoPor) {
            TokenActivacion::query()
                ->where('apoderado_id', $apoderado->id)
                ->whereNull('usado_at')
                ->update(['expira_at' => now()]);

            TokenActivacion::create([
                'apoderado_id' => $apoderado->id,
                'token_hash' => hash('sha256', $plano),
                'expira_at' => now()->addHours(self::HORAS_VIGENCIA),
                'enviado_por' => $enviadoPor?->id,
            ]);
        });

        Mail::to($apoderado->email)->queue(new ActivacionCuenta(
            nombre: $apoderado->nombre,
            url: route('activar', ['token' => $plano]),
            horas: self::HORAS_VIGENCIA,
        ));
    }

    public function buscarVigente(string $plano): ?TokenActivacion
    {
        $token = TokenActivacion::query()
            ->with('apoderado')
            ->where('token_hash', hash('sha256', $plano))
            ->first();

        return $token && $token->vigente() && $token->apoderado && ! $token->apoderado->user_id ? $token : null;
    }

    /**
     * @throws ApoderadoYaRegistrado si el documento pertenece a otro apoderado
     * @throws InvalidArgumentException si el documento no es válido o no coincide
     */
    public function activar(TokenActivacion $token, TipoDocumento $tipo, string $documento, string $password): User
    {
        if (! $token->vigente()) {
            throw new InvalidArgumentException('El enlace expiró o ya fue usado.');
        }

        $apoderado = $token->apoderado;
        $normalizado = $this->hasher->normalizar($tipo, $documento)
            ?? throw new InvalidArgumentException('El documento no es válido.');
        $hash = $this->hasher->hash($tipo, $normalizado);

        // Si el apoderado ya tenía documento (registrado por un ejecutivo), debe coincidir.
        if ($apoderado->documento_hash !== null && ! hash_equals($apoderado->documento_hash, $hash)) {
            throw new InvalidArgumentException('El documento no coincide con nuestros registros. Contacta al Centro de Padres.');
        }

        $this->registro->verificarNoRegistrado($tipo, $normalizado, null, excepto: $apoderado->id);

        if (User::query()->where('email', $apoderado->email)->exists()) {
            throw new RuntimeException('Ya existe una cuenta con este correo. Contacta al Centro de Padres.');
        }

        return DB::transaction(function () use ($token, $apoderado, $tipo, $normalizado, $hash, $password) {
            $user = new User([
                'name' => $apoderado->nombre,
                'email' => $apoderado->email,
                'password' => $password,
                'rol' => Rol::Apoderado,
                'activo' => true,
            ]);
            // El enlace llegó a este correo: queda verificado.
            $user->email_verified_at = now();
            $user->save();

            $apoderado->update([
                'user_id' => $user->id,
                'tipo_documento' => $tipo,
                'documento_cifrado' => $normalizado,
                'documento_hash' => $hash,
                'estado' => $apoderado->estado === EstadoApoderado::Importado ? EstadoApoderado::Activo : $apoderado->estado,
            ]);

            $this->consentimientos->registrar($apoderado);

            $token->update(['usado_at' => now()]);

            return $user;
        });
    }

    /**
     * Envío masivo (lo dispara un administrador, pregunta abierta 4) a los
     * apoderados sin cuenta y con correo. Se omiten los correos compartidos
     * por más de un apoderado: se resuelven a mano.
     *
     * @return array{enviados: int, omitidos_correo_compartido: int, omitidos_enlace_vigente: int}
     */
    public function envioMasivo(User $admin): array
    {
        $compartidos = Apoderado::query()
            ->whereNotNull('email')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('email');

        $resultado = ['enviados' => 0, 'omitidos_correo_compartido' => 0, 'omitidos_enlace_vigente' => 0];

        Apoderado::query()
            ->whereNull('user_id')
            ->whereNotNull('email')
            ->whereIn('estado', [EstadoApoderado::Importado, EstadoApoderado::Activo])
            ->orderBy('id')
            ->chunkById(200, function ($apoderados) use ($compartidos, $admin, &$resultado) {
                foreach ($apoderados as $apoderado) {
                    if ($compartidos->contains($apoderado->email)) {
                        $resultado['omitidos_correo_compartido']++;

                        continue;
                    }

                    $tieneVigente = TokenActivacion::query()
                        ->where('apoderado_id', $apoderado->id)
                        ->whereNull('usado_at')
                        ->where('expira_at', '>', now())
                        ->exists();

                    if ($tieneVigente) {
                        $resultado['omitidos_enlace_vigente']++;

                        continue;
                    }

                    $this->enviar($apoderado, $admin);
                    $resultado['enviados']++;
                }
            });

        $this->auditoria->registrar('envio_activaciones', 'Apoderado', $resultado);

        return $resultado;
    }
}
