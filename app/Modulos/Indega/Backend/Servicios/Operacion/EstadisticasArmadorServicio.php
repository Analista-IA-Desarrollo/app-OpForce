<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\Personal;
use Illuminate\Support\Collection;

/**
 * Indicadores, puntos (XP), nivel y ranking del armador (port de armador-stats.ts y city-game.ts).
 * La fuente de verdad son los MARBETES: «turno» = marbetes no archivados.
 */
class EstadisticasArmadorServicio
{
    const PUNTOS = ['marbeteCompletado' => 10, 'dentroDeMeta' => 5, 'porProducto' => 1, 'incidenciaReportada' => 2];

    const NIVELES = [
        ['min' => 0, 'name' => 'Aprendiz', 'icon' => '🌱'],
        ['min' => 60, 'name' => 'Armador', 'icon' => '📦'],
        ['min' => 180, 'name' => 'Armador Pro', 'icon' => '🚀'],
        ['min' => 400, 'name' => 'Experto', 'icon' => '⭐'],
        ['min' => 750, 'name' => 'Maestro', 'icon' => '🏅'],
        ['min' => 1300, 'name' => 'Leyenda', 'icon' => '👑'],
    ];

    public static function nivel(int $puntos): array
    {
        $i = 0;
        foreach (self::NIVELES as $k => $n) {
            if ($puntos >= $n['min']) {
                $i = $k;
            }
        }
        $sig = self::NIVELES[$i + 1] ?? null;
        $cur = self::NIVELES[$i];

        return ['index' => $i, 'name' => $cur['name'], 'icon' => $cur['icon'], 'points' => $puntos, 'next' => $sig['min'] ?? null,
            'progress' => $sig ? ($puntos - $cur['min']) / ($sig['min'] - $cur['min']) : 1];
    }

    /** Tiempo efectivo de un marbete guardado (ms). */
    public static function efectivoMs(Marbete $m, int $now): int
    {
        if ($m->MARB_ESTADO === 'completed') {
            $bruto = $m->MARB_DURACIONMS ?? (($m->ms('MARB_FINAT') ?? 0) - ($m->ms('MARB_INICIOAT') ?? 0));

            return max(0, $bruto - (int) $m->MARB_PAUSAMS);
        }
        if ($m->MARB_ESTADO === 'active' && $m->MARB_INICIOAT) {
            $abierta = $m->MARB_PAUSADOAT ? max(0, $now - $m->ms('MARB_PAUSADOAT')) : 0;
            $lim = ($m->MARB_PAUSAMOTIVO['minutos'] ?? 0) * 60000;
            if ($lim) {
                $abierta = min($abierta, $lim);
            }

            return max(0, $now - $m->ms('MARB_INICIOAT') - (int) $m->MARB_PAUSAMS - $abierta);
        }

        return 0;
    }

    /** Puntos que da un marbete. */
    public static function puntos(Marbete $m, ?float $metaMin): array
    {
        // Marbetes archivados (de días anteriores) llegan sin productos, con los conteos ya hechos en SQL.
        [$listos, $inc] = $m->relationLoaded('productos')
            ? [$m->productos->where('MAPR_ESTADO', 'completed')->count(), $m->productos->where('MAPR_ESTADO', 'incident')->count()]
            : [(int) $m->n_listos, (int) $m->n_incidencias];
        $out = ['marbetes' => 0, 'dentroDeMeta' => 0,
            'productos' => $listos * self::PUNTOS['porProducto'],
            'incidencias' => $inc * self::PUNTOS['incidenciaReportada']];
        if ($m->MARB_ESTADO === 'completed') {
            $out['marbetes'] = self::PUNTOS['marbeteCompletado'];
            $ef = (int) $m->MARB_DURACIONMS - (int) $m->MARB_PAUSAMS;
            if ($metaMin && $m->MARB_DURACIONMS && $ef > 0 && $ef <= $metaMin * 60000) {
                $out['dentroDeMeta'] = self::PUNTOS['dentroDeMeta'];
            }
        }
        $out['total'] = array_sum($out);

        return $out;
    }

    /**
     * Indicadores de un armador a partir de SUS marbetes (con productos y familia cargados).
     *
     * @param  Collection<int,Marbete>  $marbetes
     */
    public function calcular(Personal $a, Collection $marbetes, int $now, TiempoEsperadoServicio $regla): array
    {
        $mios = $marbetes->filter(fn ($m) => (int) $m->PERS_ID === (int) $a->PERS_ID && $m->MARB_ESTADO !== 'cancelled');
        $turno = $mios->filter(fn ($m) => ! $m->MARB_ARCHIVADO);
        $hechos = $turno->where('MARB_ESTADO', 'completed');
        $enCurso = $turno->firstWhere('MARB_ESTADO', 'active');
        $meta = fn (Marbete $m) => $regla->minutosDe((int) $m->MARB_TOTALUNIDADES, $m->familia?->FAMI_CODIGO, $m->MARB_KITTIPO, $m->MARB_KITS);

        $ms = $hechos->sum(fn ($m) => self::efectivoMs($m, $now)) + ($enCurso ? self::efectivoMs($enCurso, $now) : 0);
        $minutos = $ms / 60000;
        $con = $enCurso ? $hechos->concat([$enCurso]) : $hechos;
        $productos = $con->sum(fn ($m) => $m->productos->where('MAPR_ESTADO', 'completed')->count());
        $unidades = $con->sum(fn ($m) => $m->productos->sum(fn ($p) => $p->unidadesArmadas()));
        $incidencias = $con->sum(fn ($m) => $m->productos->where('MAPR_ESTADO', 'incident')->count());

        $medidos = $hechos->map(fn ($m) => ['min' => self::efectivoMs($m, $now) / 60000, 'meta' => $meta($m)])->filter(fn ($x) => $x['min'] > 0)->values();
        $conMeta = $medidos->filter(fn ($x) => $x['meta']);
        $sumReal = $conMeta->sum('min');

        $hoy = ['marbetes' => 0, 'dentroDeMeta' => 0, 'productos' => 0, 'incidencias' => 0, 'total' => 0];
        $historico = 0;
        foreach ($mios as $m) {
            $p = self::puntos($m, $meta($m));
            $historico += $p['total'];
            if (! $m->MARB_ARCHIVADO) {
                foreach ($hoy as $k => $v) {
                    $hoy[$k] = $v + $p[$k];
                }
            }
        }

        return [
            'armadorId' => $a->PERS_ID,
            'nombre' => $a->nombre,
            'color' => $a->color(),
            'marbetes' => $hechos->count(),
            'productos' => $productos,
            'unidades' => $unidades,
            'incidencias' => $incidencias,
            'minutos' => $minutos,
            'undHora' => $minutos >= 3 ? (int) round($unidades / ($minutos / 60)) : 0,
            'minPorMarbete' => $medidos->count() ? $medidos->avg('min') : null,
            'cumplimiento' => $conMeta->count() ? (int) round($conMeta->filter(fn ($x) => $x['min'] <= $x['meta'])->count() / $conMeta->count() * 100) : null,
            'rendimiento' => $conMeta->count() && $sumReal > 0 ? (int) round($conMeta->sum('meta') / $sumReal * 100) : null,
            'enCurso' => $enCurso?->MARB_ID,
            'hoy' => $hoy,
            'historico' => $historico,
            'level' => self::nivel($historico),
        ];
    }

    /** Ranking del turno: puntos de hoy → marbetes → unidades; los empates comparten puesto. */
    public function ranking(Collection $armadores, Collection $marbetes, int $now, TiempoEsperadoServicio $regla): array
    {
        $filas = $armadores->map(fn ($a) => $this->calcular($a, $marbetes, $now, $regla))
            ->sort(fn ($x, $y) => ($y['hoy']['total'] <=> $x['hoy']['total']) ?: ($y['marbetes'] <=> $x['marbetes']) ?: ($y['unidades'] <=> $x['unidades']) ?: strcmp($x['nombre'], $y['nombre']))
            ->values()->all();
        foreach ($filas as $i => &$f) {
            $prev = $filas[$i - 1] ?? null;
            $f['puesto'] = $prev && $prev['hoy']['total'] === $f['hoy']['total'] && $prev['marbetes'] === $f['marbetes'] && $prev['unidades'] === $f['unidades'] ? $prev['puesto'] : $i + 1;
        }

        return $filas;
    }

    /**
     * Todos los marbetes del armador para sus indicadores y puntos históricos: los del turno con sus
     * productos y los archivados SIN productos (solo los conteos que pide puntos(), en SQL). Antes se
     * cargaban todos los productos de toda su historia en cada clic: crecía sin límite con los meses.
     *
     * @param  Collection<int,Marbete>|null  $delTurno  marbetes del turno ya cargados (con productos y familia)
     */
    public static function marbetesDe(Personal $a, ?Collection $delTurno = null): Collection
    {
        $turno = $delTurno !== null
            ? $delTurno->filter(fn ($m) => (int) $m->PERS_ID === (int) $a->PERS_ID)->values()
            : Marbete::with(['productos', 'familia'])->where('PERS_ID', $a->PERS_ID)->delTurno()->get();
        $archivados = Marbete::with('familia')->where('PERS_ID', $a->PERS_ID)->where('MARB_ARCHIVADO', true)->where('MARB_ESTADO', '!=', 'cancelled')
            ->withCount(['productos as n_listos' => fn ($q) => $q->where('MAPR_ESTADO', 'completed'),
                'productos as n_incidencias' => fn ($q) => $q->where('MAPR_ESTADO', 'incident')])->get();

        return $turno->concat($archivados);
    }

    /** Recalcula y guarda prodH / cumplimiento / incidencias del armador (al terminar cada marbete). */
    public function guardar(Personal $a): void
    {
        try {
            $marbetes = self::marbetesDe($a);
            $st = $this->calcular($a, $marbetes, RelojServicio::ahoraMs(), TiempoEsperadoServicio::deBodega($a->bodega));
            $a->fill(['PERS_PRODH' => $st['undHora'], 'PERS_CUMPL' => $st['cumplimiento'] ?? 0, 'PERS_INC' => $st['incidencias'], 'PERS_STATSAT' => now()])->save();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
