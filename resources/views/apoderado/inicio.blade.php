<x-app-layout>
    <x-slot name="title">Mi familia</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Mi familia</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white shadow sm:rounded-lg p-6 text-gray-700">
                {{-- Se completa en la fase 3 (grupo familiar) y fase 4 (cuota). --}}
                Hola, {{ auth()->user()->name }}. Aquí verás a tus hijos, el estado de la cuota y la compra de libros.
            </div>
        </div>
    </div>
</x-app-layout>
