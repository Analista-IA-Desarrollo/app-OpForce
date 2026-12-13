<?php

namespace App\Modulos\Indega\Backend\Servicios\Despacho;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Cita;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Placa;
use App\Modulos\Indega\Backend\Servicios\Operacion\BloqueosServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Illuminate\Support\Collection;

/**
 * Los camiones del turno vistos desde el despacho: sus marbetes agrupados por la misma clave de la prioridad
 * del camión (cam:{camión} o ruta:{ruta}), con su avance, su puerta (el andén de su ruta en el Cargue T2),
 * su prioridad y si está bloqueado. Lo usan las citas, el patio, la auditoría y el manifiesto.
 */
class CamionesServicio
{
    /** Marbetes del turno (sin cancelados) agrupados por camión. @return Collection<string,Collection<int,Marbete>> */
    public function marbetesPorCamion(Bodega $b): Collection
    {
        return Marbete::with(['productos', 'familia', 'armador.tercero'])->where('BODE_ID', $b->BODE_ID)->delTurno()
            ->where('MARB_ESTADO', '!=', 'cancelled')->orderBy('MARB_CODIGO')->get()
            ->groupBy(fn ($m) => ColaT2Servicio::claveCamion($m) ?? '')->forget('');
    }

    public function marbetesDe(Bodega $b, string $clave): Collection
    {
        return $this->marbetesPorCamion($b)->get($clave, collect());
    }

    /** Ruta del plan T2 del día para el camión (andén = puerta, orden y estado), o null. */
    public static function rutaT2(Marbete $m): ?array
    {
        $ctx = ColaT2Servicio::contexto();

        return $ctx ? T2::buscarRuta($ctx['plan'] ?? null, $m->MARB_RUTA, $m->MARB_RUTANOMBRE) : null;
    }

    /** Resumen de un camión a partir de sus marbetes. */
    public function resumen(string $clave, Collection $ms): array
    {
        $m0 = $ms->first();
        $vivos = $ms->where('MARB_ESTADO', '!=', 'cancelled');
        $listos = $vivos->where('MARB_ESTADO', 'completed')->count();
        $total = $vivos->count();
        $t2 = $m0 ? static::rutaT2($m0) : null;
        $prio = ColaT2Servicio::prioridades((int) $m0->BODE_ID)[$clave] ?? null;
        $bloqueo = BloqueosServicio::camionBloqueado((int) $m0->BODE_ID, $clave);
        $bloqueados = $vivos->filter(fn ($m) => in_array($m->MARB_ESTADO, ['pending', 'active'], true) && BloqueosServicio::de($m))->count();

        return [
            'clave' => $clave,
            'etiqueta' => T2::etiquetaCamion($clave),
            'camion' => $m0?->MARB_CAMION,
            'ruta' => $m0?->MARB_RUTA,
            'rutaNombre' => $m0?->MARB_RUTANOMBRE,
            'rutaCorta' => $m0?->rutaCorta(),
            'placa' => Placa::oNula($vivos->pluck('MARB_PLACA')->filter()->first()),
            // Todas las rutas que lleva el camión (un camión puede llevar varias cargas SAP).
            'rutas' => $vivos->map(fn ($m) => $m->rutaCorta())->filter()->unique()->values()->all(),
            'marbetes' => $total,
            'listos' => $listos,
            'enCurso' => $vivos->where('MARB_ESTADO', 'active')->count(),
            'enCola' => $vivos->where('MARB_ESTADO', 'pending')->count(),
            'recogidos' => $vivos->whereNotNull('MARB_RECOGIDOAT')->count(),
            'unidades' => (int) $vivos->sum('MARB_TOTALUNIDADES'),
            'avancePct' => $total ? (int) round($listos / $total * 100) : 0,
            'listo' => $total > 0 && $listos === $total,
            'puerta' => $t2['anden'] ?? null,
            't2' => $t2 ? ['codigo' => $t2['codigo'], 'orden' => $t2['orden'], 'posicion' => $t2['posicion_global'] ?? null, 'estado' => $t2['estado'] ?? null] : null,
            'prioridad' => $prio ? ['nivel' => $prio['nivel'], 'label' => T2::NIVELES[$prio['nivel']]['label'] ?? $prio['nivel'], 'color' => T2::NIVELES[$prio['nivel']]['color'] ?? null,
                'orden' => T2::NIVELES[$prio['nivel']]['orden'] ?? 9, 'razon' => $prio['razon']] : null,
            'bloqueo' => BloqueosServicio::vista($bloqueo),
            'marbetesBloqueados' => $bloqueados,
        ];
    }

    /** Todos los camiones del turno resumidos, en el orden de salida (prioridad → T2 → etiqueta). */
    public function lista(Bodega $b): array
    {
        // La cita activa del camión (muelles): su puerta manda si la ruta no está en el Cargue T2.
        $citas = Cita::where('BODE_ID', $b->BODE_ID)->whereIn('CITA_ESTADO', ['programada', 'confirmada', 'en_patio', 'en_puerta', 'despachado'])
            ->whereDate('CITA_FECHA', '>=', now()->subDay()->toDateString())->orderBy('CITA_ID')->get(['CITA_ID', 'CITA_CAMION', 'CITA_PUERTA', 'CITA_ESTADO', 'CITA_INICIO'])->keyBy('CITA_CAMION');
        $out = [];
        foreach ($this->marbetesPorCamion($b) as $clave => $ms) {
            $r = $this->resumen($clave, $ms);
            if ($c = $citas[$clave] ?? null) {
                $r['puerta'] ??= $c->CITA_PUERTA;
                $r['cita'] = ['id' => $c->CITA_ID, 'estado' => $c->CITA_ESTADO, 'puerta' => $c->CITA_PUERTA, 'inicio' => $c->CITA_INICIO?->format('H:i')];
            }
            $out[] = $r;
        }
        usort($out, fn ($x, $y) => (($x['prioridad']['orden'] ?? 9) <=> ($y['prioridad']['orden'] ?? 9))
            ?: (($x['t2']['posicion'] ?? 9999) <=> ($y['t2']['posicion'] ?? 9999)) ?: strnatcmp($x['etiqueta'], $y['etiqueta']));

        return $out;
    }

    /** Clave del camión al que pertenece una placa en los marbetes del turno (portería, llegada a mano, regresos). */
    public function clavePorPlaca(Bodega $b, ?string $placa): ?string
    {
        $placa = Placa::normalizar($placa);
        if ($placa === '') {
            return null;
        }
        $m = Marbete::where('BODE_ID', $b->BODE_ID)->delTurno()->where('MARB_ESTADO', '!=', 'cancelled')
            ->whereRaw(Placa::sql('MARB_PLACA').' = ?', [$placa])->orderByDesc('MARB_ID')->first();

        return $m ? ColaT2Servicio::claveCamion($m) : null;
    }
}
