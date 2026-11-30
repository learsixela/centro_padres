<?php

namespace App\Models;

use App\Enums\EstadoCuota;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cuota extends Model
{
    use Auditable;

    protected $table = 'cuotas';

    protected $fillable = ['grupo_familiar_id', 'anio_escolar_id', 'monto', 'estado', 'motivo_exencion'];

    protected function casts(): array
    {
        return [
            'monto' => 'integer',
            'estado' => EstadoCuota::class,
        ];
    }

    public function grupoFamiliar(): BelongsTo
    {
        return $this->belongsTo(GrupoFamiliar::class);
    }

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function devoluciones(): HasMany
    {
        return $this->hasMany(Devolucion::class);
    }
}
