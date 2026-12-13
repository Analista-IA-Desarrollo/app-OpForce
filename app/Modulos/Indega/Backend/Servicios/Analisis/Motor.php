<?php

namespace App\Modulos\Indega\Backend\Servicios\Analisis;

use App\Modulos\Indega\Backend\Servicios\Operacion\TiempoEsperadoServicio;

/**
 * Motor COMÚN de análisis (port fiel de `analitica-core.ts`): Analítica, Indicadores, Desempeño,
 * Historial, Reportes y el resumen del portal calculan con esta misma función, así todos dan los
 * mismos números. Lógica pura sobre arreglos: no toca la base de datos (se prueba suelta).
 *
 * Reglas:
 *  - Un marbete TERMINADO cuenta en el periodo de su finishedAt; uno CREADO, en el de su createdAt.
 *  - «Turno» = marbetes no archivados (la jornada en curso).
 *  - Tiempo efectivo = durationMs − pauseMs (pausas y almuerzo fuera).
 *  - Unidades = cantidad real marcada (o la pedida) de productos completados.
 *
 * Entrada de analizar():
 *   marbetes[]: {id, code, zonaCode, armadorId, armadorName, status, camion, ruta, totalUnits, createdAt,
 *                startedAt, claimedAt, finishedAt, durationMs, pauseMs, pauseCount, recogidoAt, revisadoAt,
 *                archived, archivedAt, products[]: {codigo, descripcion, cantidad, cantidadReal, status,
 *                completedAt, incidentNote, incidentResolvedAt, incidentResolvedByName, incidentResolutionNote}}
 *   armadores[]: {id, name, color, costPerHour, cedula?}   (solo rol armador)
 *   familias[]: {code, name, sector, metaUndHora}
 *   periodo: ver Periodo
 *   config: {metaMin, metaUndHora, costoHoraDefault, kitMinutos{tipo => min}}
 *   (opcional por marbete: kitTipo, kits — tiempo esperado del kit — y erroresCalidad — errores de auditoría
 *    y devoluciones por error de despacho, que bajan la calidad del armador en el score)
 *   zona: zona horaria (America/Bogota)
 * Las fechas van en milisegundos.
 */
final class Motor
{
    const COLOR_SIN_ARMADOR = '#64748B';

    const N_SERIE = 8;

    // ─── Utilidades (mismas de analitica-core.ts) ───────────────────────────

    /** Math.round de JavaScript (la mitad sube siempre, también en negativos). */
    public static function redondear(float $x): int
    {
        return (int) floor($x + 0.5);
    }

    public static function r1(?float $x): ?float
    {
        return $x === null ? null : self::redondear($x * 10) / 10;
    }

    public static function promedio(array $xs): ?float
    {
        return $xs ? array_sum($xs) / count($xs) : null;
    }

    public static function mediana(array $xs): ?float
    {
        if (! $xs) {
            return null;
        }
        sort($xs);
        $n = count($xs);
        $m = intdiv($n, 2);

        return $n % 2 ? (float) $xs[$m] : ($xs[$m - 1] + $xs[$m]) / 2;
    }

    /** ¿Producto armado? (productoListo de marbete-productos.ts: una incidencia sin completar no cuenta). */
    public static function listo(array $p): bool
    {
        $st = $p['status'] ?? null;

        return $st === 'completed' || ($st === 'incident' && ! empty($p['completedAt']));
    }

    public static function unidadesProducto(array $p): int|float
    {
        if (! self::listo($p)) {
            return 0;
        }
        $v = $p['cantidadReal'] ?? $p['cantidad'] ?? 0;

        return is_numeric($v) ? self::entero((float) $v) : 0;
    }

    /** 12.0 → 12 (para que el JSON no lleve «.0»). */
    public static function entero(float $x): int|float
    {
        return floor($x) == $x && abs($x) < PHP_INT_MAX ? (int) $x : $x;
    }

    /** Unidades armadas de un marbete (productos completados). */
    public static function unidadesMarbete(array $m): int|float
    {
        $u = 0;
        foreach ($m['products'] ?? [] as $p) {
            $u += self::unidadesProducto($p);
        }

        return $u;
    }

    /** Unidades del marbete para la regla de 3 (totalUnits o Σ cantidad pedida). */
    public static function unidadesPedidas(array $m): float
    {
        if (is_numeric($m['totalUnits'] ?? null) && $m['totalUnits'] > 0) {
            return (float) $m['totalUnits'];
        }
        $u = 0;
        foreach ($m['products'] ?? [] as $p) {
            $u += is_numeric($p['cantidad'] ?? null) ? (float) $p['cantidad'] : 0;
        }

        return $u;
    }

    /** Tiempo efectivo de un marbete (ms), sin pausas ni almuerzo. */
    public static function efectivoMs(array $m): float
    {
        $bruto = $m['durationMs'] ?? ((($m['finishedAt'] ?? 0) ?: 0) - (($m['startedAt'] ?? 0) ?: 0));

        return max(0, $bruto - (($m['pauseMs'] ?? 0) ?: 0));
    }

    public static function enRango(?int $t, array $p): bool
    {
        return (bool) $t && $t >= $p['desde'] && $t <= $p['hasta'];
    }

    public static function regla(array $config, array $familias): TiempoEsperadoServicio
    {
        $pos = fn ($x) => is_numeric($x) && $x > 0 ? (float) $x : null;
        $porFam = [];
        foreach ($familias as $f) {
            if ($v = $pos($f['metaUndHora'] ?? null)) {
                $porFam[$f['code']] = $v;
            }
        }

        $porKit = [];
        foreach ((array) ($config['kitMinutos'] ?? []) as $k => $v) {
            if ($v = $pos($v)) {
                $porKit[(string) $k] = $v;
            }
        }

        return new TiempoEsperadoServicio($pos($config['metaUndHora'] ?? null), $pos($config['metaMin'] ?? null), $porFam, $porKit);
    }

    /** Minutos esperados de un marbete según su cantidad (regla de 3), o null sin regla. */
    public static function esperado(array $m, TiempoEsperadoServicio $r): ?float
    {
        // Kit: número de kits × tiempo estándar del tipo (Configuración › Despacho y retornos).
        if (($m['kitTipo'] ?? null) && ($m['kits'] ?? 0) > 0 && isset($r->porKit[$m['kitTipo']])) {
            return max(TiempoEsperadoServicio::MIN_PISO, $m['kits'] * $r->porKit[$m['kitTipo']]);
        }
        $vel = $r->undHoraDe($m['zonaCode'] ?? null);
        $und = self::unidadesPedidas($m);
        if ($vel && $und > 0) {
            return max(TiempoEsperadoServicio::MIN_PISO, $und * 60 / $vel);
        }

        return $r->metaMinFija;
    }

    /** Puntos del juego que da un marbete (pointsOf de city-game.ts). */
    public static function puntos(array $m, ?float $metaMin): array
    {
        $out = ['marbetes' => 0, 'dentroDeMeta' => 0, 'productos' => 0, 'incidencias' => 0, 'total' => 0];
        foreach ($m['products'] ?? [] as $p) {
            if (($p['status'] ?? null) === 'completed') {
                $out['productos'] += 1;
            } elseif (($p['status'] ?? null) === 'incident') {
                $out['incidencias'] += 2;
            }
        }
        if (($m['status'] ?? null) === 'completed') {
            $out['marbetes'] = 10;
            $ef = (($m['durationMs'] ?? 0) ?: 0) - (($m['pauseMs'] ?? 0) ?: 0);
            if ($metaMin && ! empty($m['durationMs']) && $ef > 0 && $ef <= $metaMin * 60000) {
                $out['dentroDeMeta'] = 5;
            }
        }
        $out['total'] = $out['marbetes'] + $out['dentroDeMeta'] + $out['productos'] + $out['incidencias'];

        return $out;
    }

    // ─── Cálculo principal ──────────────────────────────────────────────────

    public static function analizar(array $e): array
    {
        $p = Periodo::completar($e['periodo']);
        $cfg = $e['config'] ?? [];
        $zona = $e['zona'] ?? Periodo::ZONA;
        $todos = array_values($e['marbetes'] ?? []);
        $familias = $e['familias'] ?? [];
        $metaMin = is_numeric($cfg['metaMin'] ?? null) && $cfg['metaMin'] > 0 ? (float) $cfg['metaMin'] : null;
        $metaUnd = is_numeric($cfg['metaUndHora'] ?? null) && $cfg['metaUndHora'] > 0 ? (float) $cfg['metaUndHora'] : null;
        $costoDef = is_numeric($cfg['costoHoraDefault'] ?? null) ? (float) $cfg['costoHoraDefault'] : 0;
        $zPorCodigo = [];
        foreach ($familias as $z) {
            $zPorCodigo[$z['code']] = $z;
        }
        $aPorId = [];
        foreach ($e['armadores'] ?? [] as $a) {
            $aPorId[$a['id']] = $a;
        }
        $regla = self::regla(['metaUndHora' => $metaUnd, 'metaMin' => $metaMin, 'kitMinutos' => $cfg['kitMinutos'] ?? []], $familias);
        $turno = $p['soloTurno'];

        // Cálculos por marbete que se usan varias veces.
        $ef = $und = $esp = [];
        foreach ($todos as $i => $m) {
            $ef[$i] = self::efectivoMs($m);
            $und[$i] = self::unidadesMarbete($m);
            $esp[$i] = self::esperado($m, $regla);
        }
        $rendDe = function (array $idx) use ($ef, $esp): ?int {
            $e = $r = 0;
            foreach ($idx as $i) {
                $real = $ef[$i] / 60000;
                if ($real > 0 && $esp[$i]) {
                    $e += $esp[$i];
                    $r += $real;
                }
            }

            return $r > 0 ? self::redondear($e / $r * 100) : null;
        };
        $enMetaDe = function (array $idx) use ($ef, $esp): ?int {
            $n = $ok = 0;
            foreach ($idx as $i) {
                $real = $ef[$i] / 60000;
                if ($real > 0 && $esp[$i]) {
                    $n++;
                    $ok += $real <= $esp[$i] ? 1 : 0;
                }
            }

            return $n ? self::redondear($ok / $n * 100) : null;
        };

        // Terminados y creados del periodo (índices sobre $todos).
        $term = $creados = $pend = [];
        foreach ($todos as $i => $m) {
            $st = $m['status'] ?? null;
            if ($st === 'completed' && ($turno ? empty($m['archived']) : self::enRango($m['finishedAt'] ?? null, $p))) {
                $term[] = $i;
            }
            if ($st !== 'cancelled' && ($turno ? empty($m['archived']) : self::enRango($m['createdAt'] ?? null, $p))) {
                $creados[] = $i;
                if ($st !== 'completed') {
                    $pend[] = $i;
                }
            }
        }

        // Productos marcados en el periodo (por fecha de marcado; en turno, de marbetes vivos).
        $prods = []; // [i marbete, producto]
        foreach ($todos as $i => $m) {
            if (($m['status'] ?? null) === 'cancelled') {
                continue;
            }
            foreach ($m['products'] ?? [] as $pr) {
                $st = $pr['status'] ?? null;
                if ($st !== 'completed' && $st !== 'incident') {
                    continue;
                }
                $t = $pr['completedAt'] ?? $pr['incidentAt'] ?? ((($m['status'] ?? null) === 'completed') ? ($m['finishedAt'] ?? null) : null);
                if ($turno ? empty($m['archived']) : self::enRango($t, $p)) {
                    $prods[] = [$i, $pr];
                }
            }
        }
        $productos = 0;
        $incList = [];
        $unidades = 0;
        foreach ($prods as [$i, $pr]) {
            if (self::listo($pr)) {
                $productos++;
            }
            if ($pr['status'] === 'incident') {
                $incList[] = [$i, $pr];
            }
            $unidades += self::unidadesProducto($pr);
        }

        $efMin = [];
        $unidadesTerm = 0;
        $costo = 0;
        foreach ($term as $i) {
            $x = $ef[$i] / 60000;
            if ($x > 0) {
                $efMin[] = $x;
            }
            $unidadesTerm += $und[$i];
            $a = $todos[$i]['armadorId'] ?? null;
            $ch = $a !== null && isset($aPorId[$a]) ? ($aPorId[$a]['costPerHour'] ?? null) : null;
            $costo += $ef[$i] / 3600000 * ($ch ?: $costoDef);
        }
        $horas = array_sum($efMin) / 60;

        // Esperas (terminados + creados activos), transiciones, recogidas.
        $esperas = [];
        $conEspera = $term;
        foreach ($creados as $i) {
            if (($todos[$i]['status'] ?? null) === 'active') {
                $conEspera[] = $i;
            }
        }
        foreach ($conEspera as $i) {
            $m = $todos[$i];
            if (! empty($m['startedAt']) && ! empty($m['createdAt']) && $m['startedAt'] >= $m['createdAt']) {
                $esperas[] = ($m['startedAt'] - $m['createdAt']) / 60000;
            }
        }
        $porArm = [];
        foreach ($todos as $i => $m) {
            if (empty($m['armadorId']) || empty($m['startedAt'])) {
                continue;
            }
            $porArm[$m['armadorId']][] = $i;
        }
        $transiciones = [];
        $transPorArm = [];
        foreach ($porArm as $id => $lista) {
            usort($lista, fn ($x, $y) => $todos[$x]['startedAt'] <=> $todos[$y]['startedAt']);
            for ($k = 1; $k < count($lista); $k++) {
                $prev = $todos[$lista[$k - 1]];
                $cur = $todos[$lista[$k]];
                if (empty($prev['finishedAt']) || empty($cur['startedAt'])) {
                    continue;
                }
                if (! ($turno ? empty($cur['archived']) : self::enRango($cur['startedAt'], $p))) {
                    continue;
                }
                $gap = ($cur['startedAt'] - $prev['finishedAt']) / 60000;
                if ($gap >= 0 && $gap <= 120) {
                    $transiciones[] = $gap;
                    $transPorArm[$id][] = $gap;
                }
            }
        }
        $recogidas = [];
        foreach ($term as $i) {
            $m = $todos[$i];
            if (! empty($m['recogidoAt']) && ! empty($m['finishedAt']) && $m['recogidoAt'] >= $m['finishedAt']) {
                $recogidas[] = ($m['recogidoAt'] - $m['finishedAt']) / 60000;
            }
        }

        // Incidencias del periodo (abiertas y resueltas).
        $incidencias = [];
        foreach ($incList as [$i, $pr]) {
            $m = $todos[$i];
            $rep = $pr['incidentAt'] ?? $pr['completedAt'] ?? null;
            $res = $pr['incidentResolvedAt'] ?? null;
            $incidencias[] = [
                'membreteId' => $m['id'] ?? null,
                'membreteCode' => $m['code'] ?? '',
                'zonaCode' => $m['zonaCode'] ?? '',
                'armadorId' => $m['armadorId'] ?? null,
                'armadorName' => ($m['armadorName'] ?? null) ?: '—',
                'codigo' => $pr['codigo'] ?? '',
                'descripcion' => $pr['descripcion'] ?? '',
                'nota' => $pr['incidentNote'] ?? '',
                'reportadoAt' => $rep ?: null,
                'resueltoAt' => $res ?: null,
                'resueltoPor' => $pr['incidentResolvedByName'] ?? '',
                'resolucion' => $pr['incidentResolutionNote'] ?? '',
                'minutosResolucion' => $res && $rep ? max(0, ($res - $rep) / 60000) : null,
                'origen' => 'marbete',
            ];
        }
        if (! empty($e['bitacora'])) {
            array_push($incidencias, ...self::incidenciasDeBitacora($e['bitacora'], $incidencias, $p));
        }
        usort($incidencias, fn ($x, $y) => (int) $y['reportadoAt'] <=> (int) $x['reportadoAt']);
        $resol = array_values(array_filter(array_column($incidencias, 'minutosResolucion'), fn ($x) => $x !== null));

        // ── Por armador ──
        $termPorArm = $prodsPorArm = [];
        $ids = [];
        foreach ($term as $i) {
            if ($id = $todos[$i]['armadorId'] ?? null) {
                $termPorArm[$id][] = $i;
                $ids[$id] = true;
            }
        }
        foreach ($prods as $x) {
            if ($id = $todos[$x[0]]['armadorId'] ?? null) {
                $prodsPorArm[$id][] = $x;
                $ids[$id] = true;
            }
        }
        $puntosPorArm = [];
        foreach ($todos as $m) {
            $id = $m['armadorId'] ?? null;
            if (! $id || ! isset($ids[$id])) {
                continue;
            }
            if ($turno ? empty($m['archived']) : self::enRango(($m['finishedAt'] ?? null) ?? ($m['startedAt'] ?? null), $p)) {
                $puntosPorArm[$id] = ($puntosPorArm[$id] ?? 0) + self::puntos($m, self::esperado($m, $regla))['total'];
            }
        }
        $span = max(1, $p['hasta'] - $p['desde']);
        $filasArm = [];
        foreach (array_keys($ids) as $id) {
            $mt = $termPorArm[$id] ?? [];
            $pr = $prodsPorArm[$id] ?? [];
            $a = $aPorId[$id] ?? null;
            if (! $a) {
                $nombre = null;
                foreach (array_merge($mt, array_column($pr, 0)) as $i) {
                    if ($nombre = $todos[$i]['armadorName'] ?? null) {
                        break;
                    }
                }
                $a = ['id' => $id, 'name' => $nombre ?: 'Armador', 'color' => self::COLOR_SIN_ARMADOR];
            }
            $mins = [];
            $u = 0;
            $serie = array_fill(0, self::N_SERIE, 0);
            $ultimo = null;
            $tomados = 0;
            $familiasArm = [];
            foreach ($mt as $i) {
                $m = $todos[$i];
                $x = $ef[$i] / 60000;
                if ($x > 0) {
                    $mins[] = $x;
                }
                $u += $und[$i];
                $t = ($m['finishedAt'] ?? null) ?: $p['hasta'];
                $serie[min(self::N_SERIE - 1, max(0, (int) floor(($t - $p['desde']) / $span * self::N_SERIE)))]++;
                if (! empty($m['finishedAt']) && (! $ultimo || $m['finishedAt'] > $ultimo)) {
                    $ultimo = $m['finishedAt'];
                }
                if (! empty($m['claimedAt'])) {
                    $tomados++;
                }
                $familiasArm[$m['zonaCode'] ?? ''] = true;
            }
            $minutos = array_sum($mins);
            $inc = count(array_filter($pr, fn ($x) => $x[1]['status'] === 'incident'));
            $marcados = count($pr);
            // Errores que encontró otra persona (auditoría del pallet, devolución por error de despacho): cuentan en calidad.
            $errores = array_sum(array_map(fn ($i) => (int) ($todos[$i]['erroresCalidad'] ?? 0), $mt));
            $filasArm[] = [
                'armador' => ['id' => $a['id'], 'name' => $a['name'], 'color' => $a['color'] ?? self::COLOR_SIN_ARMADOR, 'cedula' => $a['cedula'] ?? null],
                'marbetes' => count($mt),
                'tomados' => $tomados,
                'unidades' => $u,
                'productos' => $marcados - $inc,
                'minutos' => $minutos,
                'undHora' => $minutos >= 3 ? self::redondear($u / ($minutos / 60)) : 0,
                'minProm' => self::r1(self::promedio($mins)),
                'enMeta' => $enMetaDe($mt),
                'rendimiento' => $rendDe($mt),
                'incidencias' => $inc,
                'tasaIncidencia' => $marcados ? self::redondear($inc / $marcados * 1000) / 10 : 0,
                'erroresCalidad' => $errores,
                'tasaCalidad' => $marcados ? self::redondear(($inc + $errores) / $marcados * 1000) / 10 : 0,
                'transicionProm' => self::r1(self::promedio($transPorArm[$id] ?? [])),
                'familias' => array_map('strval', array_keys($familiasArm)),
                'puntos' => $puntosPorArm[$id] ?? 0,
                'score' => 0,
                'ejes' => ['productividad' => 0, 'calidad' => 0, 'tiempo' => 0, 'volumen' => 0, 'constancia' => 0],
                'serie' => $serie,
                'ultimoFin' => $ultimo,
            ];
        }
        // Score relativo al mejor del periodo (o a la meta si existe).
        $maxUnd = max(1, $metaUnd ?: 0, ...array_column($filasArm, 'undHora'), ...[0]);
        $maxMarb = max(1, ...array_column($filasArm, 'marbetes'), ...[0]);
        foreach ($filasArm as &$f) {
            // Con regla de 3, el rendimiento frente al tiempo esperado de SUS marbetes; sin regla,
            // und/h frente al mejor del periodo.
            $prod = $f['rendimiento'] !== null ? min(100, $f['rendimiento']) : min(100, self::redondear($f['undHora'] / $maxUnd * 100));
            $cal = max(0, self::redondear(100 - $f['tasaCalidad'] * 4));
            $tiempo = $f['enMeta'] ?? ($f['minProm'] ? 70 : 0);
            $vol = self::redondear($f['marbetes'] / $maxMarb * 100);
            $activos = count(array_filter($f['serie'], fn ($x) => $x > 0));
            $f['ejes'] = ['productividad' => $prod, 'calidad' => $cal, 'tiempo' => $tiempo, 'volumen' => $vol,
                'constancia' => self::redondear($activos / self::N_SERIE * 100)];
            $f['score'] = $f['marbetes'] ? self::redondear($prod * 0.4 + $cal * 0.25 + $tiempo * 0.2 + $vol * 0.15) : 0;
        }
        unset($f);
        usort($filasArm, fn ($x, $y) => ($y['score'] <=> $x['score']) ?: ($y['marbetes'] <=> $x['marbetes']) ?: strcasecmp($x['armador']['name'], $y['armador']['name']));

        // ── Por familia ──
        $codigos = [];
        foreach ($familias as $z) {
            $codigos[(string) $z['code']] = true;
        }
        $crPorFam = $tePorFam = $incPorFam = [];
        foreach ($creados as $i) {
            $c = (string) ($todos[$i]['zonaCode'] ?? '');
            $codigos[$c] = true;
            $crPorFam[$c][] = $i;
        }
        foreach ($term as $i) {
            $c = (string) ($todos[$i]['zonaCode'] ?? '');
            $codigos[$c] = true;
            $tePorFam[$c][] = $i;
        }
        foreach ($incList as [$i]) {
            $c = (string) ($todos[$i]['zonaCode'] ?? '');
            $incPorFam[$c] = ($incPorFam[$c] ?? 0) + 1;
        }
        $filasFam = [];
        foreach (array_keys($codigos) as $code) {
            $code = (string) $code;
            $cr = $crPorFam[$code] ?? [];
            $te = $tePorFam[$code] ?? [];
            if (! $cr && ! $te) {
                continue;
            }
            $z = $zPorCodigo[$code] ?? null;
            $pe = array_values(array_filter($cr, fn ($i) => ($todos[$i]['status'] ?? null) !== 'completed'));
            $mins = [];
            $u = 0;
            $skuMap = [];
            $arms = [];
            foreach ($te as $i) {
                $x = $ef[$i] / 60000;
                if ($x > 0) {
                    $mins[] = $x;
                }
                $u += $und[$i];
                if ($n = $todos[$i]['armadorName'] ?? null) {
                    $arms[$n] = true;
                }
                foreach ($todos[$i]['products'] ?? [] as $q) {
                    $k = (string) ($q['codigo'] ?? '');
                    $skuMap[$k] ??= ['codigo' => $k, 'descripcion' => $q['descripcion'] ?? '', 'unidades' => 0];
                    $skuMap[$k]['unidades'] += self::unidadesProducto($q);
                }
            }
            $espF = [];
            foreach (array_merge($te, $pe) as $i) {
                $m = $todos[$i];
                if (! empty($m['startedAt']) && ! empty($m['createdAt']) && $m['startedAt'] >= $m['createdAt']) {
                    $espF[] = ($m['startedAt'] - $m['createdAt']) / 60000;
                }
            }
            $skus = array_values($skuMap);
            usort($skus, fn ($x, $y) => $y['unidades'] <=> $x['unidades']);
            $minutos = array_sum($mins);
            $metaFam = is_numeric($z['metaUndHora'] ?? null) && $z['metaUndHora'] > 0 ? (float) $z['metaUndHora'] : null;
            $filasFam[] = [
                'code' => $code,
                'name' => ($z['name'] ?? null) ?: ($code !== '' ? $code : 'Sin familia'),
                'sector' => ($z['sector'] ?? null) ?: '—',
                'creados' => count($cr),
                'terminados' => count($te),
                'pendientes' => count($pe),
                'unidades' => $u,
                'minProm' => self::r1(self::promedio($mins)),
                'undHora' => $minutos >= 3 ? self::redondear($u / ($minutos / 60)) : 0,
                'metaUndHora' => $metaFam ?? $metaUnd,
                'rendimiento' => $rendDe($te),
                'incidencias' => $incPorFam[$code] ?? 0,
                'esperaProm' => self::r1(self::promedio($espF)),
                'armadores' => array_map('strval', array_keys($arms)),
                'topSkus' => array_slice($skus, 0, 5),
                'presion' => 0,
            ];
        }
        // Lentitud: con regla de 3, cuánto se tarda frente a lo esperado; sin regla, los minutos por marbete.
        $lento = fn ($f) => $f['rendimiento'] !== null ? max(0, 100 - $f['rendimiento']) : ($f['minProm'] ?: 0);
        $maxPend = max(1, ...array_column($filasFam, 'pendientes'), ...[0]);
        $maxEsp = max(1, ...array_map(fn ($f) => $f['esperaProm'] ?: 0, $filasFam), ...[0]);
        $maxLento = max(1, ...array_map($lento, $filasFam), ...[0]);
        $maxInc = max(1, ...array_column($filasFam, 'incidencias'), ...[0]);
        foreach ($filasFam as &$f) {
            $f['presion'] = self::redondear($f['pendientes'] / $maxPend * 35 + ($f['esperaProm'] ?: 0) / $maxEsp * 25 + $lento($f) / $maxLento * 20 + $f['incidencias'] / $maxInc * 20);
        }
        unset($f);
        usort($filasFam, fn ($x, $y) => ($y['presion'] <=> $x['presion']) ?: ($y['creados'] <=> $x['creados']));

        // ── SKUs de los terminados ──
        $skuAll = [];
        foreach ($term as $i) {
            foreach ($todos[$i]['products'] ?? [] as $q) {
                $k = (string) ($q['codigo'] ?? '');
                $skuAll[$k] ??= ['codigo' => $k, 'descripcion' => $q['descripcion'] ?? '', 'unidades' => 0, 'marbetes' => 0, 'incidencias' => 0];
                $skuAll[$k]['unidades'] += self::unidadesProducto($q);
                $skuAll[$k]['marbetes']++;
                if (($q['status'] ?? null) === 'incident') {
                    $skuAll[$k]['incidencias']++;
                }
            }
        }
        $skuAll = array_values($skuAll);
        usort($skuAll, fn ($x, $y) => $y['unidades'] <=> $x['unidades']);

        // ── Despacho: camiones de los creados y terminados (solo cuenta `camion`) ──
        $camMap = [];
        foreach (array_unique(array_merge($creados, $term)) as $i) {
            $k = (string) ($todos[$i]['camion'] ?? '');
            if ($k !== '') {
                $camMap[$k][] = $i;
            }
        }
        $camiones = [];
        foreach ($camMap as $camion => $lista) {
            $t = array_values(array_filter($lista, fn ($i) => ($todos[$i]['status'] ?? null) === 'completed'));
            $rutas = $fams = [];
            $ini = $fin = null;
            $recog = 0;
            foreach ($lista as $i) {
                $m = $todos[$i];
                if (! empty($m['ruta'])) {
                    $rutas[$m['ruta']] = true;
                }
                $fams[(string) ($m['zonaCode'] ?? '')] = true;
                if (! empty($m['recogidoAt'])) {
                    $recog++;
                }
                if (! empty($m['startedAt']) && (! $ini || $m['startedAt'] < $ini)) {
                    $ini = $m['startedAt'];
                }
            }
            foreach ($t as $i) {
                if (! empty($todos[$i]['finishedAt']) && (! $fin || $todos[$i]['finishedAt'] > $fin)) {
                    $fin = $todos[$i]['finishedAt'];
                }
            }
            $camiones[] = ['camion' => (string) $camion, 'rutas' => array_map('strval', array_keys($rutas)), 'total' => count($lista), 'terminados' => count($t),
                'pct' => count($lista) ? count($t) / count($lista) : 0, 'listo' => count($lista) > 0 && count($t) === count($lista), 'recogidos' => $recog,
                'primerInicio' => $ini, 'ultimoFin' => $fin, 'familias' => array_map('strval', array_keys($fams))];
        }
        usort($camiones, fn ($x, $y) => ((int) $x['listo'] <=> (int) $y['listo']) ?: ($x['pct'] <=> $y['pct']));

        // ── Serie temporal (por hora o por día, en la hora de la bodega) ──
        $porHora = $p['porHora'];
        $paso = $porHora ? 3600000 : Periodo::DIA;
        $ini = $porHora ? Periodo::inicioHora($p['desde'], $zona) : Periodo::inicioDia($p['desde'], $zona);
        $serie = [];
        for ($t = $ini; $t <= $p['hasta']; $t += $paso) {
            $serie[] = ['key' => (string) $t, 'label' => $porHora ? Periodo::fmtHora($t, $zona) : Periodo::fmtFecha($t, $zona), 'desde' => $t,
                'terminados' => 0, 'unidades' => 0, 'incidencias' => 0, 'minProm' => null, 'undHora' => 0, '_mins' => []];
        }
        $nS = count($serie);
        foreach ($term as $i) {
            $fin = ($todos[$i]['finishedAt'] ?? 0) ?: 0;
            $k = (int) floor(($fin - $ini) / $paso);
            if ($fin >= $ini && $k < $nS) {
                $serie[$k]['terminados']++;
                $serie[$k]['unidades'] += $und[$i];
                if ($ef[$i] > 0) {
                    $serie[$k]['_mins'][] = $ef[$i] / 60000;
                }
            }
        }
        foreach ($incidencias as $inc) {
            $c = $inc['reportadoAt'] ?? 0;
            $k = (int) floor(($c - $ini) / $paso);
            if ($c >= $ini && $k < $nS) {
                $serie[$k]['incidencias']++;
            }
        }
        foreach ($serie as &$s) {
            $min = array_sum($s['_mins']);
            $s['minProm'] = self::r1(self::promedio($s['_mins']));
            $s['undHora'] = $min >= 3 ? self::redondear($s['unidades'] / ($min / 60)) : 0;
            unset($s['_mins']);
        }
        unset($s);

        // ── Mapa de calor día × hora (0 = lunes) ──
        $calor = array_fill(0, 7, array_fill(0, 24, 0));
        foreach ($term as $i) {
            if ($fin = $todos[$i]['finishedAt'] ?? null) {
                $calor[Periodo::diaSemana($fin, $zona)][Periodo::hora($fin, $zona)]++;
            }
        }

        // ── KPIs ──
        $terminados = count($term);
        $crCompletados = count(array_filter($creados, fn ($i) => ($todos[$i]['status'] ?? null) === 'completed'));
        $cumplimiento = $creados ? self::redondear($crCompletados / count($creados) * 100) : ($terminados ? 100 : 0);
        $tasaInc = $prods ? self::redondear(min(count($incidencias), count($prods)) / count($prods) * 1000) / 10 : 0;
        $undHora = $horas > 0.05 ? self::redondear($unidadesTerm / $horas) : 0;
        $enMeta = $enMetaDe($term);
        $rendimiento = $rendDe($term);
        $esperados = array_values(array_filter(array_map(fn ($i) => $esp[$i], $term)));
        $minProm = self::r1(self::promedio($efMin));
        $fTiempo = $enMeta ?? ($minProm ? 70 : 0);
        $fRitmo = $metaUnd ? min(100, self::redondear($undHora / $metaUnd * 100)) : ($undHora ? 75 : 0);
        $fCalidad = max(0, self::redondear(100 - $tasaInc * 4));
        $indice = $terminados ? self::redondear($cumplimiento * 0.35 + $fTiempo * 0.25 + $fCalidad * 0.25 + $fRitmo * 0.15) : 0;

        $kpis = [
            'creados' => count($creados),
            'terminados' => $terminados,
            'pendientes' => count($pend),
            'cumplimiento' => $cumplimiento,
            'unidades' => $unidades,
            'productos' => $productos,
            'incidencias' => count($incidencias),
            // Las recuperadas de la bitácora ya no se pueden responder (el producto perdió la marca): no cuentan como abiertas.
            'incidenciasAbiertas' => count(array_filter($incidencias, fn ($x) => ! $x['resueltoAt'] && $x['origen'] !== 'bitacora')),
            'tasaIncidencia' => $tasaInc,
            'minProm' => $minProm,
            'minMediana' => self::r1(self::mediana($efMin)),
            'undHora' => $undHora,
            'enMeta' => $enMeta,
            'rendimiento' => $rendimiento,
            'esperadoProm' => self::r1(self::promedio($esperados)),
            'horasEfectivas' => self::redondear($horas * 10) / 10,
            'costo' => self::redondear($costo),
            'costoPorUnidad' => $costo > 0 && $unidadesTerm > 0 ? self::redondear($costo / $unidadesTerm * 100) / 100 : null,
            'armadoresActivos' => count($filasArm),
            'familiasActivas' => count(array_filter($filasFam, fn ($f) => $f['terminados'] > 0 || $f['pendientes'] > 0)),
            'esperaProm' => self::r1(self::promedio($esperas)),
            'transicionProm' => self::r1(self::promedio($transiciones)),
            'recogidaProm' => self::r1(self::promedio($recogidas)),
            'resolucionProm' => self::r1(self::promedio($resol)),
            'recogidos' => count(array_filter($term, fn ($i) => ! empty($todos[$i]['recogidoAt']))),
            'revisados' => count(array_filter($term, fn ($i) => ! empty($todos[$i]['revisadoAt']))),
            'camiones' => count($camiones),
            'camionesListos' => count(array_filter($camiones, fn ($c) => $c['listo'])),
            'indice' => $indice,
            'fTiempo' => $fTiempo,
            'fCalidad' => $fCalidad,
            'fRitmo' => $fRitmo,
            'puntos' => array_sum(array_column($filasArm, 'puntos')),
        ];

        $res = [
            'periodo' => $p,
            'kpis' => $kpis,
            'serie' => $serie,
            'porHora' => $porHora,
            'calor' => $calor,
            'porArmador' => $filasArm,
            'porFamilia' => $filasFam,
            'skus' => $skuAll,
            'incidencias' => $incidencias,
            'camiones' => $camiones,
            'muestras' => ['espera' => $esperas, 'transicion' => $transiciones, 'minutos' => $efMin, 'recogida' => $recogidas, 'resolucion' => $resol],
            'estados' => [
                'enCola' => count(array_filter($creados, fn ($i) => ($todos[$i]['status'] ?? null) === 'pending' && empty($todos[$i]['armadorId']))),
                'enCurso' => count(array_filter($creados, fn ($i) => ($todos[$i]['status'] ?? null) === 'active' || (($todos[$i]['status'] ?? null) === 'pending' && ! empty($todos[$i]['armadorId'])))),
                'terminados' => $crCompletados,
            ],
            'metas' => ['metaMin' => $metaMin, 'metaUndHora' => $metaUnd, 'costoHoraDefault' => $costoDef ?: null, 'reglaActiva' => $regla->activa()],
            'hallazgos' => [],
        ];
        $res['hallazgos'] = Hallazgos::calcular($res, null, ['metaMin' => $metaMin, 'metaUnd' => $metaUnd]);

        return $res;
    }

    /**
     * Incidencias que están en la bitácora («Incidencia en 135757: Producto dañado») pero que ya no
     * aparecen en ningún producto: con la versión anterior, el armador desmarcaba el producto con
     * incidencia para «completarlo» y la marca se borraba. Se emparejan por código + familia + hora
     * (±10 min) con las que sí están en los marbetes, para no contar dos veces la misma.
     *
     * @param  array  $bitacora  [{type, message, zoneCode, armadorName, actorName, createdAt}]
     */
    public static function incidenciasDeBitacora(array $bitacora, array $enMarbetes, array $p): array
    {
        $usadas = [];
        $resueltas = array_values(array_filter($bitacora, fn ($a) => ($a['type'] ?? '') === 'membrete_product_incident_resolved'));
        $reportes = array_values(array_filter($bitacora, fn ($a) => ($a['type'] ?? '') === 'membrete_product_incident' && self::enRango($a['createdAt'] ?? null, $p)));
        usort($reportes, fn ($x, $y) => $x['createdAt'] <=> $y['createdAt']);
        $out = [];
        foreach ($reportes as $a) {
            if (! preg_match('/^Incidencia en (\S+):\s*(.*)$/u', (string) ($a['message'] ?? ''), $mt)) {
                continue;
            }
            $codigo = $mt[1];
            $par = null;
            foreach ($enMarbetes as $j => $i) {
                if (! isset($usadas[$j]) && $i['codigo'] === $codigo && (empty($a['zoneCode']) || $i['zonaCode'] === $a['zoneCode'])
                    && abs(($i['reportadoAt'] ?? 0) - $a['createdAt']) <= 10 * 60000) {
                    $par = $j;
                    break;
                }
            }
            if ($par !== null) {
                $usadas[$par] = true;

                continue;
            }
            $res = null;
            foreach ($resueltas as $r) {
                if ($r['createdAt'] >= $a['createdAt'] && str_starts_with((string) ($r['message'] ?? ''), "Incidencia resuelta en {$codigo} ")) {
                    $res = $r;
                    break;
                }
            }
            $out[] = [
                'membreteId' => null, 'membreteCode' => '—', 'zonaCode' => $a['zoneCode'] ?? '', 'armadorId' => null,
                'armadorName' => ($a['armadorName'] ?? null) ?: '—', 'codigo' => $codigo, 'descripcion' => '',
                'nota' => $mt[2] === 'sin detalle' ? '' : $mt[2], 'reportadoAt' => $a['createdAt'],
                'resueltoAt' => $res['createdAt'] ?? null, 'resueltoPor' => ($res['actorName'] ?? null) ?: '', 'resolucion' => '',
                'minutosResolucion' => $res ? max(0, ($res['createdAt'] - $a['createdAt']) / 60000) : null,
                'origen' => 'bitacora',
            ];
        }

        return $out;
    }

    /** Análisis + comparación con el periodo anterior (para reportes y tableros). */
    public static function analizarConComparacion(array $e): array
    {
        $actual = self::analizar($e);
        $anterior = self::analizar(['periodo' => Periodo::anterior($actual['periodo'], $e['zona'] ?? Periodo::ZONA)] + $e);
        $cfg = $e['config'] ?? [];
        $actual['hallazgos'] = Hallazgos::calcular($actual, $anterior, ['metaMin' => ($cfg['metaMin'] ?? null) ?: null, 'metaUnd' => ($cfg['metaUndHora'] ?? null) ?: null]);
        $deltas = [];
        foreach ($actual['kpis'] as $k => $_) {
            $deltas[$k] = Hallazgos::delta($k, $actual['kpis'], $anterior['kpis']);
        }

        return ['actual' => $actual, 'anterior' => $anterior, 'deltas' => $deltas, 'hallazgos' => $actual['hallazgos']];
    }

    /** Histograma de minutos en baldes legibles («0–5» … «+60»). */
    public static function histograma(array $mins, array $cortes = [5, 10, 15, 20, 30, 45, 60]): array
    {
        $out = [];
        foreach ($cortes as $i => $c) {
            $out[] = ['label' => ($i ? $cortes[$i - 1] : 0).'–'.$c, 'count' => 0];
        }
        $out[] = ['label' => '+'.end($cortes), 'count' => 0];
        foreach ($mins as $m) {
            $idx = count($out) - 1;
            foreach ($cortes as $i => $c) {
                if ($m < $c) {
                    $idx = $i;
                    break;
                }
            }
            $out[$idx]['count']++;
        }

        return $out;
    }

    /** «x.x min» o «H h M min» (fmtMin). */
    public static function fmtMin(?float $m): string
    {
        if ($m === null) {
            return '—';
        }
        if ($m < 60) {
            return self::txt(self::r1($m)).' min';
        }

        return floor($m / 60).' h '.self::redondear(fmod($m, 60)).' min';
    }

    /** Número a texto como lo haría JavaScript (`${x}`): sin «.0» sobrante, null → «null». */
    public static function txt(int|float|null $x): string
    {
        if ($x === null) {
            return 'null';
        }
        if (is_float($x) && floor($x) == $x && abs($x) < 1e15) {
            return (string) (int) $x;
        }

        return (string) $x;
    }

    /** Número con separador de miles es-CO («1.234»). */
    public static function num(int|float|null $x, string $suf = ''): string
    {
        if ($x === null) {
            return '—';
        }
        $dec = is_float($x) && floor($x) != $x ? strlen(substr(strrchr(rtrim(sprintf('%.3F', $x), '0'), '.'), 1)) : 0;

        return number_format($x, $dec, ',', '.').$suf;
    }
}
