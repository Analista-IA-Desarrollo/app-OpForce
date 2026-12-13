<?php

namespace App\Modulos\Indega\Backend\Servicios\Analisis;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Conteo;
use App\Modulos\Indega\Backend\Modelos\Decision;
use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Modelos\ReabastoTarea;
use App\Modulos\Indega\Backend\Modelos\Stock;
use App\Modulos\Indega\Backend\Modelos\TareaPiso;
use App\Modulos\Indega\Backend\Modelos\Ubicacion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Inventario\ReglasConteo;
use App\Modulos\Indega\Backend\Servicios\Inventario\UbicacionSugeridaServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\RelojServicio;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Tablero de decisiones: junta en un solo lugar lo que mide Indega (armado, muelles, cargue, inventario, ubicación,
 * reabasto, escaneo, retornos, equipos), lo compara con metas de mercado (ReglasDecision), propone decisiones y lleva
 * la bitácora de las que se toman. También arma el Excel con todo.
 *
 * Indicadores «foto» (se miden ahora, no en el periodo): ocupación, lotes por vencer y tareas de más de 24 h.
 * Dock to stock se mide desde que se crea la tarea de «Ubicar lo recibido» hasta que se cumple.
 */
class DecisionesServicio
{
    /** Tipos de ubicación que cuentan para la ocupación (las de llegada, despacho y averías no). */
    const ALMACENAMIENTO = ['picking', 'reserva', 'piso'];

    const LIMITE_BITACORA = 2000;

    public function __construct(protected AnalisisServicio $analisis, protected IndicadoresOperacion $operacion) {}

    /** Metas con los ajustes de la bodega. */
    public function catalogo(Bodega $b): array
    {
        $meta = $this->analisis->config($b)['metaUndHora'] ?? null;

        return ReglasDecision::catalogo((array) $b->cfg('metasDecision', []), $meta ? (float) $meta : null);
    }

    /** Guarda las metas de la bodega (las vacías vuelven a la de mercado) y devuelve el catálogo ya ajustado. */
    public function guardarMetas(Bodega $b, array $metas): array
    {
        $b->ajustarConfig(['metasDecision' => ReglasDecision::limpiarMetas($metas)]);
        $b->save();

        return $this->catalogo($b);
    }

    /**
     * {periodo, comparadoCon, generado, indice, ejes[], kpis[], decisiones[], bitacora[], abiertas, analisis (Motor del periodo)}.
     */
    public function tablero(Bodega $b, array $periodo): array
    {
        $an = $this->analisis->analizarConComparacion($b, $periodo);
        $anterior = Periodo::anterior($periodo);
        $actual = $this->valores($b, $periodo, $an['actual'], true);
        $previo = $this->valores($b, $anterior, $an['anterior'], false);
        $ev = ReglasDecision::evaluar($this->catalogo($b), $actual, $previo);

        $bitacora = $this->bitacora($b, 200);

        return [
            'periodo' => $periodo,
            'comparadoCon' => $anterior['etiqueta'] ?? null,
            'generado' => RelojServicio::ahoraMs(),
            'ejesNombres' => ReglasDecision::EJES,
        ] + $ev + [
            'bitacora' => $bitacora,
            'abiertas' => count(array_filter($bitacora, fn ($d) => $d['estado'] === 'abierta')),
            'analisis' => $an['actual'],
        ];
    }

    /** Valor de cada indicador en el periodo. $an = resultado del Motor para ese periodo. */
    public function valores(Bodega $b, array $periodo, array $an, bool $conFoto): array
    {
        $d = Carbon::createFromTimestampMs($periodo['desde']);
        $h = Carbon::createFromTimestampMs($periodo['hasta']);
        $k = $an['kpis'] ?? [];
        $op = $this->operacion->calcular($b, (int) $periodo['desde'], (int) $periodo['hasta']);
        $hayArmado = ($k['terminados'] ?? 0) > 0;

        $aud = $op['auditoria'];
        $devError = (float) ($op['devoluciones']['porMotivo']['error_despacho'] ?? 0);
        $unidades = (float) ($k['unidades'] ?? 0);

        $v = [
            'exactitudPicking' => $aud['auditados'] ? round(($aud['auditados'] - $aud['conError']) / $aud['auditados'] * 100, 1) : null,
            'errorDespacho' => $unidades > 0 ? round($devError / $unidades * 100, 2) : null,
            'exactitudInventario' => $this->exactitudInventario($b, $d, $h),
            'cumplimientoMarbetes' => ($k['creados'] ?? 0) > 0 ? $k['cumplimiento'] : null,
            'cumplimientoCitas' => $op['citas']['cumplimiento'],
            'coberturaEscaneo' => $this->coberturaEscaneo($b, $d, $h),
            'dockToStock' => $this->horasTareas(TareaPiso::where('BODE_ID', $b->BODE_ID)->where('TAPI_TIPO', UbicacionSugeridaServicio::TIPO)
                ->where('TAPI_ESTADO', 'hecha')->whereBetween('TAPI_CERRADOAT', [$d, $h])->get(['TAPI_FECHACREADO', 'TAPI_CERRADOAT']), 'TAPI_FECHACREADO', 'TAPI_CERRADOAT'),
            'tiempoPatio' => $op['patio']['tiempoProm'],
            'cargueMin' => $op['cargue']['tiempoProm'],
            'resolucionIncidencias' => $k['resolucionProm'] ?? null,
            'reabastoHoras' => $this->horasTareas(ReabastoTarea::where('BODE_ID', $b->BODE_ID)->where('RETA_ESTADO', 'hecha')
                ->whereBetween('RETA_CERRADAAT', [$d, $h])->get(['RETA_FECHACREADO', 'RETA_CERRADAAT']), 'RETA_FECHACREADO', 'RETA_CERRADAAT'),
            'tasaIncidencia' => $hayArmado ? ($k['tasaIncidencia'] ?? null) : null,
            'horasBloqueo' => $op['bloqueos']['horas'],
            'undHora' => $hayArmado ? ($k['undHora'] ?? null) : null,
            'rendimiento' => $hayArmado ? ($k['rendimiento'] ?? null) : null,
            'palletsHora' => $op['cargue']['palletsHora'],
            'costoPorUnidad' => $k['costoPorUnidad'] ?? null,
            'retornoEnvases' => $op['envases']['tasaRetorno'],
            'fallasEquipos' => $op['equipos']['horasUso'] > 0 || $op['equipos']['fallas'] > 0 ? $op['equipos']['fallas'] : null,
        ];
        if ($conFoto) {
            $v += $this->foto($b);
        }

        return $v;
    }

    /** % de conteos cerrados en el periodo que cuadraron sin ajuste. */
    protected function exactitudInventario(Bodega $b, Carbon $d, Carbon $h): ?float
    {
        $c = Conteo::where('BODE_ID', $b->BODE_ID)->whereIn('COCI_ESTADO', ReglasConteo::CONTADOS)->whereBetween('COCI_CERRADOAT', [$d, $h])
            ->selectRaw("count(*) as total, sum(case when \"COCI_ESTADO\" = 'cuadrado' then 1 else 0 end) as bien")->first();

        return $c && $c->total ? round($c->bien / $c->total * 100, 1) : null;
    }

    /** % de líneas terminadas en el periodo que se escanearon. Sin dato si la bodega no escanea y nadie escaneó. */
    protected function coberturaEscaneo(Bodega $b, Carbon $d, Carbon $h): ?float
    {
        $c = MarbeteProducto::whereHas('marbete', fn ($q) => $q->where('BODE_ID', $b->BODE_ID))
            ->where('MAPR_ESTADO', 'completed')->whereBetween('MAPR_COMPLETADOAT', [$d, $h])
            ->selectRaw('count(*) as total, count("MAPR_ESCANEADOAT") as escaneadas')->first();
        if (! $c || ! $c->total || (! $c->escaneadas && $b->cfg('escaneoPicking', 'no') === 'no')) {
            return null;
        }

        return round($c->escaneadas / $c->total * 100, 1);
    }

    /** Horas promedio entre dos marcas de tiempo de un grupo de tareas. */
    protected function horasTareas($filas, string $inicio, string $fin): ?float
    {
        $hs = [];
        foreach ($filas as $f) {
            $a = $f->{$inicio} ? Carbon::parse($f->{$inicio}) : null;
            $z = $f->{$fin} ? Carbon::parse($f->{$fin}) : null;
            if ($a && $z) {
                $hs[] = max(0, $z->getTimestamp() - $a->getTimestamp()) / 3600;
            }
        }

        return $hs ? round(array_sum($hs) / count($hs), 1) : null;
    }

    /** Indicadores que se miden ahora: ocupación, lotes por vencer, tareas de más de 24 h. */
    protected function foto(Bodega $b): array
    {
        $ubics = Ubicacion::where('BODE_ID', $b->BODE_ID)->where('UBIC_ESTADO', 'activa')->whereIn('UBIC_TIPO', self::ALMACENAMIENTO)->pluck('UBIC_ID');
        $ocupadas = $ubics->isEmpty() ? 0 : Stock::where('BODE_ID', $b->BODE_ID)->whereIn('UBIC_ID', $ubics)->where('STOC_CANTIDAD', '>', 0)
            ->distinct()->count('UBIC_ID');
        $hoy = now()->startOfDay();
        $porVencer = Stock::where('BODE_ID', $b->BODE_ID)->where('STOC_CANTIDAD', '>', 0)->whereNotNull('STOC_VENCE')
            ->whereBetween('STOC_VENCE', [$hoy->toDateString(), $hoy->copy()->addDays(30)->toDateString()])->count();
        $limite = now()->subDay();
        $vencidas = TareaPiso::where('BODE_ID', $b->BODE_ID)->where('TAPI_ESTADO', 'pendiente')->where('TAPI_FECHACREADO', '<', $limite)->count()
            + ReabastoTarea::where('BODE_ID', $b->BODE_ID)->where('RETA_ESTADO', 'pendiente')->where('RETA_FECHACREADO', '<', $limite)->count();
        $hayStock = Stock::where('BODE_ID', $b->BODE_ID)->exists();

        return [
            'ocupacion' => $ubics->isEmpty() ? null : round($ocupadas / $ubics->count() * 100, 1),
            'porVencer' => $hayStock ? $porVencer : null,
            'tareasVencidas' => $vencidas,
        ];
    }

    // ─── Bitácora ────────────────────────────────────────────────────────────

    /** Registra una decisión con el valor y la meta del indicador en el periodo del tablero. */
    public function registrar(Bodega $b, array $d, array $periodo, ?Actor $actor = null): Decision
    {
        $actor ??= Actor::actual();
        $cat = $this->catalogo($b);
        $kpi = (string) $d['kpi'];
        if ($kpi !== 'otro' && ! isset($cat[$kpi])) {
            throw new \DomainException('Ese indicador no existe.');
        }
        if (trim((string) ($d['accion'] ?? '')) === '' || trim((string) ($d['responsable'] ?? '')) === '') {
            throw new \DomainException('Escribe la acción y el responsable.');
        }
        $k = $cat[$kpi] ?? null;
        $valor = $k ? $this->valorActual($b, $periodo, $kpi) : null;

        return Decision::create([
            'BODE_ID' => $b->BODE_ID,
            'DECI_KPI' => $kpi,
            'DECI_EJE' => $k['eje'] ?? (in_array($d['eje'] ?? '', array_keys(ReglasDecision::EJES), true) ? $d['eje'] : 'confiabilidad'),
            'DECI_NIVEL' => isset(Decision::NIVELES[$d['nivel'] ?? '']) ? $d['nivel'] : 'dia',
            'DECI_INDICADOR' => mb_substr($k['nombre'] ?? trim((string) ($d['indicador'] ?? 'Otro')), 0, 120),
            'DECI_VALOR' => $valor,
            'DECI_META' => $k ? ReglasDecision::textoMeta($k) : null,
            'DECI_PERIODO' => mb_substr((string) ($periodo['etiqueta'] ?? ''), 0, 60),
            'DECI_ACCION' => mb_substr(trim((string) $d['accion']), 0, 500),
            'DECI_RESPONSABLE' => mb_substr(trim((string) $d['responsable']), 0, 120),
            'DECI_PLAZO' => $d['plazo'] ?? null,
            'DECI_ESTADO' => 'abierta',
            'DECI_DECIDIDOPOR' => mb_substr($actor->nombre, 0, 150),
        ]);
    }

    /** Cierra una decisión (cumplida o descartada) con el valor del indicador en ese momento. */
    public function cerrar(Bodega $b, Decision $dec, string $estado, ?string $resultado, array $periodo, ?Actor $actor = null): Decision
    {
        $actor ??= Actor::actual();
        if (! in_array($estado, ['cumplida', 'descartada'], true)) {
            throw new \DomainException('Estado no válido.');
        }
        if ($dec->DECI_ESTADO !== 'abierta') {
            throw new \DomainException('Esa decisión ya está cerrada.');
        }
        $dec->update([
            'DECI_ESTADO' => $estado,
            'DECI_RESULTADO' => $resultado !== null && trim($resultado) !== '' ? mb_substr(trim($resultado), 0, 500) : null,
            'DECI_VALORCIERRE' => $dec->DECI_KPI !== 'otro' ? $this->valorActual($b, $periodo, $dec->DECI_KPI) : null,
            'DECI_CERRADOPOR' => mb_substr($actor->nombre, 0, 150),
            'DECI_CERRADOAT' => now(),
        ]);

        return $dec;
    }

    protected function valorActual(Bodega $b, array $periodo, string $kpi): ?float
    {
        $v = $this->valores($b, $periodo, $this->analisis->analizar($b, $periodo), true)[$kpi] ?? null;

        return $v === null ? null : (float) $v;
    }

    /** Decisiones de la bodega, las más nuevas primero, con el efecto (mejoró / empeoró / igual / null). */
    public function bitacora(Bodega $b, int $limite = self::LIMITE_BITACORA): array
    {
        $cat = $this->catalogo($b);

        return Decision::where('BODE_ID', $b->BODE_ID)->orderByDesc('DECI_ID')->limit($limite)->get()->map(function (Decision $x) use ($cat) {
            $k = $cat[$x->DECI_KPI] ?? null;
            $efecto = null;
            if ($k && $x->DECI_VALOR !== null && $x->DECI_VALORCIERRE !== null && $k['sentido'] !== 'rango') {
                $t = ReglasDecision::tendencia($k, $x->DECI_VALORCIERRE, $x->DECI_VALOR);
                $efecto = $t['mejora'] === null ? 'igual' : ($t['mejora'] ? 'mejoró' : 'empeoró');
            }

            return [
                'id' => $x->DECI_ID, 'fecha' => $x->DECI_FECHACREADO ? Carbon::parse($x->DECI_FECHACREADO)->getTimestampMs() : null,
                'kpi' => $x->DECI_KPI, 'eje' => $x->DECI_EJE, 'nivel' => $x->DECI_NIVEL, 'indicador' => $x->DECI_INDICADOR,
                'unidad' => $k['unidad'] ?? '', 'valor' => $x->DECI_VALOR, 'meta' => $x->DECI_META, 'periodo' => $x->DECI_PERIODO,
                'accion' => $x->DECI_ACCION, 'responsable' => $x->DECI_RESPONSABLE, 'plazo' => $x->DECI_PLAZO?->toDateString(),
                'vencida' => $x->DECI_ESTADO === 'abierta' && $x->DECI_PLAZO && $x->DECI_PLAZO->lt(today()),
                'estado' => $x->DECI_ESTADO, 'resultado' => $x->DECI_RESULTADO, 'valorCierre' => $x->DECI_VALORCIERRE, 'efecto' => $efecto,
                'decidioPor' => $x->DECI_DECIDIDOPOR, 'cerroPor' => $x->DECI_CERRADOPOR,
                'cerradaAt' => $x->DECI_CERRADOAT?->getTimestampMs(),
            ];
        })->all();
    }

    // ─── Excel ───────────────────────────────────────────────────────────────

    const COLOR = ['verde' => 'C6EFCE', 'amarillo' => 'FFEB9C', 'rojo' => 'FFC7CE', 'sin_dato' => 'EDEDED', 'sin_meta' => 'EDEDED'];

    const SEMAFORO = ['verde' => 'En meta', 'amarillo' => 'En alerta', 'rojo' => 'Fuera de meta', 'sin_dato' => 'Sin dato', 'sin_meta' => 'Sin meta'];

    const NIVEL = ['turno' => 'Turno (hoy)', 'dia' => 'Reunión del día', 'semana' => 'Reunión de la semana'];

    /** Libro de Excel con el tablero, las decisiones, la bitácora y el detalle del periodo. Devuelve los bytes. */
    public function excel(Bodega $b, array $periodo): string
    {
        $t = $this->tablero($b, $periodo);
        $t['bitacora'] = $this->bitacora($b);
        $an = $t['analisis'];

        $ss = new Spreadsheet;
        $ss->getProperties()->setCreator('OpForce · Indega')->setTitle('Tablero de decisiones');

        // Resumen
        $hoja = $ss->getActiveSheet()->setTitle('Resumen');
        $hoja->fromArray([
            ['Tablero de decisiones · '.$b->BODE_NOMBRE],
            ['Periodo', $periodo['etiqueta'] ?? ''],
            ['Comparado con', $t['comparadoCon'] ?? ''],
            ['Generado', Periodo::fmtFechaHora($t['generado'])],
            ['Índice de la operación (0–100)', $t['indice']],
            ['Decisiones abiertas', $t['abiertas']],
            [],
            ['Atributo (SCOR)', 'Puntaje', 'En meta', 'En alerta', 'Fuera de meta', 'Sin dato'],
        ]);
        $fila = 9;
        foreach ($t['ejes'] as $e) {
            $hoja->fromArray([$e['nombre'], $e['puntaje'], $e['verde'], $e['amarillo'], $e['rojo'], $e['sinDato']], null, 'A'.$fila++);
        }
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $this->encabezado($hoja, 'A8:F8');
        $hoja->getStyle('A2:A6')->getFont()->setBold(true);

        // Indicadores
        $filas = array_map(fn ($k) => [
            ReglasDecision::EJES[$k['eje']], $k['nombre'], $k['valor'], $k['unidad'], $k['anterior'], $k['pct'] === null ? null : $k['pct'] / 100,
            ReglasDecision::textoMeta($k), $this->textoAlerta($k), self::SEMAFORO[$k['semaforo']], $k['fuente'], $k['responsable'],
        ], $t['kpis']);
        $h = $this->hoja($ss, 'Indicadores', ['Atributo', 'Indicador', 'Valor', 'Unidad', 'Periodo anterior', 'Cambio', 'Meta', 'Alerta', 'Semáforo', 'Fuente de la meta', 'Responsable'], $filas);
        foreach ($t['kpis'] as $i => $k) {
            $h->getStyle('I'.($i + 2))->getFill()->setFillType('solid')->getStartColor()->setRGB(self::COLOR[$k['semaforo']]);
        }
        $h->getStyle('F2:F'.(count($filas) + 1))->getNumberFormat()->setFormatCode('0.0%');

        // Decisiones sugeridas
        $this->hoja($ss, 'Decisiones sugeridas', ['Nivel', 'Atributo', 'Indicador', 'Por qué', 'Acción sugerida', 'Responsable'],
            array_map(fn ($x) => [self::NIVEL[$x['nivel']], ReglasDecision::EJES[$x['eje']], $x['titulo'], $x['porque'], $x['accion'], $x['responsable']], $t['decisiones']));

        // Bitácora
        $this->hoja($ss, 'Bitácora de decisiones', ['#', 'Fecha', 'Nivel', 'Atributo', 'Indicador', 'Valor al decidir', 'Meta', 'Periodo', 'Acción', 'Responsable',
            'Plazo', 'Estado', 'Resultado', 'Valor al cerrar', 'Efecto', 'Decidió', 'Cerró', 'Cerrada el'],
            array_map(fn ($x) => [$x['id'], $x['fecha'] ? Periodo::fmtFechaHora($x['fecha']) : '', Decision::NIVELES[$x['nivel']] ?? $x['nivel'],
                ReglasDecision::EJES[$x['eje']] ?? $x['eje'], $x['indicador'], $x['valor'], $x['meta'], $x['periodo'], $x['accion'], $x['responsable'],
                $x['plazo'], $x['estado'].($x['vencida'] ? ' (vencida)' : ''), $x['resultado'], $x['valorCierre'], $x['efecto'], $x['decidioPor'], $x['cerroPor'],
                $x['cerradaAt'] ? Periodo::fmtFechaHora($x['cerradaAt']) : ''], $t['bitacora']));

        // Detalle del periodo (Motor)
        foreach ([Reportes::tablaArmadores($an), Reportes::tablaFamilias($an)] as $tabla) {
            $this->hoja($ss, $tabla['id'] === 'armadores' ? 'Armadores' : 'Familias', $tabla['columnas'], $tabla['filas']);
        }
        $this->hoja($ss, ($an['porHora'] ?? false) ? 'Por hora' : 'Por día', ['Tramo', 'Marbetes terminados', 'Unidades', 'Novedades', 'Min/marbete', 'Und/h'],
            array_map(fn ($s) => [$s['label'], $s['terminados'], $s['unidades'], $s['incidencias'], $s['minProm'], $s['undHora']], $an['serie'] ?? []));
        $this->hoja($ss, 'Novedades', ['Marbete', 'Familia', 'Armador', 'SKU', 'Producto', 'Nota', 'Reportada', 'Resuelta', 'Min. para resolver'],
            array_map(fn ($i) => [$i['membreteCode'], $i['zonaCode'], $i['armadorName'], $i['codigo'], $i['descripcion'], $i['nota'],
                $i['reportadoAt'] ? Periodo::fmtFechaHora($i['reportadoAt']) : '', $i['resueltoAt'] ? Periodo::fmtFechaHora($i['resueltoAt']) : '',
                $i['minutosResolucion']], $an['incidencias'] ?? []));

        // Metodología
        $m = $this->hoja($ss, 'Metodología', ['Cómo leer este tablero'], array_map(fn ($x) => [$x], self::METODOLOGIA));
        $m->getColumnDimension('A')->setAutoSize(false)->setWidth(120);

        $ss->setActiveSheetIndex(0);
        ob_start();
        (new Xlsx($ss))->save('php://output');

        return (string) ob_get_clean();
    }

    const METODOLOGIA = [
        'Atributos SCOR: los indicadores se agrupan en Confiabilidad (¿lo hicimos bien?), Capacidad de respuesta (¿qué tan rápido?), Agilidad (¿qué tanto se traba?), Costo y Activos.',
        'Metas de mercado: WERC DC Measures (benchmark anual de centros de distribución) y práctica de la industria. Donde dice «referencia interna», la bodega debe fijar su propia meta.',
        'Semáforo: en meta = 100 puntos, en alerta = 60, fuera de meta = 20. El puntaje de cada atributo es el promedio de sus indicadores con dato; el índice es el promedio de los atributos.',
        'Niveles de decisión (gestión visual por niveles): fuera de meta se decide en el turno; en alerta, en la reunión del día; un indicador que empeoró más de 15 % frente al periodo anterior, en la reunión de la semana.',
        'Bitácora (ciclo PDCA): cada decisión guarda el valor del indicador al decidir y al cerrar. «Efecto» dice si el indicador mejoró después de la acción.',
        'Foto del momento: ocupación de ubicaciones, lotes por vencer en 30 días y tareas de más de 24 h se miden al generar el reporte, no en el periodo.',
        'Dock to stock se mide desde que se crea la tarea de «Ubicar lo recibido» hasta que el montacarguista la cumple.',
    ];

    protected function textoAlerta(array $k): ?string
    {
        if ($k['amarillo'] === null) {
            return null;
        }
        if ($k['sentido'] === 'rango') {
            return ReglasDecision::fmt($k['amarillo'][0], '').'–'.ReglasDecision::fmt($k['amarillo'][1], $k['unidad']);
        }

        return ($k['sentido'] === 'mayor' ? '≥ ' : '≤ ').ReglasDecision::fmt($k['amarillo'], $k['unidad']);
    }

    protected function hoja(Spreadsheet $ss, string $titulo, array $columnas, array $filas): Worksheet
    {
        $h = $ss->createSheet()->setTitle(mb_substr($titulo, 0, 31));
        $h->fromArray($columnas, null, 'A1');
        if ($filas) {
            $h->fromArray(array_map(fn ($f) => array_map(fn ($v) => $v === '—' ? null : $v, $f), $filas), null, 'A2', true);
        }
        $ultima = $h->getHighestColumn();
        $this->encabezado($h, 'A1:'.$ultima.'1');
        $h->freezePane('A2');
        $h->setAutoFilter('A1:'.$ultima.max(1, count($filas) + 1));
        foreach (range('A', $ultima) as $col) {
            $h->getColumnDimension($col)->setAutoSize(true);
        }

        return $h;
    }

    protected function encabezado(Worksheet $h, string $rango): void
    {
        $h->getStyle($rango)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $h->getStyle($rango)->getFill()->setFillType('solid')->getStartColor()->setRGB('1F4E78');
    }
}
