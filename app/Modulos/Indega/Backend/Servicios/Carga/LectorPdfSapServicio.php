<?php

namespace App\Modulos\Indega\Backend\Servicios\Carga;

/**
 * Lee el PDF de marbetes de SAP (formulario ZGLF_MARBETES_MX) — port de sap-pdf.ts.
 *
 * El navegador extrae los textos con su posición (pdf.js, sin subir el PDF); aquí se interpretan:
 * cada «Ruta/Trans:» marca el inicio de un marbete y todo lo que queda debajo, en su misma
 * columna, le pertenece. Devuelve las mismas filas que la carga por Excel.
 *
 * Ítem: ['s' => texto, 'x' => float, 'y' => float (crece hacia arriba), 'page' => int]
 */
final class LectorPdfSapServicio
{
    const TOL_Y = 2.5;

    /** ¿Es el formulario clásico de SAP? */
    public static function esFormatoSap(array $items): bool
    {
        foreach ($items as $i) {
            if (preg_match('/^Ruta\s*\/\s*Trans/i', $i['s'])) {
                return true;
            }
        }

        return false;
    }

    /** @return array{rows: array<int,array>, marbetes:int, avisos: string[]} */
    public static function parsear(array $items): array
    {
        $rows = [];
        $avisos = [];
        $sinFamilia = [];
        $palletsPorRuta = [];
        $porClave = [];
        $orden = [];

        foreach (self::bloques($items) as $b) {
            $ls = self::lineas($b['items']);
            $txt = implode("\n", $ls);
            preg_match('/Ruta[ \t]*\/[ \t]*Trans:?[ \t]*([A-Z0-9]+[ \t]*\/[ \t]*[0-9A-Z]+)/i', $txt, $mRuta);
            preg_match('/Pallet:?[ \t]*(\d{1,4})(?:[ \t]+(\d{1,4})[ \t]+de[ \t]+(\d{1,4}))?/i', $txt, $mPallet);
            preg_match('/Fecha[ \t]+de[ \t]+Entrega:?[ \t]*([0-9]{1,2}[.\/-][0-9]{1,2}[.\/-][0-9]{2,4})/i', $txt, $mFecha);
            preg_match('/Familia:?[ \t]*([A-Z0-9_-]+)/i', $txt, $mFam);
            preg_match('/Cami[oó]n:?[ \t]*([A-Z0-9-]+)/iu', $txt, $mCam);
            $sueltos = array_map(fn ($i) => trim($i['s']), $b['items']);
            $rutaNombre = self::primero($sueltos, fn ($x) => preg_match('/^(?=.*[A-Z])[0-9A-Z]{3,6}\/\d{1,2}$/', $x));
            $placa = self::primero($sueltos, fn ($x) => preg_match('/^[A-Z]{3}\d{2}[A-Z0-9]$/', $x));
            $ruta = $mRuta ? preg_replace('/\s+/', '', $mRuta[1]) : null;
            $pallet = $mPallet ? (($mPallet[2] ?? '') !== '' ? $mPallet[2] : $mPallet[1]) : null;
            $palletTotal = ($mPallet[3] ?? '') !== '' ? $mPallet[3] : null;
            $familia = isset($mFam[1]) ? strtoupper($mFam[1]) : null;
            $ref = 'pallet '.($pallet ?? '?').($ruta ? " de la ruta {$ruta}" : '');

            if (! $familia) {
                $sinFamilia[] = $ref;

                continue;
            }

            $prods = [];
            $enTabla = false;
            $totalPdf = null;
            foreach ($ls as $l) {
                $compacta = mb_strtoupper(preg_replace('/\s+/', '', $l));
                if (preg_match('/^C[OÓ]DIGO/u', $compacta) && str_contains($compacta, 'DESCRIPCI')) {
                    $enTabla = true;

                    continue;
                }
                if (preg_match('/TOTALPALLET(\d+)/', $compacta, $mt)) {
                    $totalPdf = (int) $mt[1];
                    $enTabla = false;

                    continue;
                }
                if (! $enTabla || preg_match('/^-+/', $l)) {
                    continue;
                }
                if (preg_match('/^(\d{3,})\s+(.+?)\s+(\d+(?:[.,]\d+)?)(?:\s*\/\s*(\d+))?$/', $l, $mp)) {
                    $sueltas = isset($mp[4]) && $mp[4] !== '' ? (int) $mp[4] : 0;
                    $prods[] = array_filter([
                        'zona' => $familia, 'familia' => $familia, 'codigo' => $mp[1],
                        'descripcion' => trim($mp[2]).($sueltas ? " (+{$sueltas} und)" : ''),
                        'cantidad' => self::num($mp[3]), 'sueltas' => $sueltas ?: null,
                        'pallet' => $pallet, 'palletTotal' => $palletTotal, 'ruta' => $ruta, 'camion' => $mCam[1] ?? null,
                        'rutaNombre' => $rutaNombre, 'placa' => $placa, 'fechaEntrega' => $mFecha[1] ?? null,
                    ], fn ($v) => $v !== null);
                }
            }

            $clave = "{$ruta}|{$pallet}";
            if (isset($porClave[$clave])) {
                $previo = &$orden[$porClave[$clave]];
                if ($prods && $previo['prods'] && $totalPdf !== null && $previo['totalPdf'] !== null) {
                    $avisos[] = "El {$ref} aparece repetido en el PDF; se tomó solo una vez.";
                    unset($previo);

                    continue;
                }
                array_push($previo['prods'], ...$prods);
                if ($totalPdf !== null) {
                    $previo['totalPdf'] = $totalPdf;
                }
                unset($previo);

                continue;
            }
            $porClave[$clave] = count($orden);
            $orden[] = ['ref' => $ref, 'familia' => $familia, 'pallet' => $pallet, 'palletTotal' => $palletTotal, 'ruta' => $ruta, 'prods' => $prods, 'totalPdf' => $totalPdf];
        }

        $marbetes = 0;
        foreach ($orden as $m) {
            if (! $m['prods']) {
                $avisos[] = "El {$m['ref']} ({$m['familia']}) no tiene productos legibles; se omitió.";

                continue;
            }
            $suma = array_sum(array_column($m['prods'], 'cantidad'));
            if ($m['totalPdf'] !== null && $m['totalPdf'] != $suma) {
                $avisos[] = "El {$m['ref']} ({$m['familia']}) suma {$suma} unidades pero el PDF dice TOTAL PALLET {$m['totalPdf']}. Revísalo en la vista previa.";
            }
            if ($m['ruta'] && $m['palletTotal']) {
                $palletsPorRuta[$m['ruta']] ??= ['total' => (int) $m['palletTotal'], 'vistos' => []];
                $palletsPorRuta[$m['ruta']]['vistos'][$m['pallet'] ?? ''] = true;
            }
            array_push($rows, ...$m['prods']);
            $marbetes++;
        }

        if ($sinFamilia) {
            $ceros = count(array_filter($sinFamilia, fn ($r) => preg_match('/^pallet 0+ /', $r)));
            $avisos[] = $ceros === count($sinFamilia)
                ? "Se omitieron {$ceros} pallet(s) 000 (sin \"Familia\", p. ej. gas carbónico): no se arman en bodega."
                : 'Se omitieron '.count($sinFamilia).' marbete(s) sin "Familia": '.implode(', ', array_slice($sinFamilia, 0, 5)).(count($sinFamilia) > 5 ? '…' : '').'.';
        }
        foreach ($palletsPorRuta as $ruta => $r) {
            if ($r['total'] && count($r['vistos']) < $r['total']) {
                $avisos[] = "La ruta {$ruta} dice {$r['total']} pallets, pero el PDF solo trae ".count($r['vistos']).'. Puede faltar una hoja.';
            }
        }

        return ['rows' => $rows, 'marbetes' => $marbetes, 'avisos' => $avisos];
    }

    /** Separa los textos de cada hoja en bloques, uno por marbete. */
    protected static function bloques(array $items): array
    {
        $res = [];
        $paginas = array_values(array_unique(array_column($items, 'page')));
        sort($paginas);
        foreach ($paginas as $pg) {
            $its = array_values(array_filter($items, fn ($i) => $i['page'] == $pg));
            $anclas = [];
            foreach ($its as $i) {
                if (preg_match('/^Ruta\s*\/\s*Trans/i', $i['s'])) {
                    $anclas[] = ['x' => $i['x'], 'y' => $i['y'], 'page' => $pg, 'items' => []];
                }
            }
            if (! $anclas) {
                continue;
            }
            // Columnas: inicios de "Ruta/Trans" agrupados por posición horizontal.
            $grupos = [];
            foreach ($anclas as $a) {
                $k = (int) round($a['x'] / 20);
                $grupos[$k] = min($grupos[$k] ?? INF, $a['x']);
            }
            $cols = array_values($grupos);
            sort($cols);
            $colDe = function ($x) use ($cols) {
                $c = -1;
                foreach ($cols as $i => $cx) {
                    if ($x >= $cx - 3) {
                        $c = $i;
                    }
                }

                return $c;
            };
            foreach ($its as $it) {
                $c = $colDe($it['x']);
                if ($c < 0) {
                    continue;
                }
                // El marbete dueño es el "Ruta/Trans" de su columna más cercano por encima.
                $mejor = null;
                foreach ($anclas as $k => $a) {
                    if ($colDe($a['x']) !== $c || $a['y'] < $it['y'] - self::TOL_Y) {
                        continue;
                    }
                    if ($mejor === null || $a['y'] < $anclas[$mejor]['y']) {
                        $mejor = $k;
                    }
                }
                if ($mejor !== null) {
                    $anclas[$mejor]['items'][] = $it;
                }
            }
            // Orden de lectura: de arriba abajo y de izquierda a derecha.
            usort($anclas, fn ($a, $b) => abs($a['y'] - $b['y']) > 20 ? $b['y'] <=> $a['y'] : $a['x'] <=> $b['x']);
            array_push($res, ...$anclas);
        }

        return $res;
    }

    /** Agrupa textos en filas (misma altura ± TOL_Y), de arriba abajo y de izquierda a derecha. */
    public static function filas(array $its): array
    {
        usort($its, fn ($a, $b) => ($b['y'] <=> $a['y']) ?: ($a['x'] <=> $b['x']));
        $filas = [];
        foreach ($its as $it) {
            $hecho = false;
            foreach ($filas as &$f) {
                if (abs($f['y'] - $it['y']) <= self::TOL_Y) {
                    $f['its'][] = $it;
                    $hecho = true;
                    break;
                }
            }
            unset($f);
            if (! $hecho) {
                $filas[] = ['y' => $it['y'], 'its' => [$it]];
            }
        }
        foreach ($filas as &$f) {
            usort($f['its'], fn ($a, $b) => $a['x'] <=> $b['x']);
        }
        unset($f);
        usort($filas, fn ($a, $b) => $b['y'] <=> $a['y']);

        return $filas;
    }

    protected static function lineas(array $its): array
    {
        return array_map(fn ($f) => trim(preg_replace('/\s+/', ' ', implode(' ', array_column($f['its'], 's')))), self::filas($its));
    }

    protected static function num(string $s): float|int
    {
        $v = (float) str_replace(',', '.', str_replace('.', '', $s));

        return floor($v) == $v ? (int) $v : $v;
    }

    protected static function primero(array $lista, callable $ok): ?string
    {
        foreach ($lista as $x) {
            if ($ok($x)) {
                return $x;
            }
        }

        return null;
    }
}
