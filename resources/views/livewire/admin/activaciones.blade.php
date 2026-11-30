<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Activación de cuentas</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <section class="bg-white shadow sm:rounded-lg p-6 space-y-4 text-sm text-gray-700">
                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-md bg-gray-50 p-3"><p class="text-2xl font-semibold">{{ $sinCuentaConCorreo }}</p><p>Sin cuenta, con correo</p></div>
                    <div class="rounded-md bg-gray-50 p-3"><p class="text-2xl font-semibold">{{ $sinCorreo }}</p><p>Sin correo (activar a mano)</p></div>
                    <div class="rounded-md bg-gray-50 p-3"><p class="text-2xl font-semibold">{{ $conCuenta }}</p><p>Con cuenta activada</p></div>
                </div>

                <p>
                    Envía a cada apoderado sin cuenta un enlace de activación de un solo uso que vence en
                    {{ \App\Services\ActivacionService::HORAS_VIGENCIA }} horas. Se omiten los que ya tienen un enlace vigente
                    y los correos compartidos por más de un apoderado (resuélvelos en la ficha del grupo).
                </p>

                <x-primary-button wire:click="enviar" wire:loading.attr="disabled"
                    wire:confirm="¿Enviar los enlaces de activación ahora?">Enviar enlaces de activación</x-primary-button>

                @if ($resultado)
                    <div class="rounded-md border border-green-300 bg-green-50 p-3" role="status">
                        Enviados: <strong>{{ $resultado['enviados'] }}</strong> ·
                        omitidos por correo compartido: {{ $resultado['omitidos_correo_compartido'] }} ·
                        con enlace vigente: {{ $resultado['omitidos_enlace_vigente'] }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
