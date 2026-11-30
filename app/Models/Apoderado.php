<?php

namespace App\Models;

use App\Enums\EstadoApoderado;
use App\Enums\TipoDocumento;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\EliminaConMotivo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

/**
 * Documento y teléfono van cifrados (cast `encrypted`). La búsqueda por
 * documento se hace solo con `documento_hash` (HMAC con APP_HASH_KEY).
 */
class Apoderado extends Model
{
    use Auditable, EliminaConMotivo, SoftDeletes;

    protected $table = 'apoderados';

    protected $fillable = [
        'user_id',
        'tipo_documento',
        'documento_cifrado',
        'documento_hash',
        'nombre',
        'telefono_cifrado',
        'email',
        'estado',
    ];

    protected $hidden = ['documento_cifrado', 'documento_hash', 'telefono_cifrado'];

    /** Datos personales que la auditoría registra solo como "modificado". */
    protected array $auditarEnmascarar = ['nombre', 'email', 'documento_hash'];

    protected function casts(): array
    {
        return [
            'tipo_documento' => TipoDocumento::class,
            'estado' => EstadoApoderado::class,
            'documento_cifrado' => 'encrypted',
            'telefono_cifrado' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vinculos(): HasMany
    {
        return $this->hasMany(ApoderadoHijo::class);
    }

    public function vinculosVigentes(): HasMany
    {
        return $this->vinculos()->whereNull('vigente_hasta');
    }

    public function consentimientos(): HasMany
    {
        return $this->hasMany(Consentimiento::class);
    }

    /** Ids de los grupos familiares (no eliminados) donde tiene algún vínculo vigente. */
    public function gruposIds(): Collection
    {
        return Hijo::query()
            ->whereHas('vinculos', fn (Builder $q) => $q->where('apoderado_id', $this->id)->whereNull('vigente_hasta'))
            ->whereHas('grupoFamiliar')
            ->distinct()
            ->pluck('grupo_familiar_id');
    }

    public function perteneceAGrupo(GrupoFamiliar $grupo): bool
    {
        return $this->gruposIds()->contains($grupo->id);
    }

    public function estaValidado(): bool
    {
        return in_array($this->estado, [EstadoApoderado::Activo, EstadoApoderado::Importado], true);
    }
}
