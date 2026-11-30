<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Complemento de SoftDeletes: toda eliminación desde la aplicación exige un
 * motivo y guarda quién la hizo. La auditoría la registra AuditableObserver.
 *
 * Requiere columnas `deleted_by` y `delete_reason` (ver macro
 * Blueprint::eliminacionConMotivo en AppServiceProvider).
 */
trait EliminaConMotivo
{
    /** Motivo de la restauración en curso (solo en memoria, para la auditoría). */
    public ?string $motivoRestauracion = null;

    public static function bootEliminaConMotivo(): void
    {
        static::restoring(function ($modelo) {
            $modelo->deleted_by = null;
            $modelo->delete_reason = null;
        });
    }

    public function eliminadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function eliminarConMotivo(string $motivo): void
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw new InvalidArgumentException('La eliminación requiere un motivo.');
        }

        DB::transaction(function () use ($motivo) {
            // SoftDeletes solo actualiza deleted_at: el motivo se guarda antes.
            $this->forceFill([
                'deleted_by' => Auth::id(),
                'delete_reason' => mb_substr($motivo, 0, 500),
            ])->saveQuietly();

            $this->delete();
        });
    }

    public function restaurarConMotivo(string $motivo): void
    {
        $motivo = trim($motivo);

        if ($motivo === '') {
            throw new InvalidArgumentException('La restauración requiere un motivo.');
        }

        $this->motivoRestauracion = mb_substr($motivo, 0, 500);

        DB::transaction(fn () => $this->restore());
    }
}
