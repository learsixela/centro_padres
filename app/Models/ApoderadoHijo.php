<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vínculo apoderado–hijo con vigencia. Un hijo puede tener más de un
 * vínculo vigente (padre y madre separados ven el mismo grupo).
 */
class ApoderadoHijo extends Model
{
    use Auditable;

    protected $table = 'apoderado_hijo';

    protected $fillable = ['apoderado_id', 'hijo_id', 'anio_escolar_id', 'vigente_desde', 'vigente_hasta', 'motivo_cierre'];

    protected function casts(): array
    {
        return [
            'vigente_desde' => 'date',
            'vigente_hasta' => 'date',
        ];
    }

    public function apoderado(): BelongsTo
    {
        return $this->belongsTo(Apoderado::class);
    }

    public function hijo(): BelongsTo
    {
        return $this->belongsTo(Hijo::class);
    }
}
