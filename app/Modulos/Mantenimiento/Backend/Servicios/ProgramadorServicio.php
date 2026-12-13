<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\MantenimientoInsumo;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use App\Modulos\Mantenimiento\Backend\Modelos\Lectura;
use App\Modulos\Mantenimiento\Backend\Modelos\Plan;
use App\Modulos\Mantenimiento\Backend\Modelos\Programacion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * El «ingeniero de mantenimiento» de cada equipo:
 *  - recalcular(): estado de cada rutina por horas, km o días (lo que ocurra primero),
 *    con aviso de «Próximo», fecha de vencimiento estimada por el uso promedio diario
 *    y SIN DATOS cuando no hay lectura ni base;
 *  - generarOts(): crea la OT preventiva de lo vencido o próximo (una sola OT abierta
 *    por rutina y equipo; idempotente);
 *  - cerrarOt(): registra la lectura, reinicia el conteo de la rutina, actualiza las
 *    fechas de mantenimiento y el estado operativo del equipo.
 */
class ProgramadorServicio
{
    public const SISTEMA = 'SISTEMA';

    /**
     * @return array{equipos:int, programaciones:int, estados:array<string,int>}
     */
    public static function recalcular(?int $acfiId = null): array
    {
        $r = ['equipos' => 0, 'programaciones' => 0, 'estados' => array_fill_keys(Programacion::ESTADOS, 0)];
        // Los equipos de TI no se programan aquí: su mantenimiento es de Tecnología › Infraestructura (INFRA_MANTENIMIENTOS).
        $ids = $acfiId !== null ? [$acfiId]
            : Plan::query()->whereNotNull('ACFI_ID')->where('MTPL_ACTIVO', true)
                ->whereIn('ACFI_ID', EquiposServicio::sinTecnologia(DB::table('ACTIVOS_FICHAS'))->select('ACFI_ID'))->distinct()->pluck('ACFI_ID')->all();

        foreach ($ids as $id) {
            $f = ActivoFicha::query()->find($id);
            if (! $f) {
                continue;
            }
            $r['equipos']++;
            foreach (static::recalcularEquipo($f) as $estado) {
                $r['programaciones']++;
                $r['estados'][$estado] = ($r['estados'][$estado] ?? 0) + 1;
            }
        }

        return $r;
    }

    /** @return string[] estados calculados */
    protected static function recalcularEquipo(ActivoFicha $f): array
    {
        $planes = Plan::query()->where('ACFI_ID', $f->ACFI_ID)->where('MTPL_ACTIVO', true)->get()->keyBy('MTPL_ID');
        $progs = Programacion::query()->where('ACFI_ID', $f->ACFI_ID)->get()->keyBy('MTPL_ID');
        $hoy = static::hoy();
        foreach ($planes as $pid => $plan) {
            if (! $progs->has($pid)) {
                $base = $plan->MTPL_FECHACREADO ? Carbon::parse($plan->MTPL_FECHACREADO)->startOfDay() : $hoy;
                $progs[$pid] = Programacion::query()->create(['ACFI_ID' => $f->ACFI_ID, 'MTPL_ID' => $pid,
                    'MTPR_ULTIMAFECHA' => $base->toDateString(), 'MTPR_ULTIMALECTURA' => $f->ACFI_LECTURAACTUAL, 'MTPR_ESTADO' => 'SIN DATOS']);
            }
        }

        $ctx = [
            'medidor' => EquiposServicio::medidor($f),
            'actual' => $f->ACFI_LECTURAACTUAL !== null ? (float) $f->ACFI_LECTURAACTUAL : null,
            'fechaLectura' => $f->ACFI_FECHALECTURA ? Carbon::parse($f->ACFI_FECHALECTURA) : null,
            'promedio' => null,
            'hoy' => $hoy,
        ];
        if ($ctx['actual'] !== null) {
            $ctx['promedio'] = LecturasServicio::promedioDiario($f->ACFI_ID);
        }

        $estados = [];
        $proximas = [];
        foreach ($progs as $pid => $prog) {
            $plan = $planes[$pid] ?? null;
            if (! $plan) {
                continue; // rutina inactiva o borrada: se conserva su historia sin calcular
            }
            if ($prog->ORTR_ID && ! OrdenTrabajo::query()->abiertas()->where('ORTR_ID', $prog->ORTR_ID)->exists()) {
                $prog->ORTR_ID = null;
            }
            $prog->fill(static::calcular($plan, $prog, $ctx, $f->ACFI_ID));
            $prog->MTPR_CALCULADO = now();
            $prog->save();
            $estados[] = $prog->MTPR_ESTADO;
            if ($prog->MTPR_PROXIMAFECHA) {
                $proximas[] = $prog->MTPR_PROXIMAFECHA->toDateString();
            }
        }
        if ($planes->isNotEmpty()) {
            DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $f->ACFI_ID)->update(['ACFI_FECHASIGUIENTEMTTO' => $proximas ? min($proximas) : null]);
        }

        return $estados;
    }

    /** Cálculo puro del estado de una rutina (sin guardar). */
    public static function calcular(Plan $plan, Programacion $prog, array $ctx, int $acfiId): array
    {
        $hoy = $ctx['hoy'] ?? static::hoy();
        $pct = (float) config('mantenimiento.aviso_porcentaje', 10);
        $crit = []; // [estado, porcentaje, fecha (Carbon|null), estimada, disparador]
        $out = ['MTPR_PROXIMAFECHA' => null, 'MTPR_PROXIMALECTURA' => null, 'MTPR_FALTALECTURA' => null, 'MTPR_FALTADIAS' => null,
            'MTPR_ESTIMADA' => false, 'MTPR_DISPARADOR' => null, 'MTPR_PORCENTAJE' => null, 'MTPR_ESTADO' => 'SIN DATOS'];

        // Días
        if ($plan->MTPL_CADADIAS && $prog->MTPR_ULTIMAFECHA) {
            $cada = (int) $plan->MTPL_CADADIAS;
            $prox = $prog->MTPR_ULTIMAFECHA->copy()->startOfDay()->addDays($cada);
            $falta = (int) $hoy->diffInDays($prox, false);
            $aviso = $plan->MTPL_AVISODIAS ?? max(1, (int) round($cada * $pct / 100));
            $crit[] = [static::estadoPor($falta, $aviso), ($cada - $falta) / $cada * 100, $prox, false, 'DIAS'];
        }

        // Horas o km (según el medidor del equipo)
        $m = $ctx['medidor'] ?? 'NINGUNO';
        $cadaM = $m === 'HORAS' ? $plan->MTPL_CADAHORAS : ($m === 'KM' ? $plan->MTPL_CADAKM : null);
        if ($cadaM && $ctx['actual'] !== null) {
            $base = $prog->MTPR_ULTIMALECTURA;
            if ($base === null) {
                // Sin lectura en el último mantenimiento: se cuenta desde la primera lectura posterior.
                $base = Lectura::query()->validas()->where('ACFI_ID', $acfiId)->where('MTLE_UNIDAD', $m)
                    ->when($prog->MTPR_ULTIMAFECHA, fn ($q) => $q->where('MTLE_FECHA', '>=', $prog->MTPR_ULTIMAFECHA))
                    ->orderBy('MTLE_FECHA')->value('MTLE_VALOR') ?? $ctx['actual'];
                $out['MTPR_ULTIMALECTURA'] = $base = (float) $base;
            }
            $cadaM = (float) $cadaM;
            $proxL = $base + $cadaM;
            $faltaL = round($proxL - $ctx['actual'], 2);
            $avisoM = ($m === 'HORAS' ? $plan->MTPL_AVISOHORAS : $plan->MTPL_AVISOKM) ?? round($cadaM * $pct / 100, 2);
            $fechaEst = null;
            if (! empty($ctx['promedio']) && $ctx['promedio'] > 0) {
                $desde = $ctx['fechaLectura'] ?? $hoy;
                $fechaEst = $desde->copy()->startOfDay()->addDays((int) floor($faltaL / $ctx['promedio']));
                // Si la última lectura es vieja, la estimación podría caer en el pasado aunque el medidor
                // aún no llegue: en ese caso se estima desde hoy (no se marca vencido por una estimación).
                if ($faltaL > 0 && $fechaEst->lessThan($hoy->copy()->startOfDay())) {
                    $fechaEst = $hoy->copy()->startOfDay()->addDays((int) floor($faltaL / $ctx['promedio']));
                }
            }
            $out['MTPR_PROXIMALECTURA'] = round($proxL, 2);
            $out['MTPR_FALTALECTURA'] = $faltaL;
            $crit[] = [static::estadoPor($faltaL, (float) $avisoM), ($ctx['actual'] - $base) / $cadaM * 100, $fechaEst, $fechaEst !== null, $m];
        }

        if (! $crit) {
            return $out;
        }
        $orden = ['VENCIDO' => 3, 'PROXIMO' => 2, 'AL DIA' => 1];
        usort($crit, fn ($a, $b) => [$orden[$b[0]], $b[1]] <=> [$orden[$a[0]], $a[1]]);
        $out['MTPR_ESTADO'] = $crit[0][0];
        $out['MTPR_DISPARADOR'] = $crit[0][4];
        $out['MTPR_PORCENTAJE'] = round(max(0, min(999, max(array_column($crit, 1)))), 2);
        $conFecha = array_values(array_filter($crit, fn ($c) => $c[2] !== null));
        if ($conFecha) {
            usort($conFecha, fn ($a, $b) => $a[2] <=> $b[2]);
            $out['MTPR_PROXIMAFECHA'] = $conFecha[0][2]->toDateString();
            $out['MTPR_ESTIMADA'] = $conFecha[0][3];
            $out['MTPR_FALTADIAS'] = (int) $hoy->diffInDays($conFecha[0][2], false);
        }

        return $out;
    }

    protected static function estadoPor(float $falta, float $aviso): string
    {
        return $falta <= 0 ? 'VENCIDO' : ($falta <= $aviso ? 'PROXIMO' : 'AL DIA');
    }

    /**
     * Crea la OT preventiva de cada rutina VENCIDA o PRÓXIMA que no tenga una abierta.
     *
     * @return array{creadas: array<int,array>, omitidas:int}
     */
    public static function generarOts(): array
    {
        $r = ['creadas' => [], 'omitidas' => 0];
        $progs = Programacion::query()
            ->whereIn('MTPR_ESTADO', ['VENCIDO', 'PROXIMO'])
            ->whereHas('plan', fn ($q) => $q->where('MTPL_ACTIVO', true))
            ->whereHas('equipo', fn ($q) => EquiposServicio::sinTecnologia($q->where('ACFI_ESTADO', '<>', 'BAJA')))
            ->with(['plan', 'equipo'])->orderBy('MTPR_ID')->get();

        foreach ($progs as $prog) {
            $ot = DB::transaction(function () use ($prog) {
                $p = Programacion::query()->lockForUpdate()->find($prog->MTPR_ID);
                if ($p->ORTR_ID && OrdenTrabajo::query()->abiertas()->where('ORTR_ID', $p->ORTR_ID)->exists()) {
                    return null;
                }
                $abierta = OrdenTrabajo::query()->abiertas()->where('ORTR_ORIGEN', 'PLAN')->where('ORTR_ORIGENID', $p->MTPR_ID)->value('ORTR_ID');
                if ($abierta) {
                    $p->forceFill(['ORTR_ID' => $abierta])->save();

                    return null;
                }
                $ot = static::crearOtPreventiva($p, $prog->plan, $prog->equipo);
                $p->forceFill(['ORTR_ID' => $ot->ORTR_ID])->save();

                return $ot;
            });
            if (! $ot) {
                $r['omitidas']++;

                continue;
            }
            $r['creadas'][] = [
                'ortr_id' => $ot->ORTR_ID, 'acfi_id' => $prog->ACFI_ID, 'codigo' => $prog->equipo->ACFI_CODIGO,
                'equipo' => $prog->equipo->ACFI_DESCRIPCION, 'plan' => $prog->plan->MTPL_NOMBRE, 'estado' => $prog->MTPR_ESTADO,
                'fecha' => $ot->ORTR_FECHAESTIMADA, 'falta' => static::textoFalta($prog),
            ];
        }

        return $r;
    }

    protected static function crearOtPreventiva(Programacion $p, Plan $plan, ActivoFicha $f): OrdenTrabajo
    {
        $fecha = $p->MTPR_PROXIMAFECHA && $p->MTPR_PROXIMAFECHA->gte(static::hoy()) ? $p->MTPR_PROXIMAFECHA : static::hoy();
        $tipo = in_array($plan->MTPL_TIPO, ['INSPECCION', 'LEGAL'], true) ? $plan->MTPL_TIPO : 'PREVENTIVO';
        $ot = new OrdenTrabajo;
        $ot->forceFill([
            'ORTR_DESCRIPCION' => mb_substr($plan->MTPL_NOMBRE.' — '.$f->ACFI_CODIGO.' '.$f->ACFI_DESCRIPCION.'. '.static::textoFalta($p).'.', 0, 1000),
            'ORTR_FECHAESTIMADA' => $fecha->toDateString(),
            'ORTR_ESTADO' => 'EN PROCESO',
            'ACFI_ID' => $f->ACFI_ID,
            'ORTR_TIPO' => $tipo,
            'MTPL_ID' => $plan->MTPL_ID,
            'ORTR_ORIGEN' => 'PLAN',
            'ORTR_ORIGENID' => $p->MTPR_ID,
            'ORTR_PRIORIDAD' => $p->MTPR_ESTADO === 'VENCIDO' ? 'ALTA' : ($plan->MTPL_PRIORIDAD ?: 'MEDIA'),
            'ORTR_CHECKLIST' => array_map(fn ($t) => ['tarea' => (string) $t, 'hecho' => false], $plan->MTPL_TAREAS ?? []),
            'ORTR_OBSERVACIONES' => 'Generada por el plan de mantenimiento',
            'ORTR_CREADOPOR' => static::SISTEMA,
        ]);
        $ot->save();
        foreach ($plan->MTPL_REPUESTOS ?? [] as $rep) {
            $desc = trim((string) ($rep['descripcion'] ?? ''));
            if ($desc === '') {
                continue;
            }
            $i = new MantenimientoInsumo;
            $i->forceFill([
                'MAIN_DESCRIPCION' => mb_substr(mb_strtoupper($desc), 0, 300),
                'MAIN_MARCA' => 'POR DEFINIR',
                'MAIN_CANTIDAD' => max(1, (int) ceil((float) ($rep['cantidad'] ?? 1))),
                'MAIN_UNIDADMEDIDA' => mb_substr(mb_strtoupper((string) ($rep['unidad'] ?? 'UND')), 0, 10),
                'ORTR_ID' => $ot->ORTR_ID,
                'MAIN_OBSERVACIONES' => 'Sugerido por el plan',
                'MAIN_CREADOPOR' => static::SISTEMA,
            ])->save();
        }

        return $ot;
    }

    /**
     * Crea una OT de mantenimiento (correctiva, inspección, manual…). Idempotente por
     * origen + origen_id: si ya existe una OT de ese origen, la devuelve.
     *
     * $datos: acfi_id (obligatorio), descripcion, tipo (CORRECTIVO), origen (MANUAL), origen_id, prioridad,
     *         fecha_estimada (hoy), falla, mtpl_id, terc_id, tecnico, estado_operativo (cambia el del equipo),
     *         checklist [texto], creado_por.
     */
    public static function crearOt(array $datos): OrdenTrabajo
    {
        $origen = strtoupper($datos['origen'] ?? 'MANUAL');
        $origenId = $datos['origen_id'] ?? null;
        if ($origenId !== null) {
            $ya = OrdenTrabajo::query()->where('ORTR_ORIGEN', $origen)->where('ORTR_ORIGENID', $origenId)->where('ACFI_ID', $datos['acfi_id'])->first();
            if ($ya) {
                return $ya;
            }
        }

        return DB::transaction(function () use ($datos, $origen, $origenId) {
            $ot = new OrdenTrabajo;
            $ot->forceFill(array_filter([
                'ORTR_DESCRIPCION' => mb_substr((string) ($datos['descripcion'] ?? 'Mantenimiento'), 0, 1000),
                'ORTR_FECHAESTIMADA' => LecturasServicio::fecha($datos['fecha_estimada'] ?? null)?->toDateString() ?? static::hoy()->toDateString(),
                'ORTR_ESTADO' => 'EN PROCESO',
                'ACFI_ID' => (int) $datos['acfi_id'],
                'ORTR_TIPO' => strtoupper($datos['tipo'] ?? 'CORRECTIVO'),
                'MTPL_ID' => $datos['mtpl_id'] ?? null,
                'ORTR_ORIGEN' => $origen,
                'ORTR_ORIGENID' => $origenId,
                'ORTR_PRIORIDAD' => strtoupper($datos['prioridad'] ?? 'MEDIA'),
                'ORTR_FALLA' => $datos['falla'] ?? null,
                'ORTR_TECNICO' => $datos['tecnico'] ?? null,
                'TERC_ID' => $datos['terc_id'] ?? null,
                'ORTR_CHECKLIST' => isset($datos['checklist']) ? array_map(fn ($t) => ['tarea' => (string) $t, 'hecho' => false], (array) $datos['checklist']) : null,
                'ORTR_CREADOPOR' => $datos['creado_por'] ?? (auth()->user()->username ?? static::SISTEMA),
            ], fn ($v) => $v !== null));
            $ot->save();
            if (! empty($datos['estado_operativo'])) {
                EquiposServicio::cambiarEstado((int) $datos['acfi_id'], $datos['estado_operativo']);
            }

            return $ot;
        });
    }

    /**
     * Cierra una OT de mantenimiento.
     *
     * $datos: fecha (ahora), lectura, checklist [{tarea, hecho}], tecnico, terc_id, costo_mano_obra, horas_parada,
     *         falla, observaciones, estado_operativo (OPERATIVO), planes [MTPL_ID extra que también quedan hechos],
     *         insumos [[id?, descripcion, cantidad, unidad, valor_unitario, marca, prod_id, cpro_id]] (si viene,
     *         reemplaza los insumos sin compra de la OT).
     */
    public static function cerrarOt(OrdenTrabajo $ot, array $datos): void
    {
        $fecha = LecturasServicio::fecha($datos['fecha'] ?? null) ?? now();
        $lectura = LecturasServicio::numero($datos['lectura'] ?? null);

        DB::transaction(function () use ($ot, $datos, $fecha, &$lectura) {
            if ($lectura !== null) {
                $l = LecturasServicio::registrar($ot->ACFI_ID, $lectura, $fecha, 'OT', $ot->ORTR_ID, null, ['confirmada' => true, 'recalcular' => false]);
                if (! $l) {
                    $lectura = null; // el equipo no lleva medidor o el valor no sirve
                }
            }
            $ot->forceFill(array_filter([
                'ORTR_FECHACIERRE' => $fecha,
                'ORTR_FECHAEJECUCION' => $ot->ORTR_FECHAEJECUCION ?: $fecha->toDateString(),
                'ORTR_LECTURA' => $lectura,
                'ORTR_CHECKLIST' => $datos['checklist'] ?? null,
                'ORTR_TECNICO' => $datos['tecnico'] ?? null,
                'TERC_ID' => $datos['terc_id'] ?? null,
                'ORTR_COSTOMANOOBRA' => isset($datos['costo_mano_obra']) ? LecturasServicio::numero($datos['costo_mano_obra']) : null,
                'ORTR_HORASPARADA' => isset($datos['horas_parada']) ? LecturasServicio::numero($datos['horas_parada']) : null,
                'ORTR_FALLA' => $datos['falla'] ?? null,
                'ORTR_OBSERVACIONES' => isset($datos['observaciones']) ? mb_substr((string) $datos['observaciones'], 0, 300) : null,
            ], fn ($v) => $v !== null));
            $ot->save();

            if (array_key_exists('insumos', $datos) && is_array($datos['insumos'])) {
                static::sincronizarInsumos($ot, $datos['insumos']);
            }

            // Reinicia el conteo de la rutina de la OT (y de las rutinas extra hechas en la misma visita).
            $planes = array_filter(array_unique(array_merge([$ot->MTPL_ID], (array) ($datos['planes'] ?? []))));
            $base = $lectura ?? DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $ot->ACFI_ID)->value('ACFI_LECTURAACTUAL');
            foreach ($planes as $mtplId) {
                Programacion::query()->updateOrCreate(['ACFI_ID' => $ot->ACFI_ID, 'MTPL_ID' => (int) $mtplId], [
                    'MTPR_ULTIMAFECHA' => $fecha->toDateString(),
                    'MTPR_ULTIMALECTURA' => $base,
                    'ORTR_ID' => null,
                ]);
            }

            $estado = strtoupper($datos['estado_operativo'] ?? 'OPERATIVO');
            DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $ot->ACFI_ID)->update([
                'ACFI_FECHAULTIMOMTTO' => $fecha->toDateString(),
                'ACFI_ESTADOOPERATIVO' => in_array($estado, EquiposServicio::ESTADOS_OPERATIVOS, true) ? $estado : 'OPERATIVO',
            ]);
        });

        static::recalcular($ot->ACFI_ID);
    }

    protected static function sincronizarInsumos(OrdenTrabajo $ot, array $filas): void
    {
        $vistos = [];
        foreach ($filas as $fila) {
            $desc = trim((string) ($fila['descripcion'] ?? ''));
            if ($desc === '') {
                continue;
            }
            $i = ! empty($fila['id']) ? MantenimientoInsumo::query()->where('ORTR_ID', $ot->ORTR_ID)->find($fila['id']) : null;
            $i ??= new MantenimientoInsumo(['ORTR_ID' => $ot->ORTR_ID]);
            $cant = max(1, (int) ceil((float) (LecturasServicio::numero($fila['cantidad'] ?? 1) ?? 1)));
            $vu = isset($fila['valor_unitario']) ? LecturasServicio::numero($fila['valor_unitario']) : null;
            $i->forceFill([
                'ORTR_ID' => $ot->ORTR_ID,
                'MAIN_DESCRIPCION' => mb_substr(mb_strtoupper($desc), 0, 300),
                'MAIN_MARCA' => mb_substr(mb_strtoupper(trim((string) ($fila['marca'] ?? '')) ?: 'N/A'), 0, 50),
                'MAIN_CANTIDAD' => $cant,
                'MAIN_UNIDADMEDIDA' => mb_substr(mb_strtoupper((string) ($fila['unidad'] ?? 'UND')), 0, 10),
                'MAIN_VALORUNITARIO' => $vu !== null ? (int) round($vu) : $i->MAIN_VALORUNITARIO,
                'MAIN_VALORTOTAL' => $vu !== null ? (int) round($vu * $cant) : $i->MAIN_VALORTOTAL,
                'PROD_ID' => $fila['prod_id'] ?? $i->PROD_ID,
                'CPRO_ID' => $fila['cpro_id'] ?? $i->CPRO_ID,
            ])->save();
            $vistos[] = $i->MAIN_ID;
        }
        // Lo que no vino y no tiene compra en curso se quita.
        MantenimientoInsumo::query()->where('ORTR_ID', $ot->ORTR_ID)->whereNotIn('MAIN_ID', $vistos ?: [0])->whereNull('PROV_ID')->get()
            ->each(function ($i) {
                $i->MAIN_ELIMINADOPOR = auth()->user()->username ?? static::SISTEMA;
                $i->delete();
            });
    }

    /** «Faltan 12 h · 5 días (estimado)» / «Vencido: pasado por 30 h · hace 4 días» / «Sin lecturas». */
    public static function textoFalta(Programacion $p): string
    {
        if ($p->MTPR_ESTADO === 'SIN DATOS' || $p->MTPR_ESTADO === null) {
            return 'Sin datos de uso';
        }
        $plan = $p->relationLoaded('plan') ? $p->plan : Plan::query()->withTrashed()->find($p->MTPL_ID);
        $u = $plan && $plan->MTPL_CADAKM && ! $plan->MTPL_CADAHORAS ? 'km' : 'h';
        if ($plan && $plan->MTPL_CADAKM && $plan->MTPL_CADAHORAS && $p->MTPR_DISPARADOR === 'KM') {
            $u = 'km';
        }
        $partes = [];
        $vencido = $p->MTPR_ESTADO === 'VENCIDO';
        if ($p->MTPR_FALTALECTURA !== null) {
            $partes[] = $p->MTPR_FALTALECTURA >= 0 ? static::num($p->MTPR_FALTALECTURA).' '.$u : 'pasado por '.static::num(-$p->MTPR_FALTALECTURA).' '.$u;
        }
        if ($p->MTPR_FALTADIAS !== null) {
            $d = (int) $p->MTPR_FALTADIAS;
            $partes[] = $d > 0 ? $d.($d === 1 ? ' día' : ' días') : ($d === 0 ? 'hoy' : 'hace '.(-$d).(-$d === 1 ? ' día' : ' días'));
        }
        $txt = implode(' · ', $partes);
        if ($p->MTPR_ESTIMADA && $p->MTPR_FALTADIAS !== null) {
            $txt .= ' (estimado)';
        }

        return $vencido ? 'Vencido: '.$txt : 'Faltan '.$txt;
    }

    public static function num($n): string
    {
        $n = (float) $n;

        return number_format($n, abs($n - round($n)) >= 0.05 ? 1 : 0, ',', '.');
    }

    public static function hoy(): Carbon
    {
        return now(config('mantenimiento.zona', 'America/Bogota'))->startOfDay();
    }
}
