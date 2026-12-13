<?php

namespace App\Modulos\Indega\Backend\Servicios\Plan;

use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Maestro de productos (port de frontend/services/maestro-productos.ts): el Excel «MAESTRO DE
 * PRODUCTOS.xlsx», hoja «Familias», con el estándar de paletizado de cada SKU.
 *
 *  - Tendido (t): cajas por cama.   - Altura (a): camas máximas apiladas.   - Estiba (e): cajas de una estiba llena.
 *
 * El plan por capas usa el tendido como dato oficial de cajas por cama y la altura para no poner
 * encima de un producto más camas de las que aguanta. Se guarda en la config de la bodega («maestro»).
 */
class MaestroServicio
{
    protected const COLS = [
        'material' => 'codigo', 'codigo' => 'codigo', 'sku' => 'codigo', 'descripcion' => 'd', 'textobrevedematerial' => 'd',
        'medida' => 'm', 'unidades' => 'u', 'tendido' => 't', 'altura' => 'a', 'estiba' => 'e', 'tamano' => 'tam',
        'tipo' => 'tipo', 'envase' => 'env', 'segmento' => 'seg',
        // WMS (productos-wms.ts): columnas opcionales
        'ean' => 'ean', 'dun' => 'ean', 'codigodebarras' => 'ean', 'lote' => 'lote', 'manejalote' => 'lote',
        'vence' => 'vence', 'vencimiento' => 'vence', 'manejavencimiento' => 'vence',
    ];

    /** Un EAN-8, UPC-12, EAN-13 o DUN-14: solo dígitos y de esas longitudes. */
    const EAN_VALIDO = '/^(\d{8}|\d{12,14})$/';

    protected static function marcado(mixed $v): bool
    {
        return in_array(self::normHeader($v), ['si', 's', 'x', 'true', 'verdadero'], true) || $v === 1 || $v === '1' || $v === true || $v === 1.0;
    }

    /** SKU sin ceros a la izquierda ni espacios ("056845" → "56845"). */
    public static function normSku(mixed $s): string
    {
        return preg_replace('/^0+(?=\d)/', '', preg_replace('/\.0+$/', '', trim((string) ($s ?? ''))));
    }

    protected static function normHeader(mixed $s): string
    {
        $t = \Normalizer::normalize((string) ($s ?? ''), \Normalizer::FORM_D);

        return preg_replace('/[^a-z]/', '', mb_strtolower(preg_replace('/\p{Mn}/u', '', $t)));
    }

    protected static function numero(mixed $v): ?int
    {
        $n = is_numeric($v) ? (float) $v : (is_numeric(str_replace(',', '.', (string) $v)) ? (float) str_replace(',', '.', (string) $v) : null);

        return $n !== null && $n > 0 ? (int) FormatosServicio::round($n) : null;
    }

    /** Lee la hoja «Familias» (o la primera que tenga Material y Tendido) de un Excel. */
    public static function leerArchivo(string $ruta): array
    {
        $libro = IOFactory::load($ruta);
        $error = null;
        $hojas = $libro->getSheetByName('Familias') ? [$libro->getSheetByName('Familias')] : $libro->getAllSheets();
        foreach ($hojas as $hoja) {
            try {
                return self::parsear($hoja->toArray(null, true, false, false));
            } catch (RuntimeException $e) {
                $error = $e;
            }
        }
        throw $error ?? new RuntimeException('El archivo no tiene hojas.');
    }

    /**
     * Convierte las filas de la hoja (arreglo de arreglos) en el maestro. Busca sola la fila de
     * encabezados (la que tiene «Material» y «Tendido»). Devuelve ['maestro' => …, 'avisos' => […]].
     */
    public static function parsear(array $filas): array
    {
        $avisos = [];
        $iHead = null;
        foreach ($filas as $i => $f) {
            $hs = array_map([self::class, 'normHeader'], (array) $f);
            if (in_array('material', $hs, true) && in_array('tendido', $hs, true)) {
                $iHead = $i;
                break;
            }
        }
        if ($iHead === null) {
            throw new RuntimeException('No encontré la hoja del maestro: debe tener las columnas «Material» y «Tendido» (hoja «Familias»).');
        }
        $cols = array_map(fn ($h) => self::COLS[self::normHeader($h)] ?? null, (array) $filas[$iHead]);
        // Columnas del WMS que trae el archivo (las que no trae no cambian lo guardado).
        $wms = array_fill_keys(array_values(array_intersect(['ean', 'lote', 'vence'], $cols)), true);
        $items = [];
        $repetidos = 0;
        $eanMalos = [];
        foreach (array_slice($filas, array_search($iHead, array_keys($filas), true) + 1) as $f) {
            if (! $f) {
                continue;
            }
            $it = [];
            foreach ($cols as $j => $c) {
                $v = $f[$j] ?? null;
                if (! $c || $v === null || $v === '') {
                    continue;
                }
                if ($c === 'codigo') {
                    $it['codigo'] = self::normSku(is_float($v) && floor($v) == $v ? (string) (int) $v : $v);
                } elseif ($c === 'ean') {
                    $txt = is_float($v) || is_int($v) ? sprintf('%.0f', $v) : (string) $v;
                    foreach (preg_split('/[;,\s]+/', $txt) as $e) {
                        $e = preg_replace('/\.0+$/', '', trim($e));
                        if ($e === '') {
                            continue;
                        }
                        if (preg_match(self::EAN_VALIDO, $e)) {
                            $it['ean'][] = $e;
                        } else {
                            $eanMalos[] = $e;
                        }
                    }
                } elseif ($c === 'lote' || $c === 'vence') {
                    $it[$c] = self::marcado($v);
                } elseif (in_array($c, ['u', 't', 'a', 'e'], true)) {
                    if ($n = self::numero($v)) {
                        $it[$c] = $n;
                    }
                } else {
                    $it[$c] = trim((string) $v);
                }
            }
            if (empty($it['codigo']) || ! preg_match('/^\d+$/', $it['codigo'])) {
                continue;
            }
            $codigo = $it['codigo'];
            unset($it['codigo']);
            // La altura solo vale con tendido (sin tendido el producto no se paletiza por camas).
            if (empty($it['t'])) {
                unset($it['a'], $it['e']);
            }
            if (isset($items[$codigo])) {
                $repetidos++;
            }
            $items[$codigo] = ['d' => $it['d'] ?? $codigo] + $it;
        }
        $total = count($items);
        if (! $total) {
            throw new RuntimeException('La hoja no trae productos (filas con código en «Material»).');
        }
        $conTendido = count(array_filter($items, fn ($x) => ! empty($x['t'])));
        if ($eanMalos) {
            $avisos[] = 'EAN no válidos, se ignoraron: '.implode(', ', array_slice($eanMalos, 0, 15)).(count($eanMalos) > 15 ? ' y '.(count($eanMalos) - 15).' más' : '').'.';
        }
        $duenos = [];
        $repEan = [];
        foreach ($items as $sku => $x) {
            foreach ($x['ean'] ?? [] as $e) {
                if (isset($duenos[$e]) && $duenos[$e] !== (string) $sku) {
                    $repEan[] = "{$e} ({$duenos[$e]} y {$sku})";
                } else {
                    $duenos[$e] = (string) $sku;
                }
            }
        }
        if ($repEan) {
            $avisos[] = 'EAN repetidos en varios productos (el lector no sabrá cuál es): '.implode(', ', array_slice($repEan, 0, 10)).'.';
        }
        if ($repetidos) {
            $avisos[] = "{$repetidos} código(s) venían repetidos: se tomó la última fila.";
        }
        if ($conTendido < $total) {
            $avisos[] = ($total - $conTendido).' producto(s) no traen tendido/altura (ofertas, multicategoría…): para esos el plan sigue estimando.';
        }

        return ['maestro' => ['items' => $items, 'total' => $total, 'conTendido' => $conTendido, 'wms' => array_keys($wms)], 'avisos' => $avisos];
    }

    /** Busca un SKU en el maestro (tolera ceros a la izquierda). */
    public static function item(?array $maestro, ?string $codigo): ?array
    {
        return $maestro['items'][self::normSku($codigo)] ?? null;
    }
}
