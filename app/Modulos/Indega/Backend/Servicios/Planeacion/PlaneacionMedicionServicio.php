<?php

namespace App\Modulos\Indega\Backend\Servicios\Planeacion;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BloqueosServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\OrdenArmadoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\RosterServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\TiempoEsperadoServicio;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Planeación que se ajusta sola, con los datos de la bodega (la lógica está en AsignacionArmadores):
 *  - medicion(): cada zona y cada armador en un periodo (marbetes terminados);
 *  - sugerencia(): a qué zona va cada armador para la carga pendiente y su ruta (marbetes y horas);
 *  - aplicar(): mueve a los armadores a la zona sugerida (les llega el aviso al celular).
 * El rendimiento de cada armador por zona sale de los últimos DIAS_HISTORIAL días.
 */
class PlaneacionMedicionServicio
{
    const DIAS_HISTORIAL = 30;

    public function __construct(protected CapacidadServicio $capacidad, protected RosterServicio $roster) {}

    /** Marbetes terminados del periodo, uno por fila, listos para AsignacionArmadores::resumir(). */
    public function filas(Bodega $b, Carbon $desde, Carbon $hasta): array
    {
        $regla = TiempoEsperadoServicio::deBodega($b);
        $filas = DB::table('IDG_MARBETES as m')
            ->join('IDG_FAMILIAS as f', 'f.FAMI_ID', '=', 'm.FAMI_ID')
            ->where('m.BODE_ID', $b->BODE_ID)->where('m.MARB_ESTADO', 'completed')->whereNull('m.MARB_FECHAELIMINADO')->whereNotNull('m.PERS_ID')
            ->whereBetween('m.MARB_FINAT', [$desde, $hasta])
            ->selectRaw('m."PERS_ID" as pers, f."FAMI_ID" as fam_id, f."FAMI_CODIGO" as fam, m."MARB_TOTALUNIDADES" as total, m."MARB_KITTIPO" as kit, m."MARB_KITS" as kits,
                coalesce(m."MARB_DURACIONMS", 0) as dur, coalesce(m."MARB_PAUSAMS", 0) as pausa, coalesce(m."MARB_INICIOAT", m."MARB_FINAT") as inicio,
                (select coalesce(sum(coalesce(p."MAPR_CANTIDADREAL", p."MAPR_CANTIDAD")), 0) from "IDG_MARBETES_PRODUCTOS" p
                 where p."MARB_ID" = m."MARB_ID" and p."MAPR_QUITADOAT" is null and p."MAPR_FECHAELIMINADO" is null) as und')
            ->get();
        $nombres = $this->nombres($filas->pluck('pers')->unique()->all());

        return $filas->map(function ($r) use ($regla, $nombres) {
            $ini = Carbon::parse($r->inicio);

            return ['pers' => (int) $r->pers, 'nombre' => $nombres[(int) $r->pers] ?? 'Armador '.$r->pers, 'fam' => (string) $r->fam, 'famId' => (int) $r->fam_id,
                'und' => (float) $r->und, 'minReal' => max(0, (int) $r->dur - (int) $r->pausa) / 60000,
                'minEsp' => $regla->minutosDe((int) $r->total, (string) $r->fam, $r->kit, $r->kits ? (int) $r->kits : null),
                'dia' => $ini->toDateString(), 'hora' => (int) $ini->format('G')];
        })->all();
    }

    public function medicion(Bodega $b, Carbon $desde, Carbon $hasta): array
    {
        $hp = $this->horasPersona($b);
        $m = AsignacionArmadores::resumir($this->filas($b, $desde, $hasta), $hp);
        // Ritmo configurado de cada zona, para ver si el medido se aleja.
        $conf = Familia::where('BODE_ID', $b->BODE_ID)->pluck('FAMI_METAUNDHORA', 'FAMI_CODIGO');
        $global = (float) $b->cfg('metaProdHora', 0) ?: null;
        foreach ($m['familias'] as &$f) {
            $f['ritmoConfigurado'] = isset($conf[$f['code']]) && $conf[$f['code']] > 0 ? (float) $conf[$f['code']] : $global;
        }

        return $m + ['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(), 'horasPorPersona' => round($hp, 2)];
    }

    /** A qué zona va cada armador y en qué orden arma la cola pendiente. */
    public function sugerencia(Bodega $b): array
    {
        $plan = $this->capacidad->plan($b);
        $hist = AsignacionArmadores::resumir($this->filas($b, now()->subDays(self::DIAS_HISTORIAL)->startOfDay(), now()), $this->horasPersona($b));
        $porId = array_column($hist['armadores'], null, 'id');
        $regla = TiempoEsperadoServicio::deBodega($b);
        $codigos = Familia::where('BODE_ID', $b->BODE_ID)->pluck('FAMI_CODIGO', 'FAMI_ID');

        $personal = Personal::with('tercero')->where('BODE_ID', $b->BODE_ID)->where('PERS_ACTIVO', true)->get()->filter->esArmador()->values();
        $activos = Marbete::with('productos')->where('BODE_ID', $b->BODE_ID)->where('MARB_ESTADO', 'active')->whereIn('PERS_ID', $personal->pluck('PERS_ID'))->get()->keyBy('PERS_ID');

        $armadores = $personal->map(function ($p) use ($porId, $codigos, $activos, $regla) {
            $h = $porId[$p->PERS_ID] ?? null;
            $m = $activos[$p->PERS_ID] ?? null;
            $resta = 0.0;
            if ($m) {
                $esp = $regla->minutosDe((int) $m->MARB_TOTALUNIDADES, $codigos[$m->FAMI_ID] ?? null, $m->MARB_KITTIPO, $m->MARB_KITS) ?? 15;
                $tot = $m->productos->count();
                $resta = $esp * ($tot ? 1 - $m->productos->filter(fn ($x) => $x->listo())->count() / $tot : 1);
            }

            return ['id' => $p->PERS_ID, 'nombre' => $p->nombre, 'actual' => $p->FAMI_ID ? ($codigos[$p->FAMI_ID] ?? null) : null,
                'factor' => $h['factor'] ?? null, 'factores' => array_map(fn ($x) => $x['factor'], $h['porFamilia'] ?? []),
                'ocupado' => (bool) $m, 'marbeteEnCurso' => $m?->MARB_CODIGO, 'restaMin' => round($resta, 1)];
        })->all();

        $horas = [];
        foreach ($plan['familias'] as $f) {
            $horas[$f['code']] = (float) $f['horas'];
        }
        $asig = AsignacionArmadores::asignar($horas, $armadores);

        // Cola de cada zona en el orden en que se arma (el mismo del celular), sin lo bloqueado.
        $famIds = array_flip($codigos->all());
        $skus = $b->cfg('skusPrioritarios', []) ?: [];
        $cola = [];
        $pendientes = Marbete::with('productos')->where('BODE_ID', $b->BODE_ID)->delTurno()->enCola()->get()->reject(fn ($m) => BloqueosServicio::de($m))->groupBy('FAMI_ID');
        $ctxT2 = ColaT2Servicio::contexto();
        $prio = ColaT2Servicio::prioridades((int) $b->BODE_ID);
        foreach ($pendientes as $famId => $ms) {
            foreach (OrdenArmadoServicio::ordenarCola($ms, OrdenArmadoServicio::pref(null), $skus, $ctxT2, $prio) as $m) {
                $cola[] = ['id' => $m->MARB_ID, 'codigo' => $m->MARB_CODIGO, 'fam' => $codigos[$famId] ?? '?', 'ruta' => $m->MARB_RUTANOMBRE ?: $m->MARB_RUTA, 'camion' => $m->MARB_CAMION,
                    'minEsp' => $regla->minutosDe((int) $m->MARB_TOTALUNIDADES, $codigos[$famId] ?? null, $m->MARB_KITTIPO, $m->MARB_KITS) ?? 15];
            }
        }
        $resta = array_column($armadores, 'restaMin', 'id');
        $enCurso = array_column($armadores, 'marbeteEnCurso', 'id');
        $ruta = AsignacionArmadores::ruta($cola, array_map(fn ($a) => ['id' => $a['id'], 'fam' => $a['sugerida'], 'factor' => $a['factor'], 'libreEnMin' => $resta[$a['id']] ?? 0], $asig['asignaciones']));
        $rutaPor = array_column($ruta['porArmador'], null, 'id');
        $ahora = now();
        foreach ($asig['asignaciones'] as &$a) {
            $r = $rutaPor[$a['id']] ?? ['marbetes' => [], 'finMin' => 0];
            $a['famId'] = $a['sugerida'] !== null ? ($famIds[$a['sugerida']] ?? null) : null;
            $a['enCurso'] = $enCurso[$a['id']] ?? null;
            $a['ruta'] = array_map(fn ($m) => $m + ['inicio' => $ahora->copy()->addMinutes((int) round($m['inicioMin']))->format('H:i'),
                'fin' => $ahora->copy()->addMinutes((int) round($m['finMin']))->format('H:i')], $r['marbetes']);
            $a['termina'] = $r['marbetes'] ? $ahora->copy()->addMinutes((int) round($r['finMin']))->format('H:i') : null;
        }
        unset($a);

        return $asig + ['sinArmador' => $ruta['sinArmador'], 'historialDias' => self::DIAS_HISTORIAL, 'conHistorial' => count($porId),
            'turno' => $plan['turno'], 'calculadoAt' => (int) $ahora->getTimestampMs()];
    }

    /**
     * Mueve a cada armador a la zona sugerida. Quien tiene un marbete en curso lo termina y el siguiente ya
     * lo toma en la zona nueva.
     *
     * @param  array<int|string,int>  $asignaciones  PERS_ID → FAMI_ID
     */
    public function aplicar(Bodega $b, array $asignaciones): array
    {
        $fams = Familia::where('BODE_ID', $b->BODE_ID)->get()->keyBy('FAMI_ID');
        $movidos = 0;
        $alTerminar = [];
        foreach (Personal::with('tercero')->where('BODE_ID', $b->BODE_ID)->where('PERS_ACTIVO', true)->whereIn('PERS_ID', array_map('intval', array_keys($asignaciones)))->get() as $p) {
            $f = $fams[(int) $asignaciones[$p->PERS_ID]] ?? null;
            if (! $f || ! $p->esArmador() || (int) $p->FAMI_ID === (int) $f->FAMI_ID) {
                continue;
            }
            if (Marbete::where('PERS_ID', $p->PERS_ID)->where('MARB_ESTADO', 'active')->exists()) {
                $alTerminar[] = $p->nombre;   // termina el que tiene en curso; el siguiente ya lo toma en la zona nueva
            }
            $this->roster->asignar($p, $f, 'Planeación automática');
            $movidos++;
        }
        if ($movidos) {
            BitacoraServicio::registrar($b->BODE_ID, 'configuracion', "Planeación automática: {$movidos} armador".($movidos === 1 ? '' : 'es').' movido'.($movidos === 1 ? '' : 's').' de zona');
            TiempoReal::avisar($b->BODE_ID, 'configuracion');
        }

        return ['movidos' => $movidos, 'alTerminar' => $alTerminar];
    }

    protected function horasPersona(Bodega $b): float
    {
        $t = $this->capacidad->turno($b);

        return $this->capacidad->horasPersona($b, $t['inicio'], $t['fin'])['horas'];
    }

    /** @return array<int,string> */
    protected function nombres(array $ids): array
    {
        return $ids ? Personal::with('tercero')->whereIn('PERS_ID', $ids)->get()->mapWithKeys(fn ($p) => [$p->PERS_ID => $p->nombre])->all() : [];
    }
}
