<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Commands;

use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvial;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use App\Modulos\Transporte\Backend\Modelos\Preoperacional;
use App\Modulos\Transporte\Backend\Modelos\Tanqueo;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Carga histórica de lecturas de horómetro/odómetro desde la operación: viajes fluviales,
 * tanqueos, reportes de ruta (preoperacionales), apuntamientos agrícolas y checklist de
 * montacargas. Idempotente: se puede correr las veces que se quiera (actualiza, no duplica).
 * Solo carga lo que tenga equipo enlazado (ver mantenimiento:importar-equipos).
 */
class SincronizarLecturas extends Command
{
    protected $signature = 'mantenimiento:sincronizar-lecturas
        {--desde= : Solo registros desde esta fecha (AAAA-MM-DD)}';

    protected $description = 'Mantenimiento: carga (idempotente) las lecturas históricas de horas/km desde viajes, tanqueos, preoperacionales, apuntamientos y checklist de montacargas';

    public function handle(): int
    {
        if (! Fuentes::disponible()) {
            $this->error('El núcleo de mantenimiento no está instalado (migre administrativa-mantenimiento).');

            return self::FAILURE;
        }
        $desde = $this->option('desde') ? Carbon::parse($this->option('desde'))->startOfDay() : null;
        $r = static::sincronizar($desde, fn ($origen, $n) => $this->line(sprintf('  %-15s %6d registros revisados', $origen, $n)));

        $this->newLine();
        $this->table(['Origen', 'Válidas', 'Advertencia', 'Descartadas'], $r['lecturas']);
        $this->info('Equipos recalculados: '.$r['recalculados']);

        return self::SUCCESS;
    }

    /**
     * @param  callable|null  $avance  fn(string $origen, int $revisados)
     * @return array{revisados: array, lecturas: array, recalculados: int}
     */
    public static function sincronizar(?Carbon $desde = null, ?callable $avance = null): array
    {
        $antes = LecturasServicio::$recalcular;
        LecturasServicio::$recalcular = false;
        $revisados = [];
        try {
            $fuentes = [
                'FLUVIAL' => [TiempoFluvial::query()->whereNotNull('TIFL_METRICA_ACTUAL')->when($desde, fn ($q) => $q->where('TIFL_FECHA_INICIO', '>=', $desde)), 'tiempoFluvial'],
                'TANQUEO' => [Tanqueo::query()->when($desde, fn ($q) => $q->where('TANQ_FECHAHORA', '>=', $desde)), 'tanqueo'],
                'PREOPERACIONAL' => [Preoperacional::query()->when($desde, fn ($q) => $q->where('PREO_FECHA', '>=', $desde->toDateString())), 'preoperacional'],
                'APUNTAMIENTO' => [Apuntamiento::query()->whereNotNull('APUN_METRICAACTUAL')->when($desde, fn ($q) => $q->where('APUN_FECHA', '>=', $desde->toDateString())), 'apuntamiento'],
            ];
            foreach ($fuentes as $origen => [$q, $metodo]) {
                $n = 0;
                $q->orderBy($q->getModel()->getKeyName())->chunk(200, function ($filas) use (&$n, $metodo) {
                    foreach ($filas as $m) {
                        Fuentes::{$metodo}($m);
                        $n++;
                    }
                });
                $revisados[$origen] = $n;
                $avance && $avance($origen, $n);
            }

            $n = 0;
            $tramites = DB::table('TRAMITESRADICADOS')->whereNull('TRRA_FECHAELIMINADO')->distinct()->pluck('TRAM_ID')
                ->filter(fn ($t) => Fuentes::esTramiteMontacargas($t));
            foreach (DB::table('TRAMITESRADICADOS')->whereIn('TRAM_ID', $tramites->all() ?: [0])->whereNull('TRRA_FECHAELIMINADO')
                ->when($desde, fn ($q) => $q->where('TRRA_FECHACREADO', '>=', $desde))->orderBy('TRRA_ID')->pluck('TRRA_ID') as $id) {
                Fuentes::checklistMontacargas((int) $id, false); // histórico: solo lecturas, sin OT
                $n++;
            }
            $revisados['CHECKLIST'] = $n;
            $avance && $avance('CHECKLIST', $n);
        } finally {
            LecturasServicio::$recalcular = $antes;
        }

        // Lectura actual y programación de los equipos con lecturas.
        $equipos = DB::table('MTTO_LECTURAS')->distinct()->pluck('ACFI_ID');
        foreach ($equipos as $id) {
            Fuentes::seguro('lectura actual equipo #'.$id, fn () => LecturasServicio::actualizarActual((int) $id));
        }
        $recalculados = 0;
        foreach ($equipos as $id) {
            $recalculados += Fuentes::seguro('recalcular equipo #'.$id, function () use ($id) {
                ProgramadorServicio::recalcular((int) $id);

                return 1;
            }) ?? 0;
        }

        $lecturas = DB::table('MTTO_LECTURAS')->selectRaw('"MTLE_ORIGEN" o, "MTLE_ESTADO" e, count(*) n')->groupBy('MTLE_ORIGEN', 'MTLE_ESTADO')->get()
            ->groupBy('o')->map(fn ($g, $o) => [$o, (int) ($g->firstWhere('e', 'VALIDA')->n ?? 0), (int) ($g->firstWhere('e', 'ADVERTENCIA')->n ?? 0), (int) ($g->firstWhere('e', 'DESCARTADA')->n ?? 0)])
            ->values()->all();

        return ['revisados' => $revisados, 'lecturas' => $lecturas, 'recalculados' => $recalculados];
    }
}
