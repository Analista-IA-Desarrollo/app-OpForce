<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\Ubicacion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\MaestroServicio;
use DomainException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;

/**
 * Maestros del WMS: ubicaciones (ubicaciones.ts), productos (productos-wms.ts, sobre el maestro de productos
 * que ya usa el plan por capas) y lectura del Excel de carga inicial (carga-inicial.ts).
 * Las lecturas de Excel son puras sobre las filas: validan fila por fila para la vista previa.
 */
class MaestrosInventarioServicio
{
    public function __construct(protected InventarioServicio $inv) {}

    /** Minúsculas, sin tildes ni signos: «Código» → «codigo». */
    public static function normal(mixed $s): string
    {
        $t = \Normalizer::normalize((string) ($s ?? ''), \Normalizer::FORM_D);

        return preg_replace('/[^a-z0-9]/', '', mb_strtolower(preg_replace('/\p{Mn}/u', '', $t)));
    }

    private static function vacio(mixed $v): bool
    {
        return $v === null || trim((string) $v) === '';
    }

    /** Filas de la primera hoja de un Excel/CSV. */
    public static function filasDe(string $ruta): array
    {
        return IOFactory::load($ruta)->getActiveSheet()->toArray(null, true, false, false);
    }

    // ─── Ubicaciones ─────────────────────────────────────────────────────────

    const COLS_UBIC = ['codigo' => 'codigo', 'ubicacion' => 'codigo', 'tipo' => 'tipo', 'capacidad' => 'capacidad', 'capacidadpallets' => 'capacidad',
        'familia' => 'familia', 'sku' => 'sku', 'skufijo' => 'sku', 'estado' => 'estado'];

    const TIPOS_UBIC = ['picking' => 'picking', 'reserva' => 'reserva', 'piso' => 'piso', 'recepcion' => 'recepcion', 'despacho' => 'despacho',
        'averias' => 'averias', 'averia' => 'averias'];

    /**
     * Lee el Excel de ubicaciones: la fila de encabezados es la primera con columna CODIGO; las demás son
     * opcionales. Sin TIPO → reserva; sin ESTADO → activa. Errores por fila (número de fila del Excel).
     */
    public static function leerExcelUbicaciones(array $filas, array $familiasPorCodigo = []): array
    {
        $errores = $avisos = $ubic = [];
        $iHead = null;
        foreach ($filas as $i => $f) {
            foreach ((array) $f as $c) {
                if ((self::COLS_UBIC[self::normal($c)] ?? null) === 'codigo') {
                    $iHead = $i;
                    break 2;
                }
            }
        }
        if ($iHead === null) {
            return ['ubicaciones' => [], 'avisos' => [], 'errores' => [['fila' => 0, 'mensaje' => 'No encontré la columna CODIGO en el archivo.']]];
        }
        $col = [];
        foreach ((array) $filas[$iHead] as $j => $c) {
            $k = self::COLS_UBIC[self::normal($c)] ?? null;
            if ($k && ! isset($col[$k])) {
                $col[$k] = $j;
            }
        }
        $celda = fn ($f, $k) => isset($col[$k]) ? ($f[$col[$k]] ?? null) : null;
        $vistos = [];
        foreach ($filas as $i => $f) {
            if ($i <= $iHead || ! array_filter((array) $f, fn ($v) => ! self::vacio($v))) {
                continue;
            }
            $fila = $i + 1;
            $cod = ReglasInventario::parsearCodigo((string) $celda($f, 'codigo'));
            if (! $cod['ok']) {
                $errores[] = ['fila' => $fila, 'mensaje' => $cod['error']];

                continue;
            }
            $tTxt = self::normal($celda($f, 'tipo'));
            $tipo = $tTxt === '' ? 'reserva' : (self::TIPOS_UBIC[$tTxt] ?? null);
            if (! $tipo) {
                $errores[] = ['fila' => $fila, 'mensaje' => 'Tipo «'.$celda($f, 'tipo').'» no existe. Use: picking, reserva, piso, recepcion, despacho, averias.'];

                continue;
            }
            $eTxt = self::normal($celda($f, 'estado'));
            $estado = $eTxt === '' ? 'activa' : (in_array($eTxt, Ubicacion::ESTADOS, true) ? $eTxt : null);
            if (! $estado) {
                $errores[] = ['fila' => $fila, 'mensaje' => 'Estado «'.$celda($f, 'estado').'» no existe. Use: activa, bloqueada o inactiva.'];

                continue;
            }
            $cap = $celda($f, 'capacidad');
            if (! self::vacio($cap) && (! is_numeric($cap) || (int) $cap != $cap || (int) $cap <= 0)) {
                $errores[] = ['fila' => $fila, 'mensaje' => "Capacidad «{$cap}» no es válida: debe ser un número entero de pallets mayor que 0."];

                continue;
            }
            $fam = trim((string) $celda($f, 'familia'));
            if ($fam !== '' && ! isset($familiasPorCodigo[mb_strtoupper($fam)])) {
                $avisos[] = "Fila {$fila}: la familia {$fam} no existe; la ubicación queda sin familia.";
            }
            if (isset($vistos[$cod['codigo']])) {
                $avisos[] = "El código {$cod['codigo']} está repetido (fila {$fila}); se usa la primera aparición.";

                continue;
            }
            $vistos[$cod['codigo']] = true;
            $sku = $celda($f, 'sku');
            $ubic[] = ['codigo' => $cod['codigo'], 'partes' => $cod['partes'], 'tipo' => $tipo, 'estado' => $estado,
                'capacidad' => self::vacio($cap) ? null : (int) $cap, 'skuFijo' => self::vacio($sku) ? null : InventarioServicio::normSku(is_float($sku) ? (string) (int) $sku : $sku),
                'familiaId' => $fam !== '' ? ($familiasPorCodigo[mb_strtoupper($fam)] ?? null) : null];
        }

        return ['ubicaciones' => $ubic, 'errores' => $errores, 'avisos' => $avisos];
    }

    public static function familiasPorCodigo(Bodega $b): array
    {
        return Familia::where('BODE_ID', $b->BODE_ID)->pluck('FAMI_ID', 'FAMI_CODIGO')->mapWithKeys(fn ($id, $c) => [mb_strtoupper($c) => $id])->all();
    }

    /**
     * Crea o actualiza ubicaciones (por código: reimportar actualiza, no duplica). Pasar a «inactiva» solo
     * si no tiene stock (invariante 7): esas filas se informan y conservan su estado.
     */
    public function guardarUbicaciones(Bodega $b, array $lista): array
    {
        $nuevas = $cambiadas = 0;
        $avisos = [];
        foreach ($lista as $u) {
            $p = $u['partes'];
            $existe = Ubicacion::where('BODE_ID', $b->BODE_ID)->where('UBIC_CODIGO', $u['codigo'])->first();
            $estado = $u['estado'] ?? 'activa';
            if ($existe && $estado === 'inactiva' && $existe->UBIC_ESTADO !== 'inactiva' && $this->inv->tieneStock($b, null, $existe->UBIC_ID)) {
                $avisos[] = "{$u['codigo']} tiene stock: no se pasó a inactiva.";
                $estado = $existe->UBIC_ESTADO;
            }
            $datos = ['UBIC_AREA' => $p['area'], 'UBIC_PASILLO' => $p['pasillo'] ?? null, 'UBIC_NIVEL' => $p['nivel'] ?? null, 'UBIC_POSICION' => $p['posicion'] ?? null,
                'UBIC_TIPO' => $u['tipo'], 'UBIC_ESTADO' => $estado, 'UBIC_CAPACIDAD' => $u['capacidad'] ?? null, 'UBIC_SKUFIJO' => $u['skuFijo'] ?? null,
                'FAMI_ID' => $u['familiaId'] ?? null];
            if ($existe) {
                $existe->fill($datos);
                if ($existe->isDirty()) {
                    $existe->save();
                    $cambiadas++;
                }
            } else {
                Ubicacion::create($datos + ['BODE_ID' => $b->BODE_ID, 'UBIC_CODIGO' => $u['codigo']]);
                $nuevas++;
            }
        }
        if ($nuevas || $cambiadas) {
            BitacoraServicio::registrar($b->BODE_ID, 'inventario', "Ubicaciones: {$nuevas} nuevas, {$cambiadas} actualizadas");
            TiempoReal::avisar($b->BODE_ID, 'inventario');
        }

        return ['nuevas' => $nuevas, 'actualizadas' => $cambiadas, 'avisos' => $avisos];
    }

    /** Una ubicación desde el formulario (crear o editar; el código no cambia al editar). */
    public function guardarUbicacion(Bodega $b, array $d, ?Ubicacion $u = null): array
    {
        $cod = ReglasInventario::parsearCodigo($u ? $u->UBIC_CODIGO : ($d['codigo'] ?? ''));
        if (! $cod['ok']) {
            throw new DomainException($cod['error']);
        }
        if (! $u && Ubicacion::where('BODE_ID', $b->BODE_ID)->where('UBIC_CODIGO', $cod['codigo'])->exists()) {
            throw new DomainException("Ya existe la ubicación {$cod['codigo']}.");
        }
        if (($d['familiaId'] ?? null) && ! Familia::where('BODE_ID', $b->BODE_ID)->whereKey($d['familiaId'])->exists()) {
            $d['familiaId'] = null;
        }
        $r = $this->guardarUbicaciones($b, [['codigo' => $cod['codigo'], 'partes' => $cod['partes'], 'tipo' => $d['tipo'], 'estado' => $d['estado'] ?? 'activa',
            'capacidad' => $d['capacidad'] ?? null, 'skuFijo' => ($d['skuFijo'] ?? null) ? InventarioServicio::normSku($d['skuFijo']) : null, 'familiaId' => $d['familiaId'] ?? null]]);
        if ($r['avisos']) {
            throw new DomainException($r['avisos'][0]);
        }

        return $r;
    }

    // ─── Productos (el maestro de productos) ─────────────────────────────────

    /** Productos del maestro con lo del WMS; búsqueda por SKU, descripción o EAN. */
    public function productos(Bodega $b, string $q = '', int $limite = 300): array
    {
        $c = MaestroProducto::where('BODE_ID', $b->BODE_ID);
        if (($q = trim($q)) !== '') {
            $c->where(fn ($w) => $w->where('MAPM_SKU', 'like', '%'.$q.'%')->orWhere('MAPM_DESCRIPCION', 'ilike', '%'.$q.'%')
                ->orWhereRaw('"MAPM_EAN" @> ?::jsonb', [json_encode([$q])]));
        }
        $total = (clone $c)->count();

        return ['total' => $total, 'items' => $c->orderBy('MAPM_DESCRIPCION')->limit($limite)->get()->map->paraWms()->values()];
    }

    /** Lo que el WMS guarda del producto: EAN, lote, vencimiento y activo (un producto con stock no se desactiva). */
    public function guardarProducto(Bodega $b, string $sku, array $d): MaestroProducto
    {
        $p = MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', $sku)->firstOrFail();
        $ean = [];
        foreach (preg_split('/[;,\s]+/', (string) ($d['ean'] ?? '')) as $e) {
            if ($e === '') {
                continue;
            }
            if (! preg_match(MaestroServicio::EAN_VALIDO, $e)) {
                throw new DomainException("«{$e}» no es un EAN válido (8, 12, 13 o 14 dígitos).");
            }
            $otro = MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', '!=', $sku)->whereRaw('"MAPM_EAN" @> ?::jsonb', [json_encode([$e])])->value('MAPM_SKU');
            if ($otro) {
                throw new DomainException("El EAN {$e} ya es del producto {$otro}.");
            }
            $ean[] = $e;
        }
        $activo = (bool) ($d['activo'] ?? true);
        if (! $activo && $p->MAPM_ACTIVO !== false && ($s = $this->inv->tieneStock($b, $sku))) {
            throw new DomainException("No se puede desactivar: tiene stock en {$s->ubicacion?->UBIC_CODIGO}.");
        }
        $p->fill(['MAPM_EAN' => $ean ? array_values(array_unique($ean)) : null, 'MAPM_MANEJALOTE' => (bool) ($d['manejaLote'] ?? false),
            'MAPM_MANEJAVENCE' => (bool) ($d['manejaVencimiento'] ?? false), 'MAPM_ACTIVO' => $activo])->save();
        TiempoReal::avisar($b->BODE_ID, 'inventario');

        return $p;
    }

    // ─── Carga inicial ──────────────────────────────────────────────────────

    const COLS_CARGA = ['sku' => 'sku', 'material' => 'sku', 'codigo' => 'sku', 'codigosku' => 'sku', 'producto' => 'sku',
        'ubicacion' => 'ubicacion', 'posicion' => 'ubicacion', 'ubic' => 'ubicacion',
        'cantidad' => 'cantidad', 'unidades' => 'cantidad', 'und' => 'cantidad', 'un' => 'cantidad', 'cantidadun' => 'cantidad',
        'cajas' => 'cajas', 'cj' => 'cajas', 'cantidadcajas' => 'cajas', 'lote' => 'lote',
        'vence' => 'vence', 'vencimiento' => 'vence', 'fechavencimiento' => 'vence', 'fvence' => 'vence'];

    /** Fecha del Excel → "AAAA-MM-DD" (número de serie, dd/mm/aaaa o aaaa-mm-dd), o null si no es una fecha real. */
    public static function fechaExcel(mixed $v): ?string
    {
        if ((is_int($v) || is_float($v)) && $v > 0) {
            return FechaExcel::excelToDateTimeObject((float) round($v))->format('Y-m-d');
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        $t = trim((string) $v);
        if (preg_match('/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{4})$/', $t, $m)) {
            $t = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return ReglasInventario::esFechaValida($t) ? $t : null;
    }

    /** Entero ≥ 0 desde la celda; null si viene vacía; false si no es un entero. */
    private static function entero(mixed $v): int|false|null
    {
        if (self::vacio($v)) {
            return null;
        }
        $n = is_numeric($v) ? $v + 0 : (is_numeric(preg_replace('/\s/', '', (string) $v)) ? preg_replace('/\s/', '', (string) $v) + 0 : null);

        return $n !== null && (float) $n == (int) $n && $n >= 0 ? (int) $n : false;
    }

    /**
     * Lee el Excel de carga inicial: SKU, UBICACION, CANTIDAD (unidades) y/o CAJAS (× conversión de caja),
     * LOTE y VENCE opcionales. Valida cada fila contra productos y ubicaciones para la vista previa.
     *
     * @param  array<string,MaestroProducto>  $productos  por SKU
     * @param  array<string,Ubicacion>  $ubicaciones  por código
     */
    public static function leerExcelCarga(array $filas, array $productos, array $ubicaciones): array
    {
        $errores = $avisos = $lineas = [];
        $iHead = null;
        $col = [];
        foreach (array_slice($filas, 0, 30, true) as $i => $f) {
            $c = [];
            foreach ((array) $f as $j => $h) {
                $k = self::COLS_CARGA[self::normal($h)] ?? null;
                if ($k && ! isset($c[$k])) {
                    $c[$k] = $j;
                }
            }
            if (isset($c['sku'], $c['ubicacion'])) {
                [$iHead, $col] = [$i, $c];
                break;
            }
            if (isset($c['sku']) && $iHead === null) {
                [$iHead, $col] = [$i, $c];
            }
        }
        $faltan = array_filter([! isset($col['sku']) ? 'SKU' : null, ! isset($col['ubicacion']) ? 'UBICACION' : null,
            ! isset($col['cantidad']) && ! isset($col['cajas']) ? 'CANTIDAD (o CAJAS)' : null]);
        if ($iHead === null || $faltan) {
            return ['lineas' => [], 'avisos' => [], 'errores' => [['fila' => 0, 'mensaje' => 'El archivo debe traer las columnas '.($faltan ? implode(', ', $faltan) : 'SKU, UBICACION y CANTIDAD').'.']]];
        }
        $vistos = [];
        $repetidos = [];
        $venceIgnorado = 0;
        foreach ($filas as $i => $f) {
            if ($i <= $iHead) {
                continue;
            }
            $celda = fn ($k) => isset($col[$k]) ? ($f[$col[$k]] ?? null) : null;
            if (self::vacio($celda('sku')) && self::vacio($celda('ubicacion')) && self::vacio($celda('cantidad')) && self::vacio($celda('cajas'))) {
                continue;
            }
            $fila = $i + 1;
            $mal = function ($m) use (&$errores, $fila) {
                $errores[] = ['fila' => $fila, 'mensaje' => $m];
            };
            $skuCelda = $celda('sku');
            $sku = InventarioServicio::normSku(is_float($skuCelda) ? (string) (int) $skuCelda : $skuCelda);
            $p = $productos[$sku] ?? null;
            if ($sku === '') {
                $mal('Falta el SKU.');

                continue;
            }
            if (! $p) {
                $mal("El SKU {$sku} no existe en Productos (sube el maestro de productos primero).");

                continue;
            }
            if ($p->MAPM_ACTIVO === false) {
                $mal("El producto {$sku} está desactivado.");

                continue;
            }
            $ub = mb_strtoupper(trim((string) $celda('ubicacion')));
            $u = $ubicaciones[$ub] ?? null;
            if ($ub === '') {
                $mal('Falta la ubicación.');

                continue;
            }
            if (! $u) {
                $mal("La ubicación {$ub} no existe en Ubicaciones.");

                continue;
            }
            if ($u->UBIC_ESTADO !== 'activa') {
                $mal("La ubicación {$ub} está {$u->UBIC_ESTADO}: no recibe stock.");

                continue;
            }
            $un = self::entero($celda('cantidad'));
            $cj = self::entero($celda('cajas'));
            if ($un === false || $cj === false) {
                $mal('La cantidad debe ser un número entero.');

                continue;
            }
            $conv = $p->conversiones();
            $factorCaja = $conv['CJ'] ?? $conv['PAQ'] ?? null;
            if ($cj && ! $factorCaja) {
                $mal("El producto {$sku} no tiene conversión de caja: carga la cantidad en unidades.");

                continue;
            }
            $cantidad = ($cj ?? 0) * ($factorCaja ?? 0) + ($un ?? 0);
            if ($cantidad <= 0) {
                $mal('La cantidad debe ser mayor que 0.');

                continue;
            }
            $lote = self::vacio($celda('lote')) ? null : trim((string) $celda('lote'));
            if ($p->MAPM_MANEJALOTE && ! $lote) {
                $mal("El producto {$sku} maneja lote: falta el LOTE.");

                continue;
            }
            if (! $p->MAPM_MANEJALOTE && $lote) {
                $mal("El producto {$sku} no maneja lote: deja la columna LOTE vacía.");

                continue;
            }
            if ($lote && mb_strlen($lote) > 60) {
                $mal('El lote es demasiado largo (máximo 60 caracteres).');

                continue;
            }
            $vence = null;
            $vc = $celda('vence');
            if ($p->MAPM_MANEJAVENCE) {
                if (self::vacio($vc)) {
                    $mal("El producto {$sku} maneja vencimiento: falta la fecha VENCE.");

                    continue;
                }
                $vence = self::fechaExcel($vc);
                if (! $vence) {
                    $mal("La fecha de vencimiento «{$vc}» no es válida (usa dd/mm/aaaa).");

                    continue;
                }
            } elseif (! self::vacio($vc)) {
                $venceIgnorado++;
            }
            $llave = "{$ub}|{$sku}|".($lote ?? '');
            if (isset($vistos[$llave])) {
                $repetidos[] = "{$sku} en {$ub} (filas {$vistos[$llave]} y {$fila})";
            } else {
                $vistos[$llave] = $fila;
            }
            $lineas[] = ['fila' => $fila, 'sku' => $sku, 'ubicacion' => $ub, 'cantidad' => $cantidad, 'lote' => $lote, 'vence' => $vence,
                'texto' => $p->textoCantidad($cantidad), 'descripcion' => $p->MAPM_DESCRIPCION];
        }
        if ($venceIgnorado) {
            $avisos[] = "{$venceIgnorado} fila(s) traen vencimiento en productos que no manejan vencimiento: se ignora.";
        }
        if ($repetidos) {
            $avisos[] = 'SKU repetido en la misma ubicación (se suman): '.implode('; ', array_slice($repetidos, 0, 10)).(count($repetidos) > 10 ? ' y '.(count($repetidos) - 10).' más' : '').'.';
        }

        return ['lineas' => $lineas, 'errores' => $errores, 'avisos' => $avisos];
    }
}
