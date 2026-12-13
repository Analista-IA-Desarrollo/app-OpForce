<?php

namespace App\Modulos\Indega\Backend\Servicios\Analisis;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Operacion\KitsServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\RelojServicio;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Análisis de la operación leído SOLO de PostgreSQL (sin Firebase): carga los marbetes (incluidos
 * los archivados), armadores, familias y configuración de la bodega, y los pasa por el Motor común
 * (port de analitica-core.ts). Lo usan Analítica, Indicadores, Desempeño, Historial, Reportes y el
 * resumen del portal, así todos dan los mismos números.
 *
 * Carga: una consulta de marbetes del rango [anterior.desde, actual.hasta] (más los no archivados si
 * el periodo es «turno»), los productos con whereIn por lotes, y una consulta para armadores y otra
 * para familias. Nada de consultas por marbete.
 */
class AnalisisServicio
{
    /** Lote de marbetes por consulta de productos. */
    const LOTE = 2000;

    /** Margen para encontrar el marbete anterior de cada armador (transiciones). */
    const MARGEN_TRANSICION = Periodo::DIA;

    /** Categorías de la bitácora (ACTIVITY_CATEGORY de mod-historial.tsx). */
    const CATEGORIAS = [
        'zone_assigned' => 'Asignaciones', 'zone_unassigned' => 'Asignaciones', 'zone_paused' => 'Asignaciones', 'zones_imported' => 'Asignaciones',
        'armador_zona_asignada' => 'Asignaciones', 'armador_zona_desasignada' => 'Asignaciones', 'cycle_started' => 'Asignaciones',
        'cycle_paused' => 'Asignaciones', 'cycle_resumed' => 'Asignaciones', 'cycle_completed' => 'Asignaciones',
        'membrete_created' => 'Marbetes', 'membrete_assigned' => 'Marbetes', 'membrete_claimed' => 'Marbetes', 'membrete_started' => 'Marbetes',
        'membrete_completed' => 'Marbetes', 'membrete_cancelled' => 'Marbetes', 'membrete_product_completed' => 'Marbetes',
        'membrete_product_incident' => 'Marbetes', 'membrete_product_parte' => 'Marbetes', 'membrete_product_incident_resolved' => 'Marbetes',
        'scan_started' => 'Escaneos', 'scan_finished' => 'Escaneos',
        'picking_manual' => 'Picking', 'picking_bulk' => 'Picking', 'pallets_recogidos' => 'Picking', 'membrete_revisado' => 'Picking', 'membrete_complementado' => 'Picking',
        'sap_import' => 'Carga SAP', 'armador_created' => 'Equipo', 'armador_deleted' => 'Equipo', 'prioridad_camion' => 'Despacho', 'senal_perdida' => 'Señal',
    ];

    // ─── Periodos ───────────────────────────────────────────────────────────

    /**
     * Periodo pedido por la pantalla: {id, etiqueta, desde, hasta (ms), soloTurno, porHora}.
     * $desde/$hasta («YYYY-MM-DD») solo cuentan para «rango».
     */
    public function periodo(string $id, ?string $desde, ?string $hasta, Bodega $b, ?int $ahora = null): array
    {
        $id = in_array($id, Periodo::IDS, true) ? $id : '7d';

        return Periodo::resolver($id, $ahora ?? RelojServicio::ahoraMs(), $b->ms('BODE_JORNADAINICIO'),
            [Periodo::msDeFecha($desde), Periodo::msDeFecha($hasta)]);
    }

    public function periodoAnterior(array $p): array
    {
        return Periodo::anterior($p);
    }

    // ─── Análisis ───────────────────────────────────────────────────────────

    /** Solo el periodo pedido (sin comparación). */
    public function analizar(Bodega $b, array $periodo): array
    {
        return Motor::analizar($this->entrada($b, $periodo, false));
    }

    /** {actual, anterior, deltas, hallazgos}. */
    public function analizarConComparacion(Bodega $b, array $periodo): array
    {
        return Motor::analizarConComparacion($this->entrada($b, $periodo, true));
    }

    /** Configuración de análisis de la bodega (cada valor cuenta solo si es número > 0). */
    public function config(Bodega $b): array
    {
        $num = fn ($k) => is_numeric($b->cfg($k)) && $b->cfg($k) > 0 ? Motor::entero((float) $b->cfg($k)) : null;

        return ['metaMin' => $num('metaMinutosZona'), 'metaUndHora' => $num('metaProdHora'), 'costoHoraDefault' => $num('costoHoraDefault'),
            'kitMinutos' => KitsServicio::minutosPorTipo($b)];
    }

    public function bodega(Bodega $b): array
    {
        return ['id' => $b->BODE_ID, 'nombre' => $b->BODE_NOMBRE, 'logoUrl' => $b->BODE_LOGO, 'jornadaActiva' => (bool) $b->BODE_JORNADAACTIVA,
            'jornadaStartedAt' => $b->ms('BODE_JORNADAINICIO')];
    }

    /**
     * Entrada del Motor: marbetes del periodo (y del anterior si $conAnterior), armadores, familias,
     * configuración. $filtro opcional: función sobre el query builder de marbetes (alias m).
     */
    public function entrada(Bodega $b, array $periodo, bool $conAnterior = true, ?callable $filtro = null): array
    {
        $desde = $conAnterior ? min($periodo['desde'], Periodo::anterior($periodo)['desde']) : $periodo['desde'];
        $hasta = $periodo['hasta'];
        $tsDesde = $this->ts($desde);
        $tsHasta = $this->ts($hasta);
        $tsMargen = $this->ts($desde - self::MARGEN_TRANSICION);

        $q = $this->consultaMarbetes($b)->where(function (Builder $w) use ($tsDesde, $tsHasta, $tsMargen, $periodo) {
            $w->whereBetween('m.MARB_FECHACREADO', [$tsDesde, $tsHasta])
                ->orWhereBetween('m.MARB_FINAT', [$tsDesde, $tsHasta])
                ->orWhereBetween('m.MARB_INICIOAT', [$tsMargen, $tsHasta])
                ->orWhereExists(fn (Builder $s) => $s->selectRaw('1')->from('IDG_MARBETES_PRODUCTOS as pe')->whereColumn('pe.MARB_ID', 'm.MARB_ID')
                    ->whereNull('pe.MAPR_QUITADOAT')->whereNull('pe.MAPR_FECHAELIMINADO')
                    ->where(fn (Builder $x) => $x->whereBetween('pe.MAPR_COMPLETADOAT', [$tsDesde, $tsHasta])->orWhereBetween('pe.MAPR_INCIDENCIAAT', [$tsDesde, $tsHasta])));
            if (! empty($periodo['soloTurno'])) {
                $w->orWhere('m.MARB_ARCHIVADO', false);
            }
        });
        if ($filtro) {
            $filtro($q);
        }

        return [
            'marbetes' => $this->conProductos($q->orderBy('m.MARB_ID')->get()->map(fn ($r) => $this->fila($r))->all()),
            'armadores' => $this->armadores($b),
            'familias' => $this->familias($b),
            'periodo' => $periodo,
            'config' => $this->config($b),
            'zona' => Periodo::ZONA,
            // Recupera incidencias reportadas que ya no están en el producto (ver Motor::incidenciasDeBitacora).
            'bitacora' => $this->incidenciasBitacora($b, $tsDesde, $tsHasta),
        ];
    }

    // ─── Bitácora ───────────────────────────────────────────────────────────

    /** Últimos eventos de la bitácora (más reciente primero), con su categoría del Historial. */
    public function eventos(Bodega $b, int $limite = 60, array $excluir = []): array
    {
        $q = DB::table('IDG_BITACORA')->where('BODE_ID', $b->BODE_ID);
        if ($excluir) {
            $q->whereNotIn('BITA_TIPO', $excluir);
        }

        return $q->orderByDesc('BITA_FECHA')->orderByDesc('BITA_ID')->limit(max(1, min(3000, $limite)))
            ->get(['BITA_ID', 'BITA_TIPO', 'BITA_MENSAJE', 'BITA_FAMILIA', 'PERS_ID', 'BITA_PERSONA', 'BITA_CANTIDAD', 'BITA_ACTORNOMBRE',
                DB::raw($this->sqlMs('"BITA_FECHA"').' as fecha_ms')])
            ->map(fn ($r) => [
                'id' => $r->BITA_ID, 'type' => $r->BITA_TIPO, 'categoria' => self::CATEGORIAS[$r->BITA_TIPO] ?? 'Otros', 'message' => $r->BITA_MENSAJE,
                'zoneCode' => $r->BITA_FAMILIA, 'armadorId' => $r->PERS_ID, 'armadorName' => $r->BITA_PERSONA, 'quantity' => $r->BITA_CANTIDAD,
                'actorName' => $r->BITA_ACTORNOMBRE, 'createdAt' => $r->fecha_ms !== null ? (int) $r->fecha_ms : null,
            ])->all();
    }

    // ─── Historial ──────────────────────────────────────────────────────────

    /** {total, jornadas[]} (las $limite más recientes por fin). */
    public function jornadas(Bodega $b, int $limite = 60): array
    {
        $limite = max(1, min(500, $limite));
        $base = $this->sqlJornadas();
        $total = (int) (DB::selectOne("with j as ({$base}) select count(distinct clave) as n from j", [$b->BODE_ID])->n ?? 0);
        $filas = DB::select("with j as ({$base}), top as (select clave from j group by clave order by max(fin) desc limit ?)
            select j.* from j join top using (clave)", [$b->BODE_ID, $limite]);

        return ['total' => $total, 'jornadas' => Historial::agrupar($this->filasJornada($filas))];
    }

    /**
     * Una jornada con su análisis completo: los marbetes terminados de esa jornada pasan por el
     * Motor como si fueran un turno (todo lo de la jornada cuenta). null si la clave no existe.
     */
    public function detalleJornada(Bodega $b, string $clave): ?array
    {
        $base = $this->sqlJornadas();
        $filas = DB::select("with j as ({$base}) select * from j where clave = ?", [$b->BODE_ID, $clave]);
        if (! $filas) {
            return null;
        }
        $resumen = Historial::resumir($clave, $this->filasJornada($filas));
        $ids = array_map(fn ($r) => (int) $r->id, $filas);
        $e = $this->entrada($b, Periodo::completar(['id' => 'rango', 'etiqueta' => $resumen['etiqueta'], 'desde' => $resumen['inicio'], 'hasta' => $resumen['fin']]), false,
            fn (Builder $q) => $q->whereIn('m.MARB_ID', $ids));
        // Todos los marbetes cargados son de la jornada: se analizan como «turno».
        $e['marbetes'] = array_values(array_filter(array_map(fn ($m) => ['archived' => false] + $m, $e['marbetes']), fn ($m) => in_array($m['id'], $ids, true)));
        $e['periodo']['soloTurno'] = true;

        return ['jornada' => $resumen, 'analisis' => Motor::analizar($e)];
    }

    // ─── Reportes ───────────────────────────────────────────────────────────

    /** Modelo de datos de un reporte (Reportes::construir) + las listas para el selector de objetivo. */
    public function reporte(Bodega $b, string $tipo, ?string $objetivo, array $periodo): array
    {
        $tipo = in_array($tipo, Reportes::TIPOS, true) ? $tipo : 'ejecutivo';
        if (in_array($tipo, ['armador', 'familia'], true) && ($objetivo === null || $objetivo === '')) {
            $objetivo = Reportes::TODOS;
        }
        $e = $this->entrada($b, $periodo, true);
        $r = Reportes::construir($tipo, $objetivo, $e, ['empresa' => $b->BODE_NOMBRE, 'logo' => $b->BODE_LOGO, 'ahora' => RelojServicio::ahoraMs()]);
        // Selector: armadores por marbetes del periodo y familias por creados (del análisis general).
        $general = $tipo === 'ejecutivo' || $tipo === 'incidencias' || $objetivo === Reportes::TODOS ? $r['analisis']['actual'] : Motor::analizar(['periodo' => $periodo] + $e);
        $r['objetivos'] = [
            'armadores' => array_map(fn ($f, $i) => ['id' => $f['armador']['id'], 'etiqueta' => ($i + 1).". {$f['armador']['name']} · {$f['marbetes']} marbetes"], $general['porArmador'], array_keys($general['porArmador'])),
            'familias' => array_map(fn ($f) => ['id' => $f['code'], 'etiqueta' => "{$f['code']} · {$f['name']} ({$f['creados']})"], $general['porFamilia']),
        ];
        $r['archivo'] = 'reporte-'.$tipo.($objetivo === Reportes::TODOS ? ($tipo === 'armador' ? '-todos' : '-todas')
            : ($objetivo !== null && in_array($tipo, ['armador', 'familia'], true) ? '-'.Str::slug($r['extras']['nombre'] ?? $objetivo) : ''))
            .'-'.Periodo::fecha(RelojServicio::ahoraMs())->format('Y-m-d').'.html';

        return $r;
    }

    // ─── Carga ──────────────────────────────────────────────────────────────

    /** Epoch ms de una columna timestamp (guardada en la hora de la app). */
    private function sqlMs(string $col): string
    {
        $tz = str_replace("'", '', config('app.timezone') ?: Periodo::ZONA);

        return "(round(extract(epoch from ({$col} at time zone '{$tz}')) * 1000))::bigint";
    }

    /** ms → texto de timestamp en la hora de la app (para comparar contra columnas timestamp sin zona). */
    private function ts(int $ms): string
    {
        $d = Periodo::fecha($ms, config('app.timezone') ?: Periodo::ZONA);

        return $d->format('Y-m-d H:i:s').sprintf('.%03d', (($ms % 1000) + 1000) % 1000);
    }

    private function consultaMarbetes(Bodega $b): Builder
    {
        $ms = fn ($c) => DB::raw($this->sqlMs('m."'.$c.'"')." as \"{$c}\"");

        return DB::table('IDG_MARBETES as m')
            ->leftJoin('IDG_FAMILIAS as f', 'f.FAMI_ID', '=', 'm.FAMI_ID')
            ->leftJoin('IDG_PERSONAL as p', 'p.PERS_ID', '=', 'm.PERS_ID')
            ->leftJoin('TERCEROS as t', 't.TERC_ID', '=', 'p.TERC_ID')
            ->where('m.BODE_ID', $b->BODE_ID)
            ->whereNull('m.MARB_FECHAELIMINADO')
            ->select(['m.MARB_ID', 'm.MARB_CODIGO', 'f.FAMI_CODIGO', 'm.PERS_ID', 't.TERC_NOMBRE', 'm.MARB_ESTADO', 'm.MARB_CAMION', 'm.MARB_RUTA',
                'm.MARB_TOTALUNIDADES', 'm.MARB_KITTIPO', 'm.MARB_KITS',
                // Errores de calidad que encontró otra persona: pallets auditados con error + devoluciones por error de despacho.
                DB::raw('(SELECT COUNT(*) FROM "IDG_AUDITORIAS" a WHERE a."MARB_ID" = m."MARB_ID" AND a."AUDI_RESULTADO" = \'error\' AND a."AUDI_FECHAELIMINADO" IS NULL)'
                    .' + (SELECT COUNT(*) FROM "IDG_DEVOLUCIONES" d WHERE d."MARB_ID" = m."MARB_ID" AND d."DEVO_MOTIVO" = \'error_despacho\' AND d."DEVO_FECHAELIMINADO" IS NULL) as errores'), 'm.MARB_DURACIONMS', 'm.MARB_PAUSAMS', 'm.MARB_PAUSAS', 'm.MARB_ARCHIVADO',
                $ms('MARB_FECHACREADO'), $ms('MARB_INICIOAT'), $ms('MARB_TOMADOAT'), $ms('MARB_FINAT'), $ms('MARB_RECOGIDOAT'), $ms('MARB_REVISADOAT'), $ms('MARB_ARCHIVADOAT')]);
    }

    private function fila(object $r): array
    {
        $n = fn ($v) => $v === null ? null : (int) $v;

        return [
            'id' => (int) $r->MARB_ID,
            'code' => $r->MARB_CODIGO,
            'zonaCode' => $r->FAMI_CODIGO,
            'armadorId' => $n($r->PERS_ID),
            'armadorName' => $r->PERS_ID ? ($r->TERC_NOMBRE ?? 'Sin nombre') : null,
            'status' => $r->MARB_ESTADO,
            'camion' => $r->MARB_CAMION,
            'ruta' => $r->MARB_RUTA,
            'totalUnits' => (int) $r->MARB_TOTALUNIDADES,
            'kitTipo' => $r->MARB_KITTIPO ?? null,
            'kits' => $n($r->MARB_KITS ?? null),
            'erroresCalidad' => (int) ($r->errores ?? 0),
            'createdAt' => $n($r->MARB_FECHACREADO),
            'startedAt' => $n($r->MARB_INICIOAT),
            'claimedAt' => $n($r->MARB_TOMADOAT),
            'finishedAt' => $n($r->MARB_FINAT),
            'durationMs' => $n($r->MARB_DURACIONMS),
            'pauseMs' => (int) $r->MARB_PAUSAMS,
            'pauseCount' => (int) $r->MARB_PAUSAS,
            'recogidoAt' => $n($r->MARB_RECOGIDOAT),
            'revisadoAt' => $n($r->MARB_REVISADOAT),
            'archived' => (bool) $r->MARB_ARCHIVADO,
            'archivedAt' => $n($r->MARB_ARCHIVADOAT),
            'products' => [],
        ];
    }

    /** Agrega los productos vigentes (sin los quitados), por lotes de MARB_ID. */
    private function conProductos(array $marbetes): array
    {
        if (! $marbetes) {
            return [];
        }
        $pos = [];
        foreach ($marbetes as $i => $m) {
            $pos[$m['id']] = $i;
        }
        foreach (array_chunk(array_keys($pos), self::LOTE) as $ids) {
            $filas = DB::table('IDG_MARBETES_PRODUCTOS')->whereIn('MARB_ID', $ids)->whereNull('MAPR_QUITADOAT')->whereNull('MAPR_FECHAELIMINADO')
                ->orderBy('MARB_ID')->orderBy('MAPR_ORDEN')->orderBy('MAPR_ID')
                ->get(['MARB_ID', 'MAPR_CODIGO', 'MAPR_DESCRIPCION', 'MAPR_CANTIDAD', 'MAPR_CANTIDADREAL', 'MAPR_ESTADO', 'MAPR_INCIDENCIANOTA',
                    'MAPR_INCIDENCIARESUELTAPOR', 'MAPR_INCIDENCIARESOLUCION',
                    DB::raw($this->sqlMs('"MAPR_COMPLETADOAT"').' as completado'), DB::raw($this->sqlMs('"MAPR_INCIDENCIAAT"').' as incidencia'), DB::raw($this->sqlMs('"MAPR_INCIDENCIARESUELTAAT"').' as resuelto')]);
            foreach ($filas as $p) {
                $marbetes[$pos[$p->MARB_ID]]['products'][] = [
                    'codigo' => (string) $p->MAPR_CODIGO,
                    'descripcion' => (string) $p->MAPR_DESCRIPCION,
                    'cantidad' => (int) $p->MAPR_CANTIDAD,
                    'cantidadReal' => $p->MAPR_CANTIDADREAL === null ? null : (int) $p->MAPR_CANTIDADREAL,
                    'status' => $p->MAPR_ESTADO ?: 'pending',
                    'completedAt' => $p->completado === null ? null : (int) $p->completado,
                    'incidentAt' => $p->incidencia === null ? null : (int) $p->incidencia,
                    'incidentNote' => $p->MAPR_INCIDENCIANOTA,
                    'incidentResolvedAt' => $p->resuelto === null ? null : (int) $p->resuelto,
                    'incidentResolvedByName' => $p->MAPR_INCIDENCIARESUELTAPOR,
                    'incidentResolutionNote' => $p->MAPR_INCIDENCIARESOLUCION,
                ];
            }
        }

        return $marbetes;
    }

    /** Reportes y respuestas de incidencias en la bitácora del rango (formato ActivityLogEntry). */
    private function incidenciasBitacora(Bodega $b, string $tsDesde, string $tsHasta): array
    {
        return DB::table('IDG_BITACORA')->where('BODE_ID', $b->BODE_ID)
            ->whereIn('BITA_TIPO', ['membrete_product_incident', 'membrete_product_incident_resolved'])
            ->where('BITA_FECHA', '>=', $tsDesde)->where('BITA_FECHA', '<=', $tsHasta)->orderBy('BITA_FECHA')
            ->get(['BITA_TIPO', 'BITA_MENSAJE', 'BITA_FAMILIA', 'BITA_PERSONA', 'BITA_ACTORNOMBRE', DB::raw($this->sqlMs('"BITA_FECHA"').' as fecha')])
            ->map(fn ($r) => ['type' => $r->BITA_TIPO, 'message' => (string) $r->BITA_MENSAJE, 'zoneCode' => $r->BITA_FAMILIA, 'armadorName' => $r->BITA_PERSONA,
                'actorName' => $r->BITA_ACTORNOMBRE, 'createdAt' => (int) $r->fecha])->all();
    }

    /** Armadores (rol armador o vacío), incluidos los retirados para conservar sus nombres. */
    private function armadores(Bodega $b): array
    {
        return DB::table('IDG_PERSONAL as p')->leftJoin('TERCEROS as t', 't.TERC_ID', '=', 'p.TERC_ID')
            ->where('p.BODE_ID', $b->BODE_ID)
            ->where(fn ($w) => $w->whereNull('p.PERS_ROL')->orWhereIn('p.PERS_ROL', ['', 'armador']))
            ->orderBy('p.PERS_ID')
            ->get(['p.PERS_ID', 'p.PERS_COLOR', 'p.PERS_COSTOHORA', 'p.PERS_ACTIVO', 'p.PERS_FECHAELIMINADO', 't.TERC_NOMBRE', 't.TERC_IDENTIFICACION'])
            ->map(fn ($a) => [
                'id' => (int) $a->PERS_ID,
                'name' => $a->TERC_NOMBRE ?? 'Sin nombre',
                'cedula' => $a->TERC_IDENTIFICACION,
                'color' => $a->PERS_COLOR ?: Personal::COLORES[$a->PERS_ID % count(Personal::COLORES)],
                'costPerHour' => is_numeric($a->PERS_COSTOHORA) && $a->PERS_COSTOHORA > 0 ? (float) $a->PERS_COSTOHORA : null,
                'activo' => (bool) $a->PERS_ACTIVO && $a->PERS_FECHAELIMINADO === null,
            ])->all();
    }

    private function familias(Bodega $b): array
    {
        return DB::table('IDG_FAMILIAS')->where('BODE_ID', $b->BODE_ID)->whereNull('FAMI_FECHAELIMINADO')->orderBy('FAMI_CODIGO')
            ->get(['FAMI_ID', 'FAMI_CODIGO', 'FAMI_NOMBRE', 'FAMI_SECTOR', 'FAMI_METAUNDHORA'])
            ->map(fn ($f) => ['id' => (int) $f->FAMI_ID, 'code' => (string) $f->FAMI_CODIGO, 'name' => $f->FAMI_NOMBRE, 'sector' => $f->FAMI_SECTOR,
                'metaUndHora' => is_numeric($f->FAMI_METAUNDHORA) && $f->FAMI_METAUNDHORA > 0 ? (float) $f->FAMI_METAUNDHORA : null])->all();
    }

    /** Marbetes terminados con su clave de jornada y los agregados de sus productos (un solo SELECT). */
    private function sqlJornadas(): string
    {
        $ms = fn ($c) => $this->sqlMs('m."'.$c.'"');

        return 'select m."MARB_ID" as id, m."MARB_ARCHIVADO" as archived, '.$ms('MARB_INICIOAT').' as inicio_ms, '.$ms('MARB_FINAT').' as fin, '
            .'m."MARB_DURACIONMS" as dur, m."MARB_PAUSAMS" as pausa, t."TERC_NOMBRE" as armador, f."FAMI_CODIGO" as zona, '
            .'case when m."MARB_ARCHIVADO" then coalesce('.$ms('MARB_ARCHIVADOAT')."::text, 'dia:' || to_char(m.\"MARB_FINAT\", 'YYYY-MM-DD')) else 'actual' end as clave, "
            .'coalesce(pr.und, 0) as und, coalesce(pr.inc, 0) as inc '
            .'from "IDG_MARBETES" m '
            .'left join "IDG_FAMILIAS" f on f."FAMI_ID" = m."FAMI_ID" '
            .'left join "IDG_PERSONAL" p on p."PERS_ID" = m."PERS_ID" '
            .'left join "TERCEROS" t on t."TERC_ID" = p."TERC_ID" '
            .'left join lateral (select sum(case when q."MAPR_ESTADO" = \'completed\' then coalesce(q."MAPR_CANTIDADREAL", q."MAPR_CANTIDAD") else 0 end) as und, '
            .'sum(case when q."MAPR_ESTADO" = \'incident\' then 1 else 0 end) as inc from "IDG_MARBETES_PRODUCTOS" q '
            .'where q."MARB_ID" = m."MARB_ID" and q."MAPR_QUITADOAT" is null and q."MAPR_FECHAELIMINADO" is null) pr on true '
            .'where m."BODE_ID" = ? and m."MARB_FECHAELIMINADO" is null and m."MARB_ESTADO" = \'completed\' and m."MARB_FINAT" is not null';
    }

    private function filasJornada(array $filas): array
    {
        return array_map(fn ($r) => [
            'id' => (int) $r->id, 'clave' => (string) $r->clave, 'archived' => (bool) $r->archived,
            'startedAt' => $r->inicio_ms === null ? null : (int) $r->inicio_ms, 'finishedAt' => (int) $r->fin,
            'durationMs' => $r->dur === null ? null : (int) $r->dur, 'pauseMs' => (int) $r->pausa,
            'unidades' => (int) $r->und, 'incidencias' => (int) $r->inc, 'armadorName' => $r->armador, 'zonaCode' => $r->zona,
        ], $filas);
    }
}
