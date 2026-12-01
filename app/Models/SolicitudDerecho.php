<?php

namespace App\Models;

use App\Enums\EstadoDerecho;
use App\Enums\TipoDerecho;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Solicitud de un derecho del titular (§12). El detalle va cifrado. */
class SolicitudDerecho extends Model
{
    use Auditable;

    protected $table = 'solicitudes_derechos';

    protected $fillable = [
        'apoderado_id', 'tipo', 'detalle', 'estado', 'plazo_respuesta',
        'respondida_at', 'respondida_por', 'respuesta',
    ];

    protected $hidden = ['detalle'];

    protected array $auditarEnmascarar = ['respuesta'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoDerecho::class,
            'estado' => EstadoDerecho::class,
            'detalle' => 'encrypted',
            'plazo_respuesta' => 'date',
            'respondida_at' => 'datetime',
        ];
    }

    public function apoderado(): BelongsTo
    {
        return $this->belongsTo(Apoderado::class)->withTrashed();
    }

    public function respondidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'respondida_por');
    }

    public function vencida(): bool
    {
        return $this->estado === EstadoDerecho::Pendiente && $this->plazo_respuesta->lt(today());
    }
}
