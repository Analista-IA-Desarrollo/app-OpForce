<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Operacion\PersonalPisoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\RosterServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Usuarios (personal de piso): alta, cambios, baja y en qué familia trabaja cada armador. */
class PersonalControlador extends Controller
{
    public function __construct(protected PersonalPisoServicio $personal, protected RosterServicio $roster) {}

    protected function reglas(bool $nuevo): array
    {
        return [
            'nombre' => [$nuevo ? 'required' : 'nullable', 'string', 'max:100'],
            'cedula' => [$nuevo ? 'required' : 'nullable', 'string', 'min:3', 'max:20', 'regex:/^[0-9A-Za-z-]+$/'],
            'rol' => ['nullable', 'in:'.implode(',', Personal::ROLES)],
            'costoHora' => ['nullable', 'numeric', 'min:0'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'familiasSupervisa' => ['nullable', 'array'],
            'familiasSupervisa.*' => ['string', 'max:60'],
        ];
    }

    public function guardar(Request $request)
    {
        $d = $request->validate($this->reglas(true));
        try {
            $p = $this->personal->registrar(Contexto::bodega(), $d);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'id' => $p->PERS_ID, 'mensaje' => "{$p->nombre} quedó en el equipo. Entra a la app de piso con su cédula."]);
    }

    public function actualizar(Request $request, Personal $personal)
    {
        $this->deEstaBodega($personal);
        $this->personal->actualizar($personal, $request->validate($this->reglas(false)));

        return response()->json(['ok' => true, 'mensaje' => 'Cambios guardados.']);
    }

    public function retirar(Personal $personal)
    {
        $this->deEstaBodega($personal);
        try {
            $this->personal->retirar($personal);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'mensaje' => 'Se retiró del equipo.']);
    }

    /** Roster: poner al armador a trabajar en una familia (o quitarlo con familia = null). */
    public function familia(Request $request, Personal $personal)
    {
        $this->deEstaBodega($personal);
        $d = $request->validate(['familia' => ['nullable', 'integer'], 'motivo' => ['nullable', 'string', 'max:200']]);
        if (empty($d['familia'])) {
            $this->roster->quitar($personal);

            return response()->json(['ok' => true, 'mensaje' => "{$personal->nombre} ya no tiene familia asignada."]);
        }
        $f = Familia::where('BODE_ID', $personal->BODE_ID)->findOrFail($d['familia']);
        $this->roster->asignar($personal, $f, $d['motivo'] ?? null);

        return response()->json(['ok' => true, 'mensaje' => "{$personal->nombre} → {$f->FAMI_CODIGO}. Le llega el aviso en su celular."]);
    }

    /** Busca un tercero por cédula para completar el nombre al registrar (ya existe en OpForce). */
    public function tercero(Request $request)
    {
        $t = Tercero::where('TERC_IDENTIFICACION', trim((string) $request->query('cedula')))->first(['TERC_ID', 'TERC_NOMBRE', 'TERC_IDENTIFICACION']);
        $p = $t ? Personal::with('bodega')->where('TERC_ID', $t->TERC_ID)->first() : null;

        return response()->json(['tercero' => $t ? ['nombre' => $t->TERC_NOMBRE, 'cedula' => $t->TERC_IDENTIFICACION] : null,
            'yaEsta' => $p ? "Ya está en el equipo de {$p->bodega?->BODE_NOMBRE}." : null]);
    }

    protected function deEstaBodega(Personal $p): void
    {
        abort_unless((int) $p->BODE_ID === (int) Contexto::bodega()->BODE_ID, 404);
    }
}
