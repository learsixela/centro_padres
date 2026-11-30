<?php

namespace App\Services;

use App\Enums\EstadoApoderado;
use App\Enums\EstadoCuota;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\ApoderadoHijo;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\Nivel;
use App\Services\Importacion\FilaMatricula;
use App\Services\Importacion\ImportacionException;
use App\Services\Importacion\InformeImportacion;
use App\Services\Importacion\LectorMatricula;
use App\Services\Importacion\MapeadorCurso;
use App\Support\Texto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * Importación inicial desde los Excel de matrícula del colegio (§9).
 *
 * Privacidad: del alumno solo se persisten nombre y nivel proyectado. El
 * RUT del alumno se usa en memoria para deduplicar. La columna Observación,
 * domicilios, sexo y fechas de nacimiento nunca se leen.
 */
class ImportadorMatricula
{
    public const REVISION_EMAIL_COMPARTIDO = 'correo_compartido_por_apoderados_distintos';

    public const REVISION_TELEFONO = 'telefono_no_normalizable';

    public const REVISION_CURSO = 'curso_no_reconocido';

    public const REVISION_SIN_EMAIL = 'sin_correo';

    public function __construct(
        private LectorMatricula $lector,
        private MapeadorCurso $mapeador,
        private AuditoriaService $auditoria,
    ) {}

    /**
     * @param  list<string>  $rutas
     *
     * @throws ImportacionException
     */
    public function importar(array $rutas, AnioEscolar $origen, AnioEscolar $destino, bool $simular = false): InformeImportacion
    {
        if ($destino->anio !== $origen->anio + 1) {
            throw new ImportacionException('El año destino debe ser el siguiente al año de origen.');
        }

        if ($rutas === []) {
            throw new ImportacionException('Debes indicar al menos un archivo.');
        }

        if (! $simular && Cuota::query()->where('anio_escolar_id', $destino->id)->exists()) {
            throw new ImportacionException(
                "Ya existen cuotas para {$destino->anio}: la importación inicial ya se realizó. Usa la simulación para revisar archivos."
            );
        }

        $informe = new InformeImportacion;
        $informe->simulacion = $simular;
        $informe->anioOrigen = $origen->anio;
        $informe->anioDestino = $destino->anio;
        $informe->archivos = array_map('basename', $rutas);

        $filas = [];
        foreach ($rutas as $ruta) {
            if (! is_file($ruta)) {
                throw new ImportacionException('No existe el archivo '.basename($ruta).'.');
            }
            array_push($filas, ...$this->lector->leer($ruta));
        }

        $vigentes = $this->depurar($filas, $informe);
        $grupos = $this->agrupar($vigentes, $informe);

        DB::beginTransaction();

        try {
            // Sin observers: un único registro de auditoría resume la importación.
            Model::withoutEvents(fn () => $this->persistir($grupos, $destino, $informe));

            if ($simular) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        $this->auditoria->registrar('importar', 'Matricula', [
            'simulacion' => $simular,
            'anio_origen' => $origen->anio,
            'anio_destino' => $destino->anio,
            'archivos' => $informe->archivos,
            'totales' => $informe->totales(),
        ]);

        return $informe;
    }

    /**
     * Reglas 1 y 2: descarta filas sin nombre y retiradas; si un alumno
     * aparece más de una vez se queda con la fila vigente (la última).
     *
     * @param  list<FilaMatricula>  $filas
     * @return list<FilaMatricula>
     */
    private function depurar(array $filas, InformeImportacion $informe): array
    {
        $informe->filasLeidas = count($filas);

        $porAlumno = [];
        foreach ($filas as $fila) {
            if ($fila->nombre === '') {
                $informe->filasSinNombre++;

                continue;
            }

            $informe->filasConNombre++;

            if ($fila->retirado) {
                $informe->descartadosRetiro++;
            }

            $porAlumno[$fila->claveAlumno][] = $fila;
        }

        $vigentes = [];
        foreach ($porAlumno as $filasAlumno) {
            if (count($filasAlumno) > 1) {
                $informe->duplicadosResueltos++;
            }

            $sinRetiro = array_values(array_filter($filasAlumno, fn (FilaMatricula $f) => ! $f->retirado));

            if ($sinRetiro !== []) {
                $vigentes[] = end($sinRetiro);
            }
        }

        $informe->alumnosVigentesUnicos = count($vigentes);

        return $vigentes;
    }

    /**
     * Reglas 3–6: proyecta el nivel, descarta egresados y agrupa por correo
     * (o por nombre del apoderado si no hay correo válido).
     *
     * @param  list<FilaMatricula>  $vigentes
     * @return array<string, array{por_email: bool, apoderados: array<string, array{nombre: string, email: ?string, filas: list<array{fila: FilaMatricula, nivel: ?string}>}>}>
     */
    private function agrupar(array $vigentes, InformeImportacion $informe): array
    {
        $emailsValidados = [];
        $grupos = [];

        foreach ($vigentes as $fila) {
            $curso = $this->mapeador->mapear($fila->curso);
            $nivelOrigen = $curso['nivel'];

            if ($nivelOrigen === '12') {
                $informe->egresados++;

                continue;
            }

            $nivelDestino = $nivelOrigen === null ? null : $this->proyectar($nivelOrigen);

            if ($nivelOrigen === null) {
                $informe->cursosNoReconocidos++;
            }

            $email = $this->normalizarEmail($fila->email);
            if ($email !== null) {
                $emailsValidados[$email] ??= Validator::make(['e' => $email], ['e' => 'email:rfc'])->passes();

                if (! $emailsValidados[$email]) {
                    $informe->emailsInvalidos++;
                    $email = null;
                }
            }

            if ($email === null) {
                $informe->alumnosSinEmail++;
            }

            $claveApoderado = Texto::clave($fila->apoderado);
            $claveGrupo = match (true) {
                $email !== null => 'email:'.$email,
                $claveApoderado !== '' => 'nombre:'.$claveApoderado,
                default => 'alumno:'.$fila->claveAlumno,
            };

            $grupos[$claveGrupo]['por_email'] = $email !== null;
            $grupos[$claveGrupo]['apoderados'][$claveApoderado] ??= [
                'nombre' => $fila->apoderado !== '' ? $fila->apoderado : 'Apoderado sin nombre',
                'email' => $email,
                'filas' => [],
            ];
            $grupos[$claveGrupo]['apoderados'][$claveApoderado]['filas'][] = ['fila' => $fila, 'nivel' => $nivelDestino];
        }

        return $grupos;
    }

    private function persistir(array $grupos, AnioEscolar $destino, InformeImportacion $informe): void
    {
        $niveles = Nivel::query()->pluck('id', 'codigo');
        $hoy = now()->toDateString();

        foreach ($grupos as $grupo) {
            $variosApoderados = count($grupo['apoderados']) > 1;

            $grupoFamiliar = GrupoFamiliar::create([
                'revision_pendiente' => $variosApoderados,
                'motivo_revision' => $variosApoderados ? 'Correo compartido por apoderados con nombres distintos (importación).' : null,
            ]);
            $grupoFamiliar->codigo = GrupoFamiliar::codigoPara($grupoFamiliar->id);
            $grupoFamiliar->save();
            $informe->gruposCreados++;

            if ($variosApoderados) {
                $informe->emailsCompartidos++;
                $informe->agregarRevision(self::REVISION_EMAIL_COMPARTIDO, $grupoFamiliar->codigo);
            }

            if (! $grupo['por_email']) {
                $informe->agregarRevision(self::REVISION_SIN_EMAIL, $grupoFamiliar->codigo);
            }

            Cuota::create([
                'grupo_familiar_id' => $grupoFamiliar->id,
                'anio_escolar_id' => $destino->id,
                'monto' => $destino->monto_cuota,
                'estado' => EstadoCuota::Pendiente,
            ]);
            $informe->cuotasCreadas++;

            foreach ($grupo['apoderados'] as $datos) {
                [$telefono, $telefonoInvalido] = $this->telefonoDe($datos['filas']);

                $apoderado = Apoderado::create([
                    'nombre' => mb_substr($datos['nombre'], 0, 150),
                    'email' => $datos['email'],
                    'telefono_cifrado' => $telefono,
                    'estado' => EstadoApoderado::Importado,
                ]);
                $informe->apoderadosCreados++;

                if ($telefonoInvalido) {
                    $informe->telefonosNoNormalizables++;
                    $informe->agregarRevision(self::REVISION_TELEFONO, $grupoFamiliar->codigo);
                }

                foreach ($datos['filas'] as ['fila' => $fila, 'nivel' => $nivel]) {
                    $hijo = Hijo::create([
                        'grupo_familiar_id' => $grupoFamiliar->id,
                        'nombre' => mb_substr($fila->nombre, 0, 150),
                        'nivel_id' => $nivel === null ? null : $niveles[$nivel],
                        'curso_id' => null,
                    ]);
                    $informe->hijosImportados++;

                    $claveNivel = $nivel ?? 'pendiente';
                    $informe->hijosPorNivel[$claveNivel] = ($informe->hijosPorNivel[$claveNivel] ?? 0) + 1;

                    if ($nivel === null) {
                        $informe->agregarRevision(self::REVISION_CURSO, $grupoFamiliar->codigo);
                    }

                    ApoderadoHijo::create([
                        'apoderado_id' => $apoderado->id,
                        'hijo_id' => $hijo->id,
                        'anio_escolar_id' => $destino->id,
                        'vigente_desde' => $hoy,
                    ]);
                }
            }
        }
    }

    /** PK→K, K→1, N→N+1. El 12 egresa (se filtra antes). */
    private function proyectar(string $nivel): string
    {
        return match ($nivel) {
            'PK' => 'K',
            'K' => '1',
            default => (string) ((int) $nivel + 1),
        };
    }

    private function normalizarEmail(string $email): ?string
    {
        $email = mb_strtolower(preg_replace('/\s+/u', '', $email) ?? '');

        return $email === '' ? null : mb_substr($email, 0, 190);
    }

    /**
     * Primer teléfono válido entre las filas del apoderado.
     *
     * @return array{0: ?string, 1: bool} [teléfono, había datos pero ninguno era válido]
     */
    private function telefonoDe(array $filas): array
    {
        $huboDatos = false;

        foreach ($filas as ['fila' => $fila]) {
            if ($fila->fono === null || $fila->fono === '') {
                continue;
            }

            $huboDatos = true;

            if (($telefono = Telefono::primeroValido($fila->fono)) !== null) {
                return [$telefono, false];
            }
        }

        return [null, $huboDatos];
    }
}
