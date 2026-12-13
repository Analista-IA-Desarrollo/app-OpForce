<?php

namespace App\Modulos\Indega\Backend\Servicios\Planeacion;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Equipo;
use App\Modulos\Indega\Backend\Modelos\Jornada;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\JornadasServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\TiempoEsperadoServicio;
use Illuminate\Support\Carbon;

/**
 * Planeación de capacidad (pieza 1): cuánta gente hace falta para la carga del día.
 *
 *   horas necesarias de una familia = Σ minutos esperados de sus marbetes pendientes ÷ 60
 *     (la misma regla del tiempo esperado: unidades ÷ und/h de la familia, o kits × minutos del kit)
 *   horas efectivas por persona = turno − almuerzo − pausas permitidas
 *   armadores = horas × (1 + colchón) ÷ horas efectivas (redondeado hacia arriba)
 *   patinadores = pallets ÷ (pallets por hora de un patinador × horas efectivas)
 *
 * Se compara con la gente disponible (por familia, la que el supervisor ya asignó) y avisa el déficit.
 * Al iniciar la jornada se guarda en IDG_JORNADAS.JORN_PLAN para medir planeado vs real.
 */
class CapacidadServicio
{
    /** Minutos de un turno HH:MM → HH:MM (cruza la medianoche si fin ≤ inicio). Pura. */
    public static function minutosTurno(string $ini, string $fin): int
    {
        [$ih, $im] = array_map('intval', explode(':', $ini) + [0, 0]);
        [$fh, $fm] = array_map('intval', explode(':', $fin) + [0, 0]);
        $d = ($fh * 60 + $fm) - ($ih * 60 + $im);

        return $d > 0 ? $d : $d + 1440;
    }

    /**
     * Cálculo puro (se prueba sin base de datos).
     *
     * @param  array<int,array{code:string,name?:?string,minutos:float,unidades:int,marbetes:int,asignados:int}>  $familias
     * @return array{familias:array,armadoresNecesarios:int,horasNecesarias:float,patinadoresNecesarios:int}
     */
    public static function calcular(array $familias, float $horasPersona, float $colchonPct, int $pallets, float $palletsHora): array
    {
        $h = max(0.25, $horasPersona);
        $k = 1 + max(0, $colchonPct) / 100;
        $out = [];
        $total = 0.0;
        foreach ($familias as $f) {
            $horas = $f['minutos'] / 60;
            $total += $horas;
            $nec = $horas > 0 ? (int) ceil(round($horas * $k / $h, 4)) : 0;
            $out[] = $f + ['horas' => round($horas, 2), 'necesarios' => $nec, 'deficit' => max(0, $nec - (int) $f['asignados']), 'sobran' => max(0, (int) $f['asignados'] - $nec)];
        }
        usort($out, fn ($a, $b) => $b['deficit'] <=> $a['deficit'] ?: $b['horas'] <=> $a['horas']);

        return [
            'familias' => $out,
            'horasNecesarias' => round($total, 2),
            'armadoresNecesarios' => $total > 0 ? (int) ceil(round($total * $k / $h, 4)) : 0,
            'patinadoresNecesarios' => $pallets > 0 && $palletsHora > 0 ? (int) ceil(round($pallets / ($palletsHora * $h), 4)) : 0,
        ];
    }

    /** Horas efectivas de una persona en el turno: turno − almuerzo − pausas permitidas. */
    public function horasPersona(Bodega $b, string $ini, string $fin): array
    {
        $turno = self::minutosTurno($ini, $fin);
        $alm = (int) $b->cfg('almuerzoDuracionMin', 0);
        $pausas = 0;
        foreach ($b->motivosPausa() as $m) {
            $pausas += (int) ($m['minutos'] ?? 0) * max(1, (int) ($m['maxPorTurno'] ?? 1));
        }
        $pausas = min($pausas, (int) round($turno * 0.25));   // tope: las pausas no se comen más de un cuarto del turno

        return ['turnoMin' => $turno, 'almuerzoMin' => $alm, 'pausasMin' => $pausas, 'horas' => max(0.25, ($turno - $alm - $pausas) / 60)];
    }

    /** Turno a planear: el de la jornada activa, o el que contiene la hora actual (mañana por defecto). */
    public function turno(Bodega $b): array
    {
        if ($b->BODE_JORNADAACTIVA && $b->BODE_TURNOINICIO && $b->BODE_TURNOFIN) {
            return ['inicio' => $b->BODE_TURNOINICIO, 'fin' => $b->BODE_TURNOFIN];
        }
        $ahora = now()->format('H:i');
        foreach (['Manana', 'Tarde', 'Noche'] as $t) {
            $i = (string) $b->cfg("turno{$t}Inicio", ConfiguracionServicio::DEFECTO["turno{$t}Inicio"]);
            $f = (string) $b->cfg("turno{$t}Fin", ConfiguracionServicio::DEFECTO["turno{$t}Fin"]);
            if (($i < $f && $ahora >= $i && $ahora < $f) || ($i >= $f && ($ahora >= $i || $ahora < $f))) {
                return ['inicio' => $i, 'fin' => $f];
            }
        }

        return ['inicio' => (string) $b->cfg('turnoMananaInicio', '06:00'), 'fin' => (string) $b->cfg('turnoMananaFin', '14:00')];
    }

    /** Planeación de la carga pendiente del turno, comparada con la gente disponible. */
    public function plan(Bodega $b): array
    {
        $p = ConfiguracionServicio::operacion($b);
        $turno = $this->turno($b);
        $hp = $this->horasPersona($b, $turno['inicio'], $turno['fin']);
        $familias = $b->familias()->orderBy('FAMI_CODIGO')->get();
        $regla = TiempoEsperadoServicio::deBodega($b, $familias);
        $ms = Marbete::with(['productos:MARB_ID,MAPR_ID,MAPR_ESTADO,MAPR_QUITADOAT'])->where('BODE_ID', $b->BODE_ID)->delTurno()->where('MARB_ESTADO', '!=', 'cancelled')->get();
        $personal = Personal::where('BODE_ID', $b->BODE_ID)->where('PERS_ACTIVO', true)->get(['PERS_ID', 'PERS_ROL', 'FAMI_ID']);
        $armadores = $personal->filter->esArmador();

        $porFam = [];
        foreach ($familias as $f) {
            $porFam[$f->FAMI_ID] = ['code' => $f->FAMI_CODIGO, 'name' => $f->FAMI_NOMBRE, 'minutos' => 0.0, 'unidades' => 0, 'marbetes' => 0,
                'asignados' => $armadores->where('FAMI_ID', $f->FAMI_ID)->count(), 'undHora' => $regla->undHoraDe($f->FAMI_CODIGO)];
        }
        $pallets = 0;
        foreach ($ms as $m) {
            if (! isset($porFam[$m->FAMI_ID])) {
                continue;
            }
            if ($m->MARB_ESTADO === 'completed') {
                $pallets += $m->MARB_RECOGIDOAT ? 0 : 1;

                continue;
            }
            $esp = $regla->minutosDe((int) $m->MARB_TOTALUNIDADES, $porFam[$m->FAMI_ID]['code'], $m->MARB_KITTIPO, $m->MARB_KITS) ?? 15;
            $tot = $m->productos->count();
            $resta = $m->MARB_ESTADO === 'active' && $tot ? 1 - $m->productos->filter(fn ($p) => $p->listo())->count() / $tot : 1;
            $porFam[$m->FAMI_ID]['minutos'] += $esp * $resta;
            $porFam[$m->FAMI_ID]['unidades'] += (int) round($m->MARB_TOTALUNIDADES * $resta);
            $porFam[$m->FAMI_ID]['marbetes']++;
            $pallets++;
        }
        $porFam = array_values(array_filter($porFam, fn ($f) => $f['marbetes'] > 0 || $f['asignados'] > 0));
        $c = self::calcular($porFam, $hp['horas'], (float) $p['planColchonPct'], $pallets, (float) $p['palletsHoraPatinador']);

        // Con la jornada en curso: ¿alcanza la gente para terminar en lo que queda del turno?
        $restante = null;
        if ($b->BODE_JORNADAACTIVA && $b->BODE_JORNADAINICIO) {
            $fin = JornadasServicio::finDeTurno($b->BODE_JORNADAINICIO, $turno['inicio'], $turno['fin']);
            $min = max(0, now()->diffInMinutes($fin, false));
            $factor = $hp['turnoMin'] - $hp['almuerzoMin'] > 0 ? ($hp['turnoMin'] - $hp['almuerzoMin'] - $hp['pausasMin']) / ($hp['turnoMin'] - $hp['almuerzoMin']) : 1;
            $horasRest = max(0.25, $min / 60 * $factor);
            $r = self::calcular($porFam, $horasRest, (float) $p['planColchonPct'], $pallets, (float) $p['palletsHoraPatinador']);
            $restante = ['horasPorPersona' => round($horasRest, 2), 'armadoresNecesarios' => $r['armadoresNecesarios'], 'finTurno' => $fin->format('H:i')];
        }

        return $c + [
            'turno' => $turno, 'horasPorPersona' => round($hp['horas'], 2), 'detalleHoras' => $hp, 'colchonPct' => $p['planColchonPct'],
            'palletsPendientes' => $pallets, 'palletsHoraPatinador' => $p['palletsHoraPatinador'],
            'disponibles' => ['armadores' => $armadores->count(), 'asignados' => $armadores->whereNotNull('FAMI_ID')->count(),
                'patinadores' => $personal->where('PERS_ROL', 'patinador')->count(), 'supervisores' => $personal->where('PERS_ROL', 'supervisor')->count(),
                'montacargas' => Equipo::where('BODE_ID', $b->BODE_ID)->where('EQUI_ACTIVO', true)->where('EQUI_TIPO', 'montacargas')->count()],
            'deficitArmadores' => max(0, $c['armadoresNecesarios'] - $armadores->count()),
            'deficitPatinadores' => max(0, $c['patinadoresNecesarios'] - $personal->where('PERS_ROL', 'patinador')->count()),
            'restante' => $restante,
            'calculadoAt' => (int) now()->getTimestampMs(),
        ];
    }

    /** Guarda la planeación en la jornada que empieza (para comparar con lo real al cerrar). */
    public function guardarEnJornada(Jornada $j, Bodega $b): void
    {
        try {
            $p = $this->plan($b);
            $j->JORN_PLAN = ['armadoresNecesarios' => $p['armadoresNecesarios'], 'patinadoresNecesarios' => $p['patinadoresNecesarios'],
                'horasNecesarias' => $p['horasNecesarias'], 'horasPorPersona' => $p['horasPorPersona'], 'disponibles' => $p['disponibles'],
                'familias' => array_map(fn ($f) => ['code' => $f['code'], 'necesarios' => $f['necesarios'], 'asignados' => $f['asignados'], 'horas' => $f['horas']], $p['familias']),
                'calculadoAt' => $p['calculadoAt']];
            $j->save();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Planeado vs real de las jornadas de un periodo: armadores planeados y los que de verdad armaron. */
    public function planeadoVsReal(Bodega $b, Carbon $desde, Carbon $hasta): array
    {
        return Jornada::where('BODE_ID', $b->BODE_ID)->whereBetween('JORN_INICIO', [$desde, $hasta])->whereNotNull('JORN_PLAN')->orderBy('JORN_INICIO')->get()
            ->map(function ($j) {
                $plan = $j->JORN_PLAN ?? [];
                $real = Marbete::where('BODE_ID', $j->BODE_ID)->whereNotNull('PERS_ID')->where('MARB_INICIOAT', '>=', $j->JORN_INICIO)
                    ->when($j->JORN_FIN, fn ($q) => $q->where('MARB_INICIOAT', '<=', $j->JORN_FIN))->distinct()->count('PERS_ID');

                return ['jornada' => $j->JORN_ID, 'inicio' => $j->ms('JORN_INICIO'), 'planeados' => (int) ($plan['armadoresNecesarios'] ?? 0), 'reales' => $real];
            })->all();
    }
}
