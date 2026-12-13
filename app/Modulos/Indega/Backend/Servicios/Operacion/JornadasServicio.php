<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Jornada;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Planeacion\CapacidadServicio;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Control de la jornada (iniciarJornada / pausarJornada / reanudarJornada / finalizarJornada).
 * Proceso del día: 1) cargar marbetes (Carga SAP), 2) asignar familias, 3) iniciar el turno.
 * Al finalizar se archivan los marbetes del turno (quedan para análisis) y se limpia el roster.
 */
class JornadasServicio
{
    public function iniciar(Bodega $b, ?array $turno = null, ?Actor $actor = null): Jornada
    {
        $actor ??= Actor::actual();
        // Basta con que haya marbetes pendientes del turno (sin archivar): al finalizar la jornada se archivan
        // todos, así que los que quedan son del turno que viene, aunque se hayan cargado la noche anterior.
        $hayMarbetes = Marbete::where('BODE_ID', $b->BODE_ID)->delTurno()->where('MARB_ESTADO', 'pending')->exists();
        if (! $hayMarbetes) {
            throw new \DomainException('No hay marbetes pendientes para este turno. Cárgalos en Carga SAP (PDF o Excel): el sistema los reparte por familia y luego puedes asignar familias a los armadores.');
        }
        $ahora = now();
        $j = DB::transaction(function () use ($b, $turno, $actor, $ahora) {
            $b->fill(['BODE_JORNADAACTIVA' => true, 'BODE_JORNADAINICIO' => $ahora, 'BODE_JORNADAPAUSA' => null,
                'BODE_TURNOINICIO' => $turno['inicio'] ?? $b->BODE_TURNOINICIO, 'BODE_TURNOFIN' => $turno['fin'] ?? $b->BODE_TURNOFIN])->save();

            return Jornada::create(['BODE_ID' => $b->BODE_ID, 'JORN_INICIO' => $ahora, 'JORN_TURNOINICIO' => $b->BODE_TURNOINICIO,
                'JORN_TURNOFIN' => $b->BODE_TURNOFIN, 'JORN_INICIADAPOR' => $actor->nombre]);
        });
        // Planeación de capacidad al iniciar: queda guardada para comparar planeado vs real.
        app(CapacidadServicio::class)->guardarEnJornada($j, $b->fresh());
        BitacoraServicio::registrar($b->BODE_ID, 'cycle_started', "Jornada iniciada por {$actor->nombre}", [], $actor);
        TiempoReal::avisar($b->BODE_ID, 'jornada');

        return $j;
    }

    public function pausar(Bodega $b, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        $b->fill(['BODE_JORNADAPAUSA' => now()])->save();
        BitacoraServicio::registrar($b->BODE_ID, 'cycle_paused', "Jornada pausada por {$actor->nombre}", [], $actor);
        TiempoReal::avisar($b->BODE_ID, 'jornada');
    }

    public function reanudar(Bodega $b, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        $b->fill(['BODE_JORNADAPAUSA' => null])->save();
        BitacoraServicio::registrar($b->BODE_ID, 'cycle_resumed', "Jornada reanudada por {$actor->nombre}", [], $actor);
        TiempoReal::avisar($b->BODE_ID, 'jornada');
    }

    /** Resumen de lo que queda al cerrar (para el aviso de cierre y para la jornada guardada). */
    public function resumenCierre(Bodega $b): array
    {
        $ms = Marbete::with(['familia', 'armador.tercero'])->where('BODE_ID', $b->BODE_ID)->delTurno()->get();
        $pend = $ms->where('MARB_ESTADO', 'pending');
        $act = $ms->where('MARB_ESTADO', 'active');

        return [
            'completed' => $ms->where('MARB_ESTADO', 'completed')->count(),
            'pending' => $pend->count(),
            'active' => $act->count(),
            'pendingByZone' => $pend->groupBy(fn ($m) => $m->familia?->FAMI_CODIGO)->map(fn ($g, $k) => ['code' => $k, 'count' => $g->count()])->values()->all(),
            'activeByArmador' => $act->map(fn ($m) => ['name' => $m->armador?->nombre, 'membreteCode' => $m->MARB_CODIGO, 'zonaCode' => $m->familia?->FAMI_CODIGO])->values()->all(),
            'zonasSinTerminar' => $ms->groupBy('FAMI_ID')->map(fn ($g) => ['code' => $g->first()->familia?->FAMI_CODIGO, 'total' => $g->count(),
                'done' => $g->whereIn('MARB_ESTADO', ['completed', 'cancelled'])->count()])->filter(fn ($z) => $z['done'] < $z['total'])->values()->all(),
        ];
    }

    /** Hora de fin del turno (maneja el turno nocturno: fin ≤ inicio → día siguiente). */
    public static function finDeTurno(Carbon $inicioJornada, string $ini, string $fin): Carbon
    {
        [$fh, $fm] = array_map('intval', explode(':', $fin));
        [$ih, $im] = array_map('intval', explode(':', $ini));
        $end = $inicioJornada->copy()->setTime($fh, $fm);
        if ($fh * 60 + $fm <= $ih * 60 + $im && $end->lte($inicioJornada)) {
            $end->addDay();
        }

        return $end;
    }

    public function vencida(Bodega $b): bool
    {
        return $b->BODE_JORNADAACTIVA && $b->BODE_JORNADAINICIO && $b->BODE_TURNOINICIO && $b->BODE_TURNOFIN
            && now()->gt(self::finDeTurno($b->BODE_JORNADAINICIO, $b->BODE_TURNOINICIO, $b->BODE_TURNOFIN));
    }

    public function finalizar(Bodega $b, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        $resumen = $this->resumenCierre($b);
        DB::transaction(function () use ($b, $actor, $resumen) {
            $ahora = now();
            $b->fill(['BODE_JORNADAACTIVA' => false, 'BODE_JORNADAPAUSA' => null])->save();
            Marbete::where('BODE_ID', $b->BODE_ID)->delTurno()->update(['MARB_ARCHIVADO' => true, 'MARB_ARCHIVADOAT' => $ahora,
                'MARB_MODIFICADOPOR' => $actor->usuario ?? 'SYSTEM', 'MARB_FECHAMODIFICADO' => $ahora]);
            Personal::where('BODE_ID', $b->BODE_ID)->whereNotNull('FAMI_ID')->update(['FAMI_ID' => null]);
            Jornada::where('BODE_ID', $b->BODE_ID)->whereNull('JORN_FIN')->update(['JORN_FIN' => $ahora, 'JORN_FINALIZADAPOR' => $actor->nombre,
                'JORN_RESUMEN' => json_encode($resumen), 'JORN_MODIFICADOPOR' => $actor->usuario ?? 'SYSTEM', 'JORN_FECHAMODIFICADO' => $ahora]);
            $b->familias()->where('FAMI_ESTADO', '!=', 'idle')->update(['FAMI_ESTADO' => 'idle']);
        });
        BitacoraServicio::registrar($b->BODE_ID, 'cycle_completed', "Jornada finalizada por {$actor->nombre}", [], $actor);
        TiempoReal::avisar($b->BODE_ID, 'jornada');

        return $resumen;
    }
}
