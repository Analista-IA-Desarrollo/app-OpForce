<?php

namespace App\Modulos\Indicadores\Backend\Servicios\Metas;

use App\Modulos\Indicadores\Backend\Modelos\DecisionKpi;
use App\Modulos\Indicadores\Backend\Modelos\MetaKpi;
use App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio;
use App\Modulos\Indicadores\Backend\Servicios\PeriodoServicio;
use App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Cuadro de mando de la empresa (Analítica › Centro de Indicadores › Cuadro de mando).
 *
 * Junta los indicadores de todas las áreas (FuentesKpi), los compara con su meta (ReglasMetas), propone qué decidir
 * y en qué reunión, guarda la bitácora de decisiones (IND_DECISIONES) y lo exporta todo a Excel.
 *
 * Quién ve qué: con usuario, solo los indicadores de las áreas que tiene en el menú (la misma regla del Centro de
 * Indicadores) y solo las bodegas de Indega que puede abrir; sin usuario (reporte programado), todo.
 */
class TableroMetasServicio
{
    /** Segundos que se guarda el tablero: es «tiempo real» con un minuto de retraso como mucho. */
    const CACHE = 60;

    const LIMITE_BITACORA = 2000;

    protected ?array $visibles = null;

    protected bool $visiblesListas = false;

    protected array $infoAreas = [];

    public function __construct(protected ?Authenticatable $usuario = null) {}

    // ─── Catálogo y metas ────────────────────────────────────────────────────

    /** Claves de área visibles para el usuario (null = todas, p. ej. el reporte programado). */
    public function areasVisibles(): ?array
    {
        if ($this->visiblesListas) {
            return $this->visibles;
        }
        $this->visiblesListas = true;
        $areas = collect(config('areas.areas', []))->map(fn ($a, $k) => ['key' => $k, 'name' => $a['name'] ?? $k, 'icon' => $a['icon'] ?? 'fas fa-circle',
            'color' => $a['color'] ?? '#3D5A80', 'url' => url($a['items'][0]['url'] ?? '')]);
        if ($this->usuario) {
            $ui = AreaMenuServicio::build();
            $vistas = [];
            foreach ($ui['domains'] as $d) {
                foreach ($d['areas'] as $a) {
                    $vistas[$a['key']] = ['key' => $a['key'], 'name' => $a['name'], 'icon' => $a['icon'], 'color' => $a['color'],
                        'url' => $a['hub'] ?? $a['first'] ?? url(''), 'dominio' => $d['name']];
                }
            }
            $this->infoAreas = $vistas;
            $this->visibles = array_keys($vistas);
        } else {
            $this->infoAreas = $areas->all();
            $this->visibles = null;
        }

        return $this->visibles;
    }

    public function infoArea(string $key): array
    {
        $this->areasVisibles();

        return $this->infoAreas[$key] ?? ['key' => $key, 'name' => config("areas.areas.$key.name", $key), 'icon' => config("areas.areas.$key.icon", 'fas fa-circle'),
            'color' => config("areas.areas.$key.color", '#3D5A80'), 'url' => url('')];
    }

    /** Metas propias guardadas {kpi: {verde, amarillo}}. */
    public static function ajustes(): array
    {
        if (! Schema::hasTable('IND_METAS')) {
            return [];
        }

        return MetaKpi::query()->get()->mapWithKeys(fn ($m) => [$m->META_KPI => ['verde' => $m->META_VERDE, 'amarillo' => $m->META_AMARILLO]])->all();
    }

    /** Metas que salen de un parámetro del sistema. */
    public static function dinamicas(): array
    {
        $m = FuentesKpi::metaMinutos();

        return ['log_tiempo' => ['verde' => $m, 'amarillo' => (int) round($m * 1.25),
            'referencia' => "Meta de minutos del cliente (META_MINUTOS_FEMSA = $m); alerta = meta + 25 %"]];
    }

    /** Catálogo con las metas de la empresa, solo con los indicadores de las áreas visibles. */
    public function catalogo(): array
    {
        $vis = $this->areasVisibles();
        $cat = ReglasMetas::catalogo(self::ajustes(), self::dinamicas());

        return $vis === null ? $cat : array_filter($cat, fn ($k) => in_array($k['area'], $vis, true));
    }

    /**
     * Guarda las metas que manda la pantalla. Las que llegan vacías vuelven a la de referencia (se borra la fila).
     * Lanza DomainException con el nombre del indicador si alguna no sirve (y no guarda nada).
     */
    public function guardarMetas(array $entrada): array
    {
        $cat = $this->catalogo();
        $entrada = array_intersect_key($entrada, $cat);
        $limpias = ReglasMetas::limpiarMetas($entrada, $cat);
        DB::transaction(function () use ($entrada, $limpias) {
            foreach (array_keys($entrada) as $kpi) {
                $fila = MetaKpi::withTrashed()->where('META_KPI', $kpi)->first();
                if (! isset($limpias[$kpi])) {
                    $fila?->forceDelete();

                    continue;
                }
                $fila ??= new MetaKpi(['META_KPI' => $kpi]);
                $fila->META_VERDE = $limpias[$kpi]['verde'];
                $fila->META_AMARILLO = $limpias[$kpi]['amarillo'];
                if (method_exists($fila, 'trashed') && $fila->trashed()) {
                    $fila->restore();
                }
                $fila->save();
            }
        });
        self::limpiarCache();

        return $this->catalogo();
    }

    public static function limpiarCache(): void
    {
        Cache::forever('indicadores.cuadro.version', (int) Cache::get('indicadores.cuadro.version', 0) + 1);
    }

    // ─── Tablero ─────────────────────────────────────────────────────────────

    /**
     * {periodo, comparadoCon, generado, indice, perspectivas[], areas[], kpis[], decisiones[], bodegas[], bitacora[], abiertas, vencidas, errores}
     */
    public function tablero(PeriodoServicio $p, bool $conBitacora = true): array
    {
        $vis = $this->areasVisibles();
        $clave = 'indicadores.cuadro.'.Cache::get('indicadores.cuadro.version', 0).'.'.$p->id.'.'.md5(json_encode($vis).'|'.($this->usuario?->getAuthIdentifier() ?? 'todos'));
        $base = Cache::remember($clave, self::CACHE, function () use ($p, $vis) {
            $fuentes = new FuentesKpi($p, $this->usuario);
            $v = $fuentes->calcular($vis);
            $ev = ReglasMetas::evaluar($this->catalogo(), $v['actual'], $v['anterior']);
            foreach ($ev['areas'] as $k => $a) {
                $ev['areas'][$k] = $a + $this->infoArea($k);
            }

            return $ev + ['bodegas' => $v['bodegas'], 'errores' => $fuentes->errores, 'generado' => now()->toIso8601String()];
        });

        $out = [
            'periodo' => $p->label(), 'periodoId' => $p->id,
            'desde' => $p->desde->toDateString(), 'hasta' => $p->hasta->toDateString(),
            'comparadoCon' => $p->prevDesde->format('d/m/Y').' – '.$p->prevHasta->format('d/m/Y'),
        ] + $base;
        if ($conBitacora) {
            $out['bitacora'] = $this->bitacora(200);
            $out['abiertas'] = count(array_filter($out['bitacora'], fn ($d) => $d['estado'] === 'abierta'));
            $out['vencidas'] = count(array_filter($out['bitacora'], fn ($d) => $d['vencida']));
        }

        return $out;
    }

    // ─── Bitácora ────────────────────────────────────────────────────────────

    public function registrar(array $d, PeriodoServicio $p, string $quien): DecisionKpi
    {
        $cat = $this->catalogo();
        $kpi = (string) ($d['kpi'] ?? '');
        if ($kpi !== 'otro' && ! isset($cat[$kpi])) {
            throw new \DomainException('Ese indicador no existe o no lo puedes ver.');
        }
        if (trim((string) ($d['accion'] ?? '')) === '' || trim((string) ($d['responsable'] ?? '')) === '') {
            throw new \DomainException('Escribe la acción y el responsable.');
        }
        $plazo = null;
        if (! empty($d['plazo'])) {
            try {
                $plazo = Carbon::createFromFormat('Y-m-d', (string) $d['plazo'])->toDateString();
            } catch (\Throwable) {
                throw new \DomainException('El plazo debe ser una fecha (AAAA-MM-DD).');
            }
        }
        $k = $cat[$kpi] ?? null;

        return DecisionKpi::create([
            'DEKP_KPI' => $kpi,
            'DEKP_AREA' => $k['area'] ?? null,
            'DEKP_PERSPECTIVA' => $k['perspectiva'] ?? (isset(CatalogoKpi::PERSPECTIVAS[$d['perspectiva'] ?? '']) ? $d['perspectiva'] : 'procesos'),
            'DEKP_NIVEL' => isset(ReglasMetas::NIVELES[$d['nivel'] ?? '']) ? $d['nivel'] : 'semana',
            'DEKP_INDICADOR' => mb_substr($k['nombre'] ?? trim((string) ($d['indicador'] ?? '')) ?: 'Otro', 0, 150),
            'DEKP_VALOR' => $k ? $this->valorActual($kpi, $p) : null,
            'DEKP_META' => $k ? ReglasMetas::textoMeta($k) : null,
            'DEKP_PERIODO' => mb_substr($p->label().' ('.$p->desde->format('d/m').'–'.$p->hasta->format('d/m/Y').')', 0, 60),
            'DEKP_ACCION' => mb_substr(trim((string) $d['accion']), 0, 500),
            'DEKP_RESPONSABLE' => mb_substr(trim((string) $d['responsable']), 0, 120),
            'DEKP_PLAZO' => $plazo,
            'DEKP_ESTADO' => 'abierta',
            'DEKP_DECIDIDOPOR' => mb_substr($quien, 0, 150),
        ]);
    }

    public function cerrar(DecisionKpi $dec, string $estado, ?string $resultado, PeriodoServicio $p, string $quien): DecisionKpi
    {
        if (! in_array($estado, ['cumplida', 'descartada'], true)) {
            throw new \DomainException('Estado no válido.');
        }
        if ($dec->DEKP_ESTADO !== 'abierta') {
            throw new \DomainException('Esa decisión ya está cerrada.');
        }
        $cat = $this->catalogo();
        $dec->update([
            'DEKP_ESTADO' => $estado,
            'DEKP_RESULTADO' => $resultado !== null && trim($resultado) !== '' ? mb_substr(trim($resultado), 0, 500) : null,
            'DEKP_VALORCIERRE' => isset($cat[$dec->DEKP_KPI]) ? $this->valorActual($dec->DEKP_KPI, $p) : null,
            'DEKP_CERRADOPOR' => mb_substr($quien, 0, 150),
            'DEKP_CERRADOAT' => now(),
        ]);

        return $dec;
    }

    /** Valor del indicador ahora (calcula solo su área). */
    public function valorActual(string $kpi, PeriodoServicio $p): ?float
    {
        $area = $this->catalogo()[$kpi]['area'] ?? null;
        if (! $area) {
            return null;
        }
        $v = (new FuentesKpi($p, $this->usuario))->calcular([$area])['actual'][$kpi] ?? null;

        return $v === null ? null : (float) $v;
    }

    /** Decisiones (de las áreas visibles), las más nuevas primero, con el efecto (mejoró / empeoró / igual / null). */
    public function bitacora(int $limite = self::LIMITE_BITACORA): array
    {
        if (! Schema::hasTable('IND_DECISIONES')) {
            return [];
        }
        $cat = ReglasMetas::catalogo(self::ajustes(), self::dinamicas());
        $vis = $this->areasVisibles();

        return DecisionKpi::query()
            ->when($vis !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('DEKP_AREA', $vis)->orWhereNull('DEKP_AREA')))
            ->orderByDesc('DEKP_ID')->limit($limite)->get()
            ->map(function (DecisionKpi $x) use ($cat) {
                $k = $cat[$x->DEKP_KPI] ?? null;
                $efecto = null;
                if ($k && $x->DEKP_VALOR !== null && $x->DEKP_VALORCIERRE !== null) {
                    $t = ReglasMetas::tendencia($k, $x->DEKP_VALORCIERRE, $x->DEKP_VALOR);
                    $efecto = $t['mejora'] === null ? 'igual' : ($t['mejora'] ? 'mejoró' : 'empeoró');
                }

                return [
                    'id' => $x->DEKP_ID, 'fecha' => $x->DEKP_FECHACREADO?->format('d/m/Y H:i'), 'kpi' => $x->DEKP_KPI,
                    'area' => $x->DEKP_AREA, 'areaNombre' => $x->DEKP_AREA ? $this->infoArea($x->DEKP_AREA)['name'] : '',
                    'perspectiva' => $x->DEKP_PERSPECTIVA, 'nivel' => $x->DEKP_NIVEL, 'indicador' => $x->DEKP_INDICADOR,
                    'unidad' => $k['unidad'] ?? '', 'valor' => $x->DEKP_VALOR, 'meta' => $x->DEKP_META, 'periodo' => $x->DEKP_PERIODO,
                    'accion' => $x->DEKP_ACCION, 'responsable' => $x->DEKP_RESPONSABLE, 'plazo' => $x->DEKP_PLAZO?->format('d/m/Y'),
                    'vencida' => $x->DEKP_ESTADO === 'abierta' && $x->DEKP_PLAZO && $x->DEKP_PLAZO->lt(today()),
                    'estado' => $x->DEKP_ESTADO, 'resultado' => $x->DEKP_RESULTADO, 'valorCierre' => $x->DEKP_VALORCIERRE, 'efecto' => $efecto,
                    'decidioPor' => $x->DEKP_DECIDIDOPOR, 'cerroPor' => $x->DEKP_CERRADOPOR, 'cerradaAt' => $x->DEKP_CERRADOAT?->format('d/m/Y H:i'),
                ];
            })->all();
    }

    // ─── Excel ───────────────────────────────────────────────────────────────

    const COLOR = ['verde' => 'C6EFCE', 'amarillo' => 'FFEB9C', 'rojo' => 'FFC7CE', 'sin_dato' => 'EDEDED', 'sin_meta' => 'EDEDED'];

    const METODOLOGIA = [
        'Cuadro de Mando Integral (Kaplan y Norton): los indicadores se agrupan en cuatro perspectivas. Cliente (¿le cumplimos?), Procesos internos (¿qué tan rápido y estable fluye el trabajo?), Financiera (¿cuánto cuesta y cuánto rinde?) y Aprendizaje y activos (¿cuidamos equipos, capacidad y disciplina del dato?).',
        'Cada indicador sigue la práctica de su proceso: SCOR y el benchmark WERC para bodega, cargue y transporte; ITIL y HDI/MetricNet para la mesa de servicios; SMRP para mantenimiento; APQC y Lean para compras.',
        'Semáforo de dos umbrales: verde = en meta; amarillo = dentro del margen de alerta; rojo = fuera. Permite actuar antes de salirse de la meta.',
        'Puntaje: en meta = 100, en alerta = 60, fuera = 20. Cada perspectiva promedia sus indicadores con dato; el índice de la empresa promedia las perspectivas. Un indicador sin dato o sin meta no suma ni resta.',
        'Niveles de reunión (escalamiento): fuera de meta se decide en la reunión del día con el dueño del proceso; en alerta, en el comité de la semana; si sigue en meta pero empeoró 15 % o más frente al periodo anterior, en el comité del mes.',
        'Bitácora (ciclo PDCA: planear, hacer, verificar, actuar): cada decisión guarda el valor del indicador al decidir y al cerrar. «Efecto» dice si el indicador mejoró después de la acción.',
        'Foto: los indicadores marcados así se miden en el momento de generar el reporte (pendientes, vencidos, cartera, ocupación) y no tienen periodo anterior.',
        'Bodega: cada indicador es el promedio de las bodegas con dato; el detalle por bodega está en INDEGA › Tablero de decisiones y en la hoja «Bodegas».',
        'Las metas con fuente «Referencia interna» son un punto de partida: el dueño del proceso debe ajustarlas con su historia (botón «Ajustar metas»).',
    ];

    /** Libro de Excel con el cuadro de mando, las decisiones, la bitácora y los datos de cada área. Devuelve los bytes. */
    public function excel(PeriodoServicio $p): string
    {
        $t = $this->tablero($p, false);
        $t['bitacora'] = $this->bitacora();

        $ss = new Spreadsheet;
        $ss->getProperties()->setCreator('OpForce · Analítica')->setTitle('Cuadro de mando');

        // Resumen
        $hoja = $ss->getActiveSheet()->setTitle('Resumen');
        $hoja->fromArray([
            ['Cuadro de mando · '.config('areas.brand.company', 'OpForce')],
            ['Periodo', $t['periodo'].' ('.Carbon::parse($t['desde'])->format('d/m/Y').' – '.Carbon::parse($t['hasta'])->format('d/m/Y').')'],
            ['Comparado con', $t['comparadoCon']],
            ['Generado', Carbon::parse($t['generado'])->format('d/m/Y H:i')],
            ['Índice de la empresa (0–100)', $t['indice']],
            ['Decisiones abiertas', count(array_filter($t['bitacora'], fn ($d) => $d['estado'] === 'abierta'))],
            [],
            ['Perspectiva', 'Pregunta', 'Puntaje', 'En meta', 'En alerta', 'Fuera de meta', 'Sin dato o sin meta'],
        ]);
        $fila = 9;
        foreach ($t['perspectivas'] as $e) {
            $hoja->fromArray([$e['nombre'], $e['pregunta'], $e['puntaje'], $e['verde'], $e['amarillo'], $e['rojo'], $e['sinDato']], null, 'A'.$fila++);
        }
        $fila++;
        $hoja->fromArray(['Área', '', 'Puntaje', 'En meta', 'En alerta', 'Fuera de meta', 'Sin dato o sin meta'], null, 'A'.$fila);
        $this->encabezado($hoja, 'A'.$fila.':G'.$fila);
        $fila++;
        foreach ($t['areas'] as $a) {
            $hoja->fromArray([$a['name'], '', $a['puntaje'], $a['verde'], $a['amarillo'], $a['rojo'], $a['sinDato']], null, 'A'.$fila++);
        }
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $this->encabezado($hoja, 'A8:G8');
        $hoja->getStyle('A2:A6')->getFont()->setBold(true);
        foreach (range('A', 'G') as $c) {
            $hoja->getColumnDimension($c)->setAutoSize(true);
        }

        // Indicadores
        $filas = array_map(fn ($k) => [
            $k['perspectivaNombre'], $this->infoArea($k['area'])['name'], $k['nombre'], $k['valor'], $k['unidad'], $k['anterior'],
            $k['pct'] === null ? null : $k['pct'] / 100, ReglasMetas::textoMeta($k), ReglasMetas::textoAlerta($k), ReglasMetas::SEMAFORO[$k['semaforo']],
            $k['foto'] ? 'Foto' : 'Periodo', $k['ajustada'] ? 'Meta de la empresa' : $k['referencia'], $k['marco'], $k['responsable'], $k['frecuenciaNombre'],
        ], $t['kpis']);
        $h = $this->hoja($ss, 'Indicadores', ['Perspectiva', 'Área', 'Indicador', 'Valor', 'Unidad', 'Periodo anterior', 'Cambio', 'Meta', 'Alerta', 'Semáforo',
            'Medición', 'Fuente de la meta', 'Marco', 'Responsable', 'Frecuencia'], $filas);
        foreach ($t['kpis'] as $i => $k) {
            $h->getStyle('J'.($i + 2))->getFill()->setFillType('solid')->getStartColor()->setRGB(self::COLOR[$k['semaforo']]);
        }
        $h->getStyle('G2:G'.(count($filas) + 1))->getNumberFormat()->setFormatCode('0.0%');

        // Decisiones sugeridas
        $this->hoja($ss, 'Decisiones sugeridas', ['Reunión', 'Perspectiva', 'Área', 'Indicador', 'Por qué', 'Acción sugerida', 'Responsable'],
            array_map(fn ($x) => [ReglasMetas::NIVELES[$x['nivel']], CatalogoKpi::PERSPECTIVAS[$x['perspectiva']], $this->infoArea($x['area'])['name'],
                $x['titulo'], $x['porque'], $x['accion'], $x['responsable']], $t['decisiones']));

        // Bitácora
        $this->hoja($ss, 'Bitácora de decisiones', ['#', 'Fecha', 'Reunión', 'Perspectiva', 'Área', 'Indicador', 'Valor al decidir', 'Meta', 'Periodo', 'Acción',
            'Responsable', 'Plazo', 'Estado', 'Resultado', 'Valor al cerrar', 'Efecto', 'Decidió', 'Cerró', 'Cerrada el'],
            array_map(fn ($x) => [$x['id'], $x['fecha'], ReglasMetas::NIVELES[$x['nivel']] ?? $x['nivel'], CatalogoKpi::PERSPECTIVAS[$x['perspectiva']] ?? $x['perspectiva'],
                $x['areaNombre'], $x['indicador'], $x['valor'], $x['meta'], $x['periodo'], $x['accion'], $x['responsable'], $x['plazo'],
                $x['estado'].($x['vencida'] ? ' (vencida)' : ''), $x['resultado'], $x['valorCierre'], $x['efecto'], $x['decidioPor'], $x['cerroPor'], $x['cerradaAt']],
                $t['bitacora']));

        // Bodegas (WMS)
        if ($t['bodegas']) {
            $this->hoja($ss, 'Bodegas', ['Bodega', 'Índice (0–100)', 'Indicadores fuera de meta', 'Decisiones sugeridas', 'Decisiones abiertas'],
                array_map(fn ($b) => [$b['nombre'], $b['indice'], $b['rojos'], $b['decisiones'], $b['abiertas']], $t['bodegas']));
        }

        // Datos por área (los mismos indicadores del Centro de Indicadores, con su variación)
        $this->hoja($ss, 'Datos por área', ['Área', 'Indicador', 'Valor', 'Periodo anterior', 'Cambio', 'Meta del área', 'Estado'], $this->datosPorArea($p));

        // Catálogo
        $this->hoja($ss, 'Catálogo', ['Clave', 'Indicador', 'Perspectiva', 'Área', 'Marco', 'Fórmula', 'Fuente de datos', 'Responsable', 'Frecuencia', 'Unidad',
            'Meta', 'Alerta', 'Referencia de mercado'],
            array_map(fn ($k) => [$k['id'], $k['nombre'], $k['perspectivaNombre'], $this->infoArea($k['area'])['name'], $k['marco'], $k['formula'], $k['fuente'],
                $k['responsable'], $k['frecuenciaNombre'], $k['unidad'], ReglasMetas::textoMeta($k), ReglasMetas::textoAlerta($k), $k['mercado']['referencia']],
                $this->catalogo()));

        // Metodología
        $m = $this->hoja($ss, 'Metodología', ['Cómo leer este cuadro de mando'], array_map(fn ($x) => [$x], self::METODOLOGIA));
        $m->getColumnDimension('A')->setAutoSize(false)->setWidth(140);
        $m->getStyle('A2:A'.(count(self::METODOLOGIA) + 1))->getAlignment()->setWrapText(true);

        $ss->setActiveSheetIndex(0);
        ob_start();
        (new Xlsx($ss))->save('php://output');

        return (string) ob_get_clean();
    }

    /** Filas [área, indicador, valor, anterior, cambio, meta, estado] de AreaMetricsServicio para las áreas visibles. */
    protected function datosPorArea(PeriodoServicio $p): array
    {
        $metricas = new AreaMetricsServicio($p->id);
        $vis = $this->areasVisibles() ?? array_keys(config('areas.areas', []));
        $estado = ['ok' => 'En meta', 'warn' => 'Cerca de la meta', 'crit' => 'Lejos de la meta'];
        $filas = [];
        foreach ($vis as $area) {
            if (! AreaMetricsServicio::supports($area)) {
                continue;
            }
            foreach ($metricas->for($area)['kpis'] ?? [] as $k) {
                $filas[] = [$this->infoArea($area)['name'], $k['label'], round((float) $k['value'], 2), $k['prev'] === null ? null : round((float) $k['prev'], 2),
                    $k['delta'] === null ? null : round($k['delta'] / 100, 4), $k['meta'], $estado[$k['status']] ?? ''];
            }
        }

        return $filas;
    }

    protected function hoja(Spreadsheet $ss, string $titulo, array $columnas, array $filas): Worksheet
    {
        $h = $ss->createSheet()->setTitle(mb_substr($titulo, 0, 31));
        $h->fromArray($columnas, null, 'A1');
        if ($filas) {
            // celda_segura: el texto que escribieron los usuarios (acción, resultado…) no se interpreta como fórmula.
            $h->fromArray(array_map(fn ($f) => array_map(fn ($v) => celda_segura($v), array_values($f)), $filas), null, 'A2', true);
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
