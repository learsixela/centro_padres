<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\EliminaConMotivo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Del alumno solo se guarda nombre, nivel y curso. Nada más (regla 1).
 */
class Hijo extends Model
{
    use Auditable, EliminaConMotivo, SoftDeletes;

    protected $table = 'hijos';

    protected $fillable = ['grupo_familiar_id', 'nombre', 'nivel_id', 'curso_id'];

    protected array $auditarEnmascarar = ['nombre'];

    public function grupoFamiliar(): BelongsTo
    {
        return $this->belongsTo(GrupoFamiliar::class);
    }

    public function nivel(): BelongsTo
    {
        return $this->belongsTo(Nivel::class);
    }

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class);
    }

    public function vinculos(): HasMany
    {
        return $this->hasMany(ApoderadoHijo::class);
    }
}
