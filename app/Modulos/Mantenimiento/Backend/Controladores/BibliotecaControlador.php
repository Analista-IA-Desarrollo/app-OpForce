<?php

namespace App\Modulos\Mantenimiento\Backend\Controladores;

use App\Modulos\Mantenimiento\Backend\Controladores\Concerns\Consultas;
use App\Modulos\Mantenimiento\Backend\Modelos\Plan;
use App\Modulos\Mantenimiento\Backend\Modelos\Tipo;
use App\Modulos\Mantenimiento\Backend\Servicios\BibliotecaServicio;
use App\Modulos\Mantenimiento\Backend\Validaciones\GuardarPlanValidacion;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Mantenimiento · Biblioteca de planes (mantenimiento-admin): tipos de equipo y sus rutinas
 * típicas. Cambiar una plantilla no toca los equipos existentes salvo que se pida
 * «Aplicar a los equipos de este tipo» (Biblioteca::propagarPlantilla / aplicarATipo).
 */
class BibliotecaControlador extends Controller
{
    use Consultas;

    public function index(Request $request)
    {
        if (! $this->listo()) {
            return view('mantenimiento::biblioteca.index', ['listo' => false] + $this->comunes());
        }
        $tipos = $this->tipos(false);
        $equiposPorTipo = DB::table('ACTIVOS_FICHAS')->whereNull('ACFI_FECHAELIMINADO')->whereNotNull('MTTI_ID')->groupBy('MTTI_ID')->selectRaw('"MTTI_ID", COUNT(*) as n')->pluck('n', 'MTTI_ID');
        $sel = $tipos->firstWhere('MTTI_ID', (int) $request->input('tipo')) ?? $tipos->first();
        $plantillas = collect();
        if ($sel) {
            $usos = DB::table('MTTO_PLANES')->whereNotNull('ACFI_ID')->whereNull('MTPL_FECHAELIMINADO')->whereNotNull('MTPL_ORIGENID')->groupBy('MTPL_ORIGENID')
                ->selectRaw('"MTPL_ORIGENID", COUNT(*) as n, SUM(CASE WHEN "MTPL_MODIFICADOPOR" IS NULL THEN 0 ELSE 1 END) as editadas')->get()->keyBy('MTPL_ORIGENID');
            $plantillas = DB::table('MTTO_PLANES')->where('MTTI_ID', $sel->MTTI_ID)->whereNull('ACFI_ID')->whereNull('MTPL_FECHAELIMINADO')
                ->orderByDesc('MTPL_ACTIVO')->orderBy('MTPL_ORDEN')->orderBy('MTPL_ID')->get()->map(function ($p) use ($usos) {
                    $p->intervalo = EquiposControlador::intervalo($p);
                    $p->tareas = json_decode($p->MTPL_TAREAS ?? '[]', true) ?: [];
                    $p->repuestos = EquiposControlador::repuestos($p->MTPL_REPUESTOS);
                    $p->equipos = (int) ($usos[$p->MTPL_ID]->n ?? 0);
                    $p->editadas = (int) ($usos[$p->MTPL_ID]->editadas ?? 0);

                    return $p;
                });
        }

        return view('mantenimiento::biblioteca.index', [
            'listo' => true, 'tipos' => $tipos, 'sel' => $sel, 'plantillas' => $plantillas, 'equiposPorTipo' => $equiposPorTipo, 'grupos' => $this->grupos(),
        ] + $this->comunes());
    }

    public function guardarTipo(Request $request, ?int $tipo = null)
    {
        $d = $request->validate([
            'MTTI_NOMBRE' => ['required', 'string', 'max:100'],
            'MTTI_DESCRIPCION' => ['nullable', 'string', 'max:300'],
            'ACGR_ID' => ['nullable', 'integer', 'exists:ACTIVOS_GRUPOS,ACGR_ID'],
            'MTTI_MEDIDOR' => ['required', 'in:HORAS,KM,NINGUNO'],
            'MTTI_ICONO' => ['nullable', 'string', 'max:60', 'regex:/^fa[srb]? fa-[a-z0-9-]+$|^fa-(solid|regular|brands) fa-[a-z0-9-]+$/'],
            'MTTI_PREFIJO' => ['required', 'string', 'max:6', 'regex:/^[A-Za-z0-9]+$/'],
            'MTTI_VIDAUTIL' => ['nullable', 'integer', 'min:1', 'max:100'],
            'MTTI_VIDAUTILHORAS' => ['nullable', 'integer', 'min:1'],
            'MTTI_ACTIVO' => ['nullable'],
        ], [], ['MTTI_NOMBRE' => 'nombre', 'MTTI_PREFIJO' => 'prefijo del código', 'MTTI_ICONO' => 'ícono']);
        $d['MTTI_PREFIJO'] = mb_strtoupper($d['MTTI_PREFIJO']);
        $d['MTTI_ICONO'] = $d['MTTI_ICONO'] ?: 'fas fa-gear';
        $d['MTTI_ACTIVO'] = $request->boolean('MTTI_ACTIVO', $tipo === null);
        if ($tipo) {
            $t = Tipo::query()->findOrFail($tipo);
            $t->fill($d)->save();
        } else {
            $clave = Str::slug($d['MTTI_NOMBRE']);
            $base = $clave;
            $i = 2;
            while (Tipo::query()->withTrashed()->where('MTTI_CLAVE', $clave)->exists()) {
                $clave = $base.'-'.$i++;
            }
            $t = Tipo::query()->create($d + ['MTTI_CLAVE' => mb_substr($clave, 0, 40), 'MTTI_ORDEN' => 900]);
        }
        flash_alert('Tipo «'.$t->MTTI_NOMBRE.'» guardado.', 'success');

        return redirect()->route('mtto.biblioteca.index', ['tipo' => $t->MTTI_ID]);
    }

    /** Agregar (con $tipo) o editar (con $plan) una plantilla; opcionalmente llevar el cambio a los equipos. */
    public function guardarPlan(GuardarPlanValidacion $request, ?int $tipo = null, ?int $plan = null)
    {
        // Laravel pasa el único parámetro de la ruta en $tipo: se distingue por el nombre de la ruta.
        if ($request->route()->getName() === 'mtto.biblioteca.planes.update') {
            $plan = $tipo;
            $tipo = null;
        }
        if ($plan) {
            $p = Plan::query()->whereNull('ACFI_ID')->findOrFail($plan);
            $p->fill($request->datos())->save();
        } else {
            Tipo::query()->findOrFail($tipo);
            $p = Plan::query()->create(['MTTI_ID' => $tipo, 'ACFI_ID' => null, 'MTPL_ACTIVO' => true,
                'MTPL_ORDEN' => (int) DB::table('MTTO_PLANES')->where('MTTI_ID', $tipo)->whereNull('ACFI_ID')->max('MTPL_ORDEN') + 1] + $request->datos());
        }
        $msg = 'Rutina «'.$p->MTPL_NOMBRE.'» guardada en la biblioteca.';
        if ($request->boolean('aplicar')) {
            $n = $plan ? BibliotecaServicio::propagarPlantilla($p, ! $request->boolean('incluir_editadas')) : BibliotecaServicio::aplicarATipo($p->MTTI_ID);
            $msg .= ' Aplicada a '.$n.' '.($n === 1 ? 'equipo' : 'equipos').'.';
        }
        flash_alert($msg, 'success');

        return redirect()->route('mtto.biblioteca.index', ['tipo' => $p->MTTI_ID]);
    }

    public function activo(int $plan)
    {
        $p = Plan::query()->whereNull('ACFI_ID')->findOrFail($plan);
        $p->MTPL_ACTIVO = ! $p->MTPL_ACTIVO;
        $p->save();
        flash_alert('Rutina «'.$p->MTPL_NOMBRE.'» '.($p->MTPL_ACTIVO ? 'activada' : 'desactivada').' en la biblioteca. Los equipos existentes no cambian.', 'success');

        return redirect()->route('mtto.biblioteca.index', ['tipo' => $p->MTTI_ID]);
    }

    /** Lleva la plantilla a los equipos del tipo: crea la rutina a quien le falte y actualiza las que nadie editó. */
    public function aplicar(Request $request, int $plan)
    {
        $p = Plan::query()->whereNull('ACFI_ID')->findOrFail($plan);
        $nuevas = BibliotecaServicio::aplicarATipo($p->MTTI_ID);
        $act = BibliotecaServicio::propagarPlantilla($p, ! $request->boolean('incluir_editadas'));
        flash_alert('«'.$p->MTPL_NOMBRE.'»: '.$act.' rutinas actualizadas y '.$nuevas.' agregadas a equipos del tipo.', 'success');

        return redirect()->route('mtto.biblioteca.index', ['tipo' => $p->MTTI_ID]);
    }
}
