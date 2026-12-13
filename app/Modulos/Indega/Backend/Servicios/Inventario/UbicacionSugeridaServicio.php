<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\TareaPiso;
use App\Modulos\Indega\Backend\Modelos\Ubicacion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use Illuminate\Support\Facades\DB;

/**
 * Ubicación sugerida (putaway, función 4 del WMS). Lo que entra queda en una ubicación de llegada: las de tipo
 * «recepción» y las comodín de la carga de SAP («SAP-<almacén>», menos SAP-BLOQUEADO). De ahí hay que llevarlo a
 * su sitio: ReglasUbicar elige el lugar (SKU fijo, juntar con el mismo producto, su familia, una reserva vacía
 * según la rotación) mirando el espacio libre en pallets. La tarea es una TareaPiso de tipo «ubicar» que ve el
 * patinador o el montacarguista en «Mover»; al cumplirla se registra el traslado en el kardex (clave tarea:<id>).
 */
class UbicacionSugeridaServicio
{
    const TIPO = 'ubicar';

    const ORIGEN = 'recepcion';

    public function __construct(protected ConteoServicio $conteos) {}

    // ─── Lectura ────────────────────────────────────────────────────────────

    /** Ubicaciones de llegada: tipo «recepción» y las comodín de SAP (lo bloqueado no se ubica). */
    public function llegadas(Bodega $b): array
    {
        return Ubicacion::where('BODE_ID', $b->BODE_ID)->where('UBIC_ESTADO', 'activa')
            ->where(fn ($w) => $w->where('UBIC_TIPO', 'recepcion')->orWhere('UBIC_CODIGO', 'like', 'SAP-%'))
            ->where('UBIC_CODIGO', '!=', SapInventarioServicio::UBIC_BLOQUEADO)->pluck('UBIC_CODIGO')->all();
    }

    /**
     * Lo que está en una ubicación de llegada y todavía no tiene tarea: [{desde, sku, lote, vence, cantidad}],
     * lo más viejo primero. Lo que ya tiene una tarea pendiente se descuenta.
     */
    public function porUbicar(Bodega $b): array
    {
        $llegadas = $this->llegadas($b);
        if (! $llegadas) {
            return [];
        }
        $enTarea = [];
        foreach (TareaPiso::where('BODE_ID', $b->BODE_ID)->where('TAPI_ESTADO', 'pendiente')->where('TAPI_MUEVE', true)->whereIn('TAPI_DESDE', $llegadas)->get() as $t) {
            $k = $t->TAPI_DESDE.'|'.$t->TAPI_SKU.'|'.$t->TAPI_LOTE;
            $enTarea[$k] = ($enTarea[$k] ?? 0) + $t->TAPI_CANTIDAD;
        }
        $out = [];
        foreach (DB::table('IDG_STOCK as s')->join('IDG_UBICACIONES as u', 'u.UBIC_ID', '=', 's.UBIC_ID')->where('s.BODE_ID', $b->BODE_ID)
            ->whereIn('u.UBIC_CODIGO', $llegadas)->where('s.STOC_ESTADO', 'disponible')->where('s.STOC_CANTIDAD', '>', 0)
            ->orderBy('s.STOC_FECHAMODIFICADO')->orderBy('s.STOC_SKU')
            ->get(['u.UBIC_CODIGO as desde', 's.STOC_SKU as sku', 's.STOC_LOTE as lote', 's.STOC_VENCE as vence', 's.STOC_CANTIDAD as cantidad', 's.STOC_FECHAMODIFICADO as desdeAt']) as $r) {
            $k = $r->desde.'|'.$r->sku.'|'.$r->lote;
            $usa = min((int) $r->cantidad, $enTarea[$k] ?? 0);
            $enTarea[$k] = ($enTarea[$k] ?? 0) - $usa;
            if ((int) $r->cantidad - $usa > 0) {
                $out[] = ['desde' => $r->desde, 'sku' => (string) $r->sku, 'lote' => (string) $r->lote, 'vence' => $r->vence, 'cantidad' => (int) $r->cantidad - $usa,
                    'desdeAt' => $r->desdeAt];
            }
        }

        return $out;
    }

    /** Las ubicaciones a las que se puede llevar, con lo que ya ocupan (stock + tareas pendientes hacia ellas). */
    public function candidatas(Bodega $b, array $maestros): array
    {
        $ubics = Ubicacion::where('BODE_ID', $b->BODE_ID)->where('UBIC_ESTADO', 'activa')->whereIn('UBIC_TIPO', ReglasUbicar::TIPOS_DESTINO)
            ->where('UBIC_CODIGO', 'not like', 'SAP-%')->get();
        $c = [];
        foreach ($ubics as $u) {
            $c[$u->UBIC_CODIGO] = ['codigo' => $u->UBIC_CODIGO, 'tipo' => $u->UBIC_TIPO, 'nivel' => $u->UBIC_NIVEL, 'area' => $u->UBIC_AREA, 'pasillo' => $u->UBIC_PASILLO,
                'capacidad' => $u->UBIC_CAPACIDAD, 'skuFijo' => $u->UBIC_SKUFIJO, 'familiaId' => $u->FAMI_ID, 'ocupados' => 0, 'skus' => []];
        }
        if (! $c) {
            return [];
        }
        $porPallet = fn ($sku) => isset($maestros[$sku]) ? ($maestros[$sku]->conversiones()['PAL'] ?? null) : null;
        $sumar = function (string $codigo, string $sku, int $n) use (&$c, $porPallet) {
            if (! isset($c[$codigo]) || $n <= 0) {
                return;
            }
            $c[$codigo]['ocupados'] += ReglasUbicar::pallets($n, $porPallet($sku));
            $c[$codigo]['skus'] = array_values(array_unique(array_merge($c[$codigo]['skus'], [$sku])));
        };
        foreach (DB::table('IDG_STOCK as s')->join('IDG_UBICACIONES as u', 'u.UBIC_ID', '=', 's.UBIC_ID')->where('s.BODE_ID', $b->BODE_ID)
            ->whereIn('u.UBIC_CODIGO', array_keys($c))->groupBy('u.UBIC_CODIGO', 's.STOC_SKU')->havingRaw('sum("STOC_CANTIDAD") > 0')
            ->selectRaw('"UBIC_CODIGO" as codigo, "STOC_SKU" as sku, sum("STOC_CANTIDAD") as n')->get() as $r) {
            $sumar($r->codigo, (string) $r->sku, (int) $r->n);
        }
        foreach (TareaPiso::where('BODE_ID', $b->BODE_ID)->where('TAPI_ESTADO', 'pendiente')->whereIn('TAPI_HACIA', array_keys($c))->get() as $t) {
            $sumar($t->TAPI_HACIA, $t->TAPI_SKU, (int) $t->TAPI_CANTIDAD);
        }

        return $c;
    }

    /** Maestro por SKU (para el tamaño del pallet y el texto de la cantidad). */
    protected function maestros(Bodega $b, array $skus): array
    {
        $skus = array_values(array_unique($skus));

        return $skus ? MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereIn('MAPM_SKU', $skus)->get()->keyBy('MAPM_SKU')->all() : [];
    }

    /** Lo que ReglasUbicar necesita saber del producto. */
    protected function producto(string $sku, int $cantidad, ?MaestroProducto $m, $familias, array $clases, array $candidatas): array
    {
        $fam = SapInventarioServicio::familiaDeSku($familias, $sku, (string) ($m?->MAPM_DESCRIPCION ?? ''));
        $pasillos = $fam ? array_values(array_unique(array_map(fn ($c) => ($c['area'] ?? '').'-'.($c['pasillo'] ?? ''),
            array_filter($candidatas, fn ($c) => $c['familiaId'] === $fam->FAMI_ID)))) : [];

        return ['sku' => $sku, 'familiaId' => $fam?->FAMI_ID, 'familia' => $fam?->FAMI_CODIGO, 'clase' => $clases[$sku] ?? 'C',
            'pallets' => ReglasUbicar::pallets($cantidad, $m ? ($m->conversiones()['PAL'] ?? null) : null), 'pasillosFamilia' => $pasillos];
    }

    /** Opciones de ubicación para un SKU y una cantidad (sin crear nada). */
    public function sugerir(Bodega $b, string $sku, int $cantidad, ?string $excepto = null): array
    {
        $sku = InventarioServicio::resolverSku($b, $sku);
        $m = $this->maestros($b, [$sku])[$sku] ?? null;
        if (! $m) {
            throw new \DomainException("El SKU {$sku} no está en el maestro de productos.");
        }
        $c = $this->candidatas($b, [$sku => $m]);
        unset($c[(string) $excepto]);
        $p = $this->producto($sku, max(1, $cantidad), $m, Familia::where('BODE_ID', $b->BODE_ID)->get(), $this->conteos->clases($b), $c);

        return ['sku' => $sku, 'descripcion' => $m->MAPM_DESCRIPCION, 'clase' => $p['clase'], 'familia' => $p['familia'], 'pallets' => $p['pallets'],
            'opciones' => array_map(fn ($o) => self::opcion($o), ReglasUbicar::sugerir($p, array_values($c)))];
    }

    private static function opcion(array $o): array
    {
        return ['codigo' => $o['codigo'], 'tipo' => $o['tipo'], 'razon' => $o['razon'], 'libre' => $o['libre'], 'capacidad' => $o['capacidad'], 'cabe' => $o['cabe']];
    }

    // ─── Tablero ────────────────────────────────────────────────────────────

    public function tablero(Bodega $b): array
    {
        $lineas = $this->porUbicar($b);
        $tareas = TareaPiso::where('BODE_ID', $b->BODE_ID)->where('TAPI_ESTADO', 'pendiente')->where('TAPI_TIPO', self::TIPO)->orderBy('TAPI_ID')->get();
        $hoy = TareaPiso::where('BODE_ID', $b->BODE_ID)->where('TAPI_TIPO', self::TIPO)->where('TAPI_ESTADO', '!=', 'pendiente')->where('TAPI_CERRADOAT', '>=', today())
            ->orderByDesc('TAPI_CERRADOAT')->limit(40)->get();
        $maestros = $this->maestros($b, array_merge(array_column($lineas, 'sku'), $tareas->pluck('TAPI_SKU')->all(), $hoy->pluck('TAPI_SKU')->all()));
        $c = $this->candidatas($b, $maestros);
        $familias = Familia::where('BODE_ID', $b->BODE_ID)->get();
        $clases = $lineas ? $this->conteos->clases($b) : [];
        $vistaLinea = function ($l) use ($maestros, $c, $familias, $clases) {
            $m = $maestros[$l['sku']] ?? null;
            $p = $this->producto($l['sku'], $l['cantidad'], $m, $familias, $clases, $c);

            return ['desde' => $l['desde'], 'sku' => $l['sku'], 'descripcion' => $m?->MAPM_DESCRIPCION, 'lote' => $l['lote'] ?: null, 'vence' => $l['vence'],
                'cantidad' => $l['cantidad'], 'texto' => $m ? $m->textoCantidad($l['cantidad']) : $l['cantidad'].' UN', 'porCaja' => ReabastecimientoServicio::porCaja($m),
                'clase' => $p['clase'], 'familia' => $p['familia'], 'pallets' => $p['pallets'],
                'opciones' => array_map(fn ($o) => self::opcion($o), ReglasUbicar::sugerir($p, array_values($c)))];
        };
        $pisos = app(TareasPisoServicio::class);
        $sinCap = count(array_filter($c, fn ($x) => ! $x['capacidad'] && $x['tipo'] !== 'picking'));

        return [
            'resumen' => ['porUbicar' => count($lineas), 'tareas' => $tareas->count(), 'hechasHoy' => $hoy->where('TAPI_ESTADO', 'hecha')->count(),
                'destinos' => count($c), 'sinCapacidad' => $sinCap, 'llegadas' => $this->llegadas($b)],
            'lineas' => array_map($vistaLinea, array_slice($lineas, 0, 150)),
            'tareas' => $tareas->map(fn ($t) => $pisos->vista($t, $maestros[$t->TAPI_SKU] ?? null))->values()->all(),
            'hoy' => $hoy->map(fn ($t) => $pisos->vista($t, $maestros[$t->TAPI_SKU] ?? null))->values()->all(),
        ];
    }

    // ─── Crear tareas ───────────────────────────────────────────────────────

    /** Crea la tarea de llevar una línea recibida a la ubicación elegida. */
    public function crearTarea(Bodega $b, string $desde, string $sku, ?string $lote, int $cantidad, string $hacia, ?Actor $actor = null): TareaPiso
    {
        $actor ??= Actor::actual();
        $sku = InventarioServicio::normSku($sku);
        $lote = (string) $lote;
        $o = Ubicacion::where('BODE_ID', $b->BODE_ID)->where('UBIC_CODIGO', mb_strtoupper(trim($desde)))->first();
        $d = Ubicacion::where('BODE_ID', $b->BODE_ID)->where('UBIC_CODIGO', mb_strtoupper(trim($hacia)))->first();
        if (! $o || ! $d) {
            throw new \DomainException('La ubicación '.(! $o ? $desde : $hacia).' no existe.');
        }
        if ($d->UBIC_ESTADO !== 'activa' || ! in_array($d->UBIC_TIPO, ReglasUbicar::TIPOS_DESTINO, true)) {
            throw new \DomainException("{$d->UBIC_CODIGO} no recibe producto (está {$d->UBIC_ESTADO} o es de tipo {$d->UBIC_TIPO}).");
        }
        if ($d->UBIC_CODIGO === $o->UBIC_CODIGO) {
            throw new \DomainException('El destino es la misma ubicación.');
        }
        if ($d->UBIC_SKUFIJO && $d->UBIC_SKUFIJO !== $sku) {
            throw new \DomainException("{$d->UBIC_CODIGO} es el lugar fijo de {$d->UBIC_SKUFIJO}.");
        }
        $libre = collect($this->porUbicar($b))->filter(fn ($l) => $l['desde'] === $o->UBIC_CODIGO && $l['sku'] === $sku && $l['lote'] === $lote)->sum('cantidad');
        if ($cantidad <= 0 || $cantidad > $libre) {
            throw new \DomainException($libre ? "En {$o->UBIC_CODIGO} quedan {$libre} UN de {$sku} sin tarea." : "No queda {$sku} por ubicar en {$o->UBIC_CODIGO}.");
        }
        $t = TareaPiso::create(['BODE_ID' => $b->BODE_ID, 'TAPI_TIPO' => self::TIPO, 'TAPI_ORIGEN' => self::ORIGEN, 'TAPI_PARA' => 'mover', 'TAPI_SKU' => $sku,
            'TAPI_LOTE' => $lote, 'TAPI_CANTIDAD' => $cantidad, 'TAPI_DESDE' => $o->UBIC_CODIGO, 'TAPI_HACIA' => $d->UBIC_CODIGO, 'TAPI_MUEVE' => true,
            'TAPI_ESTADO' => 'pendiente', 'TAPI_PEDIDOPOR' => mb_substr($actor->nombre, 0, 150)]);
        TiempoReal::avisar($b->BODE_ID, 'inventario');

        return $t;
    }

    /**
     * Crea una tarea por cada línea por ubicar, a la primera ubicación sugerida. Lo que una tarea aparta ya no
     * está libre para la siguiente. Devuelve cuántas se crearon y cuántas líneas se quedaron sin lugar.
     *
     * @return array{creadas:int,sinLugar:int}
     */
    public function generar(Bodega $b, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        $r = DB::transaction(function () use ($b, $actor) {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['idg-ubicar-'.$b->BODE_ID]);
            $lineas = $this->porUbicar($b);
            if (! $lineas) {
                return ['creadas' => 0, 'sinLugar' => 0];
            }
            $maestros = $this->maestros($b, array_column($lineas, 'sku'));
            $c = $this->candidatas($b, $maestros);
            $familias = Familia::where('BODE_ID', $b->BODE_ID)->get();
            $clases = $this->conteos->clases($b);
            $creadas = $sin = 0;
            foreach ($lineas as $l) {
                $m = $maestros[$l['sku']] ?? null;
                $p = $this->producto($l['sku'], $l['cantidad'], $m, $familias, $clases, $c);
                $op = ReglasUbicar::sugerir($p, array_values($c), 1)[0] ?? null;
                if (! $op) {
                    $sin++;

                    continue;
                }
                TareaPiso::create(['BODE_ID' => $b->BODE_ID, 'TAPI_TIPO' => self::TIPO, 'TAPI_ORIGEN' => self::ORIGEN, 'TAPI_PARA' => 'mover', 'TAPI_SKU' => $l['sku'],
                    'TAPI_LOTE' => $l['lote'], 'TAPI_CANTIDAD' => $l['cantidad'], 'TAPI_DESDE' => $l['desde'], 'TAPI_HACIA' => $op['codigo'], 'TAPI_MUEVE' => true,
                    'TAPI_ESTADO' => 'pendiente', 'TAPI_NOTA' => mb_substr($op['razon'], 0, 200), 'TAPI_PEDIDOPOR' => mb_substr($actor->nombre, 0, 150)]);
                $c[$op['codigo']]['ocupados'] += $p['pallets'];
                $c[$op['codigo']]['skus'] = array_values(array_unique(array_merge($c[$op['codigo']]['skus'], [$l['sku']])));
                $creadas++;
            }

            return ['creadas' => $creadas, 'sinLugar' => $sin];
        });
        if ($r['creadas']) {
            TiempoReal::avisar($b->BODE_ID, 'inventario');
        }

        return $r;
    }
}
