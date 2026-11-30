<?php

use App\Models\Auditoria;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\EliminaConMotivo;
use App\Models\User;
use App\Observers\AuditableObserver;
use App\Services\Parametros;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modelo de prueba con SoftDeletes + motivo y un campo cifrado. Usa una
 * tabla temporal creada en el test, así se prueba el mecanismo genérico
 * antes de que existan los modelos de negocio de las fases siguientes.
 */
class ModeloAuditablePrueba extends Model
{
    use Auditable, EliminaConMotivo, SoftDeletes;

    protected $table = 'prueba_auditable';

    protected $guarded = [];

    protected array $auditarEnmascarar = ['nombre'];

    protected function casts(): array
    {
        return ['secreto' => 'encrypted'];
    }
}

// Tabla TEMPORARY: en MySQL no provoca commit implícito, así RefreshDatabase
// sigue revirtiendo cada test. (Las temporales no admiten FK: deleted_by va sin FK.)
beforeEach(function () {
    DB::statement('DROP TEMPORARY TABLE IF EXISTS prueba_auditable');
    Schema::create('prueba_auditable', function (Blueprint $table) {
        $table->temporary();
        $table->id();
        $table->string('nombre')->nullable();
        $table->text('secreto')->nullable();
        $table->string('estado')->nullable();
        $table->timestamps();
        $table->softDeletes();
        $table->unsignedBigInteger('deleted_by')->nullable();
        $table->string('delete_reason', 500)->nullable();
    });
});

afterEach(fn () => DB::statement('DROP TEMPORARY TABLE IF EXISTS prueba_auditable'));

test('registra la creación sin valores cifrados ni personales', function () {
    $modelo = ModeloAuditablePrueba::create(['nombre' => 'Persona Ficticia', 'secreto' => '12345678-5', 'estado' => 'a']);

    $registro = Auditoria::query()->where('entidad', 'ModeloAuditablePrueba')->where('accion', 'crear')->sole();

    expect($registro->entidad_id)->toBe($modelo->id)
        ->and($registro->cambios['despues']['estado'])->toBe('a')
        ->and($registro->cambios['despues']['secreto'])->toBe(AuditableObserver::ENMASCARADO)
        ->and($registro->cambios['despues']['nombre'])->toBe(AuditableObserver::ENMASCARADO);

    $json = json_encode($registro->cambios);
    expect($json)->not->toContain('12345678')->not->toContain('Persona Ficticia');
});

test('registra la edición con antes y después, enmascarando lo cifrado', function () {
    $modelo = ModeloAuditablePrueba::create(['secreto' => 'uno', 'estado' => 'a']);

    $modelo->update(['secreto' => 'dos', 'estado' => 'b']);

    $registro = Auditoria::query()->where('accion', 'editar')->sole();

    expect($registro->cambios['antes']['estado'])->toBe('a')
        ->and($registro->cambios['despues']['estado'])->toBe('b')
        ->and($registro->cambios['antes']['secreto'])->toBe('modificado')
        ->and($registro->cambios['despues']['secreto'])->toBe('modificado');
});

test('el soft delete exige motivo y queda auditado con el motivo', function () {
    $admin = User::factory()->administrador()->create();
    $this->actingAs($admin);
    $modelo = ModeloAuditablePrueba::create(['estado' => 'a']);

    expect(fn () => $modelo->eliminarConMotivo('   '))->toThrow(InvalidArgumentException::class);

    $modelo->eliminarConMotivo('Registro duplicado');

    $this->assertSoftDeleted('prueba_auditable', ['id' => $modelo->id, 'deleted_by' => $admin->id, 'delete_reason' => 'Registro duplicado']);

    $registro = Auditoria::query()->where('accion', 'eliminar')->sole();
    expect($registro->user_id)->toBe($admin->id)
        ->and($registro->entidad_id)->toBe($modelo->id)
        ->and($registro->cambios)->toBe(['tipo' => 'soft_delete', 'motivo' => 'Registro duplicado']);
});

test('restaurar con motivo limpia la eliminación y queda auditado', function () {
    $modelo = ModeloAuditablePrueba::create(['estado' => 'a']);
    $modelo->eliminarConMotivo('Error');

    $modelo->restaurarConMotivo('Se eliminó por error');

    $modelo->refresh();
    expect($modelo->trashed())->toBeFalse()
        ->and($modelo->delete_reason)->toBeNull()
        ->and($modelo->deleted_by)->toBeNull();

    $registro = Auditoria::query()->where('accion', 'restaurar')->sole();
    expect($registro->cambios)->toBe(['motivo' => 'Se eliminó por error']);
    expect(Auditoria::query()->where('accion', 'editar')->count())->toBe(0);
});

test('los cambios de un usuario no registran contraseña, nombre ni correo en claro', function () {
    $user = User::factory()->create(['name' => 'Nombre Ficticio', 'email' => 'ficticio@example.com']);

    $user->update(['password' => 'otra-clave-segura', 'name' => 'Otro Nombre', 'rol' => 'administrador']);

    $registros = Auditoria::query()->where('entidad', 'User')->get();
    $json = $registros->pluck('cambios')->toJson();

    expect($json)->not->toContain('Nombre Ficticio')
        ->not->toContain('Otro Nombre')
        ->not->toContain('ficticio@example.com')
        ->not->toContain('$2y$');

    $edicion = $registros->firstWhere('accion', 'editar');
    expect($edicion->cambios['despues']['rol'])->toBe('administrador')
        ->and($edicion->cambios['despues']['password'])->toBe('modificado');
});

test('actualizar el último acceso no genera auditoría', function () {
    $user = User::factory()->create();
    $antes = Auditoria::count();

    $user->forceFill(['ultimo_acceso_at' => now()])->save();

    expect(Auditoria::count())->toBe($antes);
});

test('la auditoría no se puede editar ni borrar', function () {
    $user = User::factory()->create();
    $registro = Auditoria::query()->where('entidad', 'User')->firstOrFail();

    expect(fn () => $registro->update(['accion' => 'otra']))->toThrow(LogicException::class)
        ->and(fn () => $registro->delete())->toThrow(LogicException::class);
});

test('los parámetros se auditan con su clave', function () {
    sembrarBase();
    $this->actingAs(User::factory()->administrador()->create());

    app(Parametros::class)->set('retencion_anios', 7);

    $registro = Auditoria::query()->where('entidad', 'Parametro')->where('accion', 'editar')->sole();
    expect($registro->entidad_id)->toBeNull()
        ->and($registro->cambios['clave'])->toBe('retencion_anios')
        ->and($registro->cambios['despues']['valor'])->toBe('7');
});
