<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Controladores\Concerns\RespuestasOperacion;
use App\Modulos\Indega\Backend\Modelos\Auditoria;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\ManifiestoPallet;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Despacho\AuditoriaServicio;
use App\Modulos\Indega\Backend\Servicios\Despacho\CamionesServicio;
use App\Modulos\Indega\Backend\Servicios\Despacho\ManifiestosServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\EnvasesServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Despacho: camiones del turno, auditoría de pallets, manifiestos (remisión), cargue y cross-dock. */
class DespachoControlador extends Controller
{
    use RespuestasOperacion;

    public function __construct(protected ManifiestosServicio $manifiestos, protected AuditoriaServicio $auditoria, protected CamionesServicio $camiones) {}

    public function tablero()
    {
        $b = Contexto::bodega();
        $manis = collect($this->manifiestos->lista($b))->keyBy('camion');
        $porCamion = $this->camiones->marbetesPorCamion($b);
        $lista = $this->camiones->lista($b);
        // Lo que se llena solo en el manifiesto: el cliente de los envases (última salida de esa ruta).
        $clientes = app(EnvasesServicio::class)->ultimoClientePorRuta($b, array_map(fn ($c) => $c['rutaCorta'] ?? $c['ruta'], $lista));
        $camiones = array_map(fn ($c) => $c + ['manifiesto' => $manis[$c['clave']] ?? null,
            'impedimentos' => isset($manis[$c['clave']]) ? [] : $this->manifiestos->impedimentos($b, $c['clave'], false, $porCamion[$c['clave']] ?? collect()),
            'clienteEnvases' => $clientes[$c['rutaCorta'] ?? $c['ruta'] ?? ''] ?? null], $lista);

        return response()->json([
            'camiones' => $camiones,
            'manifiestos' => $manis->values()->all(),
            'auditoria' => $this->auditoria->pendientes($b),
            'erroresAuditoria' => AuditoriaServicio::ERRORES,
            'envaseTipos' => ConfiguracionServicio::envases($b),
        ]);
    }

    public function generar(Request $request)
    {
        $d = $request->validate(['camion' => ['required', 'string', 'max:80'], 'parcial' => ['nullable', 'boolean'], 'motivoParcial' => ['nullable', 'string', 'max:300'],
            'sellos' => ['nullable', 'string', 'max:200'], 'envases' => ['nullable', 'array', 'max:30'], 'envases.*.envase' => ['required', 'string', 'max:40'],
            'envases.*.cantidad' => ['required', 'integer', 'min:1'], 'envases.*.cliente' => ['nullable', 'string', 'max:150']]);

        return $this->intentar(fn () => ['id' => $this->manifiestos->generar(Contexto::bodega(), $d['camion'], $d)->MANI_ID],
            fn ($r) => 'Manifiesto generado.');
    }

    /** El camión por dentro: posición de cada pallet, su estado y el orden de cargue (Despacho y Operación en vivo). */
    public function camion(Request $request)
    {
        $d = $request->validate(['clave' => ['required', 'string', 'max:80']]);

        return response()->json($this->manifiestos->planoCamion(Contexto::bodega(), $d['clave']));
    }

    public function ver(Manifiesto $manifiesto)
    {
        $this->deEstaBodega($manifiesto);

        return response()->json($this->manifiestos->vista($manifiesto, true));
    }

    /** Remisión / manifiesto para imprimir o guardar como PDF. */
    public function imprimir(Manifiesto $manifiesto)
    {
        $this->deEstaBodega($manifiesto);

        return view('indega::nativo.documentos.manifiesto', ['m' => $this->manifiestos->vista($manifiesto, true), 'bodega' => Contexto::bodega()]);
    }

    public function crossdock(Request $request, Manifiesto $manifiesto)
    {
        $this->deEstaBodega($manifiesto);
        $d = $request->validate(['descripcion' => ['required', 'string', 'max:200'], 'unidades' => ['nullable', 'integer', 'min:0'], 'cliente' => ['nullable', 'string', 'max:150']]);

        return $this->intentar(fn () => $this->manifiestos->agregarCrossdock($manifiesto, $d['descripcion'], (int) ($d['unidades'] ?? 0), $d['cliente'] ?? null), 'Pallet cross-dock agregado.');
    }

    public function pallet(Request $request, ManifiestoPallet $pallet)
    {
        $this->deEstaBodega($pallet->manifiesto);

        return $this->intentar(fn () => $this->manifiestos->marcarPallet($pallet, $request->boolean('cargado', true)), 'Listo.');
    }

    public function firmar(Request $request, Manifiesto $manifiesto)
    {
        $this->deEstaBodega($manifiesto);
        $d = $request->validate(['conductor' => ['required', 'string', 'max:150'], 'sellos' => ['nullable', 'string', 'max:200']]);

        return $this->intentar(fn () => $this->manifiestos->firmar($manifiesto, $d['conductor'], $d['sellos'] ?? null), 'Firmado.');
    }

    public function cerrar(Manifiesto $manifiesto)
    {
        $this->deEstaBodega($manifiesto);

        return $this->intentar(fn () => $this->manifiestos->cerrar($manifiesto), fn ($r) => 'Cargue cerrado.'.(! empty($r['avisoT2']) ? ' Cargue T2: '.$r['avisoT2'] : ' Salida registrada en el Cargue T2.'));
    }

    public function anular(Request $request, Manifiesto $manifiesto)
    {
        $this->deEstaBodega($manifiesto);
        $d = $request->validate(['motivo' => ['required', 'string', 'max:200']]);

        return $this->intentar(fn () => $this->manifiestos->anular($manifiesto, $d['motivo']), 'Manifiesto anulado.');
    }

    public function auditar(Request $request, Marbete $marbete)
    {
        $this->deEstaBodega($marbete);
        $d = $request->validate(['errores' => ['nullable', 'array', 'max:20'], 'errores.*.tipo' => ['required', 'in:'.implode(',', array_keys(AuditoriaServicio::ERRORES))],
            'errores.*.sku' => ['nullable', 'string', 'max:40'], 'errores.*.cantidad' => ['nullable', 'integer'], 'errores.*.nota' => ['nullable', 'string', 'max:200'],
            'nota' => ['nullable', 'string', 'max:300']]);

        return $this->intentar(fn () => ['resultado' => $this->auditoria->registrar($marbete, $d['errores'] ?? [], $d['nota'] ?? null)->AUDI_RESULTADO],
            fn ($r) => $r['resultado'] === 'ok' ? "✓ {$marbete->MARB_CODIGO} auditado: OK." : "{$marbete->MARB_CODIGO} con error: corrígelo antes de cargar.");
    }

    public function corregirAuditoria(Auditoria $auditoria)
    {
        $this->deEstaBodega($auditoria);
        $this->auditoria->corregir($auditoria);

        return response()->json(['ok' => true, 'mensaje' => 'Pallet corregido: ya se puede cargar.']);
    }
}
