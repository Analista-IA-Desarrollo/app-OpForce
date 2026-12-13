<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\Ubicacion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Operacion\ClasificadorServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\FormatosServicio;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Inventario a partir de los archivos de SAP, para no armarlo a mano:
 *
 *  - Carga SAP (marbetes): al importar, los SKU que no están en el maestro de productos se agregan (SKU,
 *    descripción y unidades por caja leídas de la descripción: «X 24», «(12)», «6PACK»), y cada familia que
 *    llega tiene su ubicación de picking «FAM-<familia>» enlazada a ella. Los marbetes son lo que se va a
 *    despachar: el descuento lo hace MarbetesInventarioServicio.
 *  - Reporte de stock de SAP (MB52 o similar: Material, Texto breve, Almacén, Lote, UMB, Libre utilización,
 *    Bloqueado, En control calidad, Fecha de caducidad) en Inventario › Carga inicial: cada fila entra a la
 *    ubicación de la familia del SKU (o a «SAP-<almacén>» si no se sabe la familia); lo bloqueado y en control
 *    de calidad entra a «SAP-BLOQUEADO» y queda bloqueado. Los productos que falten se crean.
 */
class SapInventarioServicio
{
    const COLS = [
        'material' => 'sku', 'sku' => 'sku', 'codigo' => 'sku', 'codigosku' => 'sku', 'producto' => 'sku',
        'textobrevedematerial' => 'descripcion', 'textobrevematerial' => 'descripcion', 'descripcion' => 'descripcion', 'denominacion' => 'descripcion',
        'almacen' => 'almacen', 'alm' => 'almacen', 'ubicacion' => 'ubicacion', 'lote' => 'lote',
        'unidadmedidabase' => 'unidad', 'unidaddemedidabase' => 'unidad', 'umb' => 'unidad', 'um' => 'unidad', 'unidad' => 'unidad',
        'libreutilizacion' => 'libre', 'libreutil' => 'libre', 'stocklibre' => 'libre', 'cantidad' => 'libre', 'stock' => 'libre',
        'bloqueado' => 'bloqueado', 'stockbloqueado' => 'bloqueado', 'encontrolcalidad' => 'calidad', 'controlcalidad' => 'calidad', 'encalidad' => 'calidad',
        'fechadecaducidad' => 'vence', 'fechacaducidad' => 'vence', 'fecaducidad' => 'vence', 'caducidad' => 'vence', 'vencimiento' => 'vence', 'vence' => 'vence',
    ];

    const UBIC_BLOQUEADO = 'SAP-BLOQUEADO';

    public static function disponible(): bool
    {
        return Schema::hasTable('IDG_UBICACIONES') && Schema::hasColumn('IDG_MAESTRO_PRODUCTOS', 'MAPM_ACTIVO');
    }

    // ─── Familias y ubicaciones ──────────────────────────────────────────────

    /** Código de la ubicación de picking de una familia: «FAM-» + código de la familia, válido como código. */
    public static function codigoFamilia(string $familia): string
    {
        $t = mb_strtoupper(ClasificadorServicio::norm($familia) === '' ? 'X' : $familia);
        $t = \Normalizer::normalize($t, \Normalizer::FORM_D);
        $t = preg_replace('/\p{Mn}/u', '', $t);
        $partes = array_values(array_filter(array_map(fn ($p) => substr(preg_replace('/[^A-Z0-9]/', '', $p), 0, 10), preg_split('/[-\s_\/.]+/', $t))));

        return 'FAM-'.implode('-', array_slice($partes ?: ['X'], 0, 3));
    }

    /** Ubicación de picking de la familia (la crea si no existe). */
    public function ubicacionDeFamilia(Bodega $b, Familia $f, bool $crear = true): ?Ubicacion
    {
        $u = Ubicacion::where('BODE_ID', $b->BODE_ID)->where('FAMI_ID', $f->FAMI_ID)->where('UBIC_TIPO', 'picking')->orderBy('UBIC_ID')->first();
        if ($u || ! $crear) {
            return $u;
        }
        $cod = ReglasInventario::parsearCodigo(self::codigoFamilia($f->FAMI_CODIGO));

        return Ubicacion::firstOrCreate(['BODE_ID' => $b->BODE_ID, 'UBIC_CODIGO' => $cod['codigo']], [
            'UBIC_AREA' => $cod['partes']['area'], 'UBIC_PASILLO' => $cod['partes']['pasillo'] ?? null, 'UBIC_NIVEL' => $cod['partes']['nivel'] ?? null,
            'UBIC_POSICION' => $cod['partes']['posicion'] ?? null, 'UBIC_TIPO' => 'picking', 'UBIC_ESTADO' => 'activa', 'FAMI_ID' => $f->FAMI_ID]);
    }

    /** Ubicación «comodín» (SAP-<almacén>, SAP-BLOQUEADO) que se crea si hace falta. */
    public function ubicacionComodin(Bodega $b, string $codigo, string $tipo): Ubicacion
    {
        $cod = ReglasInventario::parsearCodigo($codigo);

        return Ubicacion::firstOrCreate(['BODE_ID' => $b->BODE_ID, 'UBIC_CODIGO' => $cod['codigo']], [
            'UBIC_AREA' => $cod['partes']['area'], 'UBIC_PASILLO' => $cod['partes']['pasillo'] ?? null, 'UBIC_NIVEL' => $cod['partes']['nivel'] ?? null,
            'UBIC_POSICION' => $cod['partes']['posicion'] ?? null, 'UBIC_TIPO' => $tipo, 'UBIC_ESTADO' => 'activa']);
    }

    /** Familia de un SKU: la que lo trae en su lista de productos, o la que lo acierta por sus reglas. */
    public static function familiaDeSku(Collection $familias, string $sku, string $descripcion): ?Familia
    {
        foreach ($familias as $f) {
            foreach ($f->FAMI_PRODUCTOS ?? [] as $p) {
                if (InventarioServicio::normSku($p['codigo'] ?? '') === $sku) {
                    return $f;
                }
            }
        }

        return ClasificadorServicio::familiaDe([['codigo' => $sku, 'descripcion' => $descripcion]], $familias->filter->tieneReglas());
    }

    // ─── Productos ──────────────────────────────────────────────────────────

    /**
     * Agrega al maestro los SKU que falten (no toca los que ya están). Unidades por caja: las de la
     * descripción si las trae («X 24»); si no, el producto queda solo en unidades hasta que suba el maestro.
     *
     * @param  array<string,array{descripcion:string,lote?:bool,vence?:bool}>  $faltan  por SKU
     */
    public function crearProductos(Bodega $b, array $faltan): int
    {
        $ya = MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereIn('MAPM_SKU', array_map('strval', array_keys($faltan)))->pluck('MAPM_SKU')->flip();
        $usuario = auth()->user()?->username ?? 'SYSTEM';
        $n = 0;
        foreach ($faltan as $sku => $p) {
            if (isset($ya[(string) $sku]) || ! preg_match('/^\d+$/', (string) $sku)) {
                continue;
            }
            $u = FormatosServicio::unidadesPorCaja($p['descripcion'] ?? '');
            MaestroProducto::create(['BODE_ID' => $b->BODE_ID, 'MAPM_SKU' => (string) $sku, 'MAPM_DESCRIPCION' => mb_substr($p['descripcion'] ?: (string) $sku, 0, 200),
                'MAPM_MEDIDA' => 'CJ', 'MAPM_UNIDADES' => $u > 1 ? $u : null, 'MAPM_MANEJALOTE' => ! empty($p['lote']), 'MAPM_MANEJAVENCE' => ! empty($p['vence']),
                'MAPM_ACTIVO' => true, 'MAPM_CREADOPOR' => $usuario]);
            $n++;
        }

        return $n;
    }

    /**
     * Después de la Carga SAP (marbetes): productos que falten en el maestro y la ubicación de picking de cada
     * familia que llegó. No mueve stock.
     *
     * @param  array<int,array{codigo:string,descripcion:string}>  $rows
     */
    public function desdeMarbetes(Bodega $b, array $rows, array $familiasIds): array
    {
        if (! self::disponible()) {
            return ['productosNuevos' => 0, 'ubicacionesNuevas' => 0];
        }
        $faltan = [];
        foreach ($rows as $r) {
            $sku = InventarioServicio::normSku($r['codigo'] ?? '');
            if ($sku !== '') {
                $faltan[$sku] ??= ['descripcion' => (string) ($r['descripcion'] ?? '')];
            }
        }
        $nuevosP = $this->crearProductos($b, $faltan);
        $nuevasU = 0;
        foreach (Familia::where('BODE_ID', $b->BODE_ID)->whereIn('FAMI_ID', $familiasIds)->get() as $f) {
            $u = $this->ubicacionDeFamilia($b, $f);
            $nuevasU += $u->wasRecentlyCreated ? 1 : 0;
        }
        if ($nuevosP || $nuevasU) {
            TiempoReal::avisar($b->BODE_ID, 'inventario');
        }

        return ['productosNuevos' => $nuevosP, 'ubicacionesNuevas' => $nuevasU];
    }

    // ─── Reporte de stock de SAP ─────────────────────────────────────────────

    /** ¿Las filas son un reporte de stock de SAP (material + libre utilización, sin columna de ubicación)? */
    public static function esReporteStock(array $filas): bool
    {
        foreach (array_slice($filas, 0, 30) as $f) {
            $cols = array_map(fn ($h) => self::COLS[MaestrosInventarioServicio::normal($h)] ?? null, (array) $f);
            if (in_array('sku', $cols, true) && ! in_array('ubicacion', $cols, true) && (in_array('libre', $cols, true) || in_array('almacen', $cols, true))) {
                return true;
            }
        }

        return false;
    }

    private static function numero(mixed $v): ?float
    {
        if ($v === null || trim((string) $v) === '') {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $t = str_replace([' ', "\u{00A0}"], '', (string) $v);
        // «1.234,5» (SAP en español) → 1234.5; «1,234.5» → 1234.5
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $t) || preg_match('/^-?\d+,\d+$/', $t)) {
            $t = str_replace(',', '.', str_replace('.', '', $t));
        } else {
            $t = str_replace(',', '', $t);
        }

        return is_numeric($t) ? (float) $t : null;
    }

    /**
     * Lee el reporte de stock y arma las líneas de la carga inicial (en unidades), con lo que hay que crear
     * antes de aplicarla: productos que falten y ubicaciones (de familia, SAP-<almacén>, SAP-BLOQUEADO).
     *
     * @param  array<string,MaestroProducto>  $productos  por SKU
     */
    public static function leerReporteStock(array $filas, array $productos, Collection $familias): array
    {
        $errores = $avisos = $lineas = [];
        $crearProductos = $ubicaciones = [];
        $iHead = null;
        $col = [];
        foreach (array_slice($filas, 0, 30, true) as $i => $f) {
            $c = [];
            foreach ((array) $f as $j => $h) {
                $k = self::COLS[MaestrosInventarioServicio::normal($h)] ?? null;
                if ($k && ! isset($c[$k])) {
                    $c[$k] = $j;
                }
            }
            if (isset($c['sku']) && (isset($c['libre']) || isset($c['bloqueado']))) {
                [$iHead, $col] = [$i, $c];
                break;
            }
        }
        if ($iHead === null) {
            return ['lineas' => [], 'errores' => [['fila' => 0, 'mensaje' => 'No encontré las columnas Material y Libre utilización (o Bloqueado) del reporte de stock.']], 'avisos' => [],
                'crearProductos' => [], 'ubicaciones' => []];
        }
        $sinUnidad = ! isset($col['unidad']);
        $loteIgnorado = $sinConversion = 0;
        $sinFamilia = [];
        foreach ($filas as $i => $f) {
            if ($i <= $iHead) {
                continue;
            }
            $celda = fn ($k) => isset($col[$k]) ? ($f[$col[$k]] ?? null) : null;
            $skuC = $celda('sku');
            if ($skuC === null || trim((string) $skuC) === '') {
                continue;
            }
            $fila = $i + 1;
            $sku = InventarioServicio::normSku(is_float($skuC) ? (string) (int) $skuC : $skuC);
            if (! preg_match('/^\d+$/', $sku)) {
                continue; // totales y subtítulos del reporte
            }
            $desc = trim((string) ($celda('descripcion') ?? ''));
            $libre = self::numero($celda('libre')) ?? 0;
            $bloq = (self::numero($celda('bloqueado')) ?? 0) + (self::numero($celda('calidad')) ?? 0);
            if ($libre <= 0 && $bloq <= 0) {
                continue;
            }
            $lote = trim((string) ($celda('lote') ?? '')) ?: null;
            $vence = $celda('vence') !== null && trim((string) $celda('vence')) !== '' ? MaestrosInventarioServicio::fechaExcel($celda('vence')) : null;
            $p = $productos[$sku] ?? null;
            $nuevo = $crearProductos[$sku] ?? null;
            if (! $p && ! $nuevo) {
                $nuevo = $crearProductos[$sku] = ['descripcion' => $desc ?: $sku, 'lote' => (bool) $lote, 'vence' => (bool) $vence];
            }
            if ($p && $p->MAPM_ACTIVO === false) {
                $errores[] = ['fila' => $fila, 'mensaje' => "El producto {$sku} está desactivado."];

                continue;
            }
            $manejaLote = $p ? (bool) $p->MAPM_MANEJALOTE : $nuevo['lote'];
            $manejaVence = $p ? (bool) $p->MAPM_MANEJAVENCE : $nuevo['vence'];
            if ($lote && ! $manejaLote) {
                $lote = null;
                $loteIgnorado++;
            }
            if ($manejaLote && ! $lote) {
                $errores[] = ['fila' => $fila, 'mensaje' => "El producto {$sku} maneja lote y la fila no lo trae."];

                continue;
            }
            if ($manejaVence && ! $vence) {
                $errores[] = ['fila' => $fila, 'mensaje' => "El producto {$sku} maneja vencimiento y la fila no trae una fecha válida."];

                continue;
            }
            if (! $manejaVence) {
                $vence = null;
            }

            // Unidad: UN se toma tal cual; caja/paquete se convierte con las unidades por caja.
            $um = mb_strtoupper(trim((string) ($celda('unidad') ?? '')));
            $porCaja = $p ? (($p->conversiones()['CJ'] ?? $p->conversiones()['PAQ'] ?? null)) : (($u = FormatosServicio::unidadesPorCaja($nuevo['descripcion'])) > 1 ? $u : null);
            $enUnidades = in_array($um, ['UN', 'UND', 'UNI', 'EA', 'ST', 'PZA', 'BOT'], true) || ($sinUnidad && ! $porCaja);
            $factor = $enUnidades ? 1 : $porCaja;
            if (! $factor) {
                $sinConversion++;
                $errores[] = ['fila' => $fila, 'mensaje' => "El producto {$sku} viene en {$um} y no tiene unidades por caja: sube el maestro de productos o el reporte en unidades."];

                continue;
            }
            // Dónde: ubicación de picking de su familia; si no, SAP-<almacén>.
            $fam = self::familiaDeSku($familias, $sku, $desc ?: ($p?->MAPM_DESCRIPCION ?? ''));
            if ($fam) {
                $ub = self::codigoFamilia($fam->FAMI_CODIGO);
                $ubicaciones[$ub] = ['tipo' => 'familia', 'familiaId' => $fam->FAMI_ID];
            } else {
                $alm = preg_replace('/[^A-Z0-9]/', '', mb_strtoupper((string) ($celda('almacen') ?? ''))) ?: 'STOCK';
                $ub = 'SAP-'.substr($alm, 0, 10);
                $ubicaciones[$ub] = ['tipo' => 'reserva'];
                $sinFamilia[$sku] = true;
            }
            $texto = fn ($n) => $p ? $p->textoCantidad($n) : "{$n} UN";
            if ($libre > 0) {
                $n = (int) round($libre * $factor);
                $lineas[] = ['fila' => $fila, 'sku' => $sku, 'ubicacion' => $ub, 'cantidad' => $n, 'lote' => $lote, 'vence' => $vence, 'texto' => $texto($n),
                    'descripcion' => $p?->MAPM_DESCRIPCION ?? $nuevo['descripcion'], 'nuevo' => ! $p];
            }
            if ($bloq > 0) {
                $n = (int) round($bloq * $factor);
                $ubicaciones[self::UBIC_BLOQUEADO] = ['tipo' => 'averias'];
                $lineas[] = ['fila' => "{$fila}-b", 'sku' => $sku, 'ubicacion' => self::UBIC_BLOQUEADO, 'cantidad' => $n, 'lote' => $lote, 'vence' => $vence, 'texto' => $texto($n),
                    'descripcion' => $p?->MAPM_DESCRIPCION ?? $nuevo['descripcion'], 'nuevo' => ! $p, 'bloquear' => true];
            }
        }
        if ($crearProductos) {
            $avisos[] = count($crearProductos).' producto(s) no estaban en el maestro: se crean con el SKU y la descripción del reporte (unidades por caja tomadas de la descripción cuando la traen).';
        }
        if ($sinFamilia) {
            $avisos[] = count($sinFamilia).' SKU sin familia conocida: van a la ubicación SAP-<almacén>. Muévelos luego con un traslado.';
        }
        if ($loteIgnorado) {
            $avisos[] = "{$loteIgnorado} fila(s) traen lote en productos que no manejan lote: se ignora el lote.";
        }
        if ($sinUnidad) {
            $avisos[] = 'El reporte no trae la unidad (UMB): las cantidades se toman en cajas cuando el producto tiene unidades por caja, y en unidades si no.';
        }
        if (isset($ubicaciones[self::UBIC_BLOQUEADO])) {
            $avisos[] = 'Lo bloqueado y en control de calidad entra a la ubicación SAP-BLOQUEADO y queda bloqueado.';
        }

        return ['lineas' => $lineas, 'errores' => $errores, 'avisos' => $avisos, 'crearProductos' => $crearProductos, 'ubicaciones' => $ubicaciones];
    }

    /** Antes de aplicar el reporte: crea los productos y las ubicaciones que hacen falta. */
    public function preparar(Bodega $b, array $crearProductos, array $ubicaciones): array
    {
        $np = $this->crearProductos($b, $crearProductos);
        $nu = 0;
        $familias = Familia::where('BODE_ID', $b->BODE_ID)->get()->keyBy('FAMI_ID');
        foreach ($ubicaciones as $codigo => $u) {
            $x = $u['tipo'] === 'familia' && isset($familias[$u['familiaId']])
                ? ($this->ubicacionDeFamilia($b, $familias[$u['familiaId']], false) ?? $this->ubicacionDeFamilia($b, $familias[$u['familiaId']]))
                : $this->ubicacionComodin($b, $codigo, $u['tipo']);
            $nu += $x->wasRecentlyCreated ? 1 : 0;
        }

        return ['productosNuevos' => $np, 'ubicacionesNuevas' => $nu];
    }

    /** Después de aplicar: bloquea los saldos que llegaron bloqueados en SAP (un movimiento por saldo). */
    public function bloquear(Bodega $b, string $cargaId, array $lineas, InventarioServicio $inv, ?Actor $actor = null): int
    {
        $n = 0;
        $vistos = [];
        foreach ($lineas as $l) {
            if (empty($l['bloquear'])) {
                continue;
            }
            $k = $l['ubicacion'].'|'.$l['sku'].'|'.($l['lote'] ?? '');
            if (isset($vistos[$k])) {
                continue;
            }
            $vistos[$k] = true;
            $r = $inv->mover($b, ['clave' => "{$cargaId}:bloq:{$l['sku']}:".($l['lote'] ?? '-'), 'tipo' => 'bloqueo', 'sku' => $l['sku'], 'lote' => $l['lote'] ?? null,
                'desde' => $l['ubicacion'], 'motivo' => 'Bloqueado o en control de calidad en SAP'], $actor);
            $n += $r['ok'] && ! $r['repetido'] ? 1 : 0;
        }

        return $n;
    }
}
