<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Auditoria;
use App\Modulos\Indega\Backend\Modelos\Bitacora as Registro;
use App\Modulos\Indega\Backend\Modelos\Bloqueo;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Cita;
use App\Modulos\Indega\Backend\Modelos\Devolucion;
use App\Modulos\Indega\Backend\Modelos\EventoPorteria;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Despacho\MuelleT2Servicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\AsignacionTareasServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\PlanArmadoServicio;
use Illuminate\Support\Collection;

/**
 * Fotografía del estado de la operación para las pantallas (lo que antes llegaba por los
 * onSnapshot de Firestore). Usa los mismos nombres de campo de la app original.
 */
class EstadoServicio
{
    public function __construct(protected EstadisticasArmadorServicio $stats, protected MarbetesServicio $marbetes) {}

    /** Configuración y jornada de la bodega (lo que necesitan todas las pantallas). */
    public function bodega(Bodega $b): array
    {
        return [
            'id' => $b->BODE_ID,
            'name' => $b->BODE_NOMBRE,
            'logoUrl' => $b->BODE_LOGO,
            'jornadaActiva' => (bool) $b->BODE_JORNADAACTIVA,
            'jornadaStartedAt' => $b->ms('BODE_JORNADAINICIO'),
            'jornadaPausedAt' => $b->ms('BODE_JORNADAPAUSA'),
            'jornadaShiftInicio' => $b->BODE_TURNOINICIO,
            'jornadaShiftFin' => $b->BODE_TURNOFIN,
            'turnos' => [
                ['id' => 'manana', 'label' => 'Mañana', 'inicio' => $b->cfg('turnoMananaInicio', '06:00'), 'fin' => $b->cfg('turnoMananaFin', '14:00')],
                ['id' => 'tarde', 'label' => 'Tarde', 'inicio' => $b->cfg('turnoTardeInicio', '14:00'), 'fin' => $b->cfg('turnoTardeFin', '22:00')],
                ['id' => 'noche', 'label' => 'Noche', 'inicio' => $b->cfg('turnoNocheInicio', '22:00'), 'fin' => $b->cfg('turnoNocheFin', '06:00')],
            ],
            'almuerzo' => $b->almuerzo(),
            'pausaMotivos' => $b->motivosPausa(),
            'incidenciaMotivos' => $b->motivosIncidencia(),
            'skusPrioritarios' => $b->cfg('skusPrioritarios', []) ?: [],
            'escaneoPicking' => EscaneoPickingServicio::modo($b),
            'metaProdHora' => $b->cfg('metaProdHora'),
            'metaMinutosZona' => $b->cfg('metaMinutosZona'),
            'vencida' => app(JornadasServicio::class)->vencida($b),
            'kitTipos' => array_map(fn ($k) => ['id' => $k['id'], 'nombre' => $k['nombre'], 'minutos' => $k['minutos']], KitsServicio::tipos($b)),
        ];
    }

    /** Todo el turno para el panel del administrador / supervisor. */
    public function panel(Bodega $b): array
    {
        $familias = $b->familias()->orderBy('FAMI_CODIGO')->get();
        $marbetes = Marbete::with(Marbete::PARA_VISTA)->where('BODE_ID', $b->BODE_ID)->delTurno()->orderBy('MARB_CODIGO')->get();
        $personal = Personal::with(['tercero', 'familia'])->where('BODE_ID', $b->BODE_ID)->where('PERS_ACTIVO', true)->get()->sortBy('nombre')->values();
        $regla = TiempoEsperadoServicio::deBodega($b, $familias);
        $now = RelojServicio::ahoraMs();
        $armadores = $personal->filter->esArmador();

        return [
            'ahora' => $now,
            'bodega' => $this->bodega($b),
            'regla' => $regla->paraVista(),
            'familias' => $familias->map->paraVista()->values(),
            'marbetes' => $marbetes->map->paraVista()->values(),
            'personal' => $personal->map->paraVista()->values(),
            // Contador, auditor, retornos, montacarguista y patinador: sus acciones del día, para ubicarlos en la ciudad.
            'actividad' => (object) app(ActividadPisoServicio::class)->deHoy($b, $personal),
            // Contador, patinador y montacarguista: conteos y tareas de mover del turno, y lo que tienen asignado.
            'tareasTurno' => (object) app(AsignacionTareasServicio::class)->resumen($b),
            'ranking' => $this->stats->ranking($armadores, $marbetes, $now, $regla),
            'bitacora' => Registro::where('BODE_ID', $b->BODE_ID)->orderByDesc('BITA_FECHA')->limit(60)->get()->map->paraVista(),
            'operacion' => $this->operacion($b, $marbetes),
            // Muelle por andén según el Cargue T2 del día (muelle-t2.ts): Operación en vivo › Despacho.
            'muelleT2' => MuelleT2Servicio::calcular(ColaT2Servicio::contexto()['plan'] ?? null, $marbetes, ColaT2Servicio::prioridades($b->BODE_ID)),
        ];
    }

    /**
     * Resumen del día completo para Operación en vivo y el supervisor: patio, puertas, citas, bloqueos,
     * auditorías, manifiestos, devoluciones y portería (solo conteos: el detalle está en cada pantalla).
     */
    public function operacion(Bodega $b, ?Collection $marbetes = null): array
    {
        $hoy = now()->toDateString();
        $alerta = (int) ConfiguracionServicio::param($b, 'patioAlertaMin');
        $patio = Cita::where('BODE_ID', $b->BODE_ID)->where('CITA_ESTADO', 'en_patio')->get(['CITA_LLEGADAAT']);
        $marbetes ??= Marbete::where('BODE_ID', $b->BODE_ID)->delTurno()->where('MARB_ESTADO', 'completed')->where('MARB_AUDITAR', true)->get(['MARB_ID', 'MARB_ESTADO', 'MARB_AUDITAR']);
        $muestra = $marbetes->where('MARB_ESTADO', 'completed')->where('MARB_AUDITAR', true)->pluck('MARB_ID');
        $auditados = $muestra->isEmpty() ? collect() : Auditoria::whereIn('MARB_ID', $muestra)->pluck('MARB_ID')->unique();

        return [
            'patio' => $patio->count(),
            'patioAlerta' => $patio->filter(fn ($c) => $c->CITA_LLEGADAAT && $c->CITA_LLEGADAAT->diffInMinutes(now()) > $alerta)->count(),
            'enPuerta' => Cita::where('BODE_ID', $b->BODE_ID)->where('CITA_ESTADO', 'en_puerta')->count(),
            'citasPorLlegar' => Cita::where('BODE_ID', $b->BODE_ID)->whereDate('CITA_FECHA', $hoy)->whereIn('CITA_ESTADO', ['programada', 'confirmada'])->count(),
            'bloqueos' => Bloqueo::where('BODE_ID', $b->BODE_ID)->whereNull('BLOQ_HASTA')->count(),
            'porAuditar' => $muestra->diff($auditados)->count(),
            'auditoriaErrores' => Auditoria::where('BODE_ID', $b->BODE_ID)->where('AUDI_RESULTADO', 'error')->whereNull('AUDI_CORREGIDOAT')->where('AUDI_FECHA', '>=', now()->subDay())->count(),
            'manifiestosAbiertos' => Manifiesto::where('BODE_ID', $b->BODE_ID)->whereIn('MANI_ESTADO', ['generado', 'cargando'])->where('MANI_FECHACREADO', '>=', now()->subHours(36))->count(),
            'devolucionesPorClasificar' => Devolucion::where('BODE_ID', $b->BODE_ID)->whereNull('DEVO_CLASIFICACION')->where('DEVO_FECHA', '>=', now()->subDays(7))->count(),
            'porteriaExcepciones' => EventoPorteria::where('BODE_ID', $b->BODE_ID)->where('PORT_ESTADO', 'excepcion')->where('PORT_FECHA', '>=', now()->subDays(2))->count(),
        ];
    }

    /** Lo que ve el armador en su celular: su familia, su cola, su marbete en curso y sus indicadores. */
    public function armador(Personal $a): array
    {
        $b = $a->bodega;
        $familias = $b->familias()->orderBy('FAMI_CODIGO')->get();
        $regla = TiempoEsperadoServicio::deBodega($b, $familias);
        $now = RelojServicio::ahoraMs();

        $deTurno = Marbete::with(Marbete::PARA_VISTA)->where('BODE_ID', $b->BODE_ID)->delTurno()
            ->where(fn ($q) => $q->where('PERS_ID', $a->PERS_ID)->orWhere('FAMI_ID', $a->FAMI_ID ?? 0))->orderBy('MARB_CODIGO')->get();
        $activo = $deTurno->first(fn ($m) => (int) $m->PERS_ID === (int) $a->PERS_ID && $m->MARB_ESTADO === 'active');

        // Estado de cada familia en el mapa del armador (solo de la suya se cuenta la cola).
        $conteo = Marbete::where('BODE_ID', $b->BODE_ID)->delTurno()->selectRaw('"FAMI_ID", "MARB_ESTADO", count(*) as n')->groupBy('FAMI_ID', 'MARB_ESTADO')->get()->groupBy('FAMI_ID');

        $armadores = Personal::with('tercero')->where('BODE_ID', $b->BODE_ID)->where('PERS_ACTIVO', true)->armadores()->get();
        $todos = Marbete::with(['productos', 'familia'])->where('BODE_ID', $b->BODE_ID)->delTurno()->whereNotNull('PERS_ID')->get();
        // Sus marbetes: los del turno (ya cargados en $todos) y los archivados sin productos (rendimiento).
        $mios = EstadisticasArmadorServicio::marbetesDe($a, $todos);

        // Veces que usó cada motivo de pausa en el turno: una sola pasada (antes, una consulta por motivo).
        $usos = MarbetesServicio::contarUsosMotivos($mios->filter(fn ($m) => ! $m->MARB_ARCHIVADO));
        foreach ($b->motivosPausa() as $mot) {
            $usos[$mot['id']] ??= 0;
        }

        return [
            'ahora' => $now,
            'yo' => $a->paraVista(),
            'bodega' => $this->bodega($b),
            'regla' => $regla->paraVista(),
            'familias' => $familias->map(function ($f) use ($conteo) {
                $c = ($conteo[$f->FAMI_ID] ?? collect())->pluck('n', 'MARB_ESTADO');

                return ['id' => $f->FAMI_ID, 'code' => $f->FAMI_CODIGO, 'name' => $f->FAMI_NOMBRE, 'sector' => $f->FAMI_SECTOR, 'prioridad' => $f->FAMI_PRIORIDAD,
                    'avgMinutes' => $f->FAMI_PROMEDIOMIN, 'incidentNote' => $f->FAMI_INCIDENCIANOTA,
                    'cola' => (int) ($c['pending'] ?? 0), 'activos' => (int) ($c['active'] ?? 0), 'hechos' => (int) ($c['completed'] ?? 0)];
            })->values(),
            // Los terminados o cancelados van sin productos: el celular no los muestra y pesaban la mitad del estado.
            'marbetes' => $deTurno->map(fn ($m) => $m->paraVista(! in_array($m->MARB_ESTADO, ['completed', 'cancelled'], true)))->values(),
            'activoId' => $activo?->MARB_ID,
            // EAN del maestro por SKU de sus marbetes: el celular valida el escaneo al instante (también sin señal).
            'eans' => (object) EscaneoPickingServicio::eans($b->BODE_ID, $deTurno->flatMap(fn ($m) => $m->relationLoaded('productos') ? $m->productos->pluck('MAPR_CODIGO') : [])->all()),
            // Plan por capas del marbete en curso (mismo orden de productos que en 'marbetes').
            'plan' => $activo ? PlanArmadoServicio::paraVista($activo->productos->map->paraVista()->values()->all(), PlanArmadoServicio::opciones($b, $activo->productos->pluck('MAPR_CODIGO')->all())) : null,
            'usosMotivo' => (object) $usos,
            'stats' => $this->stats->calcular($a, $mios, $now, $regla),
            'ranking' => $this->stats->ranking($armadores, $todos, $now, $regla),
            'historial' => $mios->where('MARB_ESTADO', 'completed')->sortByDesc(fn ($m) => $m->ms('MARB_FINAT'))->take(30)
                ->map(fn ($m) => ['code' => $m->MARB_CODIGO, 'zona' => $m->familia?->FAMI_CODIGO, 'finishedAt' => $m->ms('MARB_FINAT'),
                    'min' => EstadisticasArmadorServicio::efectivoMs($m, $now) / 60000, 'unidades' => (int) $m->MARB_TOTALUNIDADES,
                    'esperado' => $regla->minutosDe((int) $m->MARB_TOTALUNIDADES, $m->familia?->FAMI_CODIGO, $m->MARB_KITTIPO, $m->MARB_KITS)])->values(),
        ];
    }

    /**
     * Lo que ven el supervisor y el patinador en su celular: las familias (el supervisor solo las
     * suyas si el administrador se las limitó), los marbetes del turno, el equipo y sus indicadores.
     */
    public function piso(Personal $yo): array
    {
        $b = $yo->bodega;
        $todas = $b->familias()->orderBy('FAMI_CODIGO')->get();
        $limite = $yo->PERS_ROL === 'supervisor' ? array_filter($yo->PERS_FAMILIASSUPERVISA ?? []) : [];
        $familias = $limite ? $todas->filter(fn ($f) => in_array($f->FAMI_CODIGO, $limite, true))->values() : $todas;
        $regla = TiempoEsperadoServicio::deBodega($b, $todas);
        $now = RelojServicio::ahoraMs();
        $marbetes = Marbete::with(Marbete::PARA_VISTA)
            ->where('BODE_ID', $b->BODE_ID)->delTurno()->where('MARB_ESTADO', '!=', 'cancelled')->orderBy('MARB_CODIGO')->get();
        $personal = Personal::with(['tercero', 'familia'])->where('BODE_ID', $b->BODE_ID)->where('PERS_ACTIVO', true)->get()->sortBy('nombre')->values();
        $armadores = $personal->filter->esArmador()->values();

        return [
            'ahora' => $now,
            'yo' => $yo->paraVista(),
            'bodega' => $this->bodega($b),
            'regla' => $regla->paraVista(),
            'familias' => $familias->map->paraVista()->values(),
            'todasLasFamilias' => $todas->map(fn ($f) => ['id' => $f->FAMI_ID, 'code' => $f->FAMI_CODIGO, 'name' => $f->FAMI_NOMBRE])->values(),
            'limitado' => (bool) $limite,
            'marbetes' => $marbetes->map->paraVista()->values(),
            'armadores' => $armadores->map->paraVista()->values(),
            'ranking' => $yo->PERS_ROL === 'supervisor' ? $this->stats->ranking($armadores, $marbetes, $now, $regla) : [],
            'operacion' => $this->operacion($b, $marbetes),
        ];
    }
}
