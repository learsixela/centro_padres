<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Niveles fijos: PK, K, 1…12 (9–12 = 1°–4° medio). Seed fijo.
 */
class Nivel extends Model
{
    protected $table = 'niveles';

    protected $fillable = ['codigo', 'nombre', 'orden'];

    protected function casts(): array
    {
        return ['orden' => 'integer'];
    }

    public static function porCodigo(string $codigo): ?self
    {
        return static::query()->where('codigo', $codigo)->first();
    }

    /** Nivel del año siguiente, o null si egresa (4° medio). */
    public function siguiente(): ?self
    {
        return static::query()->where('orden', $this->orden + 1)->first();
    }

    public function cursos(): HasMany
    {
        return $this->hasMany(Curso::class);
    }
}
