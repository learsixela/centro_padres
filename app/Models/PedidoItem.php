<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoItem extends Model
{
    protected $table = 'pedido_items';

    protected $fillable = ['pedido_libros_id', 'hijo_id', 'libro_catalogo_id', 'precio_unitario'];

    protected function casts(): array
    {
        return ['precio_unitario' => 'integer'];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(PedidoLibros::class, 'pedido_libros_id');
    }

    public function hijo(): BelongsTo
    {
        return $this->belongsTo(Hijo::class)->withTrashed();
    }

    public function libro(): BelongsTo
    {
        return $this->belongsTo(LibroCatalogo::class, 'libro_catalogo_id');
    }
}
