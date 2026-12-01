<x-guest-layout>
    <x-slot name="title">Inicio</x-slot>

    <div class="space-y-4 text-sm text-gray-700">
        <h1 class="text-lg font-semibold text-gray-900">Cuota del Centro de Padres {{ \App\Models\AnioEscolar::activo()?->anio }}</h1>

        <p>
            Aquí las familias pueden registrarse, informar transferencias de la cuota anual del Centro de Padres
            y, una vez pagada, comprar los libros escolares a través del comité. No necesitas crear una cuenta.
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

        <div class="pt-2 flex flex-col gap-2">
            <a href="{{ route('registro') }}" class="inline-flex justify-center items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">Registrar a mi familia</a>
            <a href="{{ route('informar-transferencia') }}" class="inline-flex justify-center items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">Informar una transferencia</a>
            <a href="{{ route('libros') }}" class="inline-flex justify-center items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">Comprar libros</a>
            <a href="{{ route('consultar-cuota') }}" class="inline-flex justify-center items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">Consultar mi cuota</a>
            <a href="{{ route('solicitar-correccion') }}" class="inline-flex justify-center items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">Corregir mis datos</a>
            <a href="{{ route('mis-datos') }}" class="inline-flex justify-center items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">Mis datos y derechos</a>
        </div>

        @unless (\App\Http\Middleware\EntradaPublica::esPublica(request()))
            <p class="pt-4 text-xs text-gray-500">
                ¿Eres del equipo del Centro de Padres? <a href="{{ route('login') }}" class="underline">Ingreso del personal</a>
            </p>
        @endunless
    </div>
</x-guest-layout>
