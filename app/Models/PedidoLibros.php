<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\EliminaConMotivo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pedido de libros del grupo familiar. Nace `pendiente_pago`; pasa a
 * `pagado` cuando sus pagos confirmados cubren el total (regla 5).
 */
class PedidoLibros extends Model
{
    use Auditable, EliminaConMotivo, SoftDeletes;

    protected $table = 'pedidos_libros';

    protected $fillable = [
        'grupo_familiar_id', 'anio_escolar_id', 'estado', 'total', 'creado_por',
        'entregado_at', 'entregado_por', 'anulado_at', 'anulado_por', 'motivo_anulacion',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoPedido::class,
            'total' => 'integer',
            'entregado_at' => 'datetime',
            'anulado_at' => 'datetime',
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

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class, 'pedido_libros_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'pedido_libros_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }

    public function entregadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entregado_por');
    }

    /** Número de pedido legible. */
    public function numero(): string
    {
        return 'P-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
