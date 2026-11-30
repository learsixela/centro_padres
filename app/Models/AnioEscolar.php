<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnioEscolar extends Model
{
    use Auditable;

    protected $table = 'anios_escolares';

    protected $fillable = ['anio', 'monto_cuota', 'activo', 'abre_compra_libros'];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'monto_cuota' => 'integer',
            'activo' => 'boolean',
            'abre_compra_libros' => 'boolean',
        ];
    }

    /** El único año escolar activo (o null si no hay ninguno). */
    public static function activo(): ?self
    {
        return static::query()->where('activo', true)->first();
    }

    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class);
    }
}
