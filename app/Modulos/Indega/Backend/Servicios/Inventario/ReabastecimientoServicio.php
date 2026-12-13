<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\ReabastoPunto;
use App\Modulos\Indega\Backend\Modelos\ReabastoTarea;
use App\Modulos\Indega\Backend\Modelos\Ubicacion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Reabastecimiento del WMS: mínimo y máximo por SKU en cada posición de picking y tareas de «bajar de la
 * reserva». Las reglas están en ReglasReabasto; aquí se leen los saldos, se crean las tareas y se cumplen con
 * un traslado normal del kardex (InventarioServicio::mover, clave reab:<id>), así el stock solo cambia por
 * el kardex y repetir el «listo» no mueve dos veces.
 *
 * Las tareas se generan solas al consultar la lista (como mucho cada 30 s por bodega) y al cumplir una.
 */
class ReabastecimientoServicio
{
    /** De dónde se baja y qué se reabastece. */
    const TIPOS_ORIGEN = ['reserva', 'piso'];

    const TIPOS_DESTINO = ['picking'];

    /** Días de historia para la rotación (consumo diario). */
    const DIAS_ROTACION = 14;

    public function __construct(protected InventarioServicio $inv) {}

    /** Días de consumo que cubren el mínimo y el máximo sugeridos (BODE_CONFIG). */
    public static function dias(Bodega $b): array
    {
        return ['minimo' => (float) $b->cfg('reabastoDiasMin', ReglasReabasto::DIAS_MINIMO), 'maximo' => (float) $b->cfg('reabastoDiasMax', ReglasReabasto::DIAS_MAXIMO)];
    }

    public function guardarDias(Bodega $b, float $min, float $max): array
    {
        if ($min <= 0 || $max <= $min || $max > 60) {
            throw new \DomainException('Los días del máximo deben ser más que los del mínimo (y como mucho 60).');
        }
        $b->ajustarConfig(['reabastoDiasMin' => $min, 'reabastoDiasMax' => $max]);
        $b->save();

        return self::dias($b);
    }

    // ─── Lectura ────────────────────────────────────────────────────────────

    /** Maestro por SKU. */
    protected function maestros(Bodega $b, array $skus): Collection
    {
        return MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereIn('MAPM_SKU', array_values(array_unique($skus)))->get()->keyBy('MAPM_SKU');
    }

    public static function porCaja(?MaestroProducto $p): ?int
    {
        if (! $p) {
            return null;
        }
        $c = $p->conversiones();

        return $c['CJ'] ?? $c['PAQ'] ?? null;
    }

    /** Saldo disponible (incluye el negativo que dejan los marbetes) por «UBIC_ID|SKU». */
    protected function saldosPosicion(Bodega $b, Collection $puntos): array
    {
        if ($puntos->isEmpty()) {
            return [];
        }

        return DB::table('IDG_STOCK')->where('BODE_ID', $b->BODE_ID)->where('STOC_ESTADO', 'disponible')
            ->whereIn('UBIC_ID', $puntos->pluck('UBIC_ID')->unique()->values())->whereIn('STOC_SKU', $puntos->pluck('REPU_SKU')->unique()->values())
            ->selectRaw('"UBIC_ID", "STOC_SKU", sum("STOC_CANTIDAD") as n')->groupBy('UBIC_ID', 'STOC_SKU')->get()
            ->mapWithKeys(fn ($r) => [$r->UBIC_ID.'|'.$r->STOC_SKU => (int) $r->n])->all();
    }

    /** Unidades de tareas pendientes por punto. */
    protected function enCamino(Bodega $b): array
    {
        return ReabastoTarea::where('BODE_ID', $b->BODE_ID)->where('RETA_ESTADO', 'pendiente')
            ->selectRaw('"REPU_ID", sum("RETA_CANTIDAD") as n')->groupBy('REPU_ID')->pluck('n', 'REPU_ID')->map(fn ($n) => (int) $n)->all();
    }

    /** Saldos de reserva de esos SKU, menos lo que ya apartaron tareas pendientes. */
    protected function origenes(Bodega $b, array $skus): Collection
    {
        $apartado = ReabastoTarea::where('BODE_ID', $b->BODE_ID)->where('RETA_ESTADO', 'pendiente')
            ->selectRaw('"RETA_DESDE", "RETA_SKU", coalesce("RETA_LOTE", \'\') as lote, sum("RETA_CANTIDAD") as n')->groupBy('RETA_DESDE', 'RETA_SKU', 'lote')->get()
            ->mapWithKeys(fn ($r) => [$r->RETA_DESDE.'|'.$r->RETA_SKU.'|'.$r->lote => (int) $r->n]);

        // Origen descartado hace poco (alguien canceló la tarea: no estaba, no se podía bajar): no se vuelve a pedir de ahí en 12 h.
        $descartado = ReabastoTarea::where('BODE_ID', $b->BODE_ID)->where('RETA_ESTADO', 'cancelada')->where('RETA_CERRADAAT', '>=', now()->subHours(12))
            ->get(['RETA_DESDE', 'RETA_SKU', 'RETA_LOTE'])->mapWithKeys(fn ($t) => [$t->RETA_DESDE.'|'.$t->RETA_SKU.'|'.($t->RETA_LOTE ?? '') => true]);

        return DB::table('IDG_STOCK as s')->join('IDG_UBICACIONES as u', 'u.UBIC_ID', '=', 's.UBIC_ID')
            ->where('s.BODE_ID', $b->BODE_ID)->whereIn('s.STOC_SKU', $skus)->where('s.STOC_ESTADO', 'disponible')->where('s.STOC_CANTIDAD', '>', 0)
            ->whereIn('u.UBIC_TIPO', self::TIPOS_ORIGEN)->where('u.UBIC_ESTADO', 'activa')->whereNull('u.UBIC_FECHAELIMINADO')
            ->get(['s.STOC_SKU', 's.STOC_LOTE', 's.STOC_VENCE', 's.STOC_CANTIDAD', 'u.UBIC_ID', 'u.UBIC_CODIGO'])
            ->reject(fn ($s) => isset($descartado[$s->UBIC_CODIGO.'|'.$s->STOC_SKU.'|'.$s->STOC_LOTE]))
            ->map(fn ($s) => ['sku' => $s->STOC_SKU, 'ubicId' => (int) $s->UBIC_ID, 'ubicacion' => $s->UBIC_CODIGO, 'lote' => $s->STOC_LOTE === '' ? null : $s->STOC_LOTE,
                'vence' => $s->STOC_VENCE, 'disponible' => (int) $s->STOC_CANTIDAD - ($apartado[$s->UBIC_CODIGO.'|'.$s->STOC_SKU.'|'.$s->STOC_LOTE] ?? 0)]);
    }

    // ─── Generar tareas ─────────────────────────────────────────────────────

    /**
     * Crea las tareas que hagan falta. Sin $forzar, como mucho una vez cada 30 s por bodega (la lista se
     * consulta seguido desde el panel y los celulares). Devuelve cuántas creó, o null si no tocaba.
     */
    public function generar(Bodega $b, bool $forzar = false, ?Actor $actor = null): ?int
    {
        if (! $forzar && ! Cache::add('idg-reabasto-gen:'.$b->BODE_ID, 1, 30)) {
            return null;
        }
        $creadas = DB::transaction(function () use ($b) {
            // Una sola generación a la vez por bodega (dos pantallas a la vez no duplican tareas).
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['idg-reabasto-'.$b->BODE_ID]);
            $puntos = ReabastoPunto::with('ubicacion')->where('BODE_ID', $b->BODE_ID)->get()
                ->filter(fn ($p) => $p->ubicacion && $p->ubicacion->UBIC_ESTADO === 'activa');
            if ($puntos->isEmpty()) {
                return 0;
            }
            $skus = $puntos->pluck('REPU_SKU')->unique()->values()->all();
            $saldos = $this->saldosPosicion($b, $puntos);
            $camino = $this->enCamino($b);
            $maestros = $this->maestros($b, $skus);
            $origenes = $this->origenes($b, $skus)->groupBy('sku');
            $n = 0;
            foreach ($puntos as $p) {
                $saldo = $saldos[$p->UBIC_ID.'|'.$p->REPU_SKU] ?? 0;
                $falta = ReglasReabasto::necesidad($saldo, $camino[$p->REPU_ID] ?? 0, $p->REPU_MINIMO, $p->REPU_MAXIMO, self::porCaja($maestros[$p->REPU_SKU] ?? null));
                if ($falta <= 0) {
                    continue;
                }
                $de = ($origenes[$p->REPU_SKU] ?? collect())->filter(fn ($o) => $o['ubicId'] !== $p->UBIC_ID)->values();
                $r = ReglasReabasto::repartir($falta, $de->all());
                foreach ($r['tareas'] as $t) {
                    ReabastoTarea::create(['BODE_ID' => $b->BODE_ID, 'REPU_ID' => $p->REPU_ID, 'RETA_SKU' => $p->REPU_SKU, 'RETA_DESDE' => $t['ubicacion'],
                        'RETA_HACIA' => $p->ubicacion->UBIC_CODIGO, 'RETA_LOTE' => $t['lote'], 'RETA_VENCE' => $t['vence'], 'RETA_CANTIDAD' => $t['cantidad'],
                        'RETA_ESTADO' => 'pendiente', 'RETA_PRIORIDAD' => ReglasReabasto::prioridad($saldo)]);
                    $n++;
                    // Lo apartado ya no está disponible para el siguiente punto del mismo SKU.
                    $origenes[$p->REPU_SKU] = $origenes[$p->REPU_SKU]->map(fn ($o) => $o['ubicacion'] === $t['ubicacion'] && $o['lote'] === $t['lote']
                        ? ['disponible' => $o['disponible'] - $t['cantidad']] + $o : $o);
                }
            }

            return $n;
        });
        if ($creadas) {
            TiempoReal::avisar($b->BODE_ID, 'inventario');
        }

        return $creadas;
    }

    // ─── Vista ──────────────────────────────────────────────────────────────

    public function vistaTarea(ReabastoTarea $t, ?MaestroProducto $p): array
    {
        $txt = fn ($n) => $p ? $p->textoCantidad((int) $n) : "{$n} UN";

        return ['id' => $t->RETA_ID, 'sku' => $t->RETA_SKU, 'descripcion' => $p?->MAPM_DESCRIPCION, 'desde' => $t->RETA_DESDE, 'hacia' => $t->RETA_HACIA,
            'lote' => $t->RETA_LOTE, 'vence' => $t->RETA_VENCE, 'cantidad' => $t->RETA_CANTIDAD, 'texto' => $txt($t->RETA_CANTIDAD), 'porCaja' => self::porCaja($p),
            'hecha' => $t->RETA_HECHA, 'hechaTexto' => $t->RETA_HECHA !== null ? $txt($t->RETA_HECHA) : null, 'estado' => $t->RETA_ESTADO, 'prioridad' => $t->RETA_PRIORIDAD,
            'motivo' => $t->RETA_MOTIVO, 'actor' => $t->RETA_ACTOR, 'creada' => $t->ms('RETA_FECHACREADO'), 'cerrada' => $t->ms('RETA_CERRADAAT')];
    }

    /**
     * Todo lo de la pestaña: tareas pendientes, hechas hoy, puntos con su saldo y estado, y los que están bajo el
     * mínimo sin stock en reserva (hay que traer producto: recepción o reporte de SAP).
     */
    public function tablero(Bodega $b, bool $generar = true): array
    {
        if ($generar) {
            $this->generar($b);
        }
        $pend = ReabastoTarea::where('BODE_ID', $b->BODE_ID)->where('RETA_ESTADO', 'pendiente')->get();
        $hoy = ReabastoTarea::where('BODE_ID', $b->BODE_ID)->whereIn('RETA_ESTADO', ['hecha', 'cancelada'])->where('RETA_CERRADAAT', '>=', today())
            ->orderByDesc('RETA_CERRADAAT')->limit(30)->get();
        $puntos = ReabastoPunto::with('ubicacion')->where('BODE_ID', $b->BODE_ID)->get();
        $maestros = $this->maestros($b, array_merge($pend->pluck('RETA_SKU')->all(), $hoy->pluck('RETA_SKU')->all(), $puntos->pluck('REPU_SKU')->all()));
        $saldos = $this->saldosPosicion($b, $puntos);
        $camino = $this->enCamino($b);
        $consumo = $this->consumo($b);

        $vistaPuntos = $puntos->map(function ($p) use ($maestros, $saldos, $camino, $consumo) {
            $m = $maestros[$p->REPU_SKU] ?? null;
            $saldo = $saldos[$p->UBIC_ID.'|'.$p->REPU_SKU] ?? 0;
            $enCamino = $camino[$p->REPU_ID] ?? 0;
            $sinCubrir = ReglasReabasto::necesidad($saldo, $enCamino, $p->REPU_MINIMO, $p->REPU_MAXIMO, self::porCaja($m));
            $txt = fn ($n) => $m ? $m->textoCantidad((int) $n) : "{$n} UN";
            $codigo = $p->ubicacion?->UBIC_CODIGO;

            return ['id' => $p->REPU_ID, 'ubicacion' => $codigo, 'ubicacionActiva' => $p->ubicacion?->UBIC_ESTADO === 'activa', 'sku' => $p->REPU_SKU,
                'descripcion' => $m?->MAPM_DESCRIPCION, 'porCaja' => self::porCaja($m), 'minimo' => $p->REPU_MINIMO, 'maximo' => $p->REPU_MAXIMO,
                'minimoTexto' => $txt($p->REPU_MINIMO), 'maximoTexto' => $txt($p->REPU_MAXIMO), 'saldo' => $saldo, 'saldoTexto' => $txt($saldo),
                'enCamino' => $enCamino, 'enCaminoTexto' => $enCamino ? $txt($enCamino) : null, 'faltaReserva' => $sinCubrir, 'faltaReservaTexto' => $sinCubrir ? $txt($sinCubrir) : null,
                'consumoDia' => $consumo[$codigo.'|'.$p->REPU_SKU] ?? 0,
                'estado' => $saldo <= 0 ? 'vacio' : ($saldo <= $p->REPU_MINIMO ? 'bajo' : 'ok')];
        })->sortBy(fn ($x) => ['vacio' => 0, 'bajo' => 1, 'ok' => 2][$x['estado']].$x['ubicacion'].$x['sku'])->values();

        $tareas = $pend->sortBy(fn ($t) => ($t->RETA_PRIORIDAD === 'urgente' ? 0 : 1).'|'.$t->RETA_FECHACREADO)
            ->map(fn ($t) => $this->vistaTarea($t, $maestros[$t->RETA_SKU] ?? null))->values();

        return ['tareas' => $tareas, 'hoy' => $hoy->map(fn ($t) => $this->vistaTarea($t, $maestros[$t->RETA_SKU] ?? null))->values(),
            'puntos' => $vistaPuntos, 'sinReserva' => $vistaPuntos->filter(fn ($p) => $p['faltaReserva'] > 0)->values(),
            'resumen' => ['pendientes' => $tareas->count(), 'urgentes' => $tareas->where('prioridad', 'urgente')->count(),
                'hechasHoy' => $hoy->where('RETA_ESTADO', 'hecha')->count(), 'sinReserva' => $vistaPuntos->filter(fn ($p) => $p['faltaReserva'] > 0)->count(),
                'puntos' => $vistaPuntos->count(), 'bajoMinimo' => $vistaPuntos->whereIn('estado', ['vacio', 'bajo'])->count()],
            'dias' => self::dias($b),
            'posiciones' => Ubicacion::where('BODE_ID', $b->BODE_ID)->whereIn('UBIC_TIPO', self::TIPOS_DESTINO)->where('UBIC_ESTADO', 'activa')->orderBy('UBIC_CODIGO')->pluck('UBIC_CODIGO')];
    }

    /** Solo las tareas pendientes (para el celular: llegan con el estado de la operación). Genera si toca. */
    public function tareasPendientes(Bodega $b): array
    {
        $this->generar($b);
        $pend = ReabastoTarea::where('BODE_ID', $b->BODE_ID)->where('RETA_ESTADO', 'pendiente')->get();
        $maestros = $this->maestros($b, $pend->pluck('RETA_SKU')->all());

        return $pend->sortBy(fn ($t) => ($t->RETA_PRIORIDAD === 'urgente' ? 0 : 1).'|'.$t->RETA_FECHACREADO)
            ->map(fn ($t) => $this->vistaTarea($t, $maestros[$t->RETA_SKU] ?? null))->values()->all();
    }

    public function pendientes(Bodega $b): int
    {
        return ReabastoTarea::where('BODE_ID', $b->BODE_ID)->where('RETA_ESTADO', 'pendiente')->count();
    }

    // ─── Rotación y sugerencias ─────────────────────────────────────────────

    /**
     * Consumo diario por «ubicación|SKU» en las posiciones de picking: lo que sacaron los marbetes (menos lo que
     * volvió al cancelarlos o cambiarlos) en los últimos 14 días, dividido entre los días con salidas.
     */
    public function consumo(Bodega $b, int $dias = self::DIAS_ROTACION): array
    {
        $desde = now()->subDays($dias);
        $k = DB::table('IDG_KARDEX')->where('BODE_ID', $b->BODE_ID)->where('KARD_FECHA', '>=', $desde)->whereIn('KARD_TIPO', ['salida_marbete', 'reverso_marbete']);
        $diasOp = max(1, (int) (clone $k)->where('KARD_TIPO', 'salida_marbete')->selectRaw('count(distinct date("KARD_FECHA")) as n')->value('n'));
        $netos = [];
        foreach ((clone $k)->selectRaw('"KARD_TIPO", coalesce("KARD_DESDE", "KARD_HACIA") as ubic, "KARD_SKU", sum("KARD_CANTIDAD") as n')
            ->groupBy('KARD_TIPO', 'ubic', 'KARD_SKU')->get() as $r) {
            $key = $r->ubic.'|'.$r->KARD_SKU;
            $netos[$key] = ($netos[$key] ?? 0) + ($r->KARD_TIPO === 'salida_marbete' ? 1 : -1) * (int) $r->n;
        }

        return array_map(fn ($n) => round(max(0, $n) / $diasOp, 1), $netos);
    }

    /** Mínimo y máximo sugeridos para cada SKU que sale de una posición de picking (con lo que ya hay configurado). */
    public function sugerencias(Bodega $b): array
    {
        $consumo = array_filter($this->consumo($b), fn ($n) => $n > 0);
        $dias = self::dias($b);
        $ubics = Ubicacion::where('BODE_ID', $b->BODE_ID)->whereIn('UBIC_TIPO', self::TIPOS_DESTINO)->get()->keyBy('UBIC_CODIGO');
        $actuales = ReabastoPunto::where('BODE_ID', $b->BODE_ID)->get()->keyBy(fn ($p) => $p->UBIC_ID.'|'.$p->REPU_SKU);
        $maestros = $this->maestros($b, array_map(fn ($k) => explode('|', $k, 2)[1], array_keys($consumo)));
        $out = [];
        foreach ($consumo as $key => $porDia) {
            [$codigo, $sku] = explode('|', $key, 2);
            if (! isset($ubics[$codigo])) {
                continue;
            }
            $m = $maestros[$sku] ?? null;
            $s = ReglasReabasto::sugerir($porDia, self::porCaja($m), $dias['minimo'], $dias['maximo']);
            $a = $actuales[$ubics[$codigo]->UBIC_ID.'|'.$sku] ?? null;
            $txt = fn ($n) => $m ? $m->textoCantidad((int) $n) : "{$n} UN";
            $out[] = ['ubicacion' => $codigo, 'sku' => $sku, 'descripcion' => $m?->MAPM_DESCRIPCION, 'consumoDia' => $porDia, 'consumoTexto' => $txt((int) round($porDia)),
                'porCaja' => self::porCaja($m), 'minimo' => $s['minimo'], 'maximo' => $s['maximo'], 'minimoTexto' => $txt($s['minimo']), 'maximoTexto' => $txt($s['maximo']),
                'actual' => $a ? ['minimo' => $a->REPU_MINIMO, 'maximo' => $a->REPU_MAXIMO] : null];
        }
        usort($out, fn ($x, $y) => $y['consumoDia'] <=> $x['consumoDia']);

        return ['items' => $out, 'dias' => $dias, 'diasHistoria' => self::DIAS_ROTACION];
    }

    // ─── Puntos (mínimo y máximo) ───────────────────────────────────────────

    /** Crea o cambia el mínimo y máximo de un SKU en una posición. $d: ubicacion (código), sku, minimo, maximo (unidades). */
    public function guardarPunto(Bodega $b, array $d): ReabastoPunto
    {
        $codigo = ReglasInventario::leerQr((string) $d['ubicacion']) ?? mb_strtoupper(trim((string) $d['ubicacion']));
        $u = Ubicacion::where('BODE_ID', $b->BODE_ID)->where('UBIC_CODIGO', $codigo)->first();
        if (! $u) {
            throw new \DomainException("La ubicación {$codigo} no existe.");
        }
        if (! in_array($u->UBIC_TIPO, self::TIPOS_DESTINO, true)) {
            throw new \DomainException("{$codigo} no es una posición de picking: el reabastecimiento baja producto a las posiciones de picking.");
        }
        $sku = InventarioServicio::resolverSku($b, $d['sku']);
        if (! MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', $sku)->exists()) {
            throw new \DomainException("El SKU {$sku} no está en el maestro de productos.");
        }
        $min = (int) $d['minimo'];
        $max = (int) $d['maximo'];
        if ($e = ReglasReabasto::validarPunto($min, $max)) {
            throw new \DomainException($e);
        }
        $p = ReabastoPunto::where('UBIC_ID', $u->UBIC_ID)->where('REPU_SKU', $sku)->first() ?? new ReabastoPunto(['BODE_ID' => $b->BODE_ID, 'UBIC_ID' => $u->UBIC_ID, 'REPU_SKU' => $sku]);
        $p->fill(['REPU_MINIMO' => $min, 'REPU_MAXIMO' => $max])->save();
        Cache::forget('idg-reabasto-gen:'.$b->BODE_ID);

        return $p;
    }

    /** Quita el punto y cancela sus tareas pendientes. */
    public function quitarPunto(ReabastoPunto $p, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        DB::transaction(function () use ($p, $actor) {
            ReabastoTarea::where('REPU_ID', $p->REPU_ID)->where('RETA_ESTADO', 'pendiente')->get()
                ->each(fn ($t) => $t->fill(['RETA_ESTADO' => 'cancelada', 'RETA_MOTIVO' => 'Se quitó el mínimo y máximo de la posición', 'RETA_ACTOR' => mb_substr($actor->nombre, 0, 150), 'RETA_CERRADAAT' => now()])->save());
            $p->delete();
        });
    }

    // ─── Cumplir o cancelar una tarea ───────────────────────────────────────

    private static function codigo(?string $leido): ?string
    {
        $t = trim((string) $leido);

        return $t === '' ? null : (ReglasInventario::leerQr($t) ?? mb_strtoupper($t));
    }

    /**
     * La tarea se hizo: traslado del kardex desde la reserva a la posición. Si se escanearon las ubicaciones, deben
     * ser las de la tarea (poka-yoke). La cantidad puede ser menor que la sugerida (no había tanto o no cupo); si
     * hace falta más, la siguiente generación crea otra tarea.
     *
     * @return array{repetido:bool,cantidad:int,movimientoId:int}
     */
    public function completar(ReabastoTarea $t, ?int $cantidad = null, ?string $desdeLeido = null, ?string $haciaLeido = null, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        if ($t->RETA_ESTADO === 'hecha') {
            return ['repetido' => true, 'cantidad' => (int) $t->RETA_HECHA, 'movimientoId' => (int) $t->KARD_ID];
        }
        if ($t->RETA_ESTADO !== 'pendiente') {
            throw new \DomainException('Esa tarea ya se canceló.');
        }
        if (($d = self::codigo($desdeLeido)) && $d !== $t->RETA_DESDE) {
            throw new \DomainException("Escaneaste {$d}, pero el producto se baja de {$t->RETA_DESDE}.");
        }
        if (($h = self::codigo($haciaLeido)) && $h !== $t->RETA_HACIA) {
            throw new \DomainException("Escaneaste {$h}, pero el producto va a {$t->RETA_HACIA}.");
        }
        $cantidad ??= $t->RETA_CANTIDAD;
        if ($cantidad <= 0) {
            throw new \DomainException('La cantidad debe ser mayor que 0. Si no se pudo bajar nada, cancela la tarea.');
        }
        $b = Bodega::findOrFail($t->BODE_ID);
        $r = $this->inv->mover($b, ['tipo' => 'traslado', 'sku' => $t->RETA_SKU, 'desde' => $t->RETA_DESDE, 'hacia' => $t->RETA_HACIA, 'lote' => $t->RETA_LOTE,
            'cantidad' => $cantidad, 'motivo' => 'Reabastecimiento', 'docRef' => 'REAB-'.$t->RETA_ID, 'clave' => 'reab:'.$t->RETA_ID], $actor);
        if (! $r['ok']) {
            throw new \DomainException($r['mensaje']);
        }
        $t->refresh();
        if ($t->RETA_ESTADO === 'pendiente') {
            $t->fill(['RETA_ESTADO' => 'hecha', 'RETA_HECHA' => $cantidad, 'KARD_ID' => $r['movimientoId'], 'RETA_ACTOR' => mb_substr($actor->nombre, 0, 150),
                'RETA_CERRADAAT' => now()])->save();
        }
        Cache::forget('idg-reabasto-gen:'.$b->BODE_ID);

        return ['repetido' => $r['repetido'], 'cantidad' => $cantidad, 'movimientoId' => $r['movimientoId']];
    }

    public function cancelar(ReabastoTarea $t, string $motivo, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        if ($t->RETA_ESTADO !== 'pendiente') {
            throw new \DomainException('Solo se cancela una tarea pendiente.');
        }
        $t->fill(['RETA_ESTADO' => 'cancelada', 'RETA_MOTIVO' => mb_substr(trim($motivo), 0, 200), 'RETA_ACTOR' => mb_substr($actor->nombre, 0, 150), 'RETA_CERRADAAT' => now()])->save();
        TiempoReal::avisar($t->BODE_ID, 'inventario');
    }
}
