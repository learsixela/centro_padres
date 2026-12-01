<x-guest-layout>
    <x-slot name="title">Política de privacidad</x-slot>

    <article class="space-y-4 text-sm text-gray-700">
        <div class="rounded-md border border-amber-300 bg-amber-50 p-3 text-amber-900 font-semibold">
            PENDIENTE DE REVISIÓN LEGAL — Texto provisorio (versión v1). No usar en producción sin aprobación.
        </div>

        <h1 class="text-lg font-semibold text-gray-900">Política de privacidad · versión v1</h1>

        <section>
            <h2 class="font-semibold text-gray-900">Responsable</h2>
            <p>
                El responsable del tratamiento de los datos es <strong>{{ config('cpp.responsable.nombre') }}</strong>.
                Contacto: <a class="underline" href="mailto:{{ config('cpp.responsable.email') }}">{{ config('cpp.responsable.email') }}</a>.
            </p>
        </section>

        <section>
            <h2 class="font-semibold text-gray-900">Qué datos tratamos</h2>
            <ul class="list-disc ps-5">
                <li>Del alumno: solo nombre, nivel y curso.</li>
                <li>Del apoderado: nombre, documento de identidad (cifrado), teléfono (cifrado) y correo electrónico.</li>
                <li>Pagos de la cuota y pedidos de libros.</li>
            </ul>
        </section>

        <section>
            <h2 class="font-semibold text-gray-900">Para qué los usamos</h2>
            <p>Para administrar la cuota anual del Centro de Padres, emitir recibos y gestionar la compra de libros escolares. No se ceden a terceros.</p>
        </section>

        <section>
            <h2 class="font-semibold text-gray-900">Cuánto tiempo los guardamos</h2>
            <p>Hasta {{ app(\App\Services\Parametros::class)->entero('retencion_anios') }} años desde el último pago. Después se anonimizan.</p>
        </section>

        <section>
            <h2 class="font-semibold text-gray-900">Tus derechos</h2>
            <p>
                Puedes ejercer los derechos de acceso, rectificación, supresión, oposición, portabilidad y bloqueo
                (Ley 19.628, modificada por la Ley 21.719) desde la sección <a href="{{ route('mis-datos') }}" class="underline">Mis datos</a> o escribiendo al responsable.
                Respondemos en un plazo de {{ app(\App\Services\Parametros::class)->entero('plazo_respuesta_derechos_dias') }} días corridos.
            </p>
        </section>
    </article>
</x-guest-layout>
