<?php

namespace App\Models;

use App\Enums\MedioPago;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Devolucion extends Model
{
    use Auditable;

    protected $table = 'devoluciones';

    protected $fillable = ['cuota_id', 'pago_id', 'monto', 'medio', 'fecha', 'autorizado_por', 'motivo'];

    protected function casts(): array
    {
        return [
            'monto' => 'integer',
            'medio' => MedioPago::class,
            'fecha' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Las devoluciones no se borran.'));
    }

    public function cuota(): BelongsTo
    {
        return $this->belongsTo(Cuota::class);
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    public function autorizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizado_por');
    }
}
