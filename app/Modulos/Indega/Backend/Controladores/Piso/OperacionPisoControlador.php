<?php

namespace App\Modulos\Indega\Backend\Controladores\Piso;

use App\Modulos\Indega\Backend\Controladores\Concerns\RespuestasOperacion;
use App\Modulos\Indega\Backend\Controladores\Panel\InventarioControlador;
use App\Modulos\Indega\Backend\Controladores\Panel\RetornosControlador;
use App\Modulos\Indega\Backend\Modelos\Auditoria;
use App\Modulos\Indega\Backend\Modelos\Cita;
use App\Modulos\Indega\Backend\Modelos\Conteo;
use App\Modulos\Indega\Backend\Modelos\Devolucion;
use App\Modulos\Indega\Backend\Modelos\Equipo;
use App\Modulos\Indega\Backend\Modelos\EquipoUso;
use App\Modulos\Indega\Backend\Modelos\EventoPorteria;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\ManifiestoPallet;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Modelos\ReabastoTarea;
use App\Modulos\Indega\Backend\Modelos\TareaPiso;
use App\Modulos\Indega\Backend\Servicios\Despacho\AuditoriaServicio;
use App\Modulos\Indega\Backend\Servicios\Despacho\CamionesServicio;
use App\Modulos\Indega\Backend\Servicios\Despacho\ManifiestosServicio;
use App\Modulos\Indega\Backend\Servicios\Equipos\EquiposBodegaServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\AsignacionTareasServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\ConteoServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\InventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\ReabastecimientoServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\TareasPisoServicio;
use App\Modulos\Indega\Backend\Servicios\Muelle\CitasServicio;
use App\Modulos\Indega\Backend\Servicios\Muelle\PorteriaServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\EstadoServicio;
use App\Modulos\Indega\Backend\Servicios\Planeacion\CapacidadServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\DevolucionesServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\EnvasesServicio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * El día completo en las apps de piso (celular):
 *  - Supervisor › Despacho: plan de gente, patio (llamar a puerta), auditoría de la muestra, excepciones de
 *    portería, manifiestos (también despacho parcial) y equipos (asignar, entregar, fallas).
 *  - Supervisor › Retornos: clasificar devoluciones.
 *  - Supervisor › Inventario: existencias, traslados y bloqueos de stock (los ajustes son del administrador).
 *  - Patinador / cargador › Cargue: camión en puerta → lista del manifiesto → marcar cada pallet → cerrar.
 *  - Patinador › Regreso: devoluciones por cliente y conteo de envases que vuelven (de paso, al descargar).
 */
class OperacionPisoControlador extends Controller
{
    use RespuestasOperacion;

    public function __construct(
        protected CitasServicio $citas, protected ManifiestosServicio $manifiestos, protected AuditoriaServicio $auditoria,
        protected DevolucionesServicio $devoluciones, protected EnvasesServicio $envases, protected EquiposBodegaServicio $equipos,
    ) {}

    protected function yo(Request $r): Personal
    {
        return $r->attributes->get('indega.personal');
    }

    protected function soloSupervisor(Request $r): void
    {
        abort_unless($this->yo($r)->PERS_ROL === 'supervisor', 403, 'Esta acción es del supervisor.');
    }

    /** La persona hace esa función de piso (Personal::FUNCIONES); el supervisor las hace todas. */
    protected function puede(Request $r, string $funcion): void
    {
        abort_unless($this->yo($r)->hace($funcion), 403, 'Esto no es de tu cargo: pídeselo al supervisor.');
    }

    protected function mia(Request $r, Model $m): void
    {
        abort_unless((int) $m->BODE_ID === (int) $this->yo($r)->BODE_ID, 404);
    }

    /** Dueño de conteos, reabastecimientos y reubicaciones (quién la tiene, quién la cumplió). */
    protected function asig(): AsignacionTareasServicio
    {
        return app(AsignacionTareasServicio::class);
    }

    public function estado(Request $request, CapacidadServicio $capacidad, PorteriaServicio $porteria, CamionesServicio $camiones, TareasPisoServicio $tareas)
    {
        $yo = $this->yo($request);
        abort_if($yo->rol() === 'armador', 403, 'Esta pantalla no es para tu rol.');
        $b = $yo->bodega;
        $sup = $yo->rol() === 'supervisor';
        $lista = $camiones->lista($b);
        // Cada rol recibe solo lo suyo (Personal::FUNCIONES); el supervisor, todo.
        $d = ['ahora' => (int) now()->getTimestampMs(), 'rol' => $yo->rol(), 'funciones' => $yo->funciones(),
            'envaseTipos' => ConfiguracionServicio::envases($b), 'motivos' => DevolucionesServicio::MOTIVOS, 'clases' => DevolucionesServicio::CLASES,
            'erroresAuditoria' => AuditoriaServicio::ERRORES,
            'placas' => $this->citas->placasConocidas($b, $lista),
            'camiones' => array_map(fn ($c) => ['clave' => $c['clave'], 'etiqueta' => $c['etiqueta'], 'rutaCorta' => $c['rutaCorta'], 'placa' => $c['placa']], $lista)];
        if ($yo->hace('cargue')) {
            $d['cargue'] = $this->manifiestos->paraCargue($b);
        }
        if ($yo->hace('retornos')) {
            $d['regresos'] = $this->citas->regresos($b, 24);
            $d['devoluciones'] = array_values(array_filter($this->devoluciones->tablero($b, 7)['devoluciones'], fn ($x) => ! $x['clasificacion']));
        }
        if ($yo->hace('mover')) {
            // Reabastecer el picking y llevar lo que otro rol dejó fuera de su lugar.
            $d['reabasto'] = $this->asig()->anotar('reabasto', app(ReabastecimientoServicio::class)->tareasPendientes($b), $yo);
        }
        if ($yo->hace('mover') || $yo->hace('conteo')) {
            $d['tareas'] = $this->asig()->anotar('tarea', $tareas->pendientes($b), $yo);
        }
        if ($yo->hace('conteo')) {
            // Conteos cíclicos (ciegos: sin lo que dice el sistema).
            $d['conteos'] = $this->asig()->anotar('conteo', app(ConteoServicio::class)->paraContar($b), $yo);
        }
        // Lo que lleva hecho en el turno (tareas de mover y conteos), y en el supervisor, el de cada persona.
        $porPersona = $this->asig()->resumen($b);
        $d['miTurno'] = $porPersona[$yo->PERS_ID] ?? null;
        if ($yo->hace('despacho')) {
            $manis = collect($this->manifiestos->lista($b))->keyBy('camion');
            $porCamion = $camiones->marbetesPorCamion($b);
            $d += [
                'patio' => $this->citas->fila($b)->all(),
                'enPuerta' => $this->citas->enPuerta($b)->all(),
                'puertas' => $this->citas->puertas($b),
                'auditoria' => $this->auditoria->pendientes($b),
                'porteria' => $porteria->tablero($b, 20)['excepciones'],
                'despacho' => array_values(array_filter(array_map(fn ($c) => $c + ['manifiesto' => $manis[$c['clave']] ?? null,
                    'impedimentos' => isset($manis[$c['clave']]) ? [] : $this->manifiestos->impedimentos($b, $c['clave'], false, $porCamion[$c['clave']] ?? collect())], $lista),
                    fn ($c) => $c['listos'] > 0)),
            ];
        }
        if ($sup) {
            $d += [
                'plan' => $capacidad->plan($b),
                'equipos' => $this->equipos->lista($b),
                'personal' => Personal::with('tercero')->where('BODE_ID', $b->BODE_ID)->where('PERS_ACTIVO', true)->get()
                    ->map(fn ($p) => ['id' => $p->PERS_ID, 'name' => $p->nombre, 'rol' => $p->PERS_ROL, 'cargo' => Personal::CARGOS[$p->rol()] ?? $p->rol(),
                        'funciones' => $p->rol() === 'supervisor' ? [] : $p->funciones(), 'turno' => $porPersona[$p->PERS_ID] ?? null])->sortBy('name')->values(),
                'asignacion' => AsignacionTareasServicio::activo(),
            ];
        }

        return response()->json($d);
    }

    // ─── Supervisor ───────────────────────────────────────────────────────

    public function llegada(Request $request)
    {
        $this->puede($request, 'despacho');
        $d = $request->validate(['placa' => ['nullable', 'string', 'max:12'], 'camion' => ['nullable', 'string', 'max:80']]);

        return $this->intentar(function () use ($request, $d) {
            [$c, $como, $sinCita] = $this->citas->llegada($this->yo($request)->bodega, $d['placa'] ?? null, $d['camion'] ?? null);

            return ['como' => $como, 'texto' => CitasServicio::mensajeLlegada($c, $como, $sinCita)];
        }, fn ($r) => $r['texto']);
    }

    public function puerta(Request $request, Cita $cita)
    {
        $this->puede($request, 'despacho');
        $this->mia($request, $cita);
        $d = $request->validate(['puerta' => ['nullable', 'string', 'max:60']]);

        return $this->intentar(fn () => ['avisoT2' => $this->citas->pasarAPuerta($cita, $d['puerta'] ?? null)], fn ($r) => "{$cita->CITA_ETIQUETA} a puerta.".($r['avisoT2'] ? ' '.$r['avisoT2'] : ''));
    }

    public function auditar(Request $request, Marbete $marbete)
    {
        $this->puede($request, 'despacho');
        $this->mia($request, $marbete);
        $d = $request->validate(['errores' => ['nullable', 'array', 'max:20'], 'errores.*.tipo' => ['required', 'in:'.implode(',', array_keys(AuditoriaServicio::ERRORES))],
            'errores.*.sku' => ['nullable', 'string', 'max:40'], 'errores.*.cantidad' => ['nullable', 'integer'], 'nota' => ['nullable', 'string', 'max:300']]);

        return $this->intentar(fn () => ['resultado' => $this->auditoria->registrar($marbete, $d['errores'] ?? [], $d['nota'] ?? null, $this->yo($request))->AUDI_RESULTADO],
            fn ($r) => $r['resultado'] === 'ok' ? "✓ {$marbete->MARB_CODIGO} OK." : "{$marbete->MARB_CODIGO}: error registrado. Corrígelo antes de cargar.");
    }

    public function corregirAuditoria(Request $request, Auditoria $auditoria)
    {
        $this->puede($request, 'despacho');
        $this->mia($request, $auditoria);
        $this->auditoria->corregir($auditoria);

        return response()->json(['ok' => true, 'mensaje' => 'Corregido: ya se puede cargar.']);
    }

    public function lectura(Request $request, PorteriaServicio $porteria, EventoPorteria $evento)
    {
        $this->puede($request, 'despacho');
        $this->mia($request, $evento);
        $d = $request->validate(['accion' => ['required', 'in:confirmar,descartar'], 'placa' => ['nullable', 'string', 'max:12']]);
        if ($d['accion'] === 'descartar') {
            $porteria->descartar($evento);

            return response()->json(['ok' => true, 'mensaje' => 'Lectura descartada.']);
        }

        return $this->intentar(fn () => $porteria->corregir($evento, $d['placa'] ?? null), 'Lectura confirmada.');
    }

    public function manifiesto(Request $request)
    {
        $this->puede($request, 'despacho');
        $d = $request->validate(['camion' => ['required', 'string', 'max:80'], 'parcial' => ['nullable', 'boolean'], 'motivoParcial' => ['nullable', 'string', 'max:300']]);

        return $this->intentar(fn () => ['id' => $this->manifiestos->generar($this->yo($request)->bodega, $d['camion'], $d)->MANI_ID], 'Manifiesto generado.');
    }

    public function clasificar(Request $request, Devolucion $devolucion)
    {
        $this->puede($request, 'retornos');
        $this->mia($request, $devolucion);
        $d = $request->validate(['clasificacion' => ['required', 'in:'.implode(',', array_keys(DevolucionesServicio::CLASES))]]);
        $this->devoluciones->clasificar($devolucion, $d['clasificacion']);

        return response()->json(['ok' => true, 'mensaje' => 'Clasificada.']);
    }

    public function asignarEquipo(Request $request, Equipo $equipo)
    {
        $this->soloSupervisor($request);
        $this->mia($request, $equipo);
        $d = $request->validate(['persona' => ['required', 'integer'], 'horometro' => ['nullable', 'numeric', 'min:0']]);
        $p = Personal::where('BODE_ID', $equipo->BODE_ID)->findOrFail($d['persona']);

        return $this->intentar(fn () => $this->equipos->asignar($equipo, $p, isset($d['horometro']) ? (float) $d['horometro'] : null), "{$equipo->EQUI_CODIGO} → {$p->nombre}.");
    }

    public function entregarEquipo(Request $request, EquipoUso $uso)
    {
        $this->soloSupervisor($request);
        $this->mia($request, $uso->equipo);
        $d = $request->validate(['horometro' => ['nullable', 'numeric', 'min:0']]);

        return $this->intentar(fn () => ['aviso' => $this->equipos->entregar($uso, isset($d['horometro']) ? (float) $d['horometro'] : null)],
            fn ($r) => 'Entregado.'.($r['aviso'] ? ' '.$r['aviso'] : ''));
    }

    public function fallaEquipo(Request $request, Equipo $equipo)
    {
        $this->soloSupervisor($request);
        $this->mia($request, $equipo);
        $d = $request->validate(['descripcion' => ['required', 'string', 'max:300'], 'grave' => ['nullable', 'boolean']]);

        return $this->intentar(fn () => ['ot' => $this->equipos->falla($equipo, $d['descripcion'], (bool) ($d['grave'] ?? false))],
            fn ($r) => 'Falla reportada.'.($r['ot'] ? " OT #{$r['ot']} en Mantenimiento." : ''));
    }

    // ─── Patinador / cargador (y supervisor) ──────────────────────────────

    public function pallet(Request $request, ManifiestoPallet $pallet)
    {
        $this->puede($request, 'cargue');
        $this->mia($request, $pallet->manifiesto);

        return $this->intentar(fn () => $this->manifiestos->marcarPallet($pallet, $request->boolean('cargado', true)), $request->boolean('cargado', true) ? '✓ Cargado.' : 'Desmarcado.');
    }

    public function crossdock(Request $request, Manifiesto $manifiesto)
    {
        $this->puede($request, 'cargue');
        $this->mia($request, $manifiesto);
        $d = $request->validate(['descripcion' => ['required', 'string', 'max:200'], 'unidades' => ['nullable', 'integer', 'min:0'], 'cliente' => ['nullable', 'string', 'max:150']]);

        return $this->intentar(fn () => $this->manifiestos->agregarCrossdock($manifiesto, $d['descripcion'], (int) ($d['unidades'] ?? 0), $d['cliente'] ?? null), 'Pallet cross-dock agregado.');
    }

    public function firmar(Request $request, Manifiesto $manifiesto)
    {
        $this->puede($request, 'cargue');
        $this->mia($request, $manifiesto);
        $d = $request->validate(['conductor' => ['required', 'string', 'max:150'], 'sellos' => ['nullable', 'string', 'max:200']]);

        return $this->intentar(fn () => $this->manifiestos->firmar($manifiesto, $d['conductor'], $d['sellos'] ?? null), 'Firmado por el conductor.');
    }

    public function cerrar(Request $request, Manifiesto $manifiesto)
    {
        $this->puede($request, 'cargue');
        $this->mia($request, $manifiesto);

        return $this->intentar(fn () => $this->manifiestos->cerrar($manifiesto), fn ($r) => '✓ Cargue cerrado.'.(! empty($r['avisoT2']) ? ' '.$r['avisoT2'] : ' Salida marcada en el Cargue T2.'));
    }

    public function devolucion(Request $request)
    {
        $this->puede($request, 'retornos');
        $d = $request->validate(RetornosControlador::reglasDevolucion());

        return $this->intentar(fn () => ['n' => count($this->devoluciones->registrar($this->yo($request)->bodega, $d, $d['lineas']))], fn ($r) => "{$r['n']} línea(s) registradas.");
    }

    public function envase(Request $request)
    {
        $this->puede($request, 'retornos');
        $d = $request->validate(RetornosControlador::reglasEnvase());
        abort_if($d['movimiento'] === 'ajuste', 403, 'Los ajustes de envases se hacen en el panel.');

        return $this->intentar(fn () => $this->envases->registrarConViaje($this->yo($request)->bodega, $d), 'Envases registrados.');
    }

    // ─── Inventario (WMS fase 1): el supervisor consulta, traslada y bloquea ──────────────────

    public function existencias(Request $request, InventarioServicio $inv)
    {
        $this->puede($request, 'inventario');
        $b = $this->yo($request)->bodega;

        return response()->json($inv->existencias($b, (string) $request->query('q', '')) + ['motivos' => InventarioServicio::motivos($b)]);
    }

    public function moverInventario(Request $request, InventarioServicio $inv)
    {
        $this->puede($request, 'inventario');
        $d = $request->validate(InventarioControlador::reglasMovimiento());
        abort_unless(in_array($d['tipo'], ['traslado', 'bloqueo', 'desbloqueo'], true), 403, 'Los ajustes de inventario los hace el administrador.');
        $b = $this->yo($request)->bodega;
        $d['sku'] = InventarioServicio::resolverSku($b, $d['sku']);

        return InventarioControlador::responder($inv->mover($b, ['cantidad' => InventarioControlador::cantidadDe($b, $d)] + $d));
    }

    // ─── Reabastecimiento: bajar de la reserva a la posición de picking ──────

    public function reabastoHecha(Request $request, ReabastoTarea $tarea, ReabastecimientoServicio $r)
    {
        $this->puede($request, 'mover');
        $this->mia($request, $tarea);
        $d = $request->validate(['cajas' => ['nullable', 'integer', 'min:0', 'max:1000000'], 'unidades' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'desde' => ['nullable', 'string', 'max:60'], 'hacia' => ['nullable', 'string', 'max:60']]);
        $cant = InventarioControlador::cantidadDe($this->yo($request)->bodega, $d + ['sku' => $tarea->RETA_SKU]);

        return $this->intentar(function () use ($r, $tarea, $cant, $d, $request) {
            $this->asig()->reclamar('reabasto', $tarea, $this->yo($request));

            return $r->completar($tarea, $cant, $d['desde'] ?? null, $d['hacia'] ?? null);
        }, fn ($x) => $x['repetido'] ? 'Esa tarea ya estaba registrada.' : 'Listo: quedó en la posición.');
    }

    public function reabastoCancelar(Request $request, ReabastoTarea $tarea, ReabastecimientoServicio $r)
    {
        $this->puede($request, 'mover');
        $this->mia($request, $tarea);
        $d = $request->validate(['motivo' => ['required', 'string', 'max:200']]);

        return $this->intentar(function () use ($r, $tarea, $d, $request) {
            $this->asig()->verificar($tarea, $this->yo($request));
            $r->cancelar($tarea, $d['motivo']);
        }, 'Tarea cancelada.');
    }

    // ─── Conteos cíclicos (ciegos) ──────────────────────────────────────────

    public function conteoContar(Request $request, Conteo $conteo, ConteoServicio $c)
    {
        $this->puede($request, 'conteo');
        $this->mia($request, $conteo);
        $d = $request->validate(InventarioControlador::reglasCantidadConteo() + ['ubicacion' => ['nullable', 'string', 'max:60']]);

        return $this->intentar(function () use ($c, $conteo, $d, $request) {
            $this->asig()->reclamar('conteo', $conteo, $this->yo($request));

            return $c->contar($conteo, InventarioControlador::unidadesConteo($this->yo($request)->bodega, $conteo->COCI_SKU, $d), $d['ubicacion'] ?? null);
        }, fn ($x) => InventarioControlador::mensajeConteo($x));
    }

    public function conteoHallazgo(Request $request, ConteoServicio $c)
    {
        $this->puede($request, 'conteo');
        $d = $request->validate(InventarioControlador::reglasCantidadConteo() + ['ubicacion' => ['required', 'string', 'max:60'], 'sku' => ['required', 'string', 'max:40'],
            'lote' => ['nullable', 'string', 'max:60']]);
        $b = $this->yo($request)->bodega;

        return $this->intentar(function () use ($c, $b, $d, $request) {
            $x = $c->hallazgo($b, $d['ubicacion'], $d['sku'], $d['lote'] ?? null, InventarioControlador::unidadesConteo($b, InventarioServicio::resolverSku($b, $d['sku']), $d));
            if (! empty($x['id']) && ($nuevo = Conteo::find($x['id']))) {
                $this->asig()->reclamar('conteo', $nuevo, $this->yo($request));
            }

            return $x;
        }, fn ($x) => InventarioControlador::mensajeConteo($x));
    }

    public function conteoCancelar(Request $request, Conteo $conteo, ConteoServicio $c)
    {
        $this->puede($request, 'conteo');
        $this->mia($request, $conteo);
        $d = $request->validate(['motivo' => ['required', 'string', 'max:200']]);

        return $this->intentar(function () use ($c, $conteo, $d, $request) {
            $this->asig()->verificar($conteo, $this->yo($request));
            $c->cancelar($conteo, $d['motivo']);
        }, 'Conteo cancelado.');
    }

    /** App de los roles que no tienen una propia (contador, auditor, retornos, montacarguista): sus pestañas salen de su rol. */
    public function puesto(Request $request, EstadoServicio $estado)
    {
        $p = $this->yo($request);
        if (in_array($p->rol(), ['armador', 'supervisor', 'patinador'], true)) {
            return redirect()->route('indega.piso.inicio');
        }

        return view('indega::nativo.piso.puesto', ['p' => $p, 'estadoInicial' => ['ahora' => (int) now()->getTimestampMs(), 'yo' => $p->paraVista() + ['cargo' => Personal::CARGOS[$p->rol()] ?? $p->rol()],
            'bodega' => $estado->bodega($p->bodega)]]);
    }

    // ─── Tareas entre roles (reubicar) ────────────────────────────────────

    /** El contador (o el supervisor) reporta producto fuera de su lugar: tarea de reubicar para el patinador. */
    public function tareaReportar(Request $request, TareasPisoServicio $t)
    {
        $this->puede($request, 'conteo');
        $d = $request->validate(['desde' => ['required', 'string', 'max:80'], 'hacia' => ['nullable', 'string', 'max:80'], 'sku' => ['required', 'string', 'max:40'],
            'cajas' => ['nullable', 'integer', 'min:0'], 'unidades' => ['nullable', 'integer', 'min:0'], 'nota' => ['nullable', 'string', 'max:200']]);
        $b = $this->yo($request)->bodega;

        return $this->intentar(function () use ($t, $b, $d) {
            $x = $t->reportar($b, $d['desde'], $d['sku'], InventarioControlador::unidadesConteo($b, InventarioServicio::resolverSku($b, $d['sku']), $d), $d['hacia'] ?? null, $d['nota'] ?? null);

            return ['id' => $x->TAPI_ID, 'hacia' => $x->TAPI_HACIA];
        }, fn ($x) => "Listo: el patinador lo llevará a {$x['hacia']}.");
    }

    public function tareaHecha(Request $request, TareaPiso $tarea, TareasPisoServicio $t)
    {
        $this->puede($request, 'mover');
        $this->mia($request, $tarea);
        $d = $request->validate(['desde' => ['nullable', 'string', 'max:80'], 'hacia' => ['nullable', 'string', 'max:80'],
            'cajas' => ['nullable', 'integer', 'min:0'], 'unidades' => ['nullable', 'integer', 'min:0']]);
        $b = $this->yo($request)->bodega;
        $cant = ($d['cajas'] ?? null) === null && ($d['unidades'] ?? null) === null ? null : InventarioControlador::unidadesConteo($b, $tarea->TAPI_SKU, $d);

        return $this->intentar(function () use ($t, $tarea, $cant, $d, $request) {
            $this->asig()->reclamar('tarea', $tarea, $this->yo($request));

            return $t->hacer($tarea, $cant, $d['desde'] ?? null, $d['hacia'] ?? null);
        }, fn ($r) => $r['repetido'] ? 'Esa tarea ya estaba hecha.' : "Listo, quedó en {$tarea->TAPI_HACIA}.".($r['conteo'] ? ' El contador confirmará el destino.' : ''));
    }

    public function tareaCancelar(Request $request, TareaPiso $tarea, TareasPisoServicio $t)
    {
        $this->puede($request, 'mover');
        $this->mia($request, $tarea);
        $d = $request->validate(['motivo' => ['required', 'string', 'max:200']]);

        return $this->intentar(function () use ($t, $tarea, $d, $request) {
            $this->asig()->verificar($tarea, $this->yo($request));
            $t->cancelar($tarea, $d['motivo']);
        }, 'Tarea cancelada.');
    }

    // ─── Dueño de las tareas: tomar, soltar y (supervisor) asignar ─────────

    /**
     * {accion: tomar|soltar|asignar, tipo: conteo|reabasto|tarea, ids: [..], persona: id|null}.
     * Tomar y soltar los hace quien cumple la tarea; asignar (o pasar a otra persona, o dejarla libre), el supervisor.
     */
    public function asignacion(Request $request)
    {
        $d = $request->validate(['accion' => ['required', 'in:tomar,soltar,asignar'], 'tipo' => ['required', 'in:'.implode(',', array_keys(AsignacionTareasServicio::TIPOS))],
            'ids' => ['required', 'array', 'min:1', 'max:300'], 'ids.*' => ['integer'], 'persona' => ['nullable', 'integer']], [
                'ids.required' => 'Elige al menos una tarea.', 'accion.in' => 'Acción no válida.', 'tipo.in' => 'Tipo de tarea no válido.']);
        abort_unless(AsignacionTareasServicio::activo(), 409, 'Falta actualizar la base de datos para asignar tareas. Avisa a soporte.');
        $yo = $this->yo($request);
        if ($d['accion'] === 'asignar') {
            $this->soloSupervisor($request);
            $p = isset($d['persona']) ? Personal::with('tercero')->where('BODE_ID', $yo->BODE_ID)->find($d['persona']) : null;
            abort_if(isset($d['persona']) && ! $p, 404, 'No se encontró esa persona en esta bodega.');

            return $this->intentar(fn () => ['n' => $this->asig()->asignar($yo->bodega, $d['tipo'], $d['ids'], $p)],
                fn ($r) => $p ? ($r['n'] === 1 ? "Asignada a {$p->nombre}." : "{$r['n']} tareas asignadas a {$p->nombre}.") : 'Quedó libre: la puede tomar cualquiera.');
        }
        if ($d['accion'] === 'tomar') {
            return $this->intentar(fn () => ['n' => $this->asig()->tomar($yo, $d['tipo'], $d['ids'])],
                fn ($r) => $r['n'] === 1 ? 'Es tuya: nadie más la ve.' : "Tomaste {$r['n']}: nadie más las ve.");
        }

        return $this->intentar(fn () => ['n' => $this->asig()->soltar($yo, $d['tipo'], $d['ids'])],
            fn ($r) => $r['n'] ? 'La soltaste: vuelve a la lista de todos.' : 'No tenías esa tarea.');
    }
}
