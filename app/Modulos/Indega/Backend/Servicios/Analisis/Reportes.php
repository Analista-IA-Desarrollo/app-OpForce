<?php

namespace App\Modulos\Indega\Backend\Servicios\Analisis;

/**
 * Contenido de los reportes (port de los datos de `reporte-modelo.ts`, sin el HTML): veredicto,
 * claves, estrella de portada, KPIs base, narrativa, comparativo, plan de acción y las tablas
 * exactas que se exportan a CSV (spec 6.3). Lógica pura sobre el resultado del Motor.
 *
 * Tipos: ejecutivo · armador (objetivo = id o «__todos__») · familia (objetivo = código o
 * «__todos__») · incidencias.
 */
final class Reportes
{
    const TODOS = '__todos__';

    const TIPOS = ['ejecutivo', 'armador', 'familia', 'incidencias'];

    const EJES = ['Productividad', 'Calidad', 'Tiempo', 'Volumen', 'Constancia'];

    // ─── Piezas comunes ─────────────────────────────────────────────────────

    public static function estadoIndice(int|float $v): string
    {
        return $v >= 85 ? 'Excelente' : ($v >= 70 ? 'Bueno' : ($v >= 55 ? 'En atención' : 'Crítico'));
    }

    public static function veredicto(int|float $indice, array $h, string $sujeto = 'La operación'): array
    {
        $r = count(array_filter($h, fn ($x) => $x['tono'] === 'riesgo'));
        $at = count(array_filter($h, fn ($x) => $x['tono'] === 'atencion'));
        $b = count(array_filter($h, fn ($x) => $x['tono'] === 'bien'));
        $focos = $r + $at;
        $det = ($b ? "{$b} ".($b === 1 ? 'señal positiva' : 'señales positivas') : 'Sin señales destacadas')
            .($focos ? " y {$focos} ".($focos === 1 ? 'foco' : 'focos').' por atender'.($r ? " ({$r} ".($r === 1 ? 'crítico' : 'críticos').')' : '') : ', sin focos de riesgo').'.';
        if ($indice >= 80 && ! $r) {
            return ['tono' => 'bien', 'titulo' => "{$sujeto} está en excelente forma", 'texto' => $det];
        }
        if ($indice >= 65 && $r <= 1) {
            return ['tono' => 'atencion', 'titulo' => 'Buen período, con '.($focos ?: 'algunos').' '.($focos === 1 ? 'foco' : 'focos').' por resolver', 'texto' => $det];
        }

        return ['tono' => 'riesgo', 'titulo' => 'Período exigente: hay que actuar', 'texto' => $det];
    }

    /** Las 3 claves: los 3 primeros hallazgos por tono (con la acción pegada al detalle). */
    public static function claves(array $h): array
    {
        return array_map(fn ($x) => ['tono' => $x['tono'], 'titulo' => $x['titulo'], 'detalle' => ! empty($x['accion']) ? "{$x['detalle']} → {$x['accion']}" : $x['detalle']],
            array_slice(Hallazgos::ordenar($h), 0, 3));
    }

    /** «+3 min (+12.5%)», «igual» o «—». */
    public static function cambio(string $k, array $a, array $b, string $suf = ''): array
    {
        $d = Hallazgos::delta($k, $a, $b);
        if ($d['dif'] === null) {
            return ['txt' => '—', 'bueno' => null];
        }
        if ($d['dif'] == 0) {
            return ['txt' => 'igual', 'bueno' => null];
        }

        return ['txt' => ($d['dif'] > 0 ? '+' : '').Motor::num($d['dif']).$suf.($d['pct'] !== null ? ' ('.($d['pct'] > 0 ? '+' : '').Motor::txt($d['pct']).'%)' : ''), 'bueno' => $d['bueno']];
    }

    /** Bloque «Frente al período anterior»: 13 filas {label, actual, anterior, cambio, bueno}. */
    public static function comparativo(array $a, array $b): array
    {
        $filas = [
            ['Marbetes terminados', 'terminados', ''], ['Unidades armadas', 'unidades', ''], ['Unidades por hora', 'undHora', ''],
            ['Cumplimiento', 'cumplimiento', '%'], ['Minutos por marbete', 'minProm', ' min'], ['% dentro de la meta', 'enMeta', '%'],
            ['Incidencias', 'incidencias', ''], ['% de incidencias', 'tasaIncidencia', '%'], ['Espera en cola', 'esperaProm', ' min'],
            ['Transición entre marbetes', 'transicionProm', ' min'], ['Recogida del patinador', 'recogidaProm', ' min'],
            ['Costo por unidad', 'costoPorUnidad', ''], ['Índice operativo', 'indice', ''],
        ];

        return array_map(function ($f) use ($a, $b) {
            [$label, $k, $suf] = $f;
            $c = self::cambio($k, $a, $b, $suf);

            return ['label' => $label, 'kpi' => $k, 'actual' => Motor::num($a[$k], $suf), 'anterior' => Motor::num($b[$k], $suf), 'cambio' => $c['txt'], 'bueno' => $c['bueno']];
        }, $filas);
    }

    /** Plan de acción a partir de los hallazgos que traen acción. */
    public static function plan(array $h): array
    {
        $prio = ['Alta', 'Media', 'Baja'];
        $items = [];
        foreach ($h as $x) {
            if (empty($x['accion'])) {
                continue;
            }
            $t = $x['titulo'];
            $items[] = [
                'prioridad' => $x['tono'] === 'riesgo' ? 'Alta' : ($x['tono'] === 'atencion' ? 'Media' : 'Baja'),
                'accion' => $x['accion'],
                'porque' => "{$t}. {$x['detalle']}",
                'indicador' => str_contains($t, 'meta') ? '% dentro de la meta' : (str_contains($t, 'ncidencia') ? '% de incidencias' : (str_contains($t, 'espera') ? 'Espera en cola'
                    : (str_contains($t, 'patinador') ? 'Recogida del patinador' : (str_contains($t, 'Cuello') ? 'Pendientes de la familia' : 'Índice operativo')))),
                'plazo' => $x['tono'] === 'riesgo' ? 'Inmediato' : ($x['tono'] === 'atencion' ? 'Esta semana' : 'Próximo período'),
                'responsable' => preg_match('/patinador/iu', $t) ? 'Patinador / supervisor' : (preg_match('/Destacado|Reconoc/iu', $t.$x['accion']) ? 'Jefe de bodega'
                    : (preg_match('/ncidencia|SKU/iu', $t) ? 'Inventario / supervisor' : 'Supervisor de turno')),
            ];
        }
        $i = 0;
        $items = array_map(function ($x) use (&$i) {
            return [$x, $i++];
        }, $items);
        usort($items, fn ($x, $y) => [array_search($x[0]['prioridad'], $prio), $x[1]] <=> [array_search($y[0]['prioridad'], $prio), $y[1]]);
        $items = array_column($items, 0);
        if (! $items) {
            $items[] = ['prioridad' => 'Baja', 'accion' => 'Mantener el ritmo actual y revisar el reporte la próxima semana.', 'porque' => 'No se detectaron problemas que requieran acción.',
                'indicador' => 'Índice operativo', 'plazo' => 'Próximo período', 'responsable' => 'Jefe de bodega'];
        }

        return $items;
    }

    /** Causa de una incidencia por palabras clave de la nota. */
    public static function causa(?string $nota): string
    {
        $t = mb_strtolower((string) $nota);

        return match (true) {
            (bool) preg_match('/falt|no hay|vac[ií]a|sin stock|agotad/u', $t) => 'Faltante',
            (bool) preg_match('/da[ñn]|rot|golpe|averi/u', $t) => 'Producto dañado',
            (bool) preg_match('/etiquet|c[oó]digo|ilegible/u', $t) => 'Etiqueta / código',
            (bool) preg_match('/ubicaci|lugar|rack|posici/u', $t) => 'Ubicación',
            $t !== '' => 'Otra',
            default => 'Sin detalle',
        };
    }

    /** Las 6 tarjetas base (kpisBase): {label, valor, suf?, delta, hint, spark?, meta?}. */
    public static function kpisBase(array $an, array $b, array $cfg): array
    {
        $a = $an['kpis'];
        $dd = fn ($k) => array_intersect_key(Hallazgos::delta($k, $a, $b), array_flip(['pct', 'dif', 'bueno']));
        $sp = fn ($campo) => count($an['serie']) > 1 ? array_map(fn ($p) => $p[$campo] ?? 0, $an['serie']) : null;
        $metaUh = $cfg['metaUndHora'] ?? null;

        return [
            ['label' => 'Marbetes terminados', 'valor' => $a['terminados'], 'delta' => $dd('terminados'), 'hint' => "de {$a['creados']} recibidos", 'spark' => $sp('terminados')],
            ['label' => 'Unidades armadas', 'valor' => $a['unidades'], 'delta' => $dd('unidades'), 'hint' => Motor::num($a['productos']).' productos', 'spark' => $sp('unidades')],
            ['label' => 'Unidades por hora', 'valor' => $a['undHora'], 'delta' => $dd('undHora'), 'hint' => Motor::txt($a['horasEfectivas']).' h efectivas', 'spark' => $sp('undHora'),
                'meta' => $metaUh ? ['pct' => min(100, Motor::redondear($a['undHora'] / $metaUh * 100)), 'label' => 'meta '.Motor::txt($metaUh)] : null],
            ['label' => 'Cumplimiento', 'valor' => $a['cumplimiento'], 'suf' => '%', 'delta' => $dd('cumplimiento'), 'hint' => "{$a['pendientes']} pendientes",
                'meta' => ['pct' => $a['cumplimiento'], 'label' => 'de lo recibido']],
            ['label' => 'Min. por marbete', 'valor' => $a['minProm'], 'dec' => 1, 'delta' => $dd('minProm'), 'hint' => $a['enMeta'] !== null ? "{$a['enMeta']}% dentro de la meta" : 'sin meta configurada',
                'spark' => $sp('minProm'), 'meta' => $a['enMeta'] !== null ? ['pct' => $a['enMeta'], 'label' => 'en meta'] : null],
            ['label' => 'Incidencias', 'valor' => $a['incidencias'], 'delta' => $dd('incidencias'), 'hint' => Motor::txt($a['tasaIncidencia'])."% de productos · {$a['incidenciasAbiertas']} abiertas", 'spark' => $sp('incidencias')],
        ];
    }

    /** Párrafos «En palabras» (con **negritas** como en el original). */
    public static function narrativa(array $a, array $b, string $sujeto = 'el equipo'): array
    {
        $k = $a['kpis'];
        if (! $k['terminados'] && ! $k['creados']) {
            return ['No hubo actividad en este período. Elige otro rango de fechas para ver el reporte.'];
        }
        $dT = Hallazgos::delta('terminados', $k, $b['kpis']);
        $dU = Hallazgos::delta('undHora', $k, $b['kpis']);
        $hay = $b['kpis']['terminados'] >= 10;
        $et = $a['periodo']['etiqueta'];
        $p = [];
        $p[] = 'En '.(str_starts_with(mb_strtolower($et), 'turno') ? 'el turno actual' : "el período {$et}").", {$sujeto} terminó **".Motor::num($k['terminados']).' marbetes** con **'.Motor::num($k['unidades']).' unidades**'
            .($dT['pct'] !== null && $hay ? ' ('.($dT['pct'] > 0 ? '+' : '').Motor::txt($dT['pct']).'% frente al período anterior)' : '')
            .', a un ritmo de **'.Motor::num($k['undHora']).' unidades por hora efectiva**'
            .($dU['pct'] !== null && $hay ? ' ('.($dU['pct'] > 0 ? 'sube' : 'baja').' '.Motor::txt(abs($dU['pct'])).'%)' : '').'.';
        $p[] = "Se cumplió el **{$k['cumplimiento']}%** de lo recibido. Cada marbete tomó en promedio **".Motor::fmtMin($k['minProm']).'** de trabajo efectivo'
            .($k['enMeta'] !== null ? ", y el **{$k['enMeta']}%** quedó dentro de la meta" : '').'. Los marbetes esperaron **'.Motor::fmtMin($k['esperaProm']).'** en cola antes de empezarse.';
        $p[] = $k['incidencias'] ? 'Se reportaron **'.Motor::num($k['incidencias']).' incidencias** ('.Motor::txt($k['tasaIncidencia']).'% de los productos)'
            .($k['resolucionProm'] !== null ? ', resueltas en '.Motor::fmtMin($k['resolucionProm']).' en promedio' : '')
            .($k['incidenciasAbiertas'] ? "; **{$k['incidenciasAbiertas']} siguen abiertas**" : '').'.'
            : 'No se reportaron incidencias: calidad impecable en el período.';
        if ($k['costo'] > 0) {
            $p[] = 'La mano de obra efectiva costó **$'.Motor::num($k['costo']).'**'.($k['costoPorUnidad'] ? ', es decir **$'.Motor::num($k['costoPorUnidad']).' por unidad**' : '').'.';
        }

        return $p;
    }

    // ─── Tablas exportables (spec 6.3) ──────────────────────────────────────

    public static function tablaArmadores(array $a): array
    {
        $filas = [];
        foreach ($a['porArmador'] as $i => $f) {
            $filas[] = [$i + 1, $f['armador']['name'], $f['score'], $f['marbetes'], $f['unidades'], $f['undHora'], $f['minProm'] ?? '—', $f['enMeta'] ?? '—', $f['tasaIncidencia']];
        }

        return ['id' => 'armadores', 'titulo' => 'Detalle por armador', 'columnas' => ['#', 'Armador', 'Score', 'Marbetes', 'Unidades', 'Und/h', 'Min/marbete', '% en meta', '% incid.'], 'filas' => $filas];
    }

    public static function tablaFamilias(array $a): array
    {
        $filas = array_map(fn ($f) => [$f['name'], $f['presion'], $f['terminados'], $f['pendientes'], $f['minProm'] ?? '—', $f['undHora'], $f['esperaProm'] ?? '—', $f['incidencias']], $a['porFamilia']);

        return ['id' => 'familias', 'titulo' => 'Detalle por familia', 'columnas' => ['Familia', 'Presión', 'Terminados', 'Pendientes', 'Min/marbete', 'Und/h', 'Espera (min)', 'Incid.'], 'filas' => $filas];
    }

    public static function tablaIncidenciasArmador(array $a, string $zona): array
    {
        $filas = array_map(fn ($i) => [Periodo::fmtFechaHora($i['reportadoAt'], $zona), $i['zonaCode'], trim("{$i['codigo']} {$i['descripcion']}"), $i['nota'] ?: '—', $i['resueltoAt'] ? 'Resuelta' : (($i['origen'] ?? '') === 'bitacora' ? 'Desmarcada (bitácora)' : 'Abierta')], $a['incidencias']);

        return ['id' => 'incidencias-armador', 'titulo' => 'Incidencias que reportó', 'columnas' => ['Fecha', 'Familia', 'SKU', 'Nota', 'Estado'], 'filas' => $filas];
    }

    public static function tablaIncidencias(array $a, string $zona): array
    {
        $nombres = array_column($a['porFamilia'], 'name', 'code');
        $filas = array_map(fn ($i) => [Periodo::fmtFechaHora($i['reportadoAt'], $zona), $nombres[$i['zonaCode']] ?? $i['zonaCode'], $i['membreteCode'], $i['armadorName'],
            trim("{$i['codigo']} {$i['descripcion']}"), $i['nota'] ?: '—', $i['resueltoAt'] ? 'Resuelta'.($i['resueltoPor'] ? " · {$i['resueltoPor']}" : '') : (($i['origen'] ?? '') === 'bitacora' ? 'Desmarcada (bitácora)' : 'Abierta'),
            $i['minutosResolucion'] !== null ? Motor::redondear($i['minutosResolucion']) : '—'], $a['incidencias']);

        return ['id' => 'incidencias', 'titulo' => count($a['incidencias']).' incidencias', 'columnas' => ['Reportada', 'Familia', 'Marbete', 'Armador', 'SKU', 'Nota', 'Estado', 'Min. resolución'], 'filas' => $filas];
    }

    public static function tablaCamiones(array $a, string $zona): array
    {
        $filas = array_map(fn ($c) => [$c['camion'], implode(', ', array_slice($c['rutas'], 0, 2)) ?: '—', Motor::redondear($c['pct'] * 100), "{$c['terminados']}/{$c['total']}",
            $c['recogidos'], Periodo::fmtFechaHora($c['ultimoFin'], $zona)], $a['camiones']);

        return ['id' => 'camiones', 'titulo' => 'Todos los camiones', 'columnas' => ['Camión', 'Rutas', 'Avance %', 'Pallets', 'Recogidos', 'Último terminado'], 'filas' => $filas];
    }

    // ─── Constructor ────────────────────────────────────────────────────────

    /**
     * @param  array  $e  entrada del Motor (marbetes, armadores, familias, periodo, config, zona)
     * @param  array  $comun  {empresa, logo, ahora}
     */
    public static function construir(string $tipo, ?string $objetivo, array $e, array $comun): array
    {
        $zona = $e['zona'] ?? Periodo::ZONA;
        $cmp = Motor::analizarConComparacion($e);
        $a = $cmp['actual'];
        $b = $cmp['anterior'];
        $base = [
            'tipo' => $tipo,
            'objetivo' => $objetivo,
            'empresa' => $comun['empresa'] ?? null,
            'logo' => $comun['logo'] ?? null,
            'periodo' => $a['periodo'],
            'comparadoCon' => 'Comparado con '.self::periodoTexto($b['periodo']),
            'generado' => $comun['ahora'] ?? null,
        ];

        $r = match (true) {
            $tipo === 'armador' && $objetivo === self::TODOS => self::todosArmadores($a, $b, $e),
            $tipo === 'armador' => self::armador($objetivo, $a, $e),
            $tipo === 'familia' && $objetivo === self::TODOS => self::todasFamilias($a, $b, $e),
            $tipo === 'familia' => self::familia($objetivo, $a, $e),
            $tipo === 'incidencias' => self::incidencias($a, $b, $zona),
            default => self::ejecutivo($a, $b, $e),
        };
        // Los reportes individuales se recalculan solo con los marbetes del armador o de la familia.
        $an = $r['_analisis'] ?? $cmp;
        unset($r['_analisis']);
        $k = $an['actual']['kpis'];
        $r += [
            'kpis' => self::kpisBase($an['actual'], $an['anterior']['kpis'], $e['config'] ?? []),
            'narrativa' => self::narrativa($an['actual'], $an['anterior'], $r['sujeto'] ?? 'el equipo'),
            'comparativo' => self::comparativo($k, $an['anterior']['kpis']),
        ];
        $r['plan'] ??= self::plan($r['hallazgos']);
        $r['resumenTexto'] = self::textoPlano($r['titulo'], $base['empresa'], $a['periodo']['etiqueta'], $r['veredicto'], $r['claves'], $r['estrella'], $k);
        unset($r['sujeto']);

        return $base + $r + ['analisis' => $an];
    }

    private static function periodoTexto(array $p): string
    {
        $l = mb_strtolower($p['etiqueta']);

        return str_contains($l, 'ayer') || str_contains($l, 'horario') ? $l : "el período {$p['etiqueta']}";
    }

    private static function dd(string $k, array $a, array $b): array
    {
        return array_intersect_key(Hallazgos::delta($k, $a, $b), array_flip(['pct', 'dif', 'bueno']));
    }

    private static function textoPlano(string $titulo, ?string $empresa, string $periodo, array $v, array $claves, array $estrella, array $k): string
    {
        $l = ["*{$titulo}* — {$empresa}", "Período: {$periodo}", '', "{$v['titulo']}. {$v['texto']}", "{$estrella['label']}: {$estrella['valor']} ({$estrella['detalle']})", '',
            '• Marbetes terminados: '.Motor::num($k['terminados']).' de '.Motor::num($k['creados'])." ({$k['cumplimiento']}%)",
            '• Unidades armadas: '.Motor::num($k['unidades']).' · '.Motor::num($k['undHora']).' und/h',
            '• Minutos por marbete: '.Motor::fmtMin($k['minProm']).($k['enMeta'] !== null ? " · {$k['enMeta']}% en meta" : ''),
            '• Incidencias: '.Motor::num($k['incidencias']).' ('.Motor::txt($k['tasaIncidencia'])."%) · {$k['incidenciasAbiertas']} abiertas", '', 'Claves:'];
        foreach ($claves as $i => $c) {
            $l[] = ($i + 1).". {$c['titulo']}";
        }

        return implode("\n", $l);
    }

    private static function ejecutivo(array $a, array $b, array $e): array
    {
        $k = $a['kpis'];
        $metaUh = $e['config']['metaUndHora'] ?? null;
        $factores = [
            ['label' => 'Cumplimiento', 'valor' => $k['cumplimiento'], 'peso' => 35, 'detalle' => Motor::num($k['terminados']).' de '.Motor::num($k['creados']).' marbetes'],
            ['label' => 'Tiempo', 'valor' => $k['fTiempo'], 'peso' => 25, 'detalle' => $k['enMeta'] !== null
                ? "{$k['enMeta']}% de marbetes en su tiempo esperado por cantidad".($k['rendimiento'] !== null ? " · rendimiento {$k['rendimiento']}%" : '')
                : 'Configura las und/h (general o por familia)'],
            ['label' => 'Calidad', 'valor' => $k['fCalidad'], 'peso' => 25, 'detalle' => Motor::txt($k['tasaIncidencia']).'% de productos con incidencia'],
            ['label' => 'Ritmo', 'valor' => $k['fRitmo'], 'peso' => 15, 'detalle' => Motor::num($k['undHora']).' und/h'.($metaUh ? ' · meta '.Motor::txt($metaUh) : '')],
        ];
        $debil = $factores;
        usort($debil, fn ($x, $y) => $x['valor'] <=> $y['valor']);
        $mejorDia = null;
        foreach ($a['serie'] as $s) {
            if (! $mejorDia || $s['unidades'] > $mejorDia['unidades']) {
                $mejorDia = $s;
            }
        }
        $dIdx = Hallazgos::delta('indice', $k, $b['kpis']);

        return [
            'titulo' => 'Reporte ejecutivo de operación',
            'subtitulo' => 'Productividad, calidad y despacho del período',
            'titular' => $k['terminados'] ? Motor::num($k['terminados']).' marbetes y '.Motor::num($k['unidades'])." unidades armadas, con un índice operativo de {$k['indice']}/100." : 'Sin actividad en el período seleccionado.',
            'estrella' => ['label' => 'Índice operativo', 'valor' => (string) $k['indice'], 'pct' => $k['indice'], 'estado' => self::estadoIndice($k['indice']),
                'detalle' => $dIdx['dif'] !== null ? ($dIdx['dif'] >= 0 ? '▲' : '▼').' '.Motor::txt(abs($dIdx['dif'])).' pts vs. período anterior' : 'sin período anterior'],
            'veredicto' => self::veredicto($k['indice'], $a['hallazgos']),
            'claves' => self::claves($a['hallazgos']),
            'hallazgos' => $a['hallazgos'],
            'portada' => [
                ['label' => 'Marbetes terminados', 'valor' => $k['terminados'], 'delta' => self::dd('terminados', $k, $b['kpis'])],
                ['label' => 'Unidades armadas', 'valor' => $k['unidades'], 'delta' => self::dd('unidades', $k, $b['kpis'])],
                ['label' => 'Cumplimiento', 'valor' => $k['cumplimiento'], 'suf' => '%', 'delta' => self::dd('cumplimiento', $k, $b['kpis'])],
            ],
            'factores' => $factores,
            'extras' => [
                'factorDebil' => $debil[0],
                'mejorTramo' => $mejorDia && $mejorDia['unidades'] ? ['label' => $mejorDia['label'], 'unidades' => $mejorDia['unidades']] : null,
                'armadoresSobre80' => count(array_filter($a['porArmador'], fn ($f) => $f['score'] >= 80)),
            ],
            'tablas' => [self::tablaArmadores($a), self::tablaFamilias($a)],
        ];
    }

    private static function armador(?string $objetivo, array $equipo, array $e): array
    {
        $id = $objetivo ?: ($equipo['porArmador'][0]['armador']['id'] ?? null);
        $fila = null;
        $pos = 0;
        foreach ($equipo['porArmador'] as $i => $f) {
            if ((string) $f['armador']['id'] === (string) $id) {
                [$fila, $pos] = [$f, $i + 1];
                break;
            }
        }
        $ar = null;
        foreach ($e['armadores'] ?? [] as $x) {
            if ((string) $x['id'] === (string) $id) {
                $ar = $x;
            }
        }
        $nombre = $ar['name'] ?? $fila['armador']['name'] ?? 'Armador';
        $an = Motor::analizarConComparacion(['marbetes' => array_values(array_filter($e['marbetes'], fn ($m) => (string) ($m['armadorId'] ?? '') === (string) $id))] + $e);
        $a = $an['actual'];
        $b = $an['anterior'];
        $k = $a['kpis'];
        $n = count($equipo['porArmador']);
        $prom = fn (callable $sel) => $n ? Motor::redondear(array_sum(array_map($sel, $equipo['porArmador'])) / $n) : 0;
        $claves5 = ['productividad', 'calidad', 'tiempo', 'volumen', 'constancia'];
        $vals = array_map(fn ($c) => $fila['ejes'][$c] ?? 0, $claves5);
        $promEq = array_map(fn ($c) => $prom(fn ($f) => $f['ejes'][$c]), $claves5);
        $fuertes = $mejorar = [];
        foreach (self::EJES as $i => $eje) {
            if ($vals[$i] >= $promEq[$i] + 5) {
                $fuertes[] = $eje;
            }
            if ($vals[$i] < $promEq[$i] - 5) {
                $mejorar[] = $eje;
            }
        }
        $score = $fila['score'] ?? 0;
        $promScore = $prom(fn ($f) => $f['score']);
        $lc = fn ($xs) => mb_strtolower(implode(', ', $xs));
        $h = [];
        if ($fila && $pos === 1) {
            $h[] = ['tono' => 'bien', 'titulo' => "Primer lugar del equipo con score {$score}", 'detalle' => "Supera al promedio ({$promScore}) por ".($score - $promScore).' puntos.', 'accion' => 'Reconócelo en Desempeño.'];
        }
        if ($fila && $pos > 1 && $score >= $promScore) {
            $h[] = ['tono' => 'bien', 'titulo' => "Por encima del promedio: puesto {$pos} de {$n}", 'detalle' => "Score {$score} frente a {$promScore} del equipo."];
        }
        if ($fila && $score < $promScore) {
            $h[] = ['tono' => 'atencion', 'titulo' => 'Por debajo del promedio del equipo', 'detalle' => "Score {$score} frente a {$promScore}.",
                'accion' => $mejorar ? 'Acompañamiento en '.$lc($mejorar).'.' : 'Acompañamiento en piso.'];
        }
        if ($fuertes) {
            $h[] = ['tono' => 'bien', 'titulo' => 'Fortalezas: '.$lc($fuertes), 'detalle' => 'Ejes con 5 o más puntos sobre el promedio.'];
        }
        if ($k['tasaIncidencia'] > $equipo['kpis']['tasaIncidencia'] + 2) {
            $h[] = ['tono' => 'atencion', 'titulo' => 'Incidencias por encima del equipo: '.Motor::txt($k['tasaIncidencia']).'%', 'detalle' => 'El equipo está en '.Motor::txt($equipo['kpis']['tasaIncidencia']).'%.',
                'accion' => 'Revisa con él los SKUs donde más reporta.'];
        }
        $txt = "Puesto {$pos} de {$n}, score {$score}/100 (equipo: {$promScore}).";
        $veredicto = ! $fila ? ['tono' => 'info', 'titulo' => 'Sin actividad en el período', 'texto' => 'Elige otro período para ver su desempeño.']
            : ($score >= 80 ? ['tono' => 'bien', 'titulo' => "{$nombre} rinde a nivel sobresaliente", 'texto' => $txt]
            : ($score >= $promScore ? ['tono' => 'atencion', 'titulo' => "{$nombre} rinde sobre el promedio del equipo", 'texto' => $txt]
            : ['tono' => 'riesgo', 'titulo' => "{$nombre} necesita acompañamiento", 'texto' => $txt]));
        $hall = $h ?: $a['hallazgos'];

        return [
            '_analisis' => $an,
            'sujeto' => $nombre,
            'titulo' => "Reporte individual · {$nombre}",
            'subtitulo' => 'Productividad, calidad y evolución',
            'titular' => $fila ? "Puesto {$pos} de {$n} en el equipo, con un score de {$score}/100." : 'Sin marbetes terminados en este período.',
            'estrella' => ['label' => 'Score', 'valor' => (string) $score, 'pct' => $score, 'estado' => 'Puesto '.($pos ?: '—')." de {$n}", 'detalle' => "Promedio del equipo: {$promScore}"],
            'veredicto' => $veredicto,
            'claves' => self::claves($hall),
            'hallazgos' => $hall,
            'portada' => [
                ['label' => 'Marbetes', 'valor' => $k['terminados'], 'delta' => self::dd('terminados', $k, $b['kpis'])],
                ['label' => 'Und/h', 'valor' => $k['undHora'], 'delta' => self::dd('undHora', $k, $b['kpis'])],
                ['label' => 'Incidencias', 'valor' => $k['tasaIncidencia'], 'dec' => 1, 'suf' => '%', 'delta' => ['pct' => null, 'u' => ' pts'] + self::dd('tasaIncidencia', $k, $b['kpis'])],
            ],
            'extras' => [
                'armadorId' => $id, 'nombre' => $nombre, 'posicion' => $pos, 'totalEquipo' => $n, 'score' => $score, 'promedioScore' => $promScore,
                'ejes' => self::EJES, 'valores' => $vals, 'promedioEquipo' => $promEq, 'fortalezas' => $fuertes, 'oportunidades' => $mejorar,
                'puntos' => $fila['puntos'] ?? 0,
                // badges (reconocido:YYYY-MM-DD) no existe en PostgreSQL: siempre 0.
                'reconocimientos' => 0,
                'transicionProm' => $fila['transicionProm'] ?? null, 'transicionEquipo' => $equipo['kpis']['transicionProm'], 'undHoraEquipo' => $equipo['kpis']['undHora'],
            ],
            'tablas' => [self::tablaIncidenciasArmador($a, $e['zona'] ?? Periodo::ZONA)],
        ];
    }

    private static function familia(?string $objetivo, array $equipo, array $e): array
    {
        $code = $objetivo ?? ($equipo['porFamilia'][0]['code'] ?? '');
        $z = null;
        foreach ($e['familias'] ?? [] as $x) {
            if ((string) $x['code'] === (string) $code) {
                $z = $x;
            }
        }
        $nombre = ($z['name'] ?? null) ?: $code;
        $an = Motor::analizarConComparacion(['marbetes' => array_values(array_filter($e['marbetes'], fn ($m) => (string) ($m['zonaCode'] ?? '') === (string) $code))] + $e);
        $a = $an['actual'];
        $b = $an['anterior'];
        $k = $a['kpis'];
        $pos = 0;
        $filaEq = null;
        foreach ($equipo['porFamilia'] as $i => $f) {
            if ($f['code'] === (string) $code) {
                [$filaEq, $pos] = [$f, $i + 1];
                break;
            }
        }
        $n = count($equipo['porFamilia']);
        $pres = $filaEq['presion'] ?? 0;
        $veredicto = ! $filaEq ? ['tono' => 'info', 'titulo' => 'Sin actividad en el período', 'texto' => 'Elige otro período para ver esta familia.']
            : ($pres >= 60 ? ['tono' => 'riesgo', 'titulo' => "{$nombre} está bajo alta presión", 'texto' => "Presión {$pres}/100, puesto {$pos} de {$n}: {$filaEq['pendientes']} pendientes y ".Motor::fmtMin($filaEq['esperaProm']).' de espera.']
            : ($pres >= 40 ? ['tono' => 'atencion', 'titulo' => "{$nombre} requiere seguimiento", 'texto' => "Presión {$pres}/100, puesto {$pos} de {$n}."]
            : ['tono' => 'bien', 'titulo' => "{$nombre} fluye sin problemas", 'texto' => "Presión {$pres}/100, puesto {$pos} de {$n}."]));
        $uhB = $equipo['kpis']['undHora'];

        return [
            '_analisis' => $an,
            'sujeto' => "la familia {$nombre}",
            'titulo' => "Reporte de familia · {$nombre}",
            'subtitulo' => "Familia {$code}".(! empty($z['sector']) ? " · sector {$z['sector']}" : ''),
            'titular' => $filaEq ? "Presión {$pres}/100: puesto {$pos} de {$n} familias (1 = la más exigida)." : 'Sin marbetes en este período.',
            'estrella' => ['label' => 'Unidades por hora', 'valor' => (string) $k['undHora'], 'pct' => $uhB ? min(100, Motor::redondear($k['undHora'] / max(1, $uhB) * 50)) : 0,
                'estado' => "Presión {$pres}/100", 'detalle' => "Promedio de la bodega: {$uhB}"],
            'veredicto' => $veredicto,
            'claves' => self::claves($a['hallazgos']),
            'hallazgos' => $a['hallazgos'],
            'portada' => [
                ['label' => 'Terminados', 'valor' => $k['terminados'], 'delta' => self::dd('terminados', $k, $b['kpis'])],
                ['label' => 'Pendientes', 'valor' => $k['pendientes']],
                ['label' => 'Min/marbete', 'valor' => $k['minProm'], 'dec' => 1, 'delta' => self::dd('minProm', $k, $b['kpis'])],
            ],
            'extras' => ['code' => (string) $code, 'nombre' => $nombre, 'sector' => $z['sector'] ?? null, 'posicion' => $pos, 'totalFamilias' => $n, 'presion' => $pres, 'undHoraBodega' => $uhB],
            'tablas' => [],
        ];
    }

    private static function todosArmadores(array $a, array $b, array $e): array
    {
        $k = $a['kpis'];
        $lista = $a['porArmador'];
        $n = count($lista);
        $prom = fn (callable $sel) => $n ? Motor::redondear(array_sum(array_map($sel, $lista)) / $n) : 0;
        $promScore = $prom(fn ($f) => $f['score']);
        $alto = array_values(array_filter($lista, fn ($f) => $f['score'] >= 80));
        $medio = array_values(array_filter($lista, fn ($f) => $f['score'] >= 60 && $f['score'] < 80));
        $bajo = array_values(array_filter($lista, fn ($f) => $f['score'] < 60));
        $top = $lista[0] ?? null;
        $promEq = array_map(fn ($c) => $prom(fn ($f) => $f['ejes'][$c]), ['productividad', 'calidad', 'tiempo', 'volumen', 'constancia']);
        $debil = self::EJES[array_search(min($promEq), $promEq)];
        $fuerte = self::EJES[array_search(max($promEq), $promEq)];
        $nombres = fn ($xs) => implode(', ', array_map(fn ($f) => $f['armador']['name'], array_slice($xs, 0, 5))).(count($xs) > 5 ? '…' : '');
        $h = [];
        if ($top) {
            $h[] = ['tono' => 'bien', 'titulo' => "{$top['armador']['name']} lidera el equipo con score {$top['score']}", 'detalle' => "{$top['marbetes']} marbetes · ".Motor::num($top['undHora']).' und/h.', 'accion' => 'Reconócelo en Desempeño.'];
        }
        if ($alto) {
            $h[] = ['tono' => 'bien', 'titulo' => count($alto)." de {$n} armadores rinden a nivel sobresaliente (≥ 80)", 'detalle' => $nombres($alto)];
        }
        if ($bajo) {
            $nb = count($bajo);
            $h[] = ['tono' => $nb / max(1, $n) >= 0.3 ? 'riesgo' : 'atencion', 'titulo' => "{$nb} ".($nb === 1 ? 'armador necesita' : 'armadores necesitan').' acompañamiento (score < 60)',
                'detalle' => $nombres($bajo), 'accion' => 'Acompañamiento en piso, empezando por '.mb_strtolower($debil).'.'];
        }
        if ($n) {
            $h[] = ['tono' => 'info', 'titulo' => 'El equipo es más fuerte en '.mb_strtolower($fuerte).' y tiene más margen en '.mb_strtolower($debil),
                'detalle' => 'Promedio del equipo: '.implode(' · ', array_map(fn ($x, $i) => mb_strtolower($x).' '.$promEq[$i], self::EJES, array_keys(self::EJES))).'.'];
        }
        $h = array_merge($h, array_slice(array_values(array_filter($a['hallazgos'], fn ($x) => in_array($x['tono'], ['riesgo', 'atencion'], true))), 0, 3));
        $veredicto = ! $n ? ['tono' => 'info', 'titulo' => 'Sin actividad en el período', 'texto' => 'Elige otro período para ver el desempeño del equipo.']
            : ($promScore >= 80 ? ['tono' => 'bien', 'titulo' => 'El equipo rinde a nivel sobresaliente', 'texto' => "Score promedio {$promScore}/100 · ".count($alto)." de {$n} armadores sobre 80."]
            : ($promScore >= 60 ? ['tono' => 'atencion', 'titulo' => 'El equipo rinde bien, con espacio para subir', 'texto' => "Score promedio {$promScore}/100 · ".count($bajo).' '.(count($bajo) === 1 ? 'persona' : 'personas').' bajo 60.']
            : ['tono' => 'riesgo', 'titulo' => 'El equipo necesita acompañamiento', 'texto' => "Score promedio {$promScore}/100 · ".count($bajo)." de {$n} armadores bajo 60."]));

        return [
            'titulo' => 'Reporte de armadores · Todo el equipo',
            'subtitulo' => 'Consolidado general de todos los armadores',
            'titular' => $n ? "{$n} armadores terminaron ".Motor::num($k['terminados']).' marbetes y '.Motor::num($k['unidades'])." unidades, con un score promedio de {$promScore}/100." : 'Sin marbetes terminados en este período.',
            'estrella' => ['label' => 'Score promedio', 'valor' => (string) $promScore, 'pct' => $promScore, 'estado' => "{$n} armadores", 'detalle' => $top ? "Mejor: {$top['armador']['name']} ({$top['score']})" : 'sin actividad'],
            'veredicto' => $veredicto,
            'claves' => self::claves($h),
            'hallazgos' => $h,
            'portada' => [
                ['label' => 'Armadores activos', 'valor' => $n],
                ['label' => 'Marbetes', 'valor' => $k['terminados'], 'delta' => self::dd('terminados', $k, $b['kpis'])],
                ['label' => 'Und/h del equipo', 'valor' => $k['undHora'], 'delta' => self::dd('undHora', $k, $b['kpis'])],
            ],
            'extras' => ['promedioScore' => $promScore, 'distribucion' => ['alto' => count($alto), 'medio' => count($medio), 'bajo' => count($bajo)],
                'ejes' => self::EJES, 'promedioEquipo' => $promEq, 'ejeFuerte' => $fuerte, 'ejeDebil' => $debil],
            'tablas' => [self::tablaArmadores($a)],
        ];
    }

    private static function todasFamilias(array $a, array $b, array $e): array
    {
        $k = $a['kpis'];
        $lista = $a['porFamilia'];
        $n = count($lista);
        $altas = array_values(array_filter($lista, fn ($f) => $f['presion'] >= 60));
        $medias = array_values(array_filter($lista, fn ($f) => $f['presion'] >= 40 && $f['presion'] < 60));
        $sanas = array_values(array_filter($lista, fn ($f) => $f['presion'] < 40));
        $top = $lista[0] ?? null;
        $pendTot = array_sum(array_column($lista, 'pendientes'));
        $promPres = $n ? Motor::redondear(array_sum(array_column($lista, 'presion')) / $n) : 0;
        $lentas = array_values(array_filter($lista, fn ($f) => $f['minProm'] !== null));
        usort($lentas, fn ($x, $y) => ($y['minProm'] ?? 0) <=> ($x['minProm'] ?? 0));
        $lenta = $lentas[0] ?? null;
        $h = [];
        if ($altas) {
            $h[] = ['tono' => 'riesgo', 'titulo' => count($altas).' '.(count($altas) === 1 ? 'familia' : 'familias').' bajo alta presión',
                'detalle' => implode(', ', array_map(fn ($f) => "{$f['name']} ({$f['presion']})", array_slice($altas, 0, 5))), 'accion' => 'Mueve armadores hacia esas familias o revisa su abastecimiento.'];
        }
        if ($top && ! $altas) {
            $h[] = ['tono' => 'atencion', 'titulo' => "{$top['name']} es la familia más exigida", 'detalle' => "Presión {$top['presion']}/100 · {$top['pendientes']} pendientes."];
        }
        if ($lenta) {
            $h[] = ['tono' => 'info', 'titulo' => "{$lenta['name']} es la más lenta por marbete", 'detalle' => Motor::fmtMin($lenta['minProm']).' por marbete (bodega: '.Motor::fmtMin($k['minProm']).').'];
        }
        if ($sanas) {
            $h[] = ['tono' => 'bien', 'titulo' => count($sanas)." de {$n} familias fluyen sin problemas", 'detalle' => 'Presión por debajo de 40.'];
        }
        $h = array_merge($h, array_slice(array_values(array_filter($a['hallazgos'], fn ($x) => in_array($x['tono'], ['riesgo', 'atencion'], true))), 0, 3));
        $veredicto = ! $n ? ['tono' => 'info', 'titulo' => 'Sin actividad en el período', 'texto' => 'Elige otro período para ver las familias.']
            : ($altas ? ['tono' => 'riesgo', 'titulo' => count($altas).' '.(count($altas) === 1 ? 'familia frena' : 'familias frenan').' la operación',
                'texto' => "{$pendTot} marbetes pendientes en total; la más exigida es {$top['name']} ({$top['presion']}/100)."]
            : ($medias ? ['tono' => 'atencion', 'titulo' => 'Las familias fluyen, con algunas en seguimiento', 'texto' => count($medias)." en seguimiento · presión promedio {$promPres}/100."]
            : ['tono' => 'bien', 'titulo' => 'Todas las familias fluyen sin problemas', 'texto' => "Presión promedio {$promPres}/100 en {$n} familias."]));

        return [
            'sujeto' => 'la bodega',
            'titulo' => 'Reporte de familias · Todas',
            'subtitulo' => 'Consolidado general de todas las familias',
            'titular' => $n ? "{$n} familias con ".Motor::num($k['terminados'])." marbetes terminados y {$pendTot} pendientes; presión promedio {$promPres}/100." : 'Sin marbetes en este período.',
            'estrella' => ['label' => 'Presión promedio', 'valor' => (string) $promPres, 'pct' => 100 - $promPres, 'estado' => "{$n} familias", 'detalle' => $top ? "Más exigida: {$top['name']} ({$top['presion']})" : 'sin actividad'],
            'veredicto' => $veredicto,
            'claves' => self::claves($h),
            'hallazgos' => $h,
            'portada' => [
                ['label' => 'Familias activas', 'valor' => $n],
                ['label' => 'Terminados', 'valor' => $k['terminados'], 'delta' => self::dd('terminados', $k, $b['kpis'])],
                ['label' => 'Pendientes', 'valor' => $pendTot],
            ],
            'extras' => ['distribucion' => ['altas' => count($altas), 'medias' => count($medias), 'sanas' => count($sanas)], 'pendientes' => $pendTot, 'promedioPresion' => $promPres],
            'tablas' => [self::tablaFamilias($a)],
        ];
    }

    private static function incidencias(array $a, array $b, string $zona): array
    {
        $k = $a['kpis'];
        $porFam = $porCausa = [];
        foreach ($a['incidencias'] as $i) {
            $porFam[$i['zonaCode']] = ($porFam[$i['zonaCode']] ?? 0) + 1;
            $c = self::causa($i['nota']);
            $porCausa[$c] = ($porCausa[$c] ?? 0) + 1;
        }
        arsort($porCausa);
        arsort($porFam);
        $nombres = array_column($a['porFamilia'], 'name', 'code');
        $h = array_values(array_filter($a['hallazgos'], fn ($x) => preg_match('/ncidencia|patinador|Calidad|Cumplimiento|SKU/u', $x['titulo'])));
        $veredicto = $k['tasaIncidencia'] <= 3 && ! $k['incidenciasAbiertas'] ? ['tono' => 'bien', 'titulo' => 'Calidad del armado bajo control', 'texto' => Motor::txt($k['tasaIncidencia']).'% de productos con incidencia y ninguna abierta.']
            : ($k['tasaIncidencia'] <= 6 ? ['tono' => 'atencion', 'titulo' => 'Incidencias moderadas, con focos claros', 'texto' => Motor::txt($k['tasaIncidencia'])."% de productos con incidencia; {$k['incidenciasAbiertas']} siguen abiertas."]
            : ['tono' => 'riesgo', 'titulo' => 'Las incidencias están afectando el despacho', 'texto' => Motor::txt($k['tasaIncidencia'])."% de productos con incidencia; {$k['incidenciasAbiertas']} siguen abiertas."]);
        $dT = Hallazgos::delta('tasaIncidencia', $k, $b['kpis']);
        $cal = max(0, Motor::redondear(100 - $k['tasaIncidencia'] * 4));
        $hall = $h ?: $a['hallazgos'];

        return [
            'titulo' => 'Reporte de incidencias y despacho',
            'subtitulo' => 'Calidad del armado, tiempos de respuesta y avance de camiones',
            'titular' => Motor::num($k['incidencias']).' incidencias ('.Motor::txt($k['tasaIncidencia'])."% de los productos) y {$k['camionesListos']} de {$k['camiones']} camiones completos.",
            'estrella' => ['label' => 'Tasa de incidencias', 'valor' => Motor::txt($k['tasaIncidencia']).'%', 'pct' => $cal, 'estado' => "Calidad {$cal}/100",
                'detalle' => $dT['dif'] === null ? 'sin período anterior' : ($dT['dif'] <= 0 ? '▼' : '▲').' '.Motor::txt(abs($dT['dif'])).' pts vs. período anterior'],
            'veredicto' => $veredicto,
            'claves' => self::claves($hall),
            'hallazgos' => $h,
            'plan' => self::plan($hall),
            'portada' => [
                ['label' => 'Incidencias', 'valor' => $k['incidencias'], 'delta' => self::dd('incidencias', $k, $b['kpis'])],
                ['label' => 'Abiertas', 'valor' => $k['incidenciasAbiertas']],
                ['label' => 'Camiones listos', 'valor' => $k['camionesListos'], 'suf' => " / {$k['camiones']}"],
            ],
            'extras' => [
                'causas' => array_map(fn ($c, $v) => ['causa' => $c, 'n' => $v], array_keys($porCausa), $porCausa),
                'porFamilia' => array_map(fn ($c, $v) => ['code' => (string) $c, 'name' => $nombres[$c] ?? (string) $c, 'n' => $v], array_keys($porFam), $porFam),
                'camionesPendientes' => array_slice(array_values(array_map(fn ($c) => $c + ['faltan' => $c['total'] - $c['terminados']],
                    (function () use ($a) {
                        $l = array_values(array_filter($a['camiones'], fn ($c) => ! $c['listo']));
                        usort($l, fn ($x, $y) => ($y['total'] - $y['terminados']) <=> ($x['total'] - $x['terminados']));

                        return $l;
                    })())), 0, 10),
            ],
            'tablas' => [self::tablaIncidencias($a, $zona), self::tablaCamiones($a, $zona)],
        ];
    }
}
