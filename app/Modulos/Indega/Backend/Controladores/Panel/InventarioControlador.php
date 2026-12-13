<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Controladores\Concerns\RespuestasOperacion;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Conteo;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Kardex;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\ReabastoPunto;
use App\Modulos\Indega\Backend\Modelos\ReabastoTarea;
use App\Modulos\Indega\Backend\Modelos\TareaPiso;
use App\Modulos\Indega\Backend\Modelos\Ubicacion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Inventario\ConteoServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\InventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\MaestrosInventarioServicio as M;
use App\Modulos\Indega\Backend\Servicios\Inventario\MarbetesInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\ReabastecimientoServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\ReglasInventario;
use App\Modulos\Indega\Backend\Servicios\Inventario\SapInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\TareasPisoServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\UbicacionSugeridaServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Exception;

/**
 * Inventario del WMS (fase 1): existencias, kardex, movimientos (traslado, ajuste, bloqueo), ubicaciones,
 * productos y carga inicial. Traslados y bloqueos: quien opera (indega-operar). Ajustes, carga inicial y los
 * maestros: el administrador (indega-inventario), como en la especificación (decisión 6).
 */
class InventarioControlador extends Controller
{
    use RespuestasOperacion;

    public function __construct(protected InventarioServicio $inv, protected M $maestros) {}

    public function resumen(Request $request)
    {
        $b = Contexto::bodega();

        return response()->json([
            'puedeAdmin' => $request->user()->can('indega-inventario'),
            'puedeMover' => $request->user()->can('indega-operar'),
            'motivos' => InventarioServicio::motivos($b),
            'tipos' => Kardex::TIPOS,
            'tiposUbicacion' => Ubicacion::TIPOS,
            'ubicaciones' => Ubicacion::where('BODE_ID', $b->BODE_ID)->count(),
            'productos' => MaestroProducto::where('BODE_ID', $b->BODE_ID)->count(),
            'reabastoPendientes' => app(ReabastecimientoServicio::class)->pendientes($b),
            'conteosPendientes' => app(ConteoServicio::class)->pendientes($b),
            'ubicarPendientes' => count(app(UbicacionSugeridaServicio::class)->porUbicar($b)),
            'familias' => Familia::where('BODE_ID', $b->BODE_ID)->orderBy('FAMI_CODIGO')->get(['FAMI_ID', 'FAMI_CODIGO'])->map(fn ($f) => ['id' => $f->FAMI_ID, 'code' => $f->FAMI_CODIGO])->values(),
        ]);
    }

    public function existencias(Request $request)
    {
        return response()->json($this->inv->existencias(Contexto::bodega(), (string) $request->query('q', '')));
    }

    public function kardex(Request $request)
    {
        $f = $request->validate(['sku' => ['nullable', 'string', 'max:30'], 'ubicacion' => ['nullable', 'string', 'max:50'], 'tipo' => ['nullable', Rule::in(array_keys(Kardex::TIPOS))],
            'desde' => ['nullable', 'date_format:Y-m-d'], 'hasta' => ['nullable', 'date_format:Y-m-d'], 'usuario' => ['nullable', 'string', 'max:60']]);

        return response()->json(['movimientos' => $this->inv->kardex(Contexto::bodega(), $f)]);
    }

    public function ubicaciones(Request $request)
    {
        $b = Contexto::bodega();
        $q = trim((string) $request->query('q', ''));
        $c = Ubicacion::with('familia')->where('BODE_ID', $b->BODE_ID)->when($q !== '', fn ($w) => $w->where('UBIC_CODIGO', 'like', mb_strtoupper(ReglasInventario::leerQr($q) ?? $q).'%'));
        $conStock = DB::table('IDG_STOCK')->where('BODE_ID', $b->BODE_ID)->selectRaw('"UBIC_ID", count(*) as n, sum("STOC_CANTIDAD") as u')->groupBy('UBIC_ID')->get()->keyBy('UBIC_ID');

        return response()->json(['total' => (clone $c)->count(), 'ubicaciones' => $c->orderBy('UBIC_CODIGO')->limit(1000)->get()
            ->map(fn ($u) => $u->paraVista() + ['saldos' => (int) ($conStock[$u->UBIC_ID]->n ?? 0), 'unidades' => (int) ($conStock[$u->UBIC_ID]->u ?? 0)])->values()]);
    }

    public function productos(Request $request)
    {
        return response()->json($this->maestros->productos(Contexto::bodega(), (string) $request->query('q', '')));
    }

    // ─── Movimientos ────────────────────────────────────────────────────────

    /** Cantidad en unidades: «cantidad» directa, o cajas × unidades por caja + sueltas. */
    public static function cantidadDe(Bodega $b, array $d): ?int
    {
        if (isset($d['cantidad']) && $d['cantidad'] !== null && $d['cantidad'] !== '') {
            return (int) $d['cantidad'];
        }
        $cajas = (int) ($d['cajas'] ?? 0);
        $un = (int) ($d['unidades'] ?? 0);
        if ($cajas) {
            $p = MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', InventarioServicio::normSku($d['sku'] ?? ''))->first();
            $conv = $p?->conversiones() ?? [];
            $f = $conv['CJ'] ?? $conv['PAQ'] ?? null;
            if (! $f) {
                return null;
            }

            return $cajas * $f + $un;
        }

        return $un ?: null;
    }

    public static function reglasMovimiento(): array
    {
        return ['clave' => ['required', 'string', 'max:120'], 'tipo' => ['required', Rule::in(['ajuste_entrada', 'ajuste_salida', 'traslado', 'bloqueo', 'desbloqueo'])],
            'sku' => ['required', 'string', 'max:30'], 'cantidad' => ['nullable', 'integer', 'min:1', 'max:1000000000'], 'cajas' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'unidades' => ['nullable', 'integer', 'min:0', 'max:1000000000'], 'lote' => ['nullable', 'string', 'max:60'], 'vence' => ['nullable', 'date_format:Y-m-d'],
            'desde' => ['nullable', 'string', 'max:50'], 'hacia' => ['nullable', 'string', 'max:50'], 'motivo' => ['nullable', 'string', 'max:200']];
    }

    public function mover(Request $request)
    {
        $d = $request->validate(self::reglasMovimiento());
        if (str_starts_with($d['tipo'], 'ajuste') && ! $request->user()->can('indega-inventario')) {
            return response()->json(['ok' => false, 'message' => 'Solo el administrador hace ajustes de inventario.'], 403);
        }
        $b = Contexto::bodega();
        $d['sku'] = InventarioServicio::resolverSku($b, $d['sku']);

        return self::responder($this->inv->mover($b, ['cantidad' => self::cantidadDe($b, $d)] + $d));
    }

    public static function responder(array $r)
    {
        if (! $r['ok']) {
            return response()->json(['ok' => false, 'error' => $r['error'], 'message' => $r['mensaje'], 'disponible' => $r['disponible'] ?? null], 422);
        }

        return response()->json($r + ['mensaje' => $r['repetido'] ? 'Ese movimiento ya estaba registrado.' : 'Movimiento registrado.']);
    }

    public function verificar()
    {
        $dif = $this->inv->verificarKardex(Contexto::bodega());

        return response()->json(['ok' => ! $dif, 'diferencias' => $dif, 'mensaje' => $dif ? count($dif).' diferencia(s) entre el kardex y el stock.' : 'El kardex cuadra con el stock: 0 diferencias.']);
    }

    /** Vuelve a cuadrar con el inventario los marbetes vivos y recientes (lo que no se pudo descontar entra ahora). */
    public function recalcularMarbetes(MarbetesInventarioServicio $s)
    {
        $r = $s->recalcular(Contexto::bodega());

        return response()->json(['ok' => true, 'mensaje' => "Marbetes revisados: {$r['marbetes']} · {$r['movimientos']} movimiento(s)"
            .($r['pendientes'] ? " · {$r['pendientes']} producto(s) sin unidades por caja (sube el maestro)" : '').'.'] + $r);
    }

    public function motivos(Request $request)
    {
        $d = $request->validate(['motivos' => ['present', 'array', 'max:40'], 'motivos.*' => ['nullable', 'string', 'max:80']]);
        $l = $this->inv->guardarMotivos(Contexto::bodega(), $d['motivos']);

        return response()->json(['ok' => true, 'mensaje' => 'Motivos guardados ('.count($l).').', 'motivos' => $l]);
    }

    // ─── Ubicaciones ───────────────────────────────────────────────────────

    protected function reglasUbicacion(): array
    {
        return ['codigo' => ['nullable', 'string', 'max:50'], 'tipo' => ['required', Rule::in(array_keys(Ubicacion::TIPOS))], 'estado' => ['required', Rule::in(Ubicacion::ESTADOS)],
            'capacidad' => ['nullable', 'integer', 'min:1', 'max:10000'], 'skuFijo' => ['nullable', 'string', 'max:30'], 'familiaId' => ['nullable', 'integer']];
    }

    public function guardarUbicacion(Request $request)
    {
        $d = $request->validate($this->reglasUbicacion());

        return $this->intentar(fn () => $this->maestros->guardarUbicacion(Contexto::bodega(), $d), 'Ubicación guardada.');
    }

    public function actualizarUbicacion(Request $request, Ubicacion $ubicacion)
    {
        $this->deEstaBodega($ubicacion);
        $d = $request->validate($this->reglasUbicacion());

        return $this->intentar(fn () => $this->maestros->guardarUbicacion(Contexto::bodega(), $d, $ubicacion), 'Ubicación actualizada.');
    }

    private function clave(string $que): string
    {
        return "indega.inventario.{$que}.".auth()->id().'.'.Contexto::bodega()->BODE_ID;
    }

    private function filasArchivo(Request $request): array
    {
        $request->validate(['archivo' => ['required', 'file', 'max:10240', 'mimes:xlsx,xls,csv']]);

        return M::filasDe($request->file('archivo')->getRealPath());
    }

    /** Lee el Excel de ubicaciones y devuelve la vista previa (se guarda al confirmar). */
    public function leerUbicaciones(Request $request)
    {
        try {
            $r = M::leerExcelUbicaciones($this->filasArchivo($request), M::familiasPorCodigo(Contexto::bodega()));
        } catch (Exception) {
            return response()->json(['message' => 'No se pudo leer el archivo. Verifique que sea un Excel.'], 422);
        }
        Cache::put($this->clave('ubicaciones'), $r['ubicaciones'], now()->addMinutes(30));

        return response()->json(['validas' => count($r['ubicaciones']), 'errores' => $r['errores'], 'avisos' => $r['avisos'],
            'muestra' => array_slice(array_map(fn ($u) => ['codigo' => $u['codigo'], 'tipo' => $u['tipo'], 'estado' => $u['estado'], 'capacidad' => $u['capacidad'], 'skuFijo' => $u['skuFijo']], $r['ubicaciones']), 0, 50)]);
    }

    public function importarUbicaciones()
    {
        $lista = Cache::pull($this->clave('ubicaciones'));
        if (! $lista) {
            return response()->json(['message' => 'Vuelve a subir el archivo: la vista previa venció.'], 422);
        }
        $r = $this->maestros->guardarUbicaciones(Contexto::bodega(), $lista);

        return response()->json(['ok' => true, 'mensaje' => "Ubicaciones: {$r['nuevas']} nuevas, {$r['actualizadas']} actualizadas.", 'avisos' => $r['avisos']]);
    }

    // ─── Productos ─────────────────────────────────────────────────────────

    public function guardarProducto(Request $request, string $sku)
    {
        $d = $request->validate(['ean' => ['nullable', 'string', 'max:500'], 'manejaLote' => ['boolean'], 'manejaVencimiento' => ['boolean'], 'activo' => ['boolean']]);

        return $this->intentar(fn () => ['producto' => $this->maestros->guardarProducto(Contexto::bodega(), $sku, $d)->paraWms()], "Producto {$sku} actualizado.");
    }

    // ─── Carga inicial ─────────────────────────────────────────────────────

    public function leerCarga(Request $request)
    {
        $b = Contexto::bodega();
        try {
            $filas = $this->filasArchivo($request);
        } catch (Exception) {
            return response()->json(['message' => 'No se pudo leer el archivo. Verifique que sea un Excel.'], 422);
        }
        $productos = MaestroProducto::where('BODE_ID', $b->BODE_ID)->get()->keyBy('MAPM_SKU')->all();
        // Reporte de stock de SAP (MB52 o similar, sin columna de ubicación): se ubica por familia y se crean
        // los productos y ubicaciones que falten al confirmar.
        $sap = SapInventarioServicio::esReporteStock($filas);
        $r = $sap ? SapInventarioServicio::leerReporteStock($filas, $productos, Familia::where('BODE_ID', $b->BODE_ID)->get())
            : M::leerExcelCarga($filas, $productos, Ubicacion::where('BODE_ID', $b->BODE_ID)->get()->keyBy('UBIC_CODIGO')->all());
        // cargaId = «ci-» + SHA-256 del archivo: el mismo archivo da las mismas claves (reenviarlo no duplica stock).
        $cargaId = 'ci-'.substr(hash_file('sha256', $request->file('archivo')->getRealPath()), 0, 24);
        $archivo = mb_substr($request->file('archivo')->getClientOriginalName(), 0, 80);
        Cache::put($this->clave('carga'), ['cargaId' => $cargaId, 'archivo' => $archivo, 'lineas' => $r['lineas'], 'sap' => $sap,
            'crearProductos' => $r['crearProductos'] ?? [], 'ubicaciones' => $r['ubicaciones'] ?? []], now()->addMinutes(30));

        return response()->json(['cargaId' => $cargaId, 'archivo' => $archivo, 'sap' => $sap, 'productosNuevos' => count($r['crearProductos'] ?? []),
            'ubicacionesNuevas' => array_keys($r['ubicaciones'] ?? []), 'validas' => count($r['lineas']), 'unidades' => array_sum(array_column($r['lineas'], 'cantidad')),
            'errores' => $r['errores'], 'avisos' => $r['avisos'], 'muestra' => array_slice($r['lineas'], 0, 100)]);
    }

    public function confirmarCarga()
    {
        $c = Cache::pull($this->clave('carga'));
        if (! $c || ! $c['lineas']) {
            return response()->json(['message' => 'Vuelve a subir el archivo: la vista previa venció o no tenía líneas válidas.'], 422);
        }
        $b = Contexto::bodega();
        $sap = app(SapInventarioServicio::class);
        $prep = ! empty($c['sap']) ? $sap->preparar($b, $c['crearProductos'], $c['ubicaciones']) : ['productosNuevos' => 0, 'ubicacionesNuevas' => 0];
        $r = $this->inv->cargaInicial($b, $c['cargaId'], $c['lineas'], $c['archivo']);
        if ($r['ok'] && ! empty($c['sap'])) {
            $r['bloqueados'] = $sap->bloquear($b, $c['cargaId'], $c['lineas'], $this->inv);
        }
        $r += $prep;
        if (! $r['ok']) {
            return response()->json(['ok' => false, 'message' => 'La carga se detuvo: '.count($r['errores']).' línea(s) con error (ya entraron '.$r['aplicadas'].').', 'errores' => $r['errores']] + $r, 422);
        }
        BitacoraServicio::registrar($b->BODE_ID, 'inventario', "Carga inicial de inventario «{$c['archivo']}»: {$r['aplicadas']} líneas".($r['repetidas'] ? " ({$r['repetidas']} ya estaban)" : ''));

        return response()->json($r + ['mensaje' => "Carga aplicada: {$r['aplicadas']} línea(s) nuevas".($r['repetidas'] ? ", {$r['repetidas']} ya estaban cargadas (no se duplicaron)" : '')
            .($prep['productosNuevos'] ? ", {$prep['productosNuevos']} producto(s) creados" : '').($prep['ubicacionesNuevas'] ? ", {$prep['ubicacionesNuevas']} ubicación(es) creadas" : '')
            .(! empty($r['bloqueados']) ? ", {$r['bloqueados']} saldo(s) bloqueados como en SAP" : '').'.']);
    }

    // ─── Reabastecimiento (reserva → picking) ───────────────────────────────

    public function reabasto(ReabastecimientoServicio $r)
    {
        return response()->json($r->tablero(Contexto::bodega()));
    }

    public function reabastoSugerencias(ReabastecimientoServicio $r)
    {
        return response()->json($r->sugerencias(Contexto::bodega()));
    }

    public function reabastoGenerar(ReabastecimientoServicio $r)
    {
        return $this->intentar(fn () => ['creadas' => $r->generar(Contexto::bodega(), true)],
            fn ($x) => $x['creadas'] ? "{$x['creadas']} tarea(s) nuevas de reabastecimiento." : 'No hace falta reabastecer nada ahora (o no hay stock en reserva).');
    }

    public function reabastoHecha(Request $request, ReabastoTarea $tarea, ReabastecimientoServicio $r)
    {
        $this->deEstaBodega($tarea);
        $d = $request->validate(['cantidad' => ['nullable', 'integer', 'min:1', 'max:10000000'], 'cajas' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'unidades' => ['nullable', 'integer', 'min:0', 'max:10000000'], 'desde' => ['nullable', 'string', 'max:60'], 'hacia' => ['nullable', 'string', 'max:60']]);
        $cant = self::cantidadDe(Contexto::bodega(), $d + ['sku' => $tarea->RETA_SKU]);

        return $this->intentar(fn () => $r->completar($tarea, $cant, $d['desde'] ?? null, $d['hacia'] ?? null),
            fn ($x) => $x['repetido'] ? 'Esa tarea ya estaba registrada.' : 'Listo: traslado registrado en el kardex.');
    }

    public function reabastoCancelar(Request $request, ReabastoTarea $tarea, ReabastecimientoServicio $r)
    {
        $this->deEstaBodega($tarea);
        $d = $request->validate(['motivo' => ['required', 'string', 'max:200']]);

        return $this->intentar(fn () => $r->cancelar($tarea, $d['motivo']), 'Tarea cancelada.');
    }

    /** Unidades a partir de la cantidad y su unidad (CJ = cajas del maestro). */
    private static function enUnidades(Bodega $b, string $sku, int $n, ?string $unidad): int
    {
        if ($unidad !== 'CJ') {
            return $n;
        }
        $f = ReabastecimientoServicio::porCaja(MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', InventarioServicio::resolverSku($b, $sku))->first());
        if (! $f) {
            throw new \DomainException("El SKU {$sku} no tiene unidades por caja en el maestro: escribe el mínimo y el máximo en unidades.");
        }

        return $n * $f;
    }

    public static function reglasPunto(): array
    {
        return ['ubicacion' => ['required', 'string', 'max:60'], 'sku' => ['required', 'string', 'max:30'], 'minimo' => ['required', 'integer', 'min:0', 'max:10000000'],
            'maximo' => ['required', 'integer', 'min:1', 'max:10000000'], 'unidad' => ['nullable', Rule::in(['CJ', 'UN'])]];
    }

    public function reabastoPunto(Request $request, ReabastecimientoServicio $r)
    {
        $d = $request->validate(self::reglasPunto());
        $b = Contexto::bodega();

        return $this->intentar(function () use ($r, $b, $d) {
            $r->guardarPunto($b, ['ubicacion' => $d['ubicacion'], 'sku' => $d['sku'],
                'minimo' => self::enUnidades($b, $d['sku'], $d['minimo'], $d['unidad'] ?? null), 'maximo' => self::enUnidades($b, $d['sku'], $d['maximo'], $d['unidad'] ?? null)]);
        }, 'Mínimo y máximo guardados.');
    }

    /** Guarda varios puntos a la vez (las sugerencias que se eligieron), en unidades. */
    public function reabastoPuntos(Request $request, ReabastecimientoServicio $r)
    {
        $d = $request->validate(['puntos' => ['required', 'array', 'min:1', 'max:2000'], 'puntos.*.ubicacion' => ['required', 'string', 'max:60'],
            'puntos.*.sku' => ['required', 'string', 'max:30'], 'puntos.*.minimo' => ['required', 'integer', 'min:0'], 'puntos.*.maximo' => ['required', 'integer', 'min:1']]);
        $b = Contexto::bodega();

        return $this->intentar(function () use ($r, $b, $d) {
            DB::transaction(fn () => collect($d['puntos'])->each(fn ($p) => $r->guardarPunto($b, $p)));

            return ['guardados' => count($d['puntos'])];
        }, fn ($x) => "{$x['guardados']} mínimo(s) y máximo(s) guardados.");
    }

    public function reabastoQuitar(ReabastoPunto $punto, ReabastecimientoServicio $r)
    {
        $this->deEstaBodega($punto);
        $r->quitarPunto($punto);

        return response()->json(['ok' => true, 'mensaje' => 'Se quitó el mínimo y máximo (y sus tareas pendientes).']);
    }

    public function reabastoDias(Request $request, ReabastecimientoServicio $r)
    {
        $d = $request->validate(['minimo' => ['required', 'numeric', 'min:0.1', 'max:60'], 'maximo' => ['required', 'numeric', 'min:0.2', 'max:60']]);

        return $this->intentar(fn () => ['dias' => $r->guardarDias(Contexto::bodega(), (float) $d['minimo'], (float) $d['maximo'])], 'Días de cobertura guardados.');
    }

    // ─── Conteos cíclicos ───────────────────────────────────────────────────

    /**
     * Unidades contadas: «cantidad» directa, o cajas × unidades por caja + sueltas. A diferencia de los movimientos,
     * 0 es un conteo válido (la ubicación está vacía).
     */
    public static function unidadesConteo(Bodega $b, string $sku, array $d): int
    {
        if (isset($d['cantidad']) && $d['cantidad'] !== null && $d['cantidad'] !== '') {
            return (int) $d['cantidad'];
        }
        $cajas = $d['cajas'] ?? null;
        $un = $d['unidades'] ?? null;
        if (($cajas === null || $cajas === '') && ($un === null || $un === '')) {
            throw new \DomainException('Escribe cuánto contaste (0 si no hay nada).');
        }
        $total = (int) $un;
        if ((int) $cajas > 0) {
            $f = ReabastecimientoServicio::porCaja(MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', InventarioServicio::normSku($sku))->first());
            if (! $f) {
                throw new \DomainException("El SKU {$sku} no tiene unidades por caja en el maestro: escribe el conteo en unidades.");
            }
            $total += (int) $cajas * $f;
        }

        return $total;
    }

    public static function reglasCantidadConteo(): array
    {
        return ['cantidad' => ['nullable', 'integer', 'min:0', 'max:1000000000'], 'cajas' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'unidades' => ['nullable', 'integer', 'min:0', 'max:1000000000']];
    }

    /** Mensaje para quien contó: no dice cuánto esperaba el sistema (conteo ciego). */
    public static function mensajeConteo(array $r): string
    {
        if ($r['repetido']) {
            return 'Ese conteo ya estaba registrado.';
        }

        return match ($r['estado']) {
            'cuadrado' => 'Cuadra. Línea cerrada.',
            'recontar' => 'No cuadra: hay que contarlo otra vez (mejor otra persona).',
            default => 'Sigue sin cuadrar: queda para que el administrador apruebe el ajuste.',
        };
    }

    public function conteos(ConteoServicio $c, TareasPisoServicio $t)
    {
        $b = Contexto::bodega();

        // Con los conteos van las tareas de reubicar: lo que el contador o un retorno dejó para el patinador.
        return response()->json($c->tablero($b) + ['tareas' => $t->pendientes($b), 'tareasRecientes' => $t->recientes($b)]);
    }

    // ─── Ubicación sugerida (putaway): llevar lo recibido a su sitio ─────────

    public function ubicar(UbicacionSugeridaServicio $u)
    {
        return response()->json($u->tablero(Contexto::bodega()));
    }

    public function ubicarSugerir(Request $request, UbicacionSugeridaServicio $u)
    {
        $d = $request->validate(['sku' => ['required', 'string', 'max:40'], 'cantidad' => ['nullable', 'integer', 'min:1', 'max:'.ReglasInventario::CANTIDAD_MAXIMA],
            'excepto' => ['nullable', 'string', 'max:50']]);
        try {
            return response()->json($u->sugerir(Contexto::bodega(), $d['sku'], (int) ($d['cantidad'] ?? 1), $d['excepto'] ?? null));
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function ubicarTarea(Request $request, UbicacionSugeridaServicio $u)
    {
        $d = $request->validate(['desde' => ['required', 'string', 'max:50'], 'sku' => ['required', 'string', 'max:40'], 'lote' => ['nullable', 'string', 'max:60'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:'.ReglasInventario::CANTIDAD_MAXIMA], 'hacia' => ['required', 'string', 'max:50']]);

        return $this->intentar(fn () => ['id' => $u->crearTarea(Contexto::bodega(), $d['desde'], $d['sku'], $d['lote'] ?? '', $d['cantidad'], $d['hacia'])->TAPI_ID],
            "Tarea creada: llevar {$d['sku']} a ".mb_strtoupper($d['hacia']).'.');
    }

    public function ubicarGenerar(UbicacionSugeridaServicio $u)
    {
        return $this->intentar(fn () => $u->generar(Contexto::bodega()), fn ($r) => ($r['creadas'] ? "{$r['creadas']} tarea(s) de ubicar creadas." : 'No se creó ninguna tarea.')
            .($r['sinLugar'] ? " {$r['sinLugar']} línea(s) sin lugar: no hay ubicación libre (revisa capacidades o crea ubicaciones de reserva)." : ''));
    }

    public function tareaReportar(Request $request, TareasPisoServicio $t)
    {
        $d = $request->validate(['desde' => ['required', 'string', 'max:80'], 'hacia' => ['nullable', 'string', 'max:80'], 'sku' => ['required', 'string', 'max:40'],
            'cajas' => ['nullable', 'integer', 'min:0'], 'unidades' => ['nullable', 'integer', 'min:0'], 'nota' => ['nullable', 'string', 'max:200']]);
        $b = Contexto::bodega();

        return $this->intentar(function () use ($t, $b, $d) {
            $x = $t->reportar($b, $d['desde'], $d['sku'], self::unidadesConteo($b, InventarioServicio::resolverSku($b, $d['sku']), $d), $d['hacia'] ?? null, $d['nota'] ?? null);

            return ['id' => $x->TAPI_ID, 'hacia' => $x->TAPI_HACIA];
        }, fn ($x) => "Tarea creada: llevarlo a {$x['hacia']}.");
    }

    public function tareaHecha(Request $request, TareaPiso $tarea, TareasPisoServicio $t)
    {
        $this->deEstaBodega($tarea);
        $d = $request->validate(['cajas' => ['nullable', 'integer', 'min:0'], 'unidades' => ['nullable', 'integer', 'min:0']]);
        $cant = ($d['cajas'] ?? null) === null && ($d['unidades'] ?? null) === null ? null : self::unidadesConteo(Contexto::bodega(), $tarea->TAPI_SKU, $d);

        return $this->intentar(fn () => $t->hacer($tarea, $cant), fn ($r) => $r['repetido'] ? 'Esa tarea ya estaba hecha.' : 'Tarea cerrada.'.($r['conteo'] ? ' Se abrió un conteo del destino.' : ''));
    }

    public function tareaCancelar(Request $request, TareaPiso $tarea, TareasPisoServicio $t)
    {
        $this->deEstaBodega($tarea);
        $d = $request->validate(['motivo' => ['required', 'string', 'max:200']]);

        return $this->intentar(fn () => $t->cancelar($tarea, $d['motivo']), 'Tarea cancelada.');
    }

    public function conteoGenerar(ConteoServicio $c)
    {
        $b = Contexto::bodega();

        return $this->intentar(function () use ($c, $b) {
            if (! ConteoServicio::plan($b)['activo']) {
                throw new \DomainException('El plan diario está apagado: actívalo en «Plan de conteo» o pide un conteo a mano.');
            }

            return ['creados' => $c->generar($b, true)];
        }, fn ($x) => $x['creados'] ? "{$x['creados']} línea(s) nuevas para contar hoy." : 'El plan de hoy ya está completo (o no hay nada que toque contar).');
    }

    public function conteoPedir(Request $request, ConteoServicio $c)
    {
        $d = $request->validate(['ubicacion' => ['nullable', 'string', 'max:60'], 'sku' => ['nullable', 'string', 'max:40']]);

        return $this->intentar(fn () => ['creados' => $c->pedir(Contexto::bodega(), $d['ubicacion'] ?? null, $d['sku'] ?? null)],
            fn ($x) => "{$x['creados']} línea(s) para contar.");
    }

    public function conteoContar(Request $request, Conteo $conteo, ConteoServicio $c)
    {
        $this->deEstaBodega($conteo);
        $d = $request->validate(self::reglasCantidadConteo() + ['ubicacion' => ['nullable', 'string', 'max:60']]);

        return $this->intentar(fn () => $c->contar($conteo, self::unidadesConteo(Contexto::bodega(), $conteo->COCI_SKU, $d), $d['ubicacion'] ?? null),
            fn ($x) => self::mensajeConteo($x));
    }

    public function conteoHallazgo(Request $request, ConteoServicio $c)
    {
        $d = $request->validate(self::reglasCantidadConteo() + ['ubicacion' => ['required', 'string', 'max:60'], 'sku' => ['required', 'string', 'max:40'],
            'lote' => ['nullable', 'string', 'max:60']]);
        $b = Contexto::bodega();

        return $this->intentar(fn () => $c->hallazgo($b, $d['ubicacion'], $d['sku'], $d['lote'] ?? null, self::unidadesConteo($b, InventarioServicio::resolverSku($b, $d['sku']), $d)),
            fn ($x) => self::mensajeConteo($x));
    }

    public function conteoCancelar(Request $request, Conteo $conteo, ConteoServicio $c)
    {
        $this->deEstaBodega($conteo);
        $d = $request->validate(['motivo' => ['required', 'string', 'max:200']]);

        return $this->intentar(fn () => $c->cancelar($conteo, $d['motivo']), 'Conteo cancelado.');
    }

    public function conteoAprobar(Conteo $conteo, ConteoServicio $c)
    {
        $this->deEstaBodega($conteo);

        return $this->intentar(fn () => $c->aprobar($conteo), fn ($x) => $x['repetido'] ? 'Ese ajuste ya estaba registrado.' : 'Ajuste registrado en el kardex.');
    }

    /** Aprueba varios a la vez; los que fallan se informan y los demás quedan aprobados. */
    public function conteoAprobarVarios(Request $request, ConteoServicio $c)
    {
        $d = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['integer']]);
        $b = Contexto::bodega();
        $ok = 0;
        $fallas = [];
        foreach (Conteo::where('BODE_ID', $b->BODE_ID)->whereIn('COCI_ID', $d['ids'])->get() as $x) {
            try {
                $c->aprobar($x);
                $ok++;
            } catch (\DomainException $e) {
                $fallas[] = "{$x->COCI_UBICACION} · {$x->COCI_SKU}: {$e->getMessage()}";
            }
        }

        return response()->json(['ok' => ! $fallas || $ok > 0, 'aprobados' => $ok, 'fallas' => $fallas,
            'mensaje' => "{$ok} ajuste(s) registrados.".($fallas ? ' No se pudo: '.implode(' · ', $fallas) : '')], $ok || ! $fallas ? 200 : 422);
    }

    public function conteoRechazar(Request $request, Conteo $conteo, ConteoServicio $c)
    {
        $this->deEstaBodega($conteo);
        $d = $request->validate(['nota' => ['required', 'string', 'max:200'], 'recontar' => ['nullable', 'boolean']]);

        return $this->intentar(fn () => ['nuevo' => $c->rechazar($conteo, $d['nota'], (bool) ($d['recontar'] ?? false))?->COCI_ID],
            fn ($x) => $x['nuevo'] ? 'Rechazado: se pidió contarlo de nuevo.' : 'Rechazado: no se ajustó nada.');
    }

    public function conteoPlan(Request $request, ConteoServicio $c)
    {
        $d = $request->validate(['activo' => ['required', 'boolean'], 'porDia' => ['required', 'integer', 'min:1', 'max:500'],
            'diasA' => ['required', 'integer', 'min:1', 'max:365'], 'diasB' => ['required', 'integer', 'min:1', 'max:365'], 'diasC' => ['required', 'integer', 'min:1', 'max:365']]);

        return $this->intentar(fn () => ['plan' => $c->guardarPlan(Contexto::bodega(), (bool) $d['activo'], (int) $d['porDia'],
            ['A' => (int) $d['diasA'], 'B' => (int) $d['diasB'], 'C' => (int) $d['diasC']])],
            fn ($x) => $x['plan']['activo'] ? 'Plan de conteo guardado y activo.' : 'Plan de conteo guardado (apagado: solo conteos a mano).');
    }
}
