<?php

namespace App\Models;

use App\Enums\EstadoSolicitud;
use App\Enums\TipoSolicitud;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Solicitud de corrección o de cambio de apoderado. `datos_propuestos`
 * va cifrado porque puede traer documento y teléfono.
 */
class SolicitudCorreccion extends Model
{
    use Auditable;

    protected $table = 'solicitudes_correccion';

    protected $fillable = [
        'apoderado_id', 'solicitante_nombre', 'solicitante_email', 'datos_propuestos', 'motivo',
        'tipo', 'estado', 'revisado_por', 'revisado_at', 'comentario_revision',
    ];

    protected $hidden = ['datos_propuestos'];

    protected array $auditarEnmascarar = ['solicitante_nombre', 'solicitante_email', 'motivo'];

    protected function casts(): array
    {
        return [
            'datos_propuestos' => 'encrypted:array',
            'tipo' => TipoSolicitud::class,
            'estado' => EstadoSolicitud::class,
            'revisado_at' => 'datetime',
        ];
    }

    public function apoderado(): BelongsTo
    {
        return $this->belongsTo(Apoderado::class)->withTrashed();
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisado_por');
    }
}
