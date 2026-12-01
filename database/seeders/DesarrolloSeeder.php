<?php

namespace Database\Seeders;

use App\Enums\EstadoApoderado;
use App\Enums\MedioPago;
use App\Enums\TipoDocumento;
use App\Models\AnioEscolar;
use App\Models\Cuota;
use App\Models\Nivel;
use App\Models\User;
use App\Services\Apoderados\DatosRegistro;
use App\Services\PagoService;
use App\Services\RegistroApoderadoService;
use App\Services\Rut;
use Database\Factories\UserFactory;
use Illuminate\Database\Seeder;

/**
 * Usuarios de prueba FICTICIOS para desarrollo. Nunca se ejecuta en producción.
 * Contraseña de todos: "password".
 */
class DesarrolloSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DesarrolloSeeder no se ejecuta en producción.');

            return;
        }

        // Admin con 2FA ya configurado (secreto conocido, ver README) para probar el desafío.
        User::factory()->administrador()->conDosFactores()->create([
            'name' => 'Admin Demo',
            'email' => 'admin@demo.test',
        ]);

        // Admin sin 2FA: al entrar al panel se le obliga a configurarlo.
        User::factory()->administrador()->create([
            'name' => 'Admin Sin 2FA',
            'email' => 'admin2@demo.test',
        ]);

        User::factory()->ejecutivo()->conDosFactores()->create([
            'name' => 'Ejecutivo Demo',
            'email' => 'ejecutivo@demo.test',
        ]);

        $this->familiasFicticias();

        $this->command?->info('Usuarios demo creados (contraseña "password"). Secreto TOTP demo: '.UserFactory::SECRETO_2FA);
    }

    /** RUT ficticio de "Apoderado Demo", para probar los formularios públicos. */
    public const RUT_DEMO = '30000005-3';

    /**
     * Familias FICTICIAS (los apoderados no tienen cuenta): una activa,
     * una pendiente de validación, dos separadas para probar la unión y diez
     * importadas.
     */
    private function familiasFicticias(): void
    {
        $faker = fake('es_ES');
        $registro = app(RegistroApoderadoService::class);
        $ejecutivo = User::where('email', 'ejecutivo@demo.test')->first();
        $niveles = Nivel::query()->pluck('id')->all();
        $rut = fn () => Rut::conDigito(random_int(30_000_000, 39_999_999));
        $hijos = fn (int $n) => collect(range(1, $n))->map(fn () => [
            'nombre' => $faker->firstName().' '.$faker->lastName().' '.$faker->lastName(),
            'nivel_id' => $faker->randomElement($niveles),
        ])->all();

        // Familia activa (registrada por un ejecutivo). RUT conocido para probar formularios públicos.
        // Sus hijos van en kínder y 3° medio, y su cuota queda pagada: sirve para probar la compra de libros.
        $demo = $registro->registrar(new DatosRegistro(TipoDocumento::Rut, self::RUT_DEMO, 'Apoderado Demo', 'apoderado@demo.test', '+56911112222', [
            ['nombre' => 'Hija Demo Kínder', 'nivel_id' => Nivel::porCodigo('K')->id],
            ['nombre' => 'Hijo Demo Tercero Medio', 'nivel_id' => Nivel::porCodigo('11')->id],
        ]), $ejecutivo);
        $cuotaDemo = Cuota::query()->where('grupo_familiar_id', $demo->gruposIds()->first())->sole();
        app(PagoService::class)->registrar($cuotaDemo, $cuotaDemo->monto, MedioPago::Efectivo, now(), null, $ejecutivo);

        // En desarrollo la compra de libros parte abierta (en producción la abre un administrador).
        AnioEscolar::activo()?->update(['abre_compra_libros' => true]);

        // Registrada desde el formulario público: pendiente de validación.
        $registro->registrar(new DatosRegistro(TipoDocumento::Rut, $rut(), 'Pendiente Demo', 'pendiente@demo.test', null, $hijos(1)));

        // Padres separados: dos grupos con el mismo hijo, para probar la unión.
        $hijoComun = [['nombre' => 'Hijo Compartido Demo', 'nivel_id' => $niveles[4]]];
        $registro->registrar(new DatosRegistro(TipoDocumento::Rut, $rut(), 'Madre Separada Demo', 'madre@demo.test', null, $hijoComun), $ejecutivo);
        $registro->registrar(new DatosRegistro(TipoDocumento::Rut, $rut(), 'Padre Separado Demo', 'padre@demo.test', null, $hijoComun), $ejecutivo);

        // Importados (sin documento, como los del Excel).
        foreach (range(1, 10) as $i) {
            $apoderado = $registro->registrar(new DatosRegistro(TipoDocumento::Rut, $rut(), $faker->name(), "importado{$i}@demo.test", null, $hijos(random_int(1, 3))), $ejecutivo);
            $apoderado->update(['estado' => EstadoApoderado::Importado, 'documento_cifrado' => null, 'documento_hash' => null]);
        }
    }
}
