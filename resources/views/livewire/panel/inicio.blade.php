<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Panel del Centro de Padres</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow sm:rounded-lg p-6">
                @if ($anio)
                    <p class="text-gray-700">
                        Año escolar activo: <strong>{{ $anio->anio }}</strong> ·
                        Cuota por grupo familiar: <strong>{{ \App\Support\Formato::pesos($anio->monto_cuota) }}</strong> ·
                        Compra de libros: <strong>{{ $anio->abre_compra_libros ? 'abierta' : 'cerrada' }}</strong>
                    </p>
                @else
                    <p class="text-amber-700">No hay un año escolar activo. Un administrador debe activarlo en Parámetros.</p>
                @endif
            </div>

            @can('administrar')
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <a href="{{ route('admin.importacion') }}" wire:navigate class="block bg-white shadow sm:rounded-lg p-6 hover:bg-gray-50">
                        <h3 class="font-semibold text-gray-900">Importar matrícula</h3>
                        <p class="text-sm text-gray-600 mt-1">Carga inicial desde los Excel del colegio, con simulación previa.</p>
                    </a>
                    <a href="{{ route('admin.parametros') }}" wire:navigate class="block bg-white shadow sm:rounded-lg p-6 hover:bg-gray-50">
                        <h3 class="font-semibold text-gray-900">Parámetros</h3>
                        <p class="text-sm text-gray-600 mt-1">Año activo, monto de cuota, libros, retención y política.</p>
                    </a>
                    <a href="{{ route('admin.usuarios') }}" wire:navigate class="block bg-white shadow sm:rounded-lg p-6 hover:bg-gray-50">
                        <h3 class="font-semibold text-gray-900">Usuarios y roles</h3>
                        <p class="text-sm text-gray-600 mt-1">Crear ejecutivos y administradores, activar o desactivar cuentas.</p>
                    </a>
                    <a href="{{ route('admin.auditoria') }}" wire:navigate class="block bg-white shadow sm:rounded-lg p-6 hover:bg-gray-50">
                        <h3 class="font-semibold text-gray-900">Auditoría</h3>
                        <p class="text-sm text-gray-600 mt-1">Registro de cambios, exportaciones e importaciones.</p>
                    </a>
                </div>
            @endcan
        </div>
    </div>
</div>
