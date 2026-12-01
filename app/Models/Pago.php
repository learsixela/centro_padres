<?php

namespace App\Models;

use App\Enums\EstadoPago;
use App\Enums\MedioPago;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Pago de una cuota o de un pedido de libros (exactamente uno). Nunca se
 * borra: se anula con motivo (regla 6).
 */
class Pago extends Model
{
    use Auditable;

    protected $table = 'pagos';

    protected $fillable = [
        'cuota_id', 'pedido_libros_id', 'monto', 'medio', 'estado', 'fecha_pago', 'nro_comprobante',
        'informado_por', 'confirmado_por', 'confirmado_at', 'motivo_rechazo',
        'anulado_at', 'anulado_por', 'motivo_anulacion',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'integer',
            'medio' => MedioPago::class,
            'estado' => EstadoPago::class,
            'fecha_pago' => 'datetime',
            'confirmado_at' => 'datetime',
            'anulado_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Los pagos no se borran: se anulan.'));
    }

    /** Confirmados y no anulados: los únicos que cuentan para el total. */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('estado', EstadoPago::Confirmado)->whereNull('anulado_at');
    }

    public function estaAnulado(): bool
    {
        return $this->anulado_at !== null;
    }

    public function cuenta(): bool
    {
        return $this->estado === EstadoPago::Confirmado && ! $this->estaAnulado();
    }

    public function cuota(): BelongsTo
    {
        return $this->belongsTo(Cuota::class);
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(PedidoLibros::class, 'pedido_libros_id')->withTrashed();
    }

    public function esDeLibros(): bool
    {
        return $this->pedido_libros_id !== null;
    }

    /** Cuota o pedido al que se imputa el pago. */
    public function destino(): Cuota|PedidoLibros
    {
        return $this->esDeLibros() ? $this->pedido : $this->cuota;
    }

    public function grupoFamiliarId(): int
    {
        return $this->destino()->grupo_familiar_id;
    }

    /** Descripción para correos, recibos y bandejas (sin datos personales). */
    public function concepto(): string
    {
        return $this->esDeLibros()
            ? 'Pedido de libros '.$this->pedido->numero()
            : 'Cuota Centro de Padres '.$this->cuota->anioEscolar->anio;
    }

    public function devoluciones(): HasMany
    {
        return $this->hasMany(Devolucion::class);
    }

    public function informadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'informado_por');
    }

    public function confirmadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmado_por');
    }

    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }

    /** Número de recibo legible. */
    public function numeroRecibo(): string
    {
        return 'R-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
