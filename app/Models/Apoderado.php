<?php

namespace App\Models;

use App\Enums\EstadoApoderado;
use App\Enums\TipoDocumento;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\EliminaConMotivo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Documento y teléfono van cifrados (cast `encrypted`). La búsqueda por
 * documento se hace solo con `documento_hash` (HMAC con APP_HASH_KEY).
 */
class Apoderado extends Model
{
    use Auditable, EliminaConMotivo, SoftDeletes;

    protected $table = 'apoderados';

    protected $fillable = [
        'user_id',
        'tipo_documento',
        'documento_cifrado',
        'documento_hash',
        'nombre',
        'telefono_cifrado',
        'email',
        'estado',
    ];

    protected $hidden = ['documento_cifrado', 'documento_hash', 'telefono_cifrado'];

    /** Datos personales que la auditoría registra solo como "modificado". */
    protected array $auditarEnmascarar = ['nombre', 'email', 'documento_hash'];

    protected function casts(): array
    {
        return [
            'tipo_documento' => TipoDocumento::class,
            'estado' => EstadoApoderado::class,
            'documento_cifrado' => 'encrypted',
            'telefono_cifrado' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vinculos(): HasMany
    {
        return $this->hasMany(ApoderadoHijo::class);
    }

    public function vinculosVigentes(): HasMany
    {
        return $this->vinculos()->whereNull('vigente_hasta');
    }
}
