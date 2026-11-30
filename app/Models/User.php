<?php

namespace App\Models;

use App\Enums\Rol;
use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * Los apoderados que se autorregistran deben verificar su correo; los que
 * activan su cuenta por enlace y el personal creado por un admin ya quedan
 * verificados.
 */
class User extends Authenticatable implements MustVerifyEmail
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

    public function apoderado(): HasOne
    {
        return $this->hasOne(Apoderado::class);
    }

    public function esAdministrador(): bool
    {
        return $this->rol === Rol::Administrador;
    }

    public function esEjecutivo(): bool
    {
        return $this->rol === Rol::Ejecutivo;
    }

    public function esApoderado(): bool
    {
        return $this->rol === Rol::Apoderado;
    }

    /** Ejecutivo o administrador. */
    public function esPersonal(): bool
    {
        return $this->rol->esPersonal();
    }

    /** El personal debe tener 2FA confirmado para entrar al panel. */
    public function requiereConfigurarDosFactores(): bool
    {
        return $this->esPersonal() && ! $this->hasEnabledTwoFactorAuthentication();
    }
}
