<?php

namespace App\Modulos\Indega\Backend\Servicios\Analisis;

/**
 * Reglas del tablero de decisiones (lógica pura, sin base de datos).
 *
 * Metodología:
 *  - Los indicadores se agrupan en los 5 atributos del modelo SCOR (Confiabilidad, Respuesta, Agilidad, Costo y
 *    Activos), el marco de referencia de las cadenas de suministro.
 *  - Cada indicador tiene una meta de mercado (WERC DC Measures o práctica de la industria) y un umbral de alerta.
 *    La bodega puede ajustarlas en BODE_CONFIG.metasDecision = {kpi: {verde, amarillo}}.
 *  - Semáforo: verde = en meta, amarillo = en alerta, rojo = fuera. Puntaje 100 / 60 / 20; el de cada atributo es
 *    el promedio de sus indicadores con dato.
 *  - Cada indicador en rojo o amarillo propone una decisión con responsable y nivel (Tier): rojo se decide en el
 *    turno, amarillo en la reunión del día; un indicador en verde que empeoró mucho queda para la semana.
 *  - Las decisiones que se toman quedan en una bitácora (IDG_DECISIONES) con el valor al decidir y al cerrar, así se
 *    ve si la acción movió el indicador (ciclo PDCA: planear, hacer, verificar, actuar).
 */
final class ReglasDecision
{
    const EJES = [
        'confiabilidad' => 'Confiabilidad',
        'respuesta' => 'Capacidad de respuesta',
        'agilidad' => 'Agilidad',
        'costo' => 'Costo',
        'activos' => 'Activos',
    ];

    const PUNTOS = ['verde' => 100, 'amarillo' => 60, 'rojo' => 20];

    /** Empeorar más que esto (en %) frente al periodo anterior, estando en verde, se vigila en la semana. */
    const CAIDA_VIGILAR = 15;

    /**
     * id => [nombre, eje, unidad, sentido (mayor|menor|rango), verde, amarillo, fuente, responsable, accion rojo, accion amarillo].
     * mayor: verde si valor >= verde; amarillo si >= amarillo.  menor: al revés.
     * rango: verde dentro de [verde[0], verde[1]], amarillo dentro de [amarillo[0], amarillo[1]].
     */
    const CATALOGO = [
        // ── Confiabilidad: ¿lo hicimos bien? ──
        'exactitudPicking' => ['Exactitud del armado', 'confiabilidad', '%', 'mayor', 99.5, 98,
            'WERC: mejor clase ≥ 99,7 %; mediana ≈ 99,3 %', 'Supervisor de armado',
            'Auditar todos los marbetes del turno y volver obligatorio el escaneo del producto.',
            'Revisar con los armadores los tipos de error que más salen en la auditoría.'],
        'errorDespacho' => ['Unidades devueltas por error de despacho', 'confiabilidad', '%', 'menor', 0.1, 0.5,
            'WERC: pedidos sin error ≥ 99,9 %', 'Supervisor de despacho',
            'Revisar las devoluciones por error y auditar los camiones de las rutas afectadas antes de salir.',
            'Cruzar las devoluciones por error con el armador y la familia para ver dónde nace el error.'],
        'exactitudInventario' => ['Exactitud del inventario', 'confiabilidad', '%', 'mayor', 99.5, 97,
            'WERC: mejor clase ≥ 99,5 % por ubicación', 'Jefe de inventario',
            'Contar otra vez las ubicaciones clase A esta semana y revisar los ajustes por causa.',
            'Subir los conteos por día del plan cíclico.'],
        'cumplimientoMarbetes' => ['Marbetes terminados de los creados', 'confiabilidad', '%', 'mayor', 98, 95,
            'WERC: despacho completo y a tiempo ≥ 99 %', 'Jefe de bodega',
            'Mover armadores a las familias con más pendientes y revisar la planeación del turno.',
            'Revisar en Planeación si la capacidad del turno alcanza para lo que entra.'],
        'cumplimientoCitas' => ['Citas cumplidas a tiempo', 'confiabilidad', '%', 'mayor', 95, 85,
            'Práctica de patio: ≥ 95 % de llegadas dentro de la tolerancia', 'Coordinador de muelles',
            'Llamar a las transportadoras que más incumplen y reacomodar las citas del día.',
            'Compartir con las transportadoras su cumplimiento de la semana.'],
        'coberturaEscaneo' => ['Líneas armadas con escaneo', 'confiabilidad', '%', 'mayor', 95, 70,
            'Práctica con lector (RF): ≥ 95 % de líneas escaneadas', 'Supervisor de armado',
            'Cargar los EAN que faltan en el maestro y poner el escaneo en obligatorio.',
            'Revisar qué productos se arman sin escanear y por qué.'],
        // ── Capacidad de respuesta: ¿qué tan rápido? ──
        'dockToStock' => ['De la llegada a la ubicación (dock to stock)', 'respuesta', 'h', 'menor', 2, 3.5,
            'WERC: mejor clase < 2 h; referencia ≤ 3,5 h', 'Jefe de recepción',
            'Asignar un montacarguista solo a ubicar lo recibido hasta vaciar la zona de llegada.',
            'Generar las tareas de «Ubicar lo recibido» apenas se descarga.'],
        'tiempoPatio' => ['Espera en patio', 'respuesta', 'min', 'menor', 30, 60,
            'Práctica de patio: < 30 min de la llegada a la puerta', 'Coordinador de muelles',
            'Abrir otra puerta o adelantar el cargue de los camiones que esperan.',
            'Revisar la secuencia de puertas con las citas de mañana.'],
        'cargueMin' => ['Tiempo de cargue por camión', 'respuesta', 'min', 'menor', 45, 60,
            'Referencia interna de cargue con montacargas; ajústela', 'Supervisor de despacho',
            'Dejar los pallets en la puerta antes de que llegue el camión (pre-cargue).',
            'Revisar qué camiones tardan más y por qué.'],
        'resolucionIncidencias' => ['Tiempo para resolver una novedad', 'respuesta', 'min', 'menor', 15, 30,
            'Referencia interna; ajústela', 'Supervisor de armado',
            'Poner a una persona solo a resolver novedades durante el turno.',
            'Revisar las novedades que más tardan y su causa.'],
        'reabastoHoras' => ['Tiempo para reabastecer el picking', 'respuesta', 'h', 'menor', 1, 4,
            'Práctica: reabastecer antes de que el picking se quede sin producto', 'Jefe de inventario',
            'Subir los mínimos de las posiciones que más se vacían y asignar un montacarguista al reabasto.',
            'Revisar los mínimos y máximos de las posiciones con tareas pendientes.'],
        // ── Agilidad: ¿qué tanto se nos traba? ──
        'tasaIncidencia' => ['Productos con novedad', 'agilidad', '%', 'menor', 1, 3,
            'Referencia interna; ajústela', 'Jefe de bodega',
            'Revisar las novedades del día por causa y familia y corregir la de más peso.',
            'Ver en Analítica las familias y armadores con más novedades.'],
        'horasBloqueo' => ['Horas de bloqueo', 'agilidad', 'h', 'menor', 1, 4,
            'Referencia interna; ajústela', 'Jefe de bodega',
            'Atender hoy la causa de bloqueo que más horas suma.',
            'Revisar los bloqueos por categoría en la reunión del día.'],
        'tareasVencidas' => ['Tareas de piso con más de 24 h', 'agilidad', '', 'menor', 0, 5,
            'Práctica: ninguna tarea abierta de un día para otro', 'Jefe de bodega',
            'Repartir hoy las tareas atrasadas entre los montacarguistas y patinadores.',
            'Revisar por qué quedan tareas abiertas al cierre.'],
        // ── Costo: ¿cuánto nos cuesta? ──
        'undHora' => ['Unidades por hora por armador', 'costo', 'und/h', 'mayor', null, null,
            'Meta de la bodega (Configuración › metas)', 'Jefe de bodega',
            'Revisar con Desempeño a los armadores por debajo del 80 % y la ruta de armado.',
            'Comparar el ritmo por familia y revisar las que bajaron.'],
        'rendimiento' => ['Rendimiento contra el tiempo esperado', 'costo', '%', 'mayor', 100, 85,
            'Estándar de tiempo de la bodega (100 % = a tiempo)', 'Jefe de bodega',
            'Revisar los kits y familias que más se pasan del tiempo esperado.',
            'Revisar si el tiempo esperado de las familias sigue vigente.'],
        'palletsHora' => ['Pallets cargados por hora', 'costo', 'pal/h', 'mayor', 20, 12,
            'Referencia interna de cargue; ajústela', 'Supervisor de despacho',
            'Revisar la disponibilidad de montacargas en las horas de cargue.',
            'Ordenar los pallets por puerta antes del cargue.'],
        'costoPorUnidad' => ['Costo de mano de obra por unidad', 'costo', '$', 'menor', null, null,
            'Se mira la tendencia (no hay meta de mercado comparable)', 'Jefe de bodega',
            'Revisar horas pagadas sin producción (esperas y transiciones).',
            'Revisar horas pagadas sin producción (esperas y transiciones).'],
        // ── Activos: ¿cómo usamos lo que tenemos? ──
        'ocupacion' => ['Ubicaciones con producto', 'activos', '%', 'rango', [70, 85], [55, 92],
            'WERC: uso de capacidad ≈ 85 %; más de 90 % traba la operación', 'Jefe de inventario',
            'Reacomodar: liberar ubicaciones (consolidar lotes) si está llena, o reducir reserva si sobra.',
            'Revisar la ocupación por área antes de la próxima recepción grande.'],
        'porVencer' => ['Lotes que vencen en 30 días', 'activos', '', 'menor', 0, 5,
            'Práctica FEFO: nada por vencer sin plan de salida', 'Jefe de inventario',
            'Sacar primero esos lotes (FEFO) y avisar a comercial para moverlos.',
            'Revisar los lotes por vencer en la reunión de la semana.'],
        'retornoEnvases' => ['Envases que volvieron', 'activos', '%', 'mayor', 95, 85,
            'Referencia interna de envase retornable; ajústela', 'Coordinador de retornos',
            'Cobrar o reclamar los envases pendientes a las rutas con más saldo.',
            'Revisar el saldo de envases por ruta.'],
        'fallasEquipos' => ['Fallas de equipos', 'activos', '', 'menor', 0, 2,
            'Práctica: mantenimiento preventivo, cero fallas en operación', 'Mantenimiento',
            'Sacar de operación los equipos con fallas repetidas y pedir mantenimiento.',
            'Programar el preventivo de los equipos con más horas.'],
    ];

    /** Catálogo con las metas de la bodega aplicadas: id => {id, nombre, eje, unidad, sentido, verde, amarillo, fuente, …}. */
    public static function catalogo(array $ajustes = [], ?float $metaUndHora = null): array
    {
        $out = [];
        foreach (self::CATALOGO as $id => $c) {
            [$nombre, $eje, $unidad, $sentido, $verde, $amarillo, $fuente, $resp, $accRojo, $accAmarillo] = $c;
            if ($id === 'undHora' && $metaUndHora) {
                [$verde, $amarillo] = [$metaUndHora, round($metaUndHora * 0.85, 1)];
            }
            $mercado = ['verde' => $verde, 'amarillo' => $amarillo, 'fuente' => $fuente];
            $a = $ajustes[$id] ?? null;
            $ajustada = is_array($a) && self::metaValida($sentido, $a['verde'] ?? null, $a['amarillo'] ?? null);
            if ($ajustada) {
                [$verde, $amarillo, $fuente] = [$a['verde'], $a['amarillo'], 'Meta de la bodega'];
            }
            $out[$id] = compact('id', 'nombre', 'eje', 'unidad', 'sentido', 'verde', 'amarillo', 'fuente', 'mercado', 'ajustada') + [
                'responsable' => $resp, 'accionRojo' => $accRojo, 'accionAmarillo' => $accAmarillo,
            ];
        }

        return $out;
    }

    /**
     * Limpia las metas que manda la pantalla: {kpi: {verde, amarillo}} (en «rango», cada uno [desde, hasta]).
     * Una meta con verde y amarillo vacíos se quita (vuelve la de mercado). Devuelve lo que se guarda en
     * BODE_CONFIG.metasDecision; lanza DomainException con el nombre del indicador si una meta no sirve.
     */
    public static function limpiarMetas(array $entrada): array
    {
        $out = [];
        foreach ($entrada as $id => $m) {
            if (! isset(self::CATALOGO[$id])) {
                throw new \DomainException("El indicador «{$id}» no existe.");
            }
            [$nombre, , , $sentido] = self::CATALOGO[$id];
            $m = is_array($m) ? $m : [];
            $vacio = fn ($x) => $x === null || $x === '' || (is_array($x) && count(array_filter($x, fn ($y) => $y !== null && $y !== '')) === 0);
            if ($vacio($m['verde'] ?? null) && $vacio($m['amarillo'] ?? null)) {
                continue;
            }
            $num = function ($x) use ($nombre) {
                if (is_string($x)) {
                    $x = str_replace(',', '.', trim($x));
                }
                if (! is_numeric($x)) {
                    throw new \DomainException("{$nombre}: escribe números en la meta y en la alerta.");
                }

                return $x + 0;
            };
            if ($sentido === 'rango') {
                $verde = array_map($num, array_values((array) ($m['verde'] ?? [])));
                $amarillo = array_map($num, array_values((array) ($m['amarillo'] ?? [])));
            } else {
                $verde = $num($m['verde'] ?? null);
                $amarillo = $num($m['amarillo'] ?? null);
            }
            if (! self::metaValida($sentido, $verde, $amarillo)) {
                throw new \DomainException($nombre.': '.match ($sentido) {
                    'mayor' => 'la alerta debe ser menor o igual que la meta.',
                    'menor' => 'la alerta debe ser mayor o igual que la meta.',
                    default => 'el rango de alerta debe contener el de la meta (desde ≤ hasta).',
                });
            }
            $out[$id] = ['verde' => $verde, 'amarillo' => $amarillo];
        }

        return $out;
    }

    /** Una meta es válida si los dos valores son números y el amarillo no es más exigente que el verde. */
    public static function metaValida(string $sentido, mixed $verde, mixed $amarillo): bool
    {
        if ($sentido === 'rango') {
            return is_array($verde) && is_array($amarillo) && count($verde) === 2 && count($amarillo) === 2
                && $verde[0] <= $verde[1] && $amarillo[0] <= $verde[0] && $amarillo[1] >= $verde[1];
        }
        if (! is_numeric($verde) || ! is_numeric($amarillo)) {
            return false;
        }

        return $sentido === 'mayor' ? $amarillo <= $verde : $amarillo >= $verde;
    }

    /** verde | amarillo | rojo | sin_dato (no hay valor) | sin_meta (hay valor, no hay meta). */
    public static function semaforo(array $k, int|float|null $valor): string
    {
        if ($valor === null) {
            return 'sin_dato';
        }
        if ($k['verde'] === null || $k['amarillo'] === null) {
            return 'sin_meta';
        }
        if ($k['sentido'] === 'rango') {
            [$v0, $v1] = $k['verde'];
            [$a0, $a1] = $k['amarillo'];

            return $valor >= $v0 && $valor <= $v1 ? 'verde' : ($valor >= $a0 && $valor <= $a1 ? 'amarillo' : 'rojo');
        }
        if ($k['sentido'] === 'mayor') {
            return $valor >= $k['verde'] ? 'verde' : ($valor >= $k['amarillo'] ? 'amarillo' : 'rojo');
        }

        return $valor <= $k['verde'] ? 'verde' : ($valor <= $k['amarillo'] ? 'amarillo' : 'rojo');
    }

    /** Cambio frente al anterior en % y si es mejora (true), empeora (false) o no se sabe (null). */
    public static function tendencia(array $k, int|float|null $valor, int|float|null $anterior): array
    {
        if ($valor === null || $anterior === null) {
            return ['pct' => null, 'mejora' => null];
        }
        $pct = $anterior != 0 ? round(($valor - $anterior) / abs($anterior) * 100, 1) : ($valor == 0 ? 0.0 : null);
        if ($valor == $anterior || $k['sentido'] === 'rango') {
            return ['pct' => $pct, 'mejora' => null];
        }

        return ['pct' => $pct, 'mejora' => $k['sentido'] === 'mayor' ? $valor > $anterior : $valor < $anterior];
    }

    /**
     * Evalúa todos los indicadores. $valores y $anteriores: id => número|null.
     * Devuelve {kpis[], ejes[], indice, decisiones[]}.
     */
    public static function evaluar(array $catalogo, array $valores, array $anteriores = []): array
    {
        $kpis = [];
        foreach ($catalogo as $id => $k) {
            $v = isset($valores[$id]) ? (float) $valores[$id] : null;
            $a = isset($anteriores[$id]) ? (float) $anteriores[$id] : null;
            $sem = self::semaforo($k, $v);
            $kpis[$id] = $k + ['valor' => $v, 'anterior' => $a, 'semaforo' => $sem, 'puntos' => self::PUNTOS[$sem] ?? null]
                + self::tendencia($k, $v, $a);
        }

        $ejes = [];
        foreach (self::EJES as $eje => $nombre) {
            $delEje = array_filter($kpis, fn ($k) => $k['eje'] === $eje);
            $pts = array_values(array_filter(array_column($delEje, 'puntos'), fn ($p) => $p !== null));
            $cuenta = array_count_values(array_column($delEje, 'semaforo'));
            $ejes[] = ['id' => $eje, 'nombre' => $nombre, 'puntaje' => $pts ? (int) round(array_sum($pts) / count($pts)) : null,
                'verde' => $cuenta['verde'] ?? 0, 'amarillo' => $cuenta['amarillo'] ?? 0, 'rojo' => $cuenta['rojo'] ?? 0,
                'sinDato' => ($cuenta['sin_dato'] ?? 0) + ($cuenta['sin_meta'] ?? 0)];
        }
        $conPuntaje = array_values(array_filter(array_column($ejes, 'puntaje'), fn ($p) => $p !== null));

        return [
            'kpis' => array_values($kpis),
            'ejes' => $ejes,
            'indice' => $conPuntaje ? (int) round(array_sum($conPuntaje) / count($conPuntaje)) : null,
            'decisiones' => self::decisiones($kpis),
        ];
    }

    /** Decisiones sugeridas: rojo (turno), amarillo (día), con meta o sin ella y empeoró mucho (semana). Por urgencia. */
    public static function decisiones(array $kpis): array
    {
        $out = [];
        foreach ($kpis as $k) {
            $cayo = $k['mejora'] === false && $k['pct'] !== null && abs($k['pct']) >= self::CAIDA_VIGILAR;
            $nivel = match (true) {
                $k['semaforo'] === 'rojo' => 'turno',
                $k['semaforo'] === 'amarillo' => 'dia',
                in_array($k['semaforo'], ['verde', 'sin_meta'], true) && $cayo => 'semana',
                default => null,
            };
            if (! $nivel) {
                continue;
            }
            $meta = self::textoMeta($k);
            $out[] = [
                'kpi' => $k['id'],
                'eje' => $k['eje'],
                'nivel' => $nivel,
                'tono' => ['turno' => 'riesgo', 'dia' => 'atencion', 'semana' => 'info'][$nivel],
                'titulo' => $k['nombre'].': '.self::fmt($k['valor'], $k['unidad']).($meta ? ' (meta '.$meta.')' : ''),
                'porque' => $nivel === 'semana'
                    ? 'Empeoró '.self::fmt(abs((float) $k['pct']), '%').' frente al periodo anterior.'
                    : ($k['semaforo'] === 'rojo' ? 'Está fuera de la meta y del margen de alerta.' : 'Está en el margen de alerta, todavía no fuera.'),
                'accion' => $nivel === 'turno' ? $k['accionRojo'] : $k['accionAmarillo'],
                'responsable' => $k['responsable'],
                'valor' => $k['valor'],
                'meta' => $meta,
            ];
        }
        $orden = ['turno' => 0, 'dia' => 1, 'semana' => 2];
        $ejes = array_flip(array_keys(self::EJES));
        usort($out, fn ($a, $b) => [$orden[$a['nivel']], $ejes[$a['eje']]] <=> [$orden[$b['nivel']], $ejes[$b['eje']]]);

        return $out;
    }

    public static function textoMeta(array $k): ?string
    {
        if ($k['verde'] === null) {
            return null;
        }
        if ($k['sentido'] === 'rango') {
            return self::fmt($k['verde'][0], '').'–'.self::fmt($k['verde'][1], $k['unidad']);
        }

        return ($k['sentido'] === 'mayor' ? '≥ ' : '≤ ').self::fmt($k['verde'], $k['unidad']);
    }

    /** Número en es-CO con su unidad: 99,5 % · 2,3 h · 1.250 und/h · $ 85. */
    public static function fmt(int|float|null $v, string $unidad): string
    {
        if ($v === null) {
            return '—';
        }
        $dec = abs($v - round($v)) < 0.05 ? 0 : 1;
        $n = number_format($v, $dec, ',', '.');

        return match ($unidad) {
            '' => $n,
            '$' => '$ '.$n,
            '%' => $n.' %',
            default => $n.' '.$unidad,
        };
    }
}
