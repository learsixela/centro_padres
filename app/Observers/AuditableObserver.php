<?php

namespace App\Observers;

use App\Services\AuditoriaService;
use Illuminate\Database\Eloquent\Model;

class AuditableObserver
{
    public const ENMASCARADO = 'modificado';

    public function __construct(private AuditoriaService $auditoria) {}

    public function created(Model $modelo): void
    {
        $valores = $this->filtrar($modelo, $modelo->getAttributes());

        if ($modelo->getIncrementing()) {
            unset($valores[$modelo->getKeyName()]);
        }

        $this->auditoria->registrar('crear', $modelo, ['despues' => $valores]);
    }

    public function updated(Model $modelo): void
    {
        $cambios = $this->filtrar($modelo, $modelo->getChanges());

        if ($cambios === []) {
            return;
        }

        $antes = [];
        foreach (array_keys($cambios) as $atributo) {
            $antes[$atributo] = $this->enmascarar($modelo, $atributo, $modelo->getRawOriginal($atributo));
        }

        $this->auditoria->registrar('editar', $modelo, ['antes' => $antes, 'despues' => $cambios]);
    }

    public function deleted(Model $modelo): void
    {
        $soft = method_exists($modelo, 'isForceDeleting') && ! $modelo->isForceDeleting();

        $this->auditoria->registrar('eliminar', $modelo, array_filter([
            'tipo' => $soft ? 'soft_delete' : 'definitiva',
            'motivo' => $modelo->getAttribute('delete_reason'),
        ], fn ($v) => $v !== null));
    }

    public function restored(Model $modelo): void
    {
        $this->auditoria->registrar('restaurar', $modelo, array_filter([
            'motivo' => $modelo->motivoRestauracion ?? null,
        ], fn ($v) => $v !== null));
    }

    /** @return array<string, mixed> */
    private function filtrar(Model $modelo, array $atributos): array
    {
        $excluir = $modelo->atributosNoAuditados();
        $resultado = [];

        foreach ($atributos as $atributo => $valor) {
            if (in_array($atributo, $excluir, true)) {
                continue;
            }
            $resultado[$atributo] = $this->enmascarar($modelo, $atributo, $valor);
        }

        return $resultado;
    }

    private function enmascarar(Model $modelo, string $atributo, mixed $valor): mixed
    {
        if (in_array($atributo, $modelo->atributosEnmascarados(), true)) {
            return $valor === null ? null : self::ENMASCARADO;
        }

        return $valor;
    }
}
