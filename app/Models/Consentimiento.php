<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consentimiento extends Model
{
    protected $table = 'consentimientos';

    protected $fillable = ['apoderado_id', 'version_politica', 'aceptado_at', 'ip', 'user_agent'];

    protected function casts(): array
    {
        return ['aceptado_at' => 'datetime'];
    }

    public function apoderado(): BelongsTo
    {
        return $this->belongsTo(Apoderado::class);
    }
}
