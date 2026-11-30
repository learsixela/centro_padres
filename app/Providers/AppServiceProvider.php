<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Parametros;
use Carbon\Carbon;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Solo usamos las acciones 2FA de Fortify; la UI es Livewire propia.
        Fortify::ignoreRoutes();

        $this->app->singleton(Parametros::class);
    }

    public function boot(): void
    {
        Carbon::setLocale('es');

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Model::preventLazyLoading(! $this->app->isProduction());

        // Las subidas temporales de Livewire (Excel de matrícula) quedan en
        // storage/app/private/import, que está en .gitignore y se limpia.
        config([
            'livewire.temporary_file_upload.disk' => 'local',
            'livewire.temporary_file_upload.directory' => 'import/livewire-tmp',
        ]);

        // Columnas estándar para tablas con SoftDeletes + motivo (CLAUDE.md regla 6).
        Blueprint::macro('eliminacionConMotivo', function () {
            /** @var Blueprint $this */
            $this->softDeletes();
            $this->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $this->string('delete_reason', 500)->nullable();
        });

        Gate::define('acceder-panel', fn (User $user) => $user->esPersonal());
        Gate::define('administrar', fn (User $user) => $user->esAdministrador());

        Event::listen(Login::class, function (Login $evento) {
            if ($evento->user instanceof User) {
                $evento->user->forceFill(['ultimo_acceso_at' => now()])->saveQuietly();
            }
        });
    }
}
