<?php

namespace App\Livewire\Panel;

use App\Enums\EstadoApoderado;
use App\Enums\EstadoDerecho;
use App\Enums\EstadoPago;
use App\Enums\EstadoSolicitud;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\Pago;
use App\Models\SolicitudCorreccion;
use App\Models\SolicitudDerecho;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Panel')]
class Inicio extends Component
{
    public function render()
    {
        return view('livewire.panel.inicio', [
            'anio' => AnioEscolar::activo(),
            'porValidar' => Apoderado::query()->where('estado', EstadoApoderado::PendienteValidacion)->count(),
            'solicitudesPendientes' => SolicitudCorreccion::query()->where('estado', EstadoSolicitud::Pendiente)->count(),
            'derechosPendientes' => SolicitudDerecho::query()->where('estado', EstadoDerecho::Pendiente)->count(),
            'derechosVencidos' => SolicitudDerecho::query()->where('estado', EstadoDerecho::Pendiente)->where('plazo_respuesta', '<', today())->count(),
            'transferenciasPendientes' => Pago::query()->where('estado', EstadoPago::PorConfirmar)->count(),
        ]);
    }
}
