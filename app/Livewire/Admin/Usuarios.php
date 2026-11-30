<?php

namespace App\Livewire\Admin;

use App\Enums\Rol;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Support\Reglas;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Usuarios y roles')]
class Usuarios extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $buscar = '';

    #[Url]
    public string $rol = '';

    public string $nuevoNombre = '';

    public string $nuevoEmail = '';

    public string $nuevoRol = 'ejecutivo';

    public function mount(AuditoriaService $auditoria): void
    {
        $this->authorize('viewAny', User::class);

        // Vista de listado completo con datos personales: queda auditada (§12).
        $auditoria->registrar('ver_listado', 'User');
    }

    public function updatingBuscar(): void
    {
        $this->resetPage();
    }

    public function updatingRol(): void
    {
        $this->resetPage();
    }

    /**
     * Crea un usuario de personal con contraseña aleatoria y le envía el
     * enlace para definir su contraseña.
     */
    public function crear(): void
    {
        $this->authorize('create', User::class);

        $this->validate([
            'nuevoNombre' => ['required', 'string', 'max:150'],
            'nuevoEmail' => ['required', Reglas::emailFormulario(), 'max:190', Rule::unique('users', 'email')],
            'nuevoRol' => ['required', Rule::enum(Rol::class)],
        ], [], ['nuevoNombre' => 'nombre', 'nuevoEmail' => 'correo electrónico', 'nuevoRol' => 'rol']);

        $user = new User([
            'name' => $this->nuevoNombre,
            'email' => Str::lower(trim($this->nuevoEmail)),
            'password' => Str::password(32),
            'rol' => $this->nuevoRol,
            'activo' => true,
        ]);
        // Creado por un administrador: el correo se confirma al definir la contraseña.
        $user->email_verified_at = now();
        $user->save();

        Password::broker()->sendResetLink(['email' => $user->email]);

        $this->reset('nuevoNombre', 'nuevoEmail', 'nuevoRol');
        session()->flash('status', 'Usuario creado. Se envió un correo para que defina su contraseña.');
    }

    public function cambiarRol(int $id, string $rol): void
    {
        $user = User::findOrFail($id);
        $this->authorize('cambiarAcceso', $user);

        $nuevo = Rol::tryFrom($rol) ?? abort(422);
        $user->update(['rol' => $nuevo]);

        session()->flash('status', "Rol de {$user->name} actualizado.");
    }

    public function alternarActivo(int $id): void
    {
        $user = User::findOrFail($id);
        $this->authorize('cambiarAcceso', $user);

        $user->update(['activo' => ! $user->activo]);

        session()->flash('status', $user->activo ? 'Usuario activado.' : 'Usuario desactivado.');
    }

    public function render()
    {
        $usuarios = User::query()
            ->when($this->buscar !== '', function ($q) {
                $t = '%'.str_replace(['%', '_'], ['\%', '\_'], $this->buscar).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $t)->orWhere('email', 'like', $t));
            })
            ->when($this->rol !== '', fn ($q) => $q->where('rol', $this->rol))
            ->orderBy('name')
            ->paginate(25);

        return view('livewire.admin.usuarios', [
            'usuarios' => $usuarios,
            'roles' => Rol::opciones(),
        ]);
    }
}
