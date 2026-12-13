<?php

namespace App\Modulos\Indega\Backend\Servicios\Carga;

/**
 * Lee el PDF de marbetes «MBT» (una hoja por marbete, familia en el recuadro de arriba a la
 * derecha, columnas SKU · Producto · Cajas · Un · Camas · Sobra) — port de sap-pdf-mbt.ts.
 *
 * El pie (placa y carga-pallet en letra grande) viene dibujado: lo lee el navegador con OCR y llega
 * en $pies (página → texto). Sin OCR los marbetes se cargan igual, sin ruta ni pallet, con aviso.
 * Las hojas de resumen por camión (CENTRO / VEHÍCULO / CARGA) se cargan como familia «Varios».
 */
final class LectorPdfMbtServicio
{
    const FAMILIA_VARIOS = 'Varios';

    const TOL_Y = 2.5;

    const MESES = ['jan' => '01', 'ene' => '01', 'feb' => '02', 'mar' => '03', 'apr' => '04', 'abr' => '04', 'may' => '05', 'jun' => '06',
        'jul' => '07', 'aug' => '08', 'ago' => '08', 'sep' => '09', 'oct' => '10', 'nov' => '11', 'dec' => '12', 'dic' => '12'];

    const RE_CARGA_PALLET = '/([A-Z0-9]{4,8}-\d{1,2})-([A-Z0-9]{1,3}(?:-[A-Z0-9]{1,3})?)$/';

    /** «Pet personal» → «PET-PERSONAL». */
    public static function codigoFamilia(?string $nombre): string
    {
        $s = \Normalizer::normalize((string) $nombre, \Normalizer::FORM_D) ?: (string) $nombre;
        $s = preg_replace('/\p{Mn}/u', '', $s);
        $s = trim(preg_replace('/[^A-Z0-9]+/', '-', mb_strtoupper($s)), '-');

        return $s !== '' ? $s : 'SIN-FAMILIA';
    }

    public static function esFormatoMbt(array $items): bool
    {
        $s = array_flip(array_column($items, 's'));

        return (isset($s['Camas']) && isset($s['Sobra'])) || (isset($s['CARGA']) && (isset($s['VEHÍCULO']) || isset($s['VEHICULO'])));
    }

    /** Páginas que son marbetes de pallet (las que necesitan OCR del pie). */
    public static function paginasConPie(array $items): array
    {
        $p = array_values(array_unique(array_column(array_filter($items, fn ($i) => $i['s'] === 'Camas'), 'page')));
        sort($p);

        return $p;
    }

    /** «23-Oct-2026» → «23.10.2026». */
    public static function fecha(string $s): ?string
    {
        if (! preg_match('/^(\d{1,2})-([A-Za-z]{3})-(\d{4})$/', $s, $m)) {
            return null;
        }
        $mes = self::MESES[strtolower($m[2])] ?? null;

        return $mes ? str_pad($m[1], 2, '0', STR_PAD_LEFT).".{$mes}.{$m[3]}" : null;
    }

    /** Pie leído por OCR: «PUM547 | KA2A01-1-C1» → [placa, carga, pallet]. */
    public static function parsearPie(?string $texto): array
    {
        $out = [];
        foreach (preg_split('/[\n|\s]+/', mb_strtoupper((string) $texto)) as $l) {
            $l = preg_replace('/[^A-Z0-9-]/', '', $l);
            if (strlen($l) < 3 || $l === 'RACK') {
                continue;
            }
            if (empty($out['carga']) && preg_match(self::RE_CARGA_PALLET, $l, $m)) {
                $out['carga'] = $m[1];
                $out['pallet'] = $m[2];

                continue;
            }
            if (empty($out['placa']) && ! str_contains($l, '-') && preg_match('/^[A-Z]{2,}[A-Z0-9]*\d$/', $l)) {
                $out['placa'] = $l;
            }
        }

        return $out;
    }

    /** «KA2A01-1» → «2A01/1». */
    public static function nombreRutaDeCarga(string $carga): string
    {
        return preg_match('/^(?:KA)?([A-Z0-9]+)-(\d{1,2})$/', $carga, $m) ? "{$m[1]}/{$m[2]}" : $carga;
    }

    /** Ajusta una carga leída por OCR a una conocida de las hojas de resumen (si la hoja vecina la confirma). */
    protected static function ajustarCarga(?string $leida, array $conocidas, array $vecinas): ?string
    {
        if (! $leida || ! $conocidas || in_array($leida, $conocidas, true)) {
            return $leida;
        }
        $cands = [];
        foreach ($conocidas as $c) {
            $d = levenshtein($leida, $c);
            if ($d <= 2 && in_array($c, $vecinas, true)) {
                $cands[] = ['c' => $c, 'd' => $d];
            }
        }
        usort($cands, fn ($a, $b) => $a['d'] <=> $b['d']);

        return $cands[0]['c'] ?? $leida;
    }

    protected static function leerHojaPallet(array $its, int $page): ?array
    {
        $h = function (string $s) use ($its) {
            foreach ($its as $i) {
                if ($i['s'] === $s) {
                    return $i;
                }
            }

            return null;
        };
        [$hCajas, $hUn, $hCamas, $hSobra, $hSku] = [$h('Cajas'), $h('Un'), $h('Camas'), $h('Sobra'), $h('SKU')];
        if (! $hCajas || ! $hCamas || ! $hSobra || ! $hSku) {
            return null;
        }
        $yHeader = $hSku['y'];
        $xUn = $hUn ? $hUn['x'] : ($hCajas['x'] + $hCamas['x']) / 2;

        $arriba = array_filter($its, fn ($i) => $i['y'] > $yHeader + 4);
        $fecha = null;
        foreach ($arriba as $i) {
            if ($f = self::fecha($i['s'])) {
                $fecha = $f;
                break;
            }
        }
        $fam = array_filter($arriba, fn ($i) => ! self::fecha($i['s']) && $i['x'] > 200);
        $familia = trim(preg_replace('/\s+/', ' ', implode(' ', array_column($fam, 's'))));

        $separadores = array_column(array_filter($its, fn ($i) => preg_match('/^_{20,}$/', $i['s'])), 'y');
        $prods = [];
        $totalPdf = null;
        $etiqueta = null;
        foreach (LectorPdfSapServicio::filas(array_filter($its, fn ($i) => $i['y'] < $yHeader - 2)) as $f) {
            $textos = array_column($f['its'], 's');
            if (in_array('Total', $textos, true)) {
                foreach ($f['its'] as $n) {
                    if (ctype_digit($n['s']) && $n['x'] > $hCajas['x'] - 30) {
                        $totalPdf = (int) $n['s'];
                        break;
                    }
                }

                continue;
            }
            if (count($textos) === 1 && preg_match('/^[A-ZÁÉÍÓÚÑ ]{3,}$/u', $textos[0]) && $f['its'][0]['x'] < 100) {
                $etiqueta = trim($textos[0]);

                continue;
            }
            $codigo = null;
            $descripcion = '';
            $izq = array_values(array_filter($f['its'], fn ($i) => $i['x'] < $hCajas['x'] - 8));
            if ($izq && preg_match('/^\d{3,}$/', $izq[0]['s'])) {
                $codigo = $izq[0]['s'];
                $descripcion = implode(' ', array_column(array_slice($izq, 1), 's'));
            } elseif ($izq && preg_match('/^(\d{3,})\s+(.+)$/', implode(' ', array_column($izq, 's')), $m)) {
                [$codigo, $descripcion] = [$m[1], $m[2]];
            }
            if (! $codigo || trim($descripcion) === '') {
                continue;
            }
            $cajas = 0;
            $sueltas = 0;
            $camas = null;
            $sobra = null;
            foreach ($f['its'] as $n) {
                if ($n['x'] < $hCajas['x'] - 8 || ! ctype_digit($n['s'])) {
                    continue;
                }
                if ($n['x'] < $xUn - 2) {
                    $cajas = (int) $n['s'];
                } elseif ($n['x'] < $hCamas['x'] - 2) {
                    $sueltas = (int) $n['s'];
                } elseif ($n['x'] < $hSobra['x'] - 5) {
                    $camas = (int) $n['s'];
                } else {
                    $sobra = (int) $n['s'];
                }
            }
            $grupo = count(array_filter($separadores, fn ($y) => $y > $f['y']));
            $prods[] = ['codigo' => $codigo, 'descripcion' => trim(preg_replace('/\s+/', ' ', $descripcion)), 'cajas' => $cajas, 'sueltas' => $sueltas, 'camas' => $camas, 'sobra' => $sobra, 'grupo' => $grupo];
        }

        return ['page' => $page, 'familia' => $familia, 'fecha' => $fecha, 'etiqueta' => $etiqueta, 'prods' => $prods, 'totalPdf' => $totalPdf];
    }

    protected static function leerHojaCarga(array $its, int $page): ?array
    {
        $valorDe = function (array $etq) use ($its) {
            $e = null;
            foreach ($its as $i) {
                if (in_array($i['s'], $etq, true)) {
                    $e = $i;
                    break;
                }
            }
            if (! $e) {
                return null;
            }
            $sig = array_filter($its, fn ($i) => abs($i['y'] - $e['y']) <= self::TOL_Y && $i['x'] > $e['x'] + 5);
            usort($sig, fn ($a, $b) => $a['x'] <=> $b['x']);
            $out = [];
            foreach ($sig as $s) {
                if (in_array($s['s'], ['CENTRO', 'FECHA', 'VEHÍCULO', 'VEHICULO', 'CARGA'], true)) {
                    break;
                }
                $out[] = $s['s'];
            }
            $v = trim(implode(' ', $out));

            return $v !== '' ? $v : null;
        };
        $carga = $valorDe(['CARGA']);
        if (! $carga) {
            return null;
        }
        $hSku = null;
        foreach ($its as $i) {
            if ($i['s'] === 'Sku' || $i['s'] === 'SKU') {
                $hSku = $i;
                break;
            }
        }
        $prods = [];
        if ($hSku) {
            $cuerpo = LectorPdfSapServicio::filas(array_filter($its, fn ($i) => $i['y'] < $hSku['y'] - 2));
            $esNum = fn ($i) => preg_match('/^\d+\s*\/?$/', $i['s']) && $i['x'] > 300;
            $numeros = [];
            foreach ($cuerpo as $f) {
                foreach ($f['its'] as $i) {
                    if ($esNum($i)) {
                        $numeros[] = $i;
                    }
                }
            }
            $conBarra = array_values(array_filter($numeros, fn ($i) => str_contains($i['s'], '/')));
            $xCajas = $conBarra ? $conBarra[0]['x'] : ($numeros ? min(array_column($numeros, 'x')) : INF);
            foreach ($cuerpo as $f) {
                if (in_array('Total', array_column($f['its'], 's'), true)) {
                    continue;
                }
                $cod = null;
                foreach ($f['its'] as $i) {
                    if (preg_match('/^\d{3,}$/', $i['s']) && $i['x'] < 120) {
                        $cod = $i;
                        break;
                    }
                }
                if (! $cod) {
                    continue;
                }
                $desc = trim(implode(' ', array_column(array_filter($f['its'], fn ($i) => $i['x'] > $cod['x'] + 20 && ! preg_match('/^\d+\s*\/?$/', $i['s'])), 's')));
                $cajas = 0;
                $sueltas = 0;
                foreach ($f['its'] as $n) {
                    if (! $esNum($n)) {
                        continue;
                    }
                    $v = (int) preg_replace('/\D/', '', $n['s']);
                    if ($n['x'] <= $xCajas + 10) {
                        $cajas = $v;
                    } else {
                        $sueltas = $v;
                    }
                }
                if ($desc !== '' && ($cajas || $sueltas)) {
                    $prods[] = ['codigo' => $cod['s'], 'descripcion' => $desc, 'cajas' => $cajas, 'sueltas' => $sueltas];
                }
            }
        }

        return ['page' => $page, 'carga' => $carga, 'vehiculo' => $valorDe(['VEHÍCULO', 'VEHICULO']), 'centro' => $valorDe(['CENTRO']),
            'fecha' => self::fecha((string) $valorDe(['FECHA'])), 'prods' => $prods];
    }

    /** @return array{rows: array<int,array>, marbetes:int, avisos: string[]} */
    public static function parsear(array $items, array $pies = []): array
    {
        $avisos = [];
        $paginas = array_values(array_unique(array_column($items, 'page')));
        sort($paginas);
        $hojas = [];
        $cargas = [];
        foreach ($paginas as $p) {
            $its = array_values(array_filter($items, fn ($i) => $i['page'] == $p));
            $textos = array_column($its, 's');
            if (in_array('Camas', $textos, true)) {
                if ($h = self::leerHojaPallet($its, (int) $p)) {
                    $hojas[] = $h;
                }
            } elseif (in_array('CARGA', $textos, true)) {
                if ($c = self::leerHojaCarga($its, (int) $p)) {
                    $cargas[] = $c;
                }
            }
        }

        $conocidas = array_values(array_unique(array_column($cargas, 'carga')));
        $placaDe = [];
        foreach ($cargas as $c) {
            if ($c['vehiculo']) {
                $placaDe[$c['carga']] = mb_strtoupper($c['vehiculo']);
            }
        }

        $leidos = array_map(fn ($h) => self::parsearPie($pies[$h['page']] ?? ''), $hojas);
        $pie = [];
        foreach ($leidos as $i => $r) {
            $r['carga'] = self::ajustarCarga($r['carga'] ?? null, $conocidas, [$leidos[$i - 1]['carga'] ?? null, $leidos[$i + 1]['carga'] ?? null]);
            $pie[] = $r;
        }
        foreach ($pie as $i => $r) {
            if (! empty($r['carga'])) {
                continue;
            }
            $ant = null;
            for ($k = $i - 1; $k >= 0; $k--) {
                if (! empty($pie[$k]['carga'])) {
                    $ant = $pie[$k]['carga'];
                    break;
                }
            }
            $sig = null;
            for ($k = $i + 1; $k < count($pie); $k++) {
                if (! empty($pie[$k]['carga'])) {
                    $sig = $pie[$k]['carga'];
                    break;
                }
            }
            if ($ant && $ant === $sig) {
                $pie[$i]['carga'] = $ant;
            }
        }

        $porClave = [];
        $orden = [];
        $palletsPorCarga = [];
        $sinPie = [];
        foreach ($hojas as $i => $h) {
            $r = $pie[$i];
            if (empty($r['carga']) || empty($r['pallet'])) {
                $sinPie[] = $h['page'];
            }
            $familia = $h['familia'] ?: '';
            $carga = $r['carga'] ?? null;
            $ref = "hoja {$h['page']}".($carga ? " (carga {$carga}".(! empty($r['pallet']) ? ", pallet {$r['pallet']}" : '').')' : '');
            if ($familia === '') {
                $avisos[] = "La {$ref} no trae la familia (recuadro arriba a la derecha); se omitió.";

                continue;
            }
            if (! $h['prods']) {
                $avisos[] = "La {$ref} ({$familia}) no tiene productos legibles; se omitió.";

                continue;
            }
            $pallet = ! empty($r['pallet']) ? $r['pallet'] : "H{$h['page']}";
            $placa = ($carga && isset($placaDe[$carga])) ? $placaDe[$carga] : ($r['placa'] ?? null);
            if ($carga) {
                $palletsPorCarga[$carga][$pallet] = true;
            }
            $zona = self::codigoFamilia($familia);
            $base = array_filter(['zona' => $zona, 'familia' => $familia, 'familiaFija' => true, 'pallet' => $pallet,
                'ruta' => $carga, 'rutaNombre' => $carga ? self::nombreRutaDeCarga($carga) : null,
                'placa' => $placa, 'camion' => $placa, 'fechaEntrega' => $h['fecha'], 'etiqueta' => $h['etiqueta']], fn ($v) => $v !== null);
            $rows = array_map(fn ($p) => $base + array_filter([
                'codigo' => $p['codigo'],
                'descripcion' => $p['descripcion'].($p['sueltas'] ? " (+{$p['sueltas']} und)" : ''),
                'cantidad' => $p['cajas'],
                'sueltas' => $p['sueltas'] ?: null,
                'camas' => $p['camas'] ?: null,
                'sobra' => $p['camas'] ? ($p['sobra'] ?? 0) : null,
                'grupo' => $p['grupo'],
            ], fn ($v) => $v !== null), $h['prods']);
            $suma = array_sum(array_column($h['prods'], 'cajas'));
            $clave = ($carga ?? "?{$h['page']}")."|{$pallet}|{$zona}";
            if (isset($porClave[$clave])) {
                $k = $porClave[$clave];
                array_push($orden[$k]['rows'], ...$rows);
                $orden[$k]['suma'] += $suma;
                if ($h['totalPdf'] !== null) {
                    $orden[$k]['totalPdf'] = ($orden[$k]['totalPdf'] ?? 0) + $h['totalPdf'];
                }

                continue;
            }
            $porClave[$clave] = count($orden);
            $orden[] = ['ref' => $ref, 'familia' => $familia, 'rows' => $rows, 'totalPdf' => $h['totalPdf'], 'suma' => $suma];
        }

        foreach ($cargas as $c) {
            if (! $c['prods']) {
                continue;
            }
            $placa = $c['vehiculo'] ? mb_strtoupper($c['vehiculo']) : null;
            $rows = array_map(fn ($p) => array_filter([
                'zona' => self::codigoFamilia(self::FAMILIA_VARIOS), 'familia' => self::FAMILIA_VARIOS, 'familiaFija' => true,
                'codigo' => $p['codigo'],
                'descripcion' => $p['cajas'] ? $p['descripcion'].($p['sueltas'] ? " (+{$p['sueltas']} und)" : '') : "{$p['descripcion']} (en unidades)",
                'cantidad' => $p['cajas'] ?: $p['sueltas'],
                'sueltas' => ($p['cajas'] && $p['sueltas']) ? $p['sueltas'] : null,
                'pallet' => 'SUELTOS', 'ruta' => $c['carga'], 'rutaNombre' => self::nombreRutaDeCarga($c['carga']),
                'placa' => $placa, 'camion' => $placa, 'fechaEntrega' => $c['fecha'],
            ], fn ($v) => $v !== null), $c['prods']);
            $orden[] = ['ref' => "resumen de la carga {$c['carga']}", 'familia' => self::FAMILIA_VARIOS, 'rows' => $rows, 'totalPdf' => null, 'suma' => 0];
        }

        $out = [];
        foreach ($orden as $m) {
            if ($m['totalPdf'] !== null && $m['totalPdf'] !== $m['suma']) {
                $avisos[] = "La {$m['ref']} ({$m['familia']}) suma {$m['suma']} cajas pero el PDF dice Total {$m['totalPdf']}. Revísalo en la vista previa.";
            }
            $carga = $m['rows'][0]['ruta'] ?? null;
            $total = ($carga && $m['familia'] !== self::FAMILIA_VARIOS && isset($palletsPorCarga[$carga])) ? count($palletsPorCarga[$carga]) : null;
            foreach ($m['rows'] as $r) {
                $out[] = $total ? $r + ['palletTotal' => (string) $total] : $r;
            }
        }
        if ($sinPie) {
            $avisos[] = 'No se pudo leer la carga o el pallet al pie de '.count($sinPie).' hoja(s) ('.implode(', ', array_slice($sinPie, 0, 8)).(count($sinPie) > 8 ? '…' : '').'). '
                .'Se cargan igual; revisa en la vista previa la ruta y el pallet de esas hojas.';
        }
        $sinPlaca = array_values(array_filter(array_keys($palletsPorCarga), fn ($c) => ! isset($placaDe[$c])));
        if ($cargas && $sinPlaca) {
            $avisos[] = 'Las cargas '.implode(', ', $sinPlaca).' no tienen hoja de resumen: la placa se tomó del OCR, revísala.';
        }

        return ['rows' => $out, 'marbetes' => count($orden), 'avisos' => $avisos];
    }
}
