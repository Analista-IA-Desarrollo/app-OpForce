<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Controladores\Concerns\RespuestasOperacion;
use App\Modulos\Indega\Backend\Modelos\Bloqueo;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Despacho\CamionesServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BloqueosServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Bloqueos por calidad, retiro o problema comercial (SKU, marbete o camión). Bloquear exige «indega-bloquear». */
class BloqueosControlador extends Controller
{
    use RespuestasOperacion;

    public function __construct(protected BloqueosServicio $bloqueos) {}

    public function lista(Request $request, CamionesServicio $camiones)
    {
        $b = Contexto::bodega();

        return response()->json(['bloqueos' => $this->bloqueos->lista($b), 'categorias' => BloqueosServicio::CATEGORIAS,
            'camiones' => array_map(fn ($c) => ['clave' => $c['clave'], 'etiqueta' => $c['etiqueta']], $camiones->lista($b)),
            'puedeBloquear' => $request->user()->can('indega-bloquear')]);
    }

    public function bloquear(Request $request)
    {
        $d = $request->validate(['tipo' => ['required', 'in:'.implode(',', BloqueosServicio::TIPOS)], 'valor' => ['required', 'string', 'max:80'],
            'motivo' => ['required', 'string', 'max:300'], 'categoria' => ['nullable', 'in:'.implode(',', array_keys(BloqueosServicio::CATEGORIAS))],
            'etiqueta' => ['nullable', 'string', 'max:150']]);

        return $this->intentar(function () use ($d) {
            [, $afectados] = $this->bloqueos->bloquear(Contexto::bodega(), $d['tipo'], $d['valor'], $d['motivo'], $d['categoria'] ?? 'calidad', $d['etiqueta'] ?? null);

            return ['afectados' => $afectados->count()];
        }, fn ($r) => "Bloqueado. {$r['afectados']} marbete(s) salen de la cola".($r['afectados'] ? ' (los que se estaban armando quedan en pausa).' : '.'));
    }

    public function levantar(Request $request, Bloqueo $bloqueo)
    {
        $this->deEstaBodega($bloqueo);
        $this->bloqueos->levantar($bloqueo, $request->validate(['nota' => ['nullable', 'string', 'max:300']])['nota'] ?? null);

        return response()->json(['ok' => true, 'mensaje' => 'Desbloqueado: lo detenido vuelve a su lugar en la cola.']);
    }
}
