<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TokenActivacion extends Model
{
    protected $table = 'tokens_activacion';

    protected $fillable = ['apoderado_id', 'token_hash', 'expira_at', 'usado_at', 'enviado_por'];

    protected function casts(): array
    {
        return [
            'expira_at' => 'datetime',
            'usado_at' => 'datetime',
        ];
    }

    public function apoderado(): BelongsTo
    {
        return $this->belongsTo(Apoderado::class);
    }

    public function vigente(): bool
    {
        return $this->usado_at === null && $this->expira_at->isFuture();
    }
}
