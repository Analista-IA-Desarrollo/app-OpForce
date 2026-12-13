<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Controladores\Concerns\RespuestasOperacion;
use App\Modulos\Indega\Backend\Modelos\Equipo;
use App\Modulos\Indega\Backend\Modelos\EquipoUso;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Equipos\EquiposBodegaServicio as S;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Equipos de la bodega (fichas de Mantenimiento): agregarlos, asignación del turno, entrega con horómetro y fallas (OT en Mantenimiento). */
class EquiposControlador extends Controller
{
    use RespuestasOperacion;

    public function __construct(protected S $equipos) {}

    public function lista()
    {
        $b = Contexto::bodega();

        return response()->json(['equipos' => $this->equipos->lista($b), 'usos' => $this->equipos->usos($b), 'tipos' => $this->equipos->tipos(),
            'personal' => Personal::with('tercero')->where('BODE_ID', $b->BODE_ID)->where('PERS_ACTIVO', true)->get()
                ->map(fn ($p) => ['id' => $p->PERS_ID, 'name' => $p->nombre, 'rol' => $p->PERS_ROL])->sortBy('name')->values()]);
    }

    public function guardar(Request $request)
    {
        $b = Contexto::bodega();
        S::normalizar($request);
        $d = $request->validate(S::reglas());

        return $this->intentar(fn () => $this->equipos->agregar($b, $d), fn ($e) => "Equipo {$e->EQUI_CODIGO} en la bodega. Su plan y su hoja de vida están en Mantenimiento.");
    }

    /** Solo se activa o se retira de la bodega: nombre, tipo y plan se cambian en Mantenimiento. */
    public function actualizar(Request $request, Equipo $equipo)
    {
        $this->deEstaBodega($equipo);
        $d = $request->validate(['activo' => ['required', 'boolean']]);

        return $this->intentar(fn () => $this->equipos->activar($equipo, (bool) $d['activo']), $d['activo'] ? 'Equipo activo en la bodega.' : 'Equipo retirado de la bodega.');
    }

    public function asignar(Request $request, Equipo $equipo)
    {
        $this->deEstaBodega($equipo);
        $d = $request->validate(['persona' => ['required', 'integer'], 'horometro' => ['nullable', 'numeric', 'min:0']]);
        $p = Personal::where('BODE_ID', $equipo->BODE_ID)->findOrFail($d['persona']);

        return $this->intentar(fn () => $this->equipos->asignar($equipo, $p, isset($d['horometro']) ? (float) $d['horometro'] : null), "{$equipo->EQUI_CODIGO} asignado a {$p->nombre}.");
    }

    public function entregar(Request $request, EquipoUso $uso)
    {
        $this->deEstaBodega($uso->equipo);
        $d = $request->validate(['horometro' => ['nullable', 'numeric', 'min:0']]);

        return $this->intentar(fn () => ['aviso' => $this->equipos->entregar($uso, isset($d['horometro']) ? (float) $d['horometro'] : null)],
            fn ($r) => 'Entregado.'.($r['aviso'] ? ' Mantenimiento: '.$r['aviso'] : ''));
    }

    public function falla(Request $request, Equipo $equipo)
    {
        $this->deEstaBodega($equipo);
        $d = $request->validate(['descripcion' => ['required', 'string', 'max:300'], 'grave' => ['nullable', 'boolean']]);

        return $this->intentar(fn () => ['ot' => $this->equipos->falla($equipo, $d['descripcion'], (bool) ($d['grave'] ?? false))],
            fn ($r) => 'Falla reportada.'.($r['ot'] ? " OT #{$r['ot']} creada en Mantenimiento." : ''));
    }
}
