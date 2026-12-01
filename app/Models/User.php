<?php

namespace App\Models;

use App\Enums\Rol;
use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * Usuario del personal (ejecutivo o administrador). Los apoderados no
 * tienen cuenta: interactúan con formularios públicos.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable, TwoFactorAuthenticatable;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
        'activo',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /** Datos personales que la auditoría registra solo como "modificado". */
    protected array $auditarEnmascarar = ['name', 'email'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'rol' => Rol::class,
            'activo' => 'boolean',
            'ultimo_acceso_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function esAdministrador(): bool
    {
        return $this->rol === Rol::Administrador;
    }

    public function esEjecutivo(): bool
    {
        return $this->rol === Rol::Ejecutivo;
    }

    /** Ejecutivo o administrador (hoy, todo usuario). */
    public function esPersonal(): bool
    {
        return $this->rol?->esPersonal() ?? false;
    }

    /** El personal debe tener 2FA confirmado para entrar al panel (salvo CPP_EXIGIR_2FA=false). */
    public function requiereConfigurarDosFactores(): bool
    {
        return self::dosFactoresExigidos() && $this->esPersonal() && ! $this->hasEnabledTwoFactorAuthentication();
    }

    /** §12 exige 2FA para el personal; CPP_EXIGIR_2FA=false lo apaga (solo uso local). */
    public static function dosFactoresExigidos(): bool
    {
        return (bool) config('cpp.exigir_dos_factores', true);
    }
}
