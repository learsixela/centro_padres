<?php

namespace App\Livewire\Admin;

use App\Models\AnioEscolar;
use App\Services\Importacion\ImportacionException;
use App\Services\ImportadorMatricula;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Pantalla de importación (§9). Los Excel subidos se guardan en
 * storage/app/private/import y se borran al terminar, con o sin error.
 */
#[Layout('layouts.app')]
#[Title('Importar matrícula')]
class Importacion extends Component
{
    use WithFileUploads;

    public const CACHE_INFORME = 'informe-importacion:';

    /** @var array<int, TemporaryUploadedFile> */
    public array $archivos = [];

    public ?int $anioOrigen = null;

    public ?int $anioDestino = null;

    public bool $simular = true;

    public ?array $informe = null;

    public function mount(): void
    {
        Gate::authorize('administrar');

        $this->anioDestino = AnioEscolar::activo()?->anio;
        $this->anioOrigen = $this->anioDestino ? $this->anioDestino - 1 : null;
    }

    public function importar(ImportadorMatricula $importador): void
    {
        Gate::authorize('administrar');

        $this->validate([
            'archivos' => ['required', 'array', 'min:1', 'max:3'],
            'archivos.*' => ['file', 'mimes:xlsx', 'max:20480'],
            'anioOrigen' => ['required', 'integer', 'exists:anios_escolares,anio'],
            'anioDestino' => ['required', 'integer', 'exists:anios_escolares,anio'],
        ], [], ['archivos' => 'archivos', 'archivos.*' => 'archivo', 'anioOrigen' => 'año de origen', 'anioDestino' => 'año destino']);

        $disco = Storage::disk('local');
        $guardados = [];

        try {
            foreach ($this->archivos as $archivo) {
                $nombre = 'import/'.Str::uuid().'-'.Str::slug(pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME)).'.xlsx';
                $disco->put($nombre, file_get_contents($archivo->getRealPath()));
                $guardados[] = $nombre;
            }

            $informe = $importador->importar(
                array_map(fn ($n) => $disco->path($n), $guardados),
                AnioEscolar::where('anio', $this->anioOrigen)->firstOrFail(),
                AnioEscolar::where('anio', $this->anioDestino)->firstOrFail(),
                $this->simular,
            );

            $this->informe = $informe->toArray();
            Cache::put(self::CACHE_INFORME.auth()->id(), $this->informe, now()->addHour());
        } catch (ImportacionException $e) {
            $this->addError('archivos', $e->getMessage());
        } finally {
            // §9.2.10: los Excel se borran siempre al terminar.
            $disco->delete($guardados);
            foreach ($this->archivos as $archivo) {
                $archivo->delete();
            }
            $this->archivos = [];
        }
    }

    public function render()
    {
        return view('livewire.admin.importacion', [
            'anios' => AnioEscolar::query()->orderByDesc('anio')->pluck('anio'),
        ]);
    }
}
