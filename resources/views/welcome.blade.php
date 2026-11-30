<x-guest-layout>
    <x-slot name="title">Inicio</x-slot>

    <div class="space-y-4 text-sm text-gray-700">
        <h1 class="text-lg font-semibold text-gray-900">Cuota del Centro de Padres {{ \App\Models\AnioEscolar::activo()?->anio }}</h1>

        <p>
            En este sitio las familias pueden revisar el estado de la cuota anual del Centro de Padres,
            informar transferencias y, una vez pagada la cuota, comprar los libros escolares a través del comité.
        </p>

        @if ($anio = \App\Models\AnioEscolar::activo())
            <p>
                La cuota es de <strong>{{ \App\Support\Formato::pesos($anio->monto_cuota) }}</strong> por grupo de hermanos,
                sin importar cuántos hijos tengan en el colegio.
            </p>
        @endif

        <p>
            Solo guardamos el nombre, nivel y curso de cada alumno, y los datos de contacto del apoderado.
            Revisa nuestra <a href="{{ route('privacidad') }}" class="underline text-indigo-700">política de privacidad</a>.
        </p>

        <div class="pt-2 flex flex-wrap gap-3">
            @auth
                <a href="{{ route('inicio') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">Ir a mi cuenta</a>
            @else
                <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">Ingresar</a>
                <a href="{{ route('registro') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">Registrarme</a>
            @endauth
        </div>
    </div>
</x-guest-layout>
