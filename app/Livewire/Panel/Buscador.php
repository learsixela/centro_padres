<?php

namespace App\Livewire\Panel;

use App\Enums\TipoDocumento;
use App\Models\Apoderado;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Services\DocumentoHasher;
use App\Support\Texto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Buscador del personal: nombre de apoderado, nombre de hijo, documento
 * (vía documento_hash) o código de grupo. Con rate limit (§12).
 */
#[Layout('layouts.app')]
#[Title('Buscar familia')]
class Buscador extends Component
{
    public const MAX_POR_MINUTO = 30;

    #[Url(as: 'q')]
    public string $q = '';

    #[Url]
    public string $por = 'apoderado';

    public function mount(): void
    {
        Gate::authorize('viewAny', GrupoFamiliar::class);
    }

    public function render(DocumentoHasher $hasher)
    {
        $grupos = collect();
        $error = null;
        $termino = Texto::limpiar($this->q);

        if (mb_strlen($termino) >= 2) {
            $clave = 'buscador|'.auth()->id();

            if (RateLimiter::tooManyAttempts($clave, self::MAX_POR_MINUTO)) {
                $error = 'Demasiadas búsquedas. Espera un momento.';
            } else {
                RateLimiter::hit($clave, 60);
                $ids = $this->buscarIds($termino, $hasher);

                $grupos = GrupoFamiliar::query()
                    ->whereIn('id', $ids)
                    ->with(['hijos' => fn ($q) => $q->orderBy('nombre'), 'hijos.nivel'])
                    ->orderBy('codigo')
                    ->limit(50)
                    ->get();
            }
        }

        $apoderados = [];
        foreach ($grupos as $grupo) {
            $apoderados[$grupo->id] = $grupo->apoderadosVigentes()->orderBy('nombre')->pluck('nombre');
        }

        return view('livewire.panel.buscador', compact('grupos', 'apoderados', 'error', 'termino'));
    }

    private function buscarIds(string $termino, DocumentoHasher $hasher): array
    {
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $termino).'%';

        return match ($this->por) {
            'hijo' => Hijo::query()->where('nombre', 'like', $like)->limit(200)->pluck('grupo_familiar_id')->all(),
            'documento' => $this->idsPorDocumento($termino, $hasher),
            'codigo' => GrupoFamiliar::query()->where('codigo', 'like', '%'.strtoupper($termino).'%')->limit(50)->pluck('id')->all(),
            default => Hijo::query()
                ->whereHas('vinculos', fn ($q) => $q->whereNull('vigente_hasta')
                    ->whereHas('apoderado', fn ($a) => $a->where('nombre', 'like', $like)))
                ->limit(200)
                ->pluck('grupo_familiar_id')
                ->all(),
        };
    }

    private function idsPorDocumento(string $termino, DocumentoHasher $hasher): array
    {
        $hashes = [];
        foreach (TipoDocumento::cases() as $tipo) {
            if ($normalizado = $hasher->normalizar($tipo, $termino)) {
                $hashes[] = $hasher->hash($tipo, $normalizado);
            }
        }

        $apoderado = Apoderado::query()->whereIn('documento_hash', $hashes)->first();

        return $apoderado ? $apoderado->gruposIds()->all() : [];
    }
}
