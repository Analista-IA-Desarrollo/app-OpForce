<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Devolucion;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Kardex;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;

/**
 * Los marbetes de SAP y las devoluciones mueven el inventario:
 *
 *  - Un marbete es producto que va a salir: al cargarlo se DESCUENTA de la ubicación de picking de su familia
 *    (FAM-<familia>). Si todavía no hay stock, el saldo queda negativo: es lo comprometido que falta poner, y se
 *    compensa solo cuando entra el inventario (carga inicial, reporte de SAP, ajuste o devolución).
 *  - El descuento sigue al marbete: si se complementa o cambia una cantidad se ajusta, si se cancela vuelve
 *    completo, y al terminarlo queda lo que de verdad se armó (un producto que no se armó, por ejemplo con una
 *    incidencia respondida «despacha sin él», vuelve al inventario).
 *  - Cajas a unidades con las unidades por caja del maestro (+ las sueltas del PDF, «(+4 und)»). Un SKU sin
 *    unidades por caja no se descuenta todavía: queda pendiente y entra al recalcular (al subir el maestro).
 *  - Devolución: entra a la ubicación DEVOLUCION. Al clasificarla, lo apto pasa a la ubicación de su familia
 *    (vuelve a estar disponible para salir y compensa lo comprometido); dañado, vencido o destrucción pasa a
 *    AVERIAS.
 *
 * Todo con movimientos del kardex (salida_marbete, reverso_marbete, devolucion, traslado): se puede rastrear y
 * repetirlo no duplica (la cuenta se hace contra lo ya descontado de ese marbete).
 */
class MarbetesInventarioServicio
{
    const UBIC_DEVOLUCION = 'DEVOLUCION';

    const UBIC_AVERIAS = 'AVERIAS';

    public function __construct(protected InventarioServicio $inv, protected SapInventarioServicio $sap) {}

    public static function docRef(Marbete $m): string
    {
        return mb_substr("Marbete {$m->MARB_CODIGO} #{$m->MARB_ID}", 0, 80);
    }

    /** Sueltas que el lector del PDF dejó en la descripción: «… (+4 und)». */
    public static function sueltas(?string $desc): int
    {
        return preg_match('/\(\+(\d+)\s*und\)/i', (string) $desc, $m) ? (int) $m[1] : 0;
    }

    /**
     * Unidades que el marbete debe tener descontadas por SKU: lo pedido mientras está en cola o en curso, lo
     * armado cuando terminó (cantidad real de los productos listos) y nada si se canceló.
     * Devuelve [sku => unidades | null] (null = sin unidades por caja: no se puede convertir todavía).
     */
    public static function objetivo(Marbete $m, array $porCaja): array
    {
        $out = [];
        foreach ($m->productos as $p) {
            $sku = InventarioServicio::normSku($p->MAPR_CODIGO);
            if (! array_key_exists($sku, $out)) {
                $out[$sku] = 0;
            }
            if ($m->MARB_ESTADO === 'cancelled' || ($m->MARB_ESTADO === 'completed' && ! $p->listo())) {
                continue;
            }
            $cajas = $m->MARB_ESTADO === 'completed' ? (int) ($p->MAPR_CANTIDADREAL ?? $p->MAPR_CANTIDAD) : (int) $p->MAPR_CANTIDAD;
            $f = $porCaja[$sku] ?? null;
            if (! $f) {
                $out[$sku] = null;

                continue;
            }
            if ($out[$sku] !== null) {
                $out[$sku] += $cajas * $f + self::sueltas($p->MAPR_DESCRIPCION);
            }
        }

        return $out;
    }

    /** Unidades por caja (o paquete) de cada SKU según el maestro. */
    protected function porCaja(Bodega $b, array $skus): array
    {
        $out = [];
        foreach (MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereIn('MAPM_SKU', array_values(array_unique($skus)))->get() as $p) {
            $c = $p->conversiones();
            $out[$p->MAPM_SKU] = $c['CJ'] ?? $c['PAQ'] ?? null;
        }

        return $out;
    }

    /** Deja descontado del inventario lo que corresponde al marbete. Devuelve {movimientos, pendientes}. */
    public function sincronizar(Marbete $m, ?Actor $actor = null): array
    {
        if (! SapInventarioServicio::disponible()) {
            return ['movimientos' => 0, 'pendientes' => 0];
        }
        $m->loadMissing(['productos', 'familia']);
        $b = Bodega::find($m->BODE_ID);
        $skus = $m->productos->map(fn ($p) => InventarioServicio::normSku($p->MAPR_CODIGO))->all();
        $obj = self::objetivo($m, $this->porCaja($b, $skus));
        $ref = self::docRef($m);
        $hecho = Kardex::where('BODE_ID', $b->BODE_ID)->where('KARD_DOCREF', $ref)->whereIn('KARD_TIPO', ['salida_marbete', 'reverso_marbete'])
            ->selectRaw('"KARD_SKU" as sku, sum(case when "KARD_TIPO" = \'salida_marbete\' then "KARD_CANTIDAD" else -"KARD_CANTIDAD" end) as neto, count(*) as n, max("KARD_DESDE") as desde, max("KARD_HACIA") as hacia')
            ->groupBy('KARD_SKU')->get()->keyBy('sku');
        $ubic = $m->familia ? $this->sap->ubicacionDeFamilia($b, $m->familia)->UBIC_CODIGO : null;
        $movs = $pend = 0;
        foreach ($obj as $sku => $objetivo) {
            if ($objetivo === null) {
                $pend++;

                continue;
            }
            $h = $hecho[$sku] ?? null;
            $dif = $objetivo - (int) ($h->neto ?? 0);
            // La ubicación es la de los movimientos anteriores del marbete (si cambió de familia, se devuelve allá).
            $donde = $h ? ($h->desde ?: $h->hacia) : $ubic;
            if ($dif === 0 || ! $donde) {
                continue;
            }
            $r = $this->inv->mover($b, ['clave' => mb_substr("{$ref}:{$sku}:".((int) ($h->n ?? 0) + 1), 0, 120), 'tipo' => $dif > 0 ? 'salida_marbete' : 'reverso_marbete',
                'sku' => (string) $sku, 'cantidad' => abs($dif), 'desde' => $dif > 0 ? $donde : null, 'hacia' => $dif > 0 ? null : $donde, 'docRef' => $ref], $actor);
            $movs += $r['ok'] && ! $r['repetido'] ? 1 : 0;
        }

        return ['movimientos' => $movs, 'pendientes' => $pend];
    }

    /** Recalcula los marbetes vivos y recientes (al subir el maestro, o desde Inventario). */
    public function recalcular(Bodega $b, int $dias = 14): array
    {
        $tot = ['marbetes' => 0, 'movimientos' => 0, 'pendientes' => 0];
        Marbete::with(['productos', 'familia'])->where('BODE_ID', $b->BODE_ID)
            ->where(fn ($q) => $q->where('MARB_ARCHIVADO', false)->orWhere('MARB_FECHACREADO', '>=', now()->subDays($dias)))
            ->orderBy('MARB_ID')->chunk(200, function ($ms) use (&$tot) {
                foreach ($ms as $m) {
                    $r = $this->sincronizar($m);
                    $tot['marbetes']++;
                    $tot['movimientos'] += $r['movimientos'];
                    $tot['pendientes'] += $r['pendientes'];
                }
            });

        return $tot;
    }

    /** Sincroniza sin detener a quien llama (la carga de marbetes, cancelar, terminar…): un error solo se reporta. */
    public function sincronizarSeguro(Marbete $m): void
    {
        try {
            $this->sincronizar($m);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // ─── Devoluciones ───────────────────────────────────────────────────────

    /** Ubicación que corresponde a una devolución según su clasificación. */
    public function ubicacionDevolucion(Bodega $b, Devolucion $d): string
    {
        if (! $d->DEVO_CLASIFICACION) {
            return $this->sap->ubicacionComodin($b, self::UBIC_DEVOLUCION, 'recepcion')->UBIC_CODIGO;
        }
        if ($d->DEVO_CLASIFICACION !== 'apto') {
            return $this->sap->ubicacionComodin($b, self::UBIC_AVERIAS, 'averias')->UBIC_CODIGO;
        }
        // Apto: vuelve a la familia del marbete (o la del SKU) para poder salir otra vez.
        $fam = $d->MARB_ID ? Marbete::with('familia')->find($d->MARB_ID)?->familia : null;
        $fam ??= SapInventarioServicio::familiaDeSku(Familia::where('BODE_ID', $b->BODE_ID)->get(), $d->DEVO_SKU, (string) $d->DEVO_DESCRIPCION);

        return $fam ? $this->sap->ubicacionDeFamilia($b, $fam)->UBIC_CODIGO : $this->sap->ubicacionComodin($b, self::UBIC_DEVOLUCION, 'recepcion')->UBIC_CODIGO;
    }

    /**
     * Entrada o reubicación de una devolución: la primera vez entra a DEVOLUCION (o directo a donde la mande
     * su clasificación); si se clasifica después, se traslada. Lo que el kardex ya registró no se repite.
     */
    public function devolucion(Devolucion $d, ?Actor $actor = null): ?string
    {
        if (! SapInventarioServicio::disponible() || $d->DEVO_CANTIDAD <= 0) {
            return null;
        }
        $b = Bodega::find($d->BODE_ID);
        $sku = InventarioServicio::normSku($d->DEVO_SKU);
        $ref = mb_substr("Devolución #{$d->DEVO_ID}", 0, 80);
        if (! MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', $sku)->exists()) {
            $this->sap->crearProductos($b, [$sku => ['descripcion' => (string) ($d->DEVO_DESCRIPCION ?: $sku)]]);
        }
        $movs = Kardex::where('BODE_ID', $b->BODE_ID)->where('KARD_DOCREF', $ref)->orderBy('KARD_ID')->get();
        $destino = $this->ubicacionDevolucion($b, $d);
        if ($movs->isEmpty()) {
            $r = $this->inv->mover($b, ['clave' => "{$ref}:1", 'tipo' => 'devolucion', 'sku' => $sku, 'cantidad' => (int) $d->DEVO_CANTIDAD, 'hacia' => $destino, 'docRef' => $ref], $actor);

            return $r['ok'] ? null : $r['mensaje'];
        }
        $actual = $movs->last()->KARD_HACIA;
        if ($actual === $destino) {
            return null;
        }
        $r = $this->inv->mover($b, ['clave' => "{$ref}:".($movs->count() + 1), 'tipo' => 'traslado', 'sku' => $sku, 'cantidad' => (int) $d->DEVO_CANTIDAD,
            'desde' => $actual, 'hacia' => $destino, 'docRef' => $ref], $actor);

        return $r['ok'] ? null : $r['mensaje'];
    }
}
