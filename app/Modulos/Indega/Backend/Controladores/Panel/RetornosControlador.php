<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Controladores\Concerns\RespuestasOperacion;
use App\Modulos\Indega\Backend\Modelos\Devolucion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Muelle\CitasServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\DevolucionesServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\EnvasesServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Regreso de ruta: devoluciones (registrar, clasificar, reportar) y envases retornables (salidas, retornos, saldo). */
class RetornosControlador extends Controller
{
    use RespuestasOperacion;

    public function __construct(protected DevolucionesServicio $devoluciones, protected EnvasesServicio $envases) {}

    public function tablero(Request $request)
    {
        $b = Contexto::bodega();

        return response()->json($this->devoluciones->tablero($b, (int) $request->query('dias', 30)) + [
            'saldos' => $this->envases->saldos($b),
            'movimientos' => $this->envases->movimientos($b),
            'envaseTipos' => ConfiguracionServicio::envases($b),
            'motivos' => DevolucionesServicio::MOTIVOS,
            'clases' => DevolucionesServicio::CLASES,
            // Camiones de regreso con su ruta, manifiesto y clientes: al elegirlo (o escribir la placa) se llena lo demás.
            'regresos' => app(CitasServicio::class)->regresos($b, 48),
        ]);
    }

    public static function reglasDevolucion(): array
    {
        return ['cita' => ['nullable', 'integer'], 'placa' => ['nullable', 'string', 'max:12'], 'ruta' => ['nullable', 'string', 'max:80'], 'camion' => ['nullable', 'string', 'max:80'], 'cliente' => ['nullable', 'string', 'max:150'],
            'lineas' => ['required', 'array', 'min:1', 'max:100'], 'lineas.*.sku' => ['required', 'string', 'max:40'], 'lineas.*.descripcion' => ['nullable', 'string', 'max:200'],
            'lineas.*.cantidad' => ['required', 'integer', 'min:1'], 'lineas.*.motivo' => ['required', 'in:'.implode(',', array_keys(DevolucionesServicio::MOTIVOS))],
            'lineas.*.marbete' => ['nullable', 'string', 'max:80'], 'lineas.*.nota' => ['nullable', 'string', 'max:300']];
    }

    public function registrar(Request $request)
    {
        $d = $request->validate(self::reglasDevolucion());

        return $this->intentar(fn () => ['n' => count($this->devoluciones->registrar(Contexto::bodega(), $d, $d['lineas']))], fn ($r) => "{$r['n']} línea(s) de devolución registradas.");
    }

    public function clasificar(Request $request, Devolucion $devolucion)
    {
        $this->deEstaBodega($devolucion);
        $d = $request->validate(['clasificacion' => ['required', 'in:'.implode(',', array_keys(DevolucionesServicio::CLASES))], 'nota' => ['nullable', 'string', 'max:300']]);
        $this->devoluciones->clasificar($devolucion, $d['clasificacion'], $d['nota'] ?? null);

        return response()->json(['ok' => true, 'mensaje' => 'Clasificada.']);
    }

    public function reportar(Request $request)
    {
        $ids = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer']])['ids'];
        $n = $this->devoluciones->reportar(Contexto::bodega(), $ids);

        return response()->json(['ok' => true, 'mensaje' => "{$n} devolución(es) marcadas como reportadas al cliente / SAP."]);
    }

    public static function reglasEnvase(): array
    {
        return ['movimiento' => ['required', 'in:'.implode(',', EnvasesServicio::MOVIMIENTOS)], 'envase' => ['required', 'string', 'max:40'], 'cantidad' => ['required', 'integer'],
            'cliente' => ['nullable', 'string', 'max:150'], 'ruta' => ['nullable', 'string', 'max:80'], 'cita' => ['nullable', 'integer'], 'placa' => ['nullable', 'string', 'max:12'], 'nota' => ['nullable', 'string', 'max:300']];
    }

    public function envase(Request $request)
    {
        $d = $request->validate(self::reglasEnvase());

        return $this->intentar(fn () => $this->envases->registrarConViaje(Contexto::bodega(), $d), 'Movimiento de envases registrado.');
    }
}
