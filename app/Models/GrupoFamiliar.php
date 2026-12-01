<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\EliminaConMotivo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Grupo de hermanos. La cuota pertenece al grupo, no al apoderado ni al hijo.
 */
class GrupoFamiliar extends Model
{
    use Auditable, EliminaConMotivo, SoftDeletes;

    protected $table = 'grupos_familiares';

    protected $fillable = ['notas', 'revision_pendiente', 'motivo_revision'];

    protected function casts(): array
    {
        return ['revision_pendiente' => 'boolean', 'anonimizado_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Código legible derivado del id: GF-00123.
        static::created(function (GrupoFamiliar $grupo) {
            if ($grupo->codigo === null) {
                $grupo->codigo = self::codigoPara($grupo->id);
                $grupo->saveQuietly();
            }
        });
    }

    public static function codigoPara(int $id): string
    {
        return 'GF-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    public function hijos(): HasMany
    {
        return $this->hasMany(Hijo::class);
    }

    public function cuotas(): HasMany
    {
        return $this->hasMany(Cuota::class);
    }

    /** Apoderados con al menos un vínculo vigente a un hijo del grupo. */
    public function apoderadosVigentes(): Builder
    {
        return Apoderado::query()->whereHas(
            'vinculosVigentes',
            fn (Builder $q) => $q->whereIn('hijo_id', $this->hijos()->select('id'))
        );
    }

    public function cuotaDe(AnioEscolar $anio): ?Cuota
    {
        return $this->cuotas()->where('anio_escolar_id', $anio->id)->first();
    }

    public function pedidosLibros(): HasMany
    {
        return $this->hasMany(PedidoLibros::class);
    }

    /** Correos (en minúsculas, sin repetir) de los apoderados vigentes: único canal de avisos. */
    public function correosApoderados(): array
    {
        return $this->apoderadosVigentes()
            ->whereNotNull('email')
            ->pluck('email')
            ->map(fn ($e) => mb_strtolower($e))
            ->unique()
            ->values()
            ->all();
    }
}
