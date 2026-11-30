<?php

namespace App\Livewire\Panel;

use App\Enums\EstadoApoderado;
use App\Enums\EstadoPago;
use App\Enums\EstadoSolicitud;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\Pago;
use App\Models\SolicitudCorreccion;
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
            'transferenciasPendientes' => Pago::query()->whereNotNull('cuota_id')->where('estado', EstadoPago::PorConfirmar)->count(),
        ]);
    }
}
