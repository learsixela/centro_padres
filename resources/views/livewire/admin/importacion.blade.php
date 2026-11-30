<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Importar matrícula</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <form wire:submit="importar" class="bg-white shadow sm:rounded-lg p-6 space-y-4">
                <p class="text-sm text-gray-600">
                    Sube los archivos <code>REGISTRO_ESCOLAR_PREBASICA.xlsx</code>, <code>…_BASICA.xlsx</code> y <code>…_MEDIA.xlsx</code>.
                    Solo se guardan el nombre y el nivel proyectado de cada alumno y los datos de contacto del apoderado.
                    La columna «Observación», los RUT, fechas de nacimiento y domicilios no se guardan.
                    Los archivos se borran del servidor al terminar.
                </p>

                <div>
                    <x-input-label for="archivos" value="Archivos .xlsx (hasta 3)" />
                    <input id="archivos" type="file" multiple accept=".xlsx" wire:model="archivos"
                        class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-md file:border-0 file:bg-gray-800 file:px-3 file:py-2 file:text-white" />
                    <div wire:loading wire:target="archivos" class="text-xs text-gray-500 mt-1">Subiendo…</div>
                    <x-input-error :messages="$errors->get('archivos')" class="mt-2" />
                    <x-input-error :messages="$errors->get('archivos.*')" class="mt-2" />
                </div>

                <div class="flex flex-wrap gap-4">
                    <div>
                        <x-input-label for="anioOrigen" value="Año de los Excel" />
                        <select id="anioOrigen" wire:model="anioOrigen" class="mt-1 border-gray-300 rounded-md shadow-sm">
                            @foreach ($anios as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="anioDestino" value="Año destino" />
                        <select id="anioDestino" wire:model="anioDestino" class="mt-1 border-gray-300 rounded-md shadow-sm">
                            @foreach ($anios as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
                        </select>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model.live="simular" class="rounded border-gray-300 text-indigo-600">
                    Solo simular (no guarda cambios; muestra el informe)
                </label>

                <div class="flex items-center gap-3">
                    <x-primary-button wire:loading.attr="disabled" wire:target="importar,archivos"
                        wire:confirm="{{ $simular ? '¿Simular la importación?' : '¿Importar de verdad? Se crearán los grupos, apoderados, hijos y cuotas.' }}">
                        {{ $simular ? 'Simular' : 'Importar' }}
                    </x-primary-button>
                    <span wire:loading wire:target="importar" class="text-sm text-gray-500">Procesando…</span>
                </div>
            </form>

            @if ($informe)
                <section class="bg-white shadow sm:rounded-lg p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-semibold text-gray-900">
                            Informe {{ $informe['simulacion'] ? '(simulación: no se guardó nada)' : '(importación realizada)' }}
                        </h3>
                        <a href="{{ route('admin.importacion.informe') }}" class="text-sm underline text-indigo-700">Descargar CSV</a>
                    </div>

                    <table class="min-w-full text-sm">
                        <tbody>
                            @foreach ($informe['totales'] as $clave => $valor)
                                <tr class="border-b">
                                    <td class="py-1.5 pr-4 text-gray-700">{{ \App\Services\Importacion\InformeImportacion::etiquetas()[$clave] ?? $clave }}</td>
                                    <td class="py-1.5 text-right font-medium tabular-nums">{{ number_format($valor, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div>
                        <h4 class="font-medium text-gray-900 mb-2">Hijos por nivel {{ $informe['anio_destino'] }}</h4>
                        <div class="flex flex-wrap gap-2 text-sm">
                            @foreach ($informe['hijos_por_nivel'] as $nivel => $cantidad)
                                <span class="rounded bg-gray-100 px-2 py-1">{{ $nivel }}: <strong>{{ $cantidad }}</strong></span>
                            @endforeach
                        </div>
                    </div>

                    <p class="text-sm text-gray-600">
                        Casos para revisión: <strong>{{ count($informe['revision']) }}</strong>
                        @unless ($informe['simulacion'])
                            (los grupos quedan marcados; el detalle por código de grupo está en el CSV).
                        @endunless
                    </p>
                </section>
            @endif
        </div>
    </div>
</div>
