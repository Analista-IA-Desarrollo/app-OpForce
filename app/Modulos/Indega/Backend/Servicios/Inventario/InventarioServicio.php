<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Kardex;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\Stock;
use App\Modulos\Indega\Backend\Modelos\Ubicacion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Stock y kardex del WMS (port de inventario-tx.ts y de la API /api/inventario/*, WMS-FASE1 §3 y §4).
 *
 * Patrón: dentro de UNA transacción se bloquean los saldos que toca el movimiento, se leen el producto (del
 * maestro) y las ubicaciones, se llama a la regla pura ReglasInventario::aplicar y se escribe lo que devuelve:
 * saldos y movimiento del kardex. Si la regla devuelve error no se escribe nada. Cada movimiento trae una
 * clave (idempotencia): la misma clave dos veces devuelve el movimiento original sin aplicarlo otra vez (sin
 * señal y reintentos, doble toque).
 */
class InventarioServicio
{
    /** Líneas por transacción en la carga inicial. */
    const TANDA = 150;

    /** Motivos de ajuste y bloqueo sugeridos (BODE_CONFIG.ajusteMotivos), como los motivos de pausa. */
    const MOTIVOS_DEFECTO = ['Conteo físico', 'Avería', 'Vencido', 'Error de digitación', 'Devolución', 'Calidad / retiro de lote'];

    public static function motivos(Bodega $b): array
    {
        $m = $b->cfg('ajusteMotivos');

        return is_array($m) && $m ? array_values(array_filter(array_map(fn ($x) => trim((string) $x), $m))) : self::MOTIVOS_DEFECTO;
    }

    public function guardarMotivos(Bodega $b, array $motivos): array
    {
        $limpios = array_values(array_unique(array_filter(array_map(fn ($x) => mb_substr(trim((string) $x), 0, 80), $motivos))));
        $b->ajustarConfig(['ajusteMotivos' => $limpios]);
        $b->save();

        return $limpios;
    }

    // ─── Lectura del contexto ────────────────────────────────────────────────

    /** Productos del maestro por SKU (formato de la regla). */
    protected function productos(Bodega $b, array $skus): array
    {
        $out = [];
        foreach (MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereIn('MAPM_SKU', array_values(array_unique($skus)))->get() as $p) {
            $out[$p->MAPM_SKU] = ['sku' => $p->MAPM_SKU, 'activo' => $p->MAPM_ACTIVO !== false, 'manejaLote' => (bool) $p->MAPM_MANEJALOTE,
                'manejaVencimiento' => (bool) $p->MAPM_MANEJAVENCE];
        }

        return $out;
    }

    /** Ubicaciones por código: [codigo => Ubicacion]. */
    protected function ubicaciones(Bodega $b, array $codigos): Collection
    {
        return Ubicacion::where('BODE_ID', $b->BODE_ID)->whereIn('UBIC_CODIGO', array_values(array_unique(array_filter($codigos))))->get()->keyBy('UBIC_CODIGO');
    }

    /** Saldos bloqueados para escribir: [llave => fila Stock]. */
    protected function saldos(Bodega $b, Collection $ubics, array $pares): array
    {
        $ids = $ubics->pluck('UBIC_ID', 'UBIC_CODIGO');
        $q = Stock::where('BODE_ID', $b->BODE_ID)->where(function ($w) use ($pares, $ids) {
            foreach ($pares as [$codigo, $sku, $lote]) {
                if (isset($ids[$codigo])) {
                    $w->orWhere(fn ($x) => $x->where('UBIC_ID', $ids[$codigo])->where('STOC_SKU', $sku)->where('STOC_LOTE', $lote ?? ''));
                }
            }
        })->lockForUpdate()->get();
        $cod = $ubics->pluck('UBIC_CODIGO', 'UBIC_ID');
        $out = [];
        foreach ($q as $s) {
            $out[ReglasInventario::llave($cod[$s->UBIC_ID], $s->STOC_SKU, $s->STOC_LOTE === '' ? null : $s->STOC_LOTE)] = $s;
        }

        return $out;
    }

    private static function vista(?Stock $s): ?array
    {
        return $s ? ['cantidad' => (int) $s->STOC_CANTIDAD, 'estado' => $s->STOC_ESTADO, 'vence' => $s->STOC_VENCE] : null;
    }

    /** Escribe el movimiento del kardex y los saldos que devolvió la regla. */
    protected function escribir(Bodega $b, string $clave, array $r, array $filas, Collection $ubics, Actor $actor, string $ahora): Kardex
    {
        $m = $r['movimiento'];
        $k = Kardex::create([
            'BODE_ID' => $b->BODE_ID, 'KARD_TIPO' => $m['tipo'], 'KARD_SKU' => $m['sku'], 'KARD_LOTE' => $m['lote'], 'KARD_VENCE' => $m['vence'],
            'KARD_CANTIDAD' => $m['cantidad'], 'KARD_DESDE' => $m['desde'], 'KARD_HACIA' => $m['hacia'], 'KARD_SALDODESDE' => $m['saldoDesde'],
            'KARD_SALDOHACIA' => $m['saldoHacia'], 'KARD_MOTIVO' => $m['motivo'], 'KARD_DOCREF' => $m['docRef'], 'KARD_CLAVE' => $clave,
            'USER_ID' => auth()->id(), 'KARD_ACTOR' => mb_substr($actor->nombre, 0, 150), 'KARD_FECHA' => $ahora,
        ]);
        foreach ($r['cambios'] as $llave => $nuevo) {
            [$codigo, $sku, $lote] = explode('|', $llave, 3);
            $fila = $filas[$llave] ?? null;
            if ($nuevo === null) {
                $fila?->delete();

                continue;
            }
            $datos = ['STOC_CANTIDAD' => $nuevo['cantidad'], 'STOC_ESTADO' => $nuevo['estado'], 'STOC_VENCE' => $nuevo['vence'] ?? null,
                'KARD_ID' => $k->KARD_ID, 'STOC_FECHAMODIFICADO' => $ahora];
            if ($fila) {
                $fila->fill($datos)->save();
            } else {
                Stock::create($datos + ['BODE_ID' => $b->BODE_ID, 'UBIC_ID' => $ubics[$codigo]->UBIC_ID, 'STOC_SKU' => $sku, 'STOC_LOTE' => $lote]);
            }
        }

        return $k;
    }

    // ─── Movimiento ──────────────────────────────────────────────────────────

    /**
     * Aplica un movimiento (traslado, ajuste, bloqueo, desbloqueo). Idempotente por `clave`.
     *
     * $comprometido: solo para el ajuste de un conteo físico (ConteoServicio). Lo que los marbetes vivos tienen
     * comprometido en esa posición; deja que el ajuste de salida baje el saldo hasta −comprometido. Nunca viene
     * de la petición.
     *
     * @return array{ok:true,movimientoId:int,saldoDesde:?int,saldoHacia:?int,repetido:bool}|array{ok:false,error:string,mensaje:string,disponible?:int,detalle?:string}
     */
    public function mover(Bodega $b, array $e, ?Actor $actor = null, int $comprometido = 0): array
    {
        $actor ??= Actor::actual();
        $clave = mb_substr(trim((string) ($e['clave'] ?? '')), 0, 120);
        $e['sku'] = self::normSku($e['sku'] ?? '');
        foreach (['desde', 'hacia'] as $c) {
            $e[$c] = isset($e[$c]) ? (ReglasInventario::leerQr($e[$c]) ?? mb_strtoupper(trim((string) $e[$c]))) : null;
        }
        for ($intento = 0; ; $intento++) {
            try {
                $r = DB::transaction(function () use ($b, $e, $clave, $actor, $comprometido) {
                    $previo = Kardex::where('BODE_ID', $b->BODE_ID)->where('KARD_CLAVE', $clave)->first();
                    if ($previo) {
                        return ['ok' => true, 'movimientoId' => $previo->KARD_ID, 'saldoDesde' => $previo->KARD_SALDODESDE, 'saldoHacia' => $previo->KARD_SALDOHACIA, 'repetido' => true];
                    }
                    $lote = ReglasInventario::texto($e['lote'] ?? null);
                    $codigos = array_filter([$e['desde'], $e['hacia']]);
                    $ubics = $this->ubicaciones($b, $codigos);
                    $filas = $this->saldos($b, $ubics, array_map(fn ($c) => [$c, $e['sku'], $lote], $codigos));
                    $r = ReglasInventario::aplicar($e, [
                        'producto' => $this->productos($b, [$e['sku']])[$e['sku']] ?? null,
                        'ubicaciones' => $ubics->map(fn ($u) => ['estado' => $u->UBIC_ESTADO])->all(),
                        'saldos' => array_map([self::class, 'vista'], $filas),
                        'comprometido' => $comprometido,
                    ]);
                    if (! $r['ok']) {
                        return $r;
                    }
                    $k = $this->escribir($b, $clave, $r, $filas, $ubics, $actor, now()->format('Y-m-d H:i:s.v'));

                    return ['ok' => true, 'movimientoId' => $k->KARD_ID, 'saldoDesde' => $k->KARD_SALDODESDE, 'saldoHacia' => $k->KARD_SALDOHACIA, 'repetido' => false];
                });
                break;
            } catch (UniqueConstraintViolationException $ex) {
                // Dos movimientos a la vez sobre un saldo nuevo, o la misma clave dos veces: se reintenta una vez.
                if ($intento >= 1) {
                    throw $ex;
                }
            }
        }
        if (! $r['ok']) {
            return $r + ['mensaje' => self::mensaje($r)];
        }
        if (! $r['repetido']) {
            TiempoReal::avisar($b->BODE_ID, 'inventario');
        }

        return $r;
    }

    public static function mensaje(array $r): string
    {
        $m = ReglasInventario::MENSAJES[$r['error']] ?? $r['error'];
        if (! empty($r['detalle'])) {
            $m .= ": {$r['detalle']}";
        }
        if ($r['error'] === 'STOCK_INSUFICIENTE') {
            $m .= ' (hay '.($r['disponible'] ?? 0).' unidades).';
        } elseif (in_array($r['error'], ['UBICACION_INEXISTENTE', 'UBICACION_NO_ACTIVA'], true)) {
            $m .= '.';
        }

        return $m;
    }

    public static function normSku(mixed $s): string
    {
        return preg_replace('/^0+(?=\d)/', '', trim((string) $s));
    }

    /** SKU a partir de lo que se escribió o escaneó: el SKU, o el EAN/DUN de su caja. */
    public static function resolverSku(Bodega $b, mixed $texto): string
    {
        $t = trim((string) $texto);
        $sku = self::normSku($t);
        if ($t === '' || MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', $sku)->exists()) {
            return $sku;
        }

        return MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereRaw('"MAPM_EAN" @> ?::jsonb', [json_encode([$t])])->value('MAPM_SKU') ?? $sku;
    }

    // ─── Carga inicial ──────────────────────────────────────────────────────

    /**
     * Aplica la carga inicial en tandas de 150 líneas: cada tanda en UNA transacción (entran todas sus líneas
     * nuevas o ninguna). Cada línea es un movimiento `carga_inicial` con clave `cargaId:fila`; las que ya se
     * aplicaron (reenvío del mismo archivo) cuentan como repetidas y no tocan el stock.
     *
     * @param  array<int,array{fila:int,sku:string,ubicacion:string,cantidad:int,lote:?string,vence:?string}>  $lineas
     */
    public function cargaInicial(Bodega $b, string $cargaId, array $lineas, ?string $archivo = null, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        $aplicadas = $repetidas = 0;
        foreach (array_chunk($lineas, self::TANDA) as $tanda) {
            try {
                $r = DB::transaction(function () use ($b, $cargaId, $tanda, $actor, $archivo) {
                    $claves = array_map(fn ($l) => "{$cargaId}:{$l['fila']}", $tanda);
                    $hechas = Kardex::where('BODE_ID', $b->BODE_ID)->whereIn('KARD_CLAVE', $claves)->pluck('KARD_CLAVE')->flip();
                    $ubics = $this->ubicaciones($b, array_column($tanda, 'ubicacion'));
                    $productos = $this->productos($b, array_column($tanda, 'sku'));
                    $filas = $this->saldos($b, $ubics, array_map(fn ($l) => [$l['ubicacion'], $l['sku'], $l['lote'] ?? null], $tanda));
                    $saldos = array_map([self::class, 'vista'], $filas);
                    $ubicCtx = $ubics->map(fn ($u) => ['estado' => $u->UBIC_ESTADO])->all();
                    $ahora = now()->format('Y-m-d H:i:s.v');
                    $errores = [];
                    $n = $rep = 0;
                    foreach ($tanda as $i => $l) {
                        if (isset($hechas[$claves[$i]])) {
                            $rep++;

                            continue;
                        }
                        $r = ReglasInventario::aplicar(['tipo' => 'carga_inicial', 'sku' => $l['sku'], 'cantidad' => (int) $l['cantidad'], 'lote' => $l['lote'] ?? null,
                            'vence' => $l['vence'] ?? null, 'hacia' => $l['ubicacion'], 'docRef' => $archivo ? mb_substr($archivo, 0, 80) : $cargaId],
                            ['producto' => $productos[$l['sku']] ?? null, 'ubicaciones' => $ubicCtx, 'saldos' => $saldos]);
                        if (! $r['ok']) {
                            $errores[] = ['fila' => $l['fila'], 'mensaje' => self::mensaje($r)];

                            continue;
                        }
                        if ($errores) {
                            continue;
                        }
                        // Las líneas siguientes de la tanda ven lo que dejaron las anteriores.
                        $this->escribir($b, $claves[$i], $r, $filas, $ubics, $actor, $ahora);
                        foreach ($r['cambios'] as $llave => $nuevo) {
                            $saldos[$llave] = $nuevo;
                            $filas[$llave] = Stock::where('UBIC_ID', $ubics[explode('|', $llave)[0]]->UBIC_ID)->where('STOC_SKU', $l['sku'])
                                ->where('STOC_LOTE', $l['lote'] ?? '')->first();
                        }
                        $n++;
                    }
                    if ($errores) {
                        // La tanda no entra completa: se deshace lo escrito.
                        throw new \RuntimeException(json_encode($errores));
                    }

                    return ['ok' => true, 'aplicadas' => $n, 'repetidas' => $rep];
                });
            } catch (\RuntimeException $ex) {
                $err = json_decode($ex->getMessage(), true);
                if (! is_array($err)) {
                    throw $ex;
                }

                return ['ok' => false, 'aplicadas' => $aplicadas, 'repetidas' => $repetidas, 'errores' => $err];
            }
            $aplicadas += $r['aplicadas'];
            $repetidas += $r['repetidas'];
        }
        if ($aplicadas) {
            TiempoReal::avisar($b->BODE_ID, 'inventario');
        }

        return ['ok' => true, 'aplicadas' => $aplicadas, 'repetidas' => $repetidas];
    }

    // ─── Estado de maestros (invariantes 7 y 8) ──────────────────────────────

    public function tieneStock(Bodega $b, ?string $sku = null, ?int $ubicId = null): ?Stock
    {
        return Stock::where('BODE_ID', $b->BODE_ID)->when($sku, fn ($q) => $q->where('STOC_SKU', $sku))->when($ubicId, fn ($q) => $q->where('UBIC_ID', $ubicId))
            ->with('ubicacion')->first();
    }

    // ─── Consultas ──────────────────────────────────────────────────────────

    /** Saldos con su ubicación, filtrados por SKU, descripción, EAN o código de ubicación. */
    public function saldosFiltrados(Bodega $b, string $q = '', int $limite = 3000): Collection
    {
        $q = trim($q);
        $consulta = DB::table('IDG_STOCK as s')->join('IDG_UBICACIONES as u', 'u.UBIC_ID', '=', 's.UBIC_ID')
            ->leftJoin('IDG_MAESTRO_PRODUCTOS as p', fn ($j) => $j->on('p.BODE_ID', '=', 's.BODE_ID')->on('p.MAPM_SKU', '=', 's.STOC_SKU'))
            ->where('s.BODE_ID', $b->BODE_ID);
        if ($q !== '') {
            $qu = mb_strtoupper($q);
            $cod = ReglasInventario::leerQr($q) ?? $qu;
            $consulta->where(fn ($w) => $w->where('s.STOC_SKU', self::normSku($q))->orWhere('s.STOC_SKU', 'like', '%'.$q.'%')
                ->orWhere('p.MAPM_DESCRIPCION', 'ilike', '%'.$q.'%')->orWhere('u.UBIC_CODIGO', 'like', $cod.'%')
                ->orWhereRaw('p."MAPM_EAN" @> ?::jsonb', [json_encode([$q])]));
        }

        return $consulta->orderBy('s.STOC_SKU')->orderBy('u.UBIC_CODIGO')->orderBy('s.STOC_VENCE')->limit($limite)
            ->get(['s.STOC_ID', 's.STOC_SKU', 's.STOC_LOTE', 's.STOC_VENCE', 's.STOC_CANTIDAD', 's.STOC_ESTADO', 'u.UBIC_CODIGO', 'u.UBIC_TIPO', 'u.UBIC_ESTADO',
                'p.MAPM_DESCRIPCION', 'p.MAPM_MEDIDA', 'p.MAPM_UNIDADES']);
    }

    /** Existencias agrupadas por producto (total, disponible, bloqueado y desglose) y por ubicación. */
    public function existencias(Bodega $b, string $q = ''): array
    {
        $saldos = $this->saldosFiltrados($b, $q);
        $maestros = MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereIn('MAPM_SKU', $saldos->pluck('STOC_SKU')->unique()->values())->get()->keyBy('MAPM_SKU');
        $txt = fn ($sku, $n) => isset($maestros[$sku]) ? $maestros[$sku]->textoCantidad((int) $n) : "{$n} UN";
        $fila = fn ($s) => ['ubicacion' => $s->UBIC_CODIGO, 'tipoUbicacion' => $s->UBIC_TIPO, 'sku' => $s->STOC_SKU, 'descripcion' => $s->MAPM_DESCRIPCION,
            'lote' => $s->STOC_LOTE === '' ? null : $s->STOC_LOTE, 'vence' => $s->STOC_VENCE, 'cantidad' => (int) $s->STOC_CANTIDAD,
            'texto' => $txt($s->STOC_SKU, $s->STOC_CANTIDAD), 'estado' => $s->STOC_ESTADO];
        $porProducto = $saldos->groupBy('STOC_SKU')->map(function ($g, $sku) use ($fila, $txt, $maestros) {
            $total = (int) $g->sum('STOC_CANTIDAD');
            $bloq = (int) $g->where('STOC_ESTADO', 'bloqueado')->sum('STOC_CANTIDAD');

            return ['sku' => (string) $sku, 'descripcion' => $g->first()->MAPM_DESCRIPCION, 'total' => $total, 'totalTexto' => $txt($sku, $total),
                'disponible' => $total - $bloq, 'bloqueado' => $bloq, 'saldos' => $g->map($fila)->values(),
                'porCaja' => isset($maestros[$sku]) ? ($maestros[$sku]->conversiones()['CJ'] ?? $maestros[$sku]->conversiones()['PAQ'] ?? null) : null];
        })->sortBy(fn ($x) => ($x['descripcion'] ?? '~').$x['sku'])->values();
        $porUbicacion = $saldos->groupBy('UBIC_CODIGO')->map(fn ($g, $c) => ['codigo' => (string) $c, 'tipo' => $g->first()->UBIC_TIPO,
            'total' => (int) $g->sum('STOC_CANTIDAD'), 'saldos' => $g->map($fila)->sortBy('sku')->values()])->sortKeys()->values();

        $negativos = $saldos->filter(fn ($s) => (int) $s->STOC_CANTIDAD < 0);

        return ['porProducto' => $porProducto, 'porUbicacion' => $porUbicacion, 'saldos' => $saldos->count(),
            'unidades' => (int) $saldos->where('STOC_CANTIDAD', '>', 0)->sum('STOC_CANTIDAD'), 'productos' => $porProducto->count(), 'ubicaciones' => $porUbicacion->count(),
            // Saldos negativos: lo que los marbetes ya descontaron y todavía no tiene stock (se compensa al cargar el inventario).
            'comprometido' => (int) -$negativos->sum('STOC_CANTIDAD'), 'skusSinStock' => $negativos->pluck('STOC_SKU')->unique()->count()];
    }

    /** Kardex con filtros (sku, ubicación, tipo, fechas, usuario), lo más reciente primero. */
    public function kardex(Bodega $b, array $f, int $limite = 300): array
    {
        $q = Kardex::where('BODE_ID', $b->BODE_ID);
        if ($sku = trim((string) ($f['sku'] ?? ''))) {
            $q->where('KARD_SKU', self::normSku($sku));
        }
        if ($u = trim((string) ($f['ubicacion'] ?? ''))) {
            $u = ReglasInventario::leerQr($u) ?? mb_strtoupper($u);
            $q->where(fn ($w) => $w->where('KARD_DESDE', $u)->orWhere('KARD_HACIA', $u));
        }
        if (! empty($f['tipo']) && isset(Kardex::TIPOS[$f['tipo']])) {
            $q->where('KARD_TIPO', $f['tipo']);
        }
        if (! empty($f['desde'])) {
            $q->where('KARD_FECHA', '>=', $f['desde'].' 00:00:00');
        }
        if (! empty($f['hasta'])) {
            $q->where('KARD_FECHA', '<=', $f['hasta'].' 23:59:59.999');
        }
        if ($a = trim((string) ($f['usuario'] ?? ''))) {
            $q->where('KARD_ACTOR', 'ilike', '%'.$a.'%');
        }

        return $q->orderByDesc('KARD_FECHA')->orderByDesc('KARD_ID')->limit($limite)->get()->map->paraVista()->all();
    }

    /**
     * Comprueba que el kardex cuadra (invariante 3, scripts/verificar-kardex.mjs): por ubicación, SKU y lote,
     * entradas − salidas = saldo. Devuelve las diferencias (vacío = todo cuadra).
     */
    public function verificarKardex(Bodega $b): array
    {
        $neto = [];
        $movs = DB::table('IDG_KARDEX')->where('BODE_ID', $b->BODE_ID)->whereNotIn('KARD_TIPO', ReglasInventario::DE_ESTADO)
            ->selectRaw('"KARD_DESDE" as desde, "KARD_HACIA" as hacia, "KARD_SKU" as sku, coalesce("KARD_LOTE", \'\') as lote, sum("KARD_CANTIDAD") as n')
            ->groupBy('KARD_DESDE', 'KARD_HACIA', 'KARD_SKU', 'KARD_LOTE')->get();
        foreach ($movs as $m) {
            if ($m->hacia) {
                $neto["{$m->hacia}|{$m->sku}|{$m->lote}"] = ($neto["{$m->hacia}|{$m->sku}|{$m->lote}"] ?? 0) + (int) $m->n;
            }
            if ($m->desde) {
                $neto["{$m->desde}|{$m->sku}|{$m->lote}"] = ($neto["{$m->desde}|{$m->sku}|{$m->lote}"] ?? 0) - (int) $m->n;
            }
        }
        $stock = [];
        foreach ($this->saldosFiltrados($b, '', PHP_INT_MAX) as $s) {
            $stock["{$s->UBIC_CODIGO}|{$s->STOC_SKU}|{$s->STOC_LOTE}"] = (int) $s->STOC_CANTIDAD;
        }
        $dif = [];
        foreach (array_unique(array_merge(array_keys($neto), array_keys($stock))) as $k) {
            $kx = (int) ($neto[$k] ?? 0);
            $st = (int) ($stock[$k] ?? 0);
            if ($kx !== $st) {
                [$u, $sku, $lote] = explode('|', $k, 3);
                $dif[] = ['ubicacion' => $u, 'sku' => $sku, 'lote' => $lote ?: null, 'kardex' => $kx, 'stock' => $st];
            }
        }

        return $dif;
    }
}
