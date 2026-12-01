<?php

namespace App\Services;

use App\Enums\EstadoDerecho;
use App\Enums\Rol;
use App\Enums\TipoDerecho;
use App\Mail\SolicitudDerechoRecibida;
use App\Mail\SolicitudDerechoRespondida;
use App\Models\Apoderado;
use App\Models\GrupoFamiliar;
use App\Models\SolicitudDerecho;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

/**
 * Derechos del titular (§12): acceso, rectificación, supresión, oposición,
 * portabilidad y bloqueo. Plazo de respuesta parametrizable (30 días
 * corridos por defecto). Toda comunicación va solo al correo registrado.
 */
class DerechosService
{
    public function __construct(
        private Parametros $parametros,
        private AuditoriaService $auditoria,
        private AnonimizacionService $anonimizacion,
    ) {}

    public function crear(Apoderado $apoderado, TipoDerecho $tipo, ?string $detalle): SolicitudDerecho
    {
        $detalle = $detalle !== null ? trim($detalle) : null;

        $solicitud = SolicitudDerecho::create([
            'apoderado_id' => $apoderado->id,
            'tipo' => $tipo,
            'detalle' => $detalle === '' ? null : mb_substr((string) $detalle, 0, 2000),
            'estado' => EstadoDerecho::Pendiente,
            'plazo_respuesta' => today()->addDays(max(1, $this->parametros->entero('plazo_respuesta_derechos_dias'))),
        ]);

        if ($apoderado->email) {
            Mail::to($apoderado->email)->queue(new SolicitudDerechoRecibida($solicitud->id, paraAdministrador: false));
        }

        User::query()
            ->where('rol', Rol::Administrador)
            ->where('activo', true)
            ->pluck('email')
            ->each(fn (string $email) => Mail::to($email)->queue(new SolicitudDerechoRecibida($solicitud->id, paraAdministrador: true)));

        return $solicitud;
    }

    /**
     * Responde la solicitud. Para acceso/portabilidad puede adjuntar los
     * datos del titular en JSON; para supresión puede anonimizarlo (la
     * respuesta se encola antes, con el correo aún disponible).
     */
    public function responder(SolicitudDerecho $solicitud, User $admin, string $respuesta, bool $adjuntarDatos = false, bool $anonimizar = false): void
    {
        $respuesta = trim($respuesta);

        if ($respuesta === '') {
            throw new InvalidArgumentException('La respuesta no puede estar vacía.');
        }

        if ($solicitud->estado !== EstadoDerecho::Pendiente) {
            throw new InvalidArgumentException('La solicitud ya fue respondida.');
        }

        $adjuntarDatos = $adjuntarDatos && $solicitud->tipo->admiteDatos();
        $anonimizar = $anonimizar && $solicitud->tipo === TipoDerecho::Supresion;
        $apoderado = $solicitud->apoderado;
        $email = $apoderado?->email;

        DB::transaction(function () use ($solicitud, $admin, $respuesta, $adjuntarDatos, $anonimizar) {
            $solicitud->update([
                'estado' => EstadoDerecho::Respondida,
                'respondida_at' => now(),
                'respondida_por' => $admin->id,
                'respuesta' => mb_substr($respuesta, 0, 5000),
            ]);

            $this->auditoria->registrar('responder_derecho', $solicitud, [
                'tipo' => $solicitud->tipo->value,
                'datos_adjuntos' => $adjuntarDatos,
                'anonimizado' => $anonimizar,
            ]);
        });

        if ($email) {
            // Los datos se generan al encolar: después de anonimizar ya no existirían.
            $datos = $adjuntarDatos ? $this->exportarDatos($apoderado) : null;
            Mail::to($email)->queue(new SolicitudDerechoRespondida($solicitud->id, $datos));
        }

        if ($anonimizar && $apoderado) {
            $this->anonimizacion->suprimirApoderado($apoderado);
        }
    }

    /**
     * Datos del titular (acceso/portabilidad): los suyos, los de su(s)
     * grupo(s) (hijos con nivel y curso, cuota, pagos y pedidos) y sus
     * consentimientos. Nada de otros apoderados.
     */
    public function exportarDatos(Apoderado $apoderado): array
    {
        $grupos = GrupoFamiliar::withTrashed()
            ->whereIn('id', $apoderado->gruposIds())
            ->with([
                'hijos.nivel', 'hijos.curso',
                'cuotas.anioEscolar', 'cuotas.pagos',
                'pedidosLibros.items.libro', 'pedidosLibros.pagos',
            ])
            ->get();

        return [
            'generado_at' => now()->toIso8601String(),
            'responsable' => config('cpp.responsable.nombre'),
            'apoderado' => [
                'nombre' => $apoderado->nombre,
                'tipo_documento' => $apoderado->tipo_documento?->value,
                'documento' => $apoderado->documento_cifrado,
                'email' => $apoderado->email,
                'telefono' => $apoderado->telefono_cifrado,
                'estado' => $apoderado->estado->value,
                'registrado_at' => $apoderado->created_at?->toIso8601String(),
            ],
            'grupos' => $grupos->map(fn (GrupoFamiliar $g) => [
                'codigo' => $g->codigo,
                'hijos' => $g->hijos->map(fn ($h) => [
                    'nombre' => $h->nombre,
                    'nivel' => $h->nivel?->nombre,
                    'curso' => $h->curso?->nombre,
                ])->values()->all(),
                'cuotas' => $g->cuotas->map(fn ($c) => [
                    'anio' => $c->anioEscolar->anio,
                    'monto' => $c->monto,
                    'estado' => $c->estado->value,
                    'pagos' => $c->pagos->map(fn ($p) => $this->pago($p))->values()->all(),
                ])->values()->all(),
                'pedidos_libros' => $g->pedidosLibros->map(fn ($p) => [
                    'numero' => $p->numero(),
                    'estado' => $p->estado->value,
                    'total' => $p->total,
                    'items' => $p->items->map(fn ($i) => [
                        'asignatura' => $i->libro->asignatura->value,
                        'precio' => $i->precio_unitario,
                    ])->values()->all(),
                    'pagos' => $p->pagos->map(fn ($pago) => $this->pago($pago))->values()->all(),
                ])->values()->all(),
            ])->values()->all(),
            'consentimientos' => $apoderado->consentimientos()->get()->map(fn ($c) => [
                'version_politica' => $c->version_politica,
                'aceptado_at' => $c->aceptado_at?->toIso8601String(),
            ])->values()->all(),
        ];
    }

    private function pago($pago): array
    {
        return [
            'recibo' => $pago->numeroRecibo(),
            'monto' => $pago->monto,
            'medio' => $pago->medio->value,
            'estado' => $pago->estaAnulado() ? 'anulado' : $pago->estado->value,
            'fecha' => $pago->fecha_pago->toDateString(),
        ];
    }
}
