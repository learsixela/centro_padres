<footer class="text-center text-xs text-gray-500 py-6 px-4">
    Responsable del tratamiento de datos: {{ config('cpp.responsable.nombre') }}
    · <a href="mailto:{{ config('cpp.responsable.email') }}" class="underline">{{ config('cpp.responsable.email') }}</a>
    · <a href="{{ route('privacidad') }}" class="underline">Política de privacidad</a>
</footer>
