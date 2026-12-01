<?php

namespace App\Models;

use App\Enums\Asignatura;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibroCatalogo extends Model
{
    use Auditable;

    protected $table = 'libros_catalogo';

    protected $fillable = ['anio_escolar_id', 'nivel_id', 'asignatura', 'precio', 'activo'];

    protected function casts(): array
    {
        return [
            'asignatura' => Asignatura::class,
            'precio' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function anioEscolar(): BelongsTo
    {
        return $this->belongsTo(AnioEscolar::class);
    }

    public function nivel(): BelongsTo
    {
        return $this->belongsTo(Nivel::class);
    }
}
