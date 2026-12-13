<?php

namespace App\Modulos\Indicadores\Backend\Servicios\Metas;

use App\Modulos\Indega\Backend\Servicios\Analisis\ReglasDecision;

/**
 * Reglas del Cuadro de mando (lógica pura, sin base de datos): catálogo con metas, semáforo de dos umbrales,
 * puntaje por perspectiva y por área, índice de la empresa y decisiones sugeridas por nivel de reunión.
 *
 *   Semáforo:  verde = en meta · amarillo = dentro del margen de alerta · rojo = fuera · sin_dato · sin_meta
 *   Puntos:    verde 100 · amarillo 60 · rojo 20 (un indicador sin dato o sin meta no suma ni resta)
 *   Niveles:   rojo → reunión del día (dueño del proceso) · amarillo → comité de la semana ·
 *              en meta pero empeoró ≥ 15 % → comité del mes (vigilar antes de que se salga)
 */
class ReglasMetas
{
    const PUNTOS = ['verde' => 100, 'amarillo' => 60, 'rojo' => 20];

    const NIVELES = ['dia' => 'Reunión del día', 'semana' => 'Comité de la semana', 'mes' => 'Comité del mes'];

    /** Empeorar este % frente al periodo anterior lleva el indicador al comité del mes aunque siga en meta. */
    const CAIDA_VIGILAR = 15;

    const SEMAFORO = ['verde' => 'En meta', 'amarillo' => 'En alerta', 'rojo' => 'Fuera de meta', 'sin_dato' => 'Sin dato', 'sin_meta' => 'Sin meta'];

    /**
     * Catálogo listo para evaluar.
     *
     * @param  array  $ajustes  metas propias de la empresa {kpi: {verde, amarillo}} (IND_METAS)
     * @param  array  $dinamicas  metas que salen de un parámetro {kpi: {verde, amarillo, referencia?}} (p. ej. minutos del cliente)
     */
    public static function catalogo(array $ajustes = [], array $dinamicas = []): array
    {
        $out = [];
        foreach (CatalogoKpi::CATALOGO as $id => $c) {
            if (isset($c['wms'])) {
                $c = self::desdeIndega($c);
                if (! $c) {
                    continue;
                }
            }
            $c += ['foto' => false, 'accionRojo' => '', 'accionAmarillo' => ''];
            if (isset($dinamicas[$id])) {
                $c['verde'] = $dinamicas[$id]['verde'] ?? $c['verde'];
                $c['amarillo'] = $dinamicas[$id]['amarillo'] ?? $c['amarillo'];
                $c['referencia'] = $dinamicas[$id]['referencia'] ?? $c['referencia'];
            }
            $c['mercado'] = ['verde' => $c['verde'], 'amarillo' => $c['amarillo'], 'referencia' => $c['referencia']];
            $c['ajustada'] = false;
            $a = $ajustes[$id] ?? null;
            if (is_array($a) && $c['sentido'] !== 'tendencia' && self::metaValida($c['sentido'], $a['verde'] ?? null, $a['amarillo'] ?? null)) {
                $c['verde'] = $a['verde'];
                $c['amarillo'] = $a['amarillo'];
                $c['ajustada'] = true;
            }
            $c['id'] = $id;
            $c['perspectivaNombre'] = CatalogoKpi::PERSPECTIVAS[$c['perspectiva']];
            $c['frecuenciaNombre'] = CatalogoKpi::FRECUENCIAS[$c['frecuencia']] ?? $c['frecuencia'];
            $out[$id] = $c;
        }

        return $out;
    }

    /** Un indicador de bodega con nombre, meta y acciones del catálogo de Indega. */
    protected static function desdeIndega(array $c): ?array
    {
        $i = ReglasDecision::CATALOGO[$c['wms']] ?? null;
        if (! $i) {
            return null;
        }
        [$nombre, $eje, $unidad, $sentido, $verde, $amarillo, $fuente, $resp, $accRojo, $accAmarillo] = $i;

        return $c + [
            'nombre' => 'Bodega: '.mb_strtolower(mb_substr($nombre, 0, 1)).mb_substr($nombre, 1),
            'marco' => 'SCOR · '.(ReglasDecision::EJES[$eje] ?? $eje).' (WERC)',
            'unidad' => $unidad, 'sentido' => $verde === null ? 'tendencia' : $sentido, 'mejor' => $sentido, 'verde' => $verde, 'amarillo' => $amarillo,
            'referencia' => $fuente, 'responsable' => $resp, 'accionRojo' => $accRojo, 'accionAmarillo' => $accAmarillo,
        ];
    }

    public static function semaforo(array $k, ?float $v): string
    {
        if ($k['sentido'] === 'tendencia' || $k['verde'] === null) {
            return $v === null ? 'sin_dato' : 'sin_meta';
        }
        if ($v === null) {
            return 'sin_dato';
        }
        $dentro = fn ($m) => match ($k['sentido']) {
            'mayor' => $v >= $m,
            'menor' => $v <= $m,
            'rango' => $v >= $m[0] && $v <= $m[1],
        };
        if ($dentro($k['verde'])) {
            return 'verde';
        }

        return $k['amarillo'] !== null && $dentro($k['amarillo']) ? 'amarillo' : 'rojo';
    }

    /** Cambio frente al periodo anterior: {pct, mejora (true | false | null si no cambió o no hay sentido)}. */
    public static function tendencia(array $k, ?float $v, ?float $a): array
    {
        if ($v === null || $a === null) {
            return ['pct' => null, 'mejora' => null];
        }
        $pct = $a != 0 ? round(($v - $a) / abs($a) * 100, 1) : ($v == 0 ? 0.0 : null);
        // Los de tendencia (sin meta) dicen en «mejor» hacia dónde es bueno moverse.
        $sentido = $k['sentido'] === 'tendencia' ? ($k['mejor'] ?? null) : $k['sentido'];
        if ($v == $a || ! in_array($sentido, ['mayor', 'menor'], true)) {
            return ['pct' => $pct, 'mejora' => null];
        }

        return ['pct' => $pct, 'mejora' => $sentido === 'mayor' ? $v > $a : $v < $a];
    }

    /**
     * Evalúa el catálogo con los valores del periodo y del anterior.
     *
     * @return array{kpis: array, perspectivas: array, areas: array, indice: ?int, decisiones: array}
     */
    public static function evaluar(array $catalogo, array $valores, array $anteriores = []): array
    {
        $kpis = [];
        foreach ($catalogo as $id => $k) {
            $v = isset($valores[$id]) ? (float) $valores[$id] : null;
            $a = isset($anteriores[$id]) && ! $k['foto'] ? (float) $anteriores[$id] : null;
            $sem = self::semaforo($k, $v);
            $kpis[$id] = $k + ['valor' => $v, 'anterior' => $a, 'semaforo' => $sem, 'puntos' => self::PUNTOS[$sem] ?? null] + self::tendencia($k, $v, $a);
        }

        $perspectivas = [];
        foreach (CatalogoKpi::PERSPECTIVAS as $p => $nombre) {
            $perspectivas[] = ['id' => $p, 'nombre' => $nombre, 'pregunta' => CatalogoKpi::PREGUNTA[$p]]
                + self::resumen(array_filter($kpis, fn ($k) => $k['perspectiva'] === $p));
        }
        $areas = [];
        foreach (array_unique(array_column($kpis, 'area')) as $area) {
            $areas[$area] = ['id' => $area] + self::resumen(array_filter($kpis, fn ($k) => $k['area'] === $area));
        }
        $conPuntaje = array_values(array_filter(array_column($perspectivas, 'puntaje'), fn ($p) => $p !== null));

        return [
            'kpis' => array_values($kpis),
            'perspectivas' => $perspectivas,
            'areas' => $areas,
            'indice' => $conPuntaje ? (int) round(array_sum($conPuntaje) / count($conPuntaje)) : null,
            'decisiones' => self::decisiones($kpis),
        ];
    }

    /** Puntaje (promedio de puntos) y conteo por color de un grupo de indicadores. */
    public static function resumen(array $kpis): array
    {
        $pts = array_values(array_filter(array_column($kpis, 'puntos'), fn ($p) => $p !== null));
        $c = array_count_values(array_column($kpis, 'semaforo'));

        return [
            'puntaje' => $pts ? (int) round(array_sum($pts) / count($pts)) : null,
            'verde' => $c['verde'] ?? 0, 'amarillo' => $c['amarillo'] ?? 0, 'rojo' => $c['rojo'] ?? 0,
            'sinDato' => ($c['sin_dato'] ?? 0) + ($c['sin_meta'] ?? 0), 'total' => count($kpis),
        ];
    }

    /** Decisiones sugeridas, las más urgentes primero. */
    public static function decisiones(array $kpis): array
    {
        $out = [];
        foreach ($kpis as $k) {
            $cayo = $k['mejora'] === false && $k['pct'] !== null && abs($k['pct']) >= self::CAIDA_VIGILAR;
            $nivel = match (true) {
                $k['semaforo'] === 'rojo' => 'dia',
                $k['semaforo'] === 'amarillo' => 'semana',
                in_array($k['semaforo'], ['verde', 'sin_meta'], true) && $cayo => 'mes',
                default => null,
            };
            if (! $nivel) {
                continue;
            }
            $meta = self::textoMeta($k);
            $out[] = [
                'kpi' => $k['id'], 'area' => $k['area'], 'perspectiva' => $k['perspectiva'], 'nivel' => $nivel,
                'titulo' => $k['nombre'].': '.self::fmt($k['valor'], $k['unidad']).($meta ? ' (meta '.$meta.')' : ''),
                'porque' => match (true) {
                    $nivel === 'mes' => 'Sigue en meta, pero empeoró '.self::fmt(abs((float) $k['pct']), '%').' frente al periodo anterior.',
                    $k['semaforo'] === 'rojo' => 'Está fuera de la meta y del margen de alerta.',
                    default => 'Está en el margen de alerta, todavía no fuera.',
                },
                'accion' => ($nivel === 'dia' ? $k['accionRojo'] : $k['accionAmarillo']) ?: $k['accionAmarillo'],
                'responsable' => $k['responsable'], 'valor' => $k['valor'], 'meta' => $meta,
            ];
        }
        $orden = array_flip(array_keys(self::NIVELES));
        $persp = array_flip(array_keys(CatalogoKpi::PERSPECTIVAS));
        usort($out, fn ($a, $b) => [$orden[$a['nivel']], $persp[$a['perspectiva']]] <=> [$orden[$b['nivel']], $persp[$b['perspectiva']]]);

        return $out;
    }

    // ─── Metas propias ───────────────────────────────────────────────────────

    public static function metaValida(string $sentido, $verde, $amarillo): bool
    {
        if ($sentido === 'rango') {
            if (! is_array($verde) || ! is_array($amarillo) || count($verde) !== 2 || count($amarillo) !== 2) {
                return false;
            }
            [$v0, $v1] = array_map('floatval', array_values($verde));
            [$a0, $a1] = array_map('floatval', array_values($amarillo));

            return $v0 <= $v1 && $a0 <= $v0 && $a1 >= $v1;
        }
        if (! is_numeric($verde) || ! is_numeric($amarillo)) {
            return false;
        }

        return $sentido === 'mayor' ? $amarillo <= $verde : ($sentido === 'menor' ? $amarillo >= $verde : false);
    }

    /**
     * Limpia las metas que manda la pantalla {kpi: {verde, amarillo}}. Un indicador con las dos casillas vacías vuelve a
     * la meta de referencia (no se guarda). Lanza DomainException con el nombre del indicador si una meta no sirve.
     */
    public static function limpiarMetas(array $entrada, ?array $catalogo = null): array
    {
        $catalogo ??= self::catalogo();
        $out = [];
        foreach ($entrada as $id => $m) {
            $k = $catalogo[$id] ?? null;
            if (! $k) {
                throw new \DomainException("El indicador «{$id}» no existe.");
            }
            $m = is_array($m) ? $m : [];
            $vacio = fn ($x) => $x === null || $x === '' || (is_array($x) && count(array_filter($x, fn ($y) => $y !== null && $y !== '')) === 0);
            if ($vacio($m['verde'] ?? null) && $vacio($m['amarillo'] ?? null)) {
                continue;
            }
            if ($k['sentido'] === 'tendencia') {
                throw new \DomainException("«{$k['nombre']}» no tiene meta: se mira la tendencia.");
            }
            $num = fn ($x) => is_array($x) ? array_map(fn ($y) => self::numero($y), array_values($x)) : self::numero($x);
            $verde = $num($m['verde'] ?? null);
            $amarillo = $num($m['amarillo'] ?? null);
            $hayNulo = is_array($verde) ? in_array(null, array_merge($verde, (array) $amarillo), true) : ($verde === null || $amarillo === null);
            if ($hayNulo) {
                throw new \DomainException("«{$k['nombre']}»: escribe la meta y la alerta como números.");
            }
            if (! self::metaValida($k['sentido'], $verde, $amarillo)) {
                throw new \DomainException("«{$k['nombre']}»: la alerta no puede ser más exigente que la meta.");
            }
            $out[$id] = ['verde' => $verde, 'amarillo' => $amarillo];
        }

        return $out;
    }

    /** «2,5» o «2.5» → 2.5; vacío o texto → null. */
    public static function numero($x): ?float
    {
        if ($x === null || $x === '') {
            return null;
        }
        if (is_int($x) || is_float($x)) {
            return (float) $x;
        }
        $s = str_replace([' ', '%'], '', (string) $x);
        if (str_contains($s, ',')) {
            $s = str_replace(['.', ','], ['', '.'], $s);
        }

        return is_numeric($s) ? (float) $s : null;
    }

    // ─── Textos ──────────────────────────────────────────────────────────────

    public static function textoMeta(array $k): ?string
    {
        return self::texto($k, $k['verde']);
    }

    public static function textoAlerta(array $k): ?string
    {
        return self::texto($k, $k['amarillo']);
    }

    protected static function texto(array $k, $m): ?string
    {
        if ($m === null || $k['sentido'] === 'tendencia') {
            return null;
        }
        if ($k['sentido'] === 'rango') {
            return self::fmt($m[0], '').'–'.self::fmt($m[1], $k['unidad']);
        }

        return ($k['sentido'] === 'mayor' ? '≥ ' : '≤ ').self::fmt($m, $k['unidad']);
    }

    public static function fmt($v, string $unidad): string
    {
        if ($v === null) {
            return '—';
        }
        $v = (float) $v;
        if ($unidad === '$') {
            return '$'.number_format($v, 0, ',', '.');
        }
        $dec = abs($v) >= 100 || floor($v) == $v ? 0 : (abs($v) < 1 ? 2 : 1);
        $n = number_format($v, $dec, ',', '.');

        return match ($unidad) {
            '' => $n,
            '%' => $n.' %',
            '/5' => $n.' / 5',
            default => $n.' '.$unidad,
        };
    }
}
