<?php

namespace App\Modulos\Mantenimiento\Backend\Controladores;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Mantenimiento\Backend\Modelos\Plan;
use App\Modulos\Mantenimiento\Backend\Modelos\Programacion;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\RequerimientosServicio;
use App\Modulos\Mantenimiento\Backend\Validaciones\GuardarPlanValidacion;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Mantenimiento · Rutinas del plan de un equipo (desde la hoja de vida): agregar, editar el
 * intervalo, activar/desactivar y corregir cuándo fue el último. Cada cambio recalcula el semáforo.
 * Lo pueden hacer mantenimiento (gestionar/admin), compras (gestionar/admin) y los responsables del equipo.
 */
class PlanesControlador extends Controller
{
    protected function autorizar(?int $acfiId): void
    {
        $u = auth()->user();
        abort_unless($u && $acfiId && RequerimientosServicio::puedeConfigurar($u, (int) $acfiId), 403, 'Solo mantenimiento, compras o los responsables del equipo pueden cambiar su plan.');
    }

    public function store(GuardarPlanValidacion $request, int $equipo)
    {
        $f = ActivoFicha::query()->findOrFail($equipo);
        $this->autorizar($f->ACFI_ID);
        $p = new Plan(['ACFI_ID' => $f->ACFI_ID, 'MTPL_ACTIVO' => true] + $request->datos());
        $p->save();
        ProgramadorServicio::recalcular($f->ACFI_ID);
        flash_alert('Rutina «'.$p->MTPL_NOMBRE.'» agregada al plan.', 'success');

        return redirect()->to(route('mtto.equipos.show', $f->ACFI_ID).'#plan');
    }

    public function update(GuardarPlanValidacion $request, int $plan)
    {
        $p = Plan::query()->whereNotNull('ACFI_ID')->findOrFail($plan);
        $this->autorizar($p->ACFI_ID);
        $p->fill($request->datos())->save();
        ProgramadorServicio::recalcular($p->ACFI_ID);
        flash_alert('Rutina «'.$p->MTPL_NOMBRE.'» actualizada.', 'success');

        return redirect()->to(route('mtto.equipos.show', $p->ACFI_ID).'#plan');
    }

    public function activo(int $plan)
    {
        $p = Plan::query()->whereNotNull('ACFI_ID')->findOrFail($plan);
        $this->autorizar($p->ACFI_ID);
        $p->MTPL_ACTIVO = ! $p->MTPL_ACTIVO;
        $p->save();
        ProgramadorServicio::recalcular($p->ACFI_ID);
        flash_alert('Rutina «'.$p->MTPL_NOMBRE.'» '.($p->MTPL_ACTIVO ? 'activada' : 'desactivada').'.', 'success');

        return redirect()->to(route('mtto.equipos.show', $p->ACFI_ID).'#plan');
    }

    /** Corrige cuándo se hizo por última vez (sin OT): fecha y/o lectura. */
    public function ultimo(Request $request, int $plan)
    {
        $p = Plan::query()->whereNotNull('ACFI_ID')->findOrFail($plan);
        $this->autorizar($p->ACFI_ID);
        $d = $request->validate([
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'lectura' => ['nullable', 'numeric', 'min:0'],
        ]);
        Programacion::query()->updateOrCreate(['ACFI_ID' => $p->ACFI_ID, 'MTPL_ID' => $p->MTPL_ID], [
            'MTPR_ULTIMAFECHA' => $d['fecha'], 'MTPR_ULTIMALECTURA' => LecturasServicio::numero($d['lectura'] ?? null),
        ]);
        ProgramadorServicio::recalcular($p->ACFI_ID);
        flash_alert('Último mantenimiento de «'.$p->MTPL_NOMBRE.'» registrado. El próximo se calculó desde aquí.', 'success');

        return $request->input('volver') === 'requerimientos'
            ? redirect()->route('mtto.requerimientos.index')
            : redirect()->to(route('mtto.equipos.show', $p->ACFI_ID).'#plan');
    }
}
