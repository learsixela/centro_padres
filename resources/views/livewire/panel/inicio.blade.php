<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Panel del Centro de Padres</h2>
    </x-slot>

    @php
        $tarjeta = 'block bg-white shadow sm:rounded-lg p-5 hover:bg-gray-50';
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @unless (\App\Models\User::dosFactoresExigidos())
                <div class="rounded-md border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="alert">
                    La verificación en dos pasos está <strong>desactivada</strong> (<code>CPP_EXIGIR_2FA=false</code>).
                    Úsalo solo en un equipo local de confianza; antes de publicar el sistema, vuelve a activarla.
                </div>
            @endunless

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

            <div>
                <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-2">Pagos</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <a href="{{ route('panel.transferencias') }}" wire:navigate class="{{ $tarjeta }}">
                        <h4 class="font-semibold text-gray-900">Transferencias por validar</h4>
                        <p class="text-sm text-gray-600 mt-1">{{ $transferenciasPendientes }} pendiente(s).</p>
                    </a>
                    <a href="{{ route('panel.cuadre') }}" wire:navigate class="{{ $tarjeta }}">
                        <h4 class="font-semibold text-gray-900">Cuadre diario</h4>
                        <p class="text-sm text-gray-600 mt-1">Totales por medio de pago y por usuario.</p>
                    </a>
                    <a href="{{ route('panel.reportes') }}" wire:navigate class="{{ $tarjeta }}">
                        <h4 class="font-semibold text-gray-900">Reportes</h4>
                        <p class="text-sm text-gray-600 mt-1">Recaudación por curso, morosos y devoluciones.</p>
                    </a>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-2">Familias</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <a href="{{ route('panel.buscar') }}" wire:navigate class="{{ $tarjeta }}">
                        <h4 class="font-semibold text-gray-900">Buscar familia</h4>
                        <p class="text-sm text-gray-600 mt-1">Por apoderado, hijo, RUT o código de grupo.</p>
                    </a>
                    <a href="{{ route('panel.registrar-familia') }}" wire:navigate class="{{ $tarjeta }}">
                        <h4 class="font-semibold text-gray-900">Registrar familia</h4>
                        <p class="text-sm text-gray-600 mt-1">En nombre de un apoderado.</p>
                    </a>
                    <a href="{{ route('panel.por-validar') }}" wire:navigate class="{{ $tarjeta }}">
                        <h4 class="font-semibold text-gray-900">Apoderados por validar</h4>
                        <p class="text-sm text-gray-600 mt-1">{{ $porValidar }} pendiente(s).</p>
                    </a>
                    <a href="{{ route('panel.papelera') }}" wire:navigate class="{{ $tarjeta }}">
                        <h4 class="font-semibold text-gray-900">Papelera</h4>
                        <p class="text-sm text-gray-600 mt-1">Registros eliminados, con restauración.</p>
                    </a>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-2">Libros</h3>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <a href="{{ route('panel.consolidado-libros') }}" wire:navigate class="{{ $tarjeta }}">
                        <h4 class="font-semibold text-gray-900">Consolidado de libros</h4>
                        <p class="text-sm text-gray-600 mt-1">Por nivel, curso y asignatura, para la editorial.</p>
                    </a>
                    @can('administrar')
                        <a href="{{ route('admin.catalogo-libros') }}" wire:navigate class="{{ $tarjeta }}">
                            <h4 class="font-semibold text-gray-900">Catálogo de libros</h4>
                            <p class="text-sm text-gray-600 mt-1">Precios por nivel y asignatura.</p>
                        </a>
                        <a href="{{ route('admin.cursos') }}" wire:navigate class="{{ $tarjeta }}">
                            <h4 class="font-semibold text-gray-900">Cursos {{ $anio?->anio }}</h4>
                            <p class="text-sm text-gray-600 mt-1">Crear cursos y asignarlos por nivel.</p>
                        </a>
                    @endcan
                </div>
            </div>

            @can('administrar')
                <div>
                    <h3 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-2">Administración</h3>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <a href="{{ route('admin.solicitudes') }}" wire:navigate class="{{ $tarjeta }}">
                            <h4 class="font-semibold text-gray-900">Solicitudes de corrección</h4>
                            <p class="text-sm text-gray-600 mt-1">{{ $solicitudesPendientes }} pendiente(s).</p>
                        </a>
                        <a href="{{ route('admin.derechos') }}" wire:navigate class="{{ $tarjeta }}">
                            <h4 class="font-semibold text-gray-900">Solicitudes de derechos</h4>
                            <p class="text-sm text-gray-600 mt-1">{{ $derechosPendientes }} pendiente(s)@if ($derechosVencidos > 0) · <span class="text-red-700 font-semibold">{{ $derechosVencidos }} vencida(s)</span>@endif.</p>
                        </a>
                        <a href="{{ route('admin.importacion') }}" wire:navigate class="{{ $tarjeta }}">
                            <h4 class="font-semibold text-gray-900">Importar matrícula</h4>
                            <p class="text-sm text-gray-600 mt-1">Carga inicial desde los Excel, con simulación.</p>
                        </a>
                        <a href="{{ route('admin.parametros') }}" wire:navigate class="{{ $tarjeta }}">
                            <h4 class="font-semibold text-gray-900">Parámetros</h4>
                            <p class="text-sm text-gray-600 mt-1">Año activo, cuota, libros, retención y política.</p>
                        </a>
                        <a href="{{ route('admin.usuarios') }}" wire:navigate class="{{ $tarjeta }}">
                            <h4 class="font-semibold text-gray-900">Usuarios y roles</h4>
                            <p class="text-sm text-gray-600 mt-1">Ejecutivos y administradores.</p>
                        </a>
                        <a href="{{ route('admin.auditoria') }}" wire:navigate class="{{ $tarjeta }}">
                            <h4 class="font-semibold text-gray-900">Auditoría</h4>
                            <p class="text-sm text-gray-600 mt-1">Registro de cambios y exportaciones.</p>
                        </a>
                    </div>
                </div>
            @endcan
        </div>
    </div>
</div>
