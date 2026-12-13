<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Modulos\ControlFluvial\Backend\Modelos\Jornada;
use App\Modulos\ControlFluvial\Backend\Modelos\Parada;
use App\Modulos\ControlFluvial\Backend\Modelos\Ruta;
use App\Modulos\ControlFluvial\Backend\Modelos\Viaje;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvial;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvialIndisponibilidad;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fase 3 · Consolidación: cada viaje de una jornada cerrada y revisada se vuelve una fila de TIEMPOS_FLUVIALES
 * (la tabla del registro manual, el panel fluvial y los reportes), igual que si se hubiera digitado:
 *   - cantidades = lo que SUBIÓ en el viaje (conteos + ajustes, sin paradas descartadas);
 *   - remesas / agrícolas / construcción en kg (bultos × FLUVIAL_BULTO_PESO_KG / FLUVIAL_BULTO_CONST_PESO_KG),
 *     como hace TiempoFluvialController;
 *   - horómetro: la jornada lo toma al abrir y al cerrar (D7), así que las horas de motor se reparten entre los
 *     viajes en proporción a su duración y se encadenan (anterior → actual). La suma da exacto fin − inicio.
 * La lancha no puede estar en una indisponibilidad a la hora del viaje (misma regla del formulario).
 * Revertir borra (borrado lógico) esas filas y deja la jornada otra vez CERRADA para corregirla.
 */
class ConsolidacionServicio
{
    /** Columna de TIEMPOS_FLUVIALES de cada categoría y si va en kg (factor). */
    public const COLUMNAS = [
        'PERSONAS' => ['TIFL_PERSONAS', null],
        'SEMOVIENTES' => ['TIFL_SEMOVIENTES', null],
        'MOTOS' => ['TIFL_MOTOS', null],
        'BULTOS_REMESA' => ['TIFL_REMESAS', 'bulto'],
        'BULTOS_AGRICOLA' => ['TIFL_AGRICOLAS', 'bulto'],
        'BULTOS_CONSTRUCCION' => ['TIFL_CONSTRUCCION', 'construccion'],
    ];

    public static function pesos(): array
    {
        $g = fn ($k, $d) => function_exists('getGlobalParameter') ? (float) getGlobalParameter($k, $d) : (float) $d;

        return ['bulto' => $g('FLUVIAL_BULTO_PESO_KG', 25), 'construccion' => $g('FLUVIAL_BULTO_CONST_PESO_KG', 50)];
    }

    /** ¿La lancha estaba indisponible en ese momento? (TIEMPOS_FLUVIALES_INDISPO) */
    protected static function indisponible(string $lancha, Carbon $t): ?object
    {
        return TiempoFluvialIndisponibilidad::query()->where('TIFL_EMBARCACION', $lancha)
            ->where('TIFL_FECHA_INICIO', '<=', $t)->where('TIFL_FECHA_FIN', '>=', $t)->first();
    }

    /** Totales que SUBIERON / BAJARON por viaje: [VIAJ_ID => ['SUBE' => [cat => n], 'BAJA' => …]] */
    protected static function totalesViajes(array $ids): array
    {
        $r = [];
        if (! $ids) {
            return $r;
        }
        DB::table('FLU_MOVIMIENTOS as m')->join('FLU_PARADAS as p', 'p.PRDA_ID', '=', 'm.PRDA_ID')
            ->whereIn('m.VIAJ_ID', $ids)->where('p.PRDA_ESTADO', '<>', 'DESCARTADA')
            ->groupBy('m.VIAJ_ID', 'm.MOVI_TIPO', 'm.MOVI_CATEGORIA')
            ->selectRaw('m."VIAJ_ID" as v, m."MOVI_TIPO" as t, m."MOVI_CATEGORIA" as c, sum(m."MOVI_CANTIDAD") as n')
            ->get()->each(function ($f) use (&$r) {
                $r[$f->v][$f->t][$f->c] = (int) $f->n;
            });

        return $r;
    }

    /**
     * Revisión previa (lo que se va a crear y lo que lo impide). $o: ruta_id, horometro_ini, horometro_fin
     * (correcciones del supervisor, solo se guardan al consolidar).
     */
    public static function revisar(Jornada $j, array $o = []): array
    {
        $problemas = [];
        $avisos = [];
        $j->loadMissing(['ruta', 'viajes.paradas']);

        if ($j->JORN_ESTADO === 'ABIERTA') {
            $problemas[] = 'La jornada sigue abierta: la cierra el patrón desde el celular.';
        } elseif ($j->JORN_ESTADO === 'CONSOLIDADA') {
            $problemas[] = 'La jornada ya está consolidada.';
        }

        // Ruta → código del selector TIFL_RUTA
        $ruta = ! empty($o['ruta_id']) ? Ruta::query()->find((int) $o['ruta_id']) : $j->ruta;
        $codigosRuta = RutasServicio::codigosTiflRuta();
        if (! $ruta) {
            $problemas[] = 'Falta la ruta de la jornada: elígela.';
        } elseif (! $ruta->RUTA_CODIGO || ! array_key_exists($ruta->RUTA_CODIGO, $codigosRuta)) {
            $problemas[] = 'La ruta «'.$ruta->RUTA_NOMBRE.'» no tiene código del selector de rutas (TIFL_RUTA): asígnalo en Rutas y servicios.';
        }

        // Horómetros
        $ini = array_key_exists('horometro_ini', $o) && $o['horometro_ini'] !== null && $o['horometro_ini'] !== '' ? round((float) $o['horometro_ini'], 1) : $j->JORN_HOROMETROINI;
        $fin = array_key_exists('horometro_fin', $o) && $o['horometro_fin'] !== null && $o['horometro_fin'] !== '' ? round((float) $o['horometro_fin'], 1) : $j->JORN_HOROMETROFIN;
        if ($ini === null || $fin === null) {
            $problemas[] = 'Falta el horómetro '.($ini === null ? 'inicial' : 'final').': escríbelo (mira la foto si la hay).';
        } elseif ($fin < $ini) {
            $problemas[] = 'El horómetro final ('.self::n($fin).') es menor que el inicial ('.self::n($ini).').';
        }
        if ($ini !== null && $fin !== null && $fin >= $ini && $j->JORN_CERRADA) {
            $horasReloj = $j->JORN_ABIERTA->diffInMinutes($j->JORN_CERRADA) / 60;
            if ($fin - $ini > $horasReloj + 1) {
                $avisos[] = 'El horómetro marca '.self::n($fin - $ini).' h de motor y la jornada duró '.self::n($horasReloj).' h: revisa los valores.';
            }
        }
        if ($ini !== null) {
            $previo = DB::table('TIEMPOS_FLUVIALES')->whereNull('TIFL_FECHAELIMINADO')->where('TIFL_EMBARCACION', $j->JORN_LANCHA)
                ->where('TIFL_FECHA_INICIO', '<', $j->JORN_ABIERTA)
                ->selectRaw('max('.CampoCatalogosServicio::SQL_HOROMETRO.') as h')->value('h');
            if ($previo !== null && $ini + 0.05 < (float) $previo) {
                $avisos[] = 'El horómetro inicial ('.self::n($ini).') es menor que el último registrado para la lancha ('.self::n((float) $previo).').';
            }
        }

        // Paradas sin revisar
        $sinConfirmar = $j->viajes->flatMap->paradas->whereIn('PRDA_ESTADO', ['SIN_CONFIRMAR', 'PROPUESTA'])->count();
        if ($sinConfirmar) {
            $problemas[] = $sinConfirmar === 1 ? 'Hay 1 parada sin confirmar: confírmala o descártala.' : "Hay $sinConfirmar paradas sin confirmar: confírmalas o descártalas.";
        }
        $sospechosas = $j->viajes->flatMap->paradas->where('PRDA_SOSPECHOSO', true)->where('PRDA_ESTADO', '<>', 'DESCARTADA')->count();
        if ($sospechosas) {
            $avisos[] = "$sospechosas ".($sospechosas === 1 ? 'parada tiene' : 'paradas tienen').' indicios de ubicación simulada.';
        }

        // Viajes → filas
        $tot = static::totalesViajes($j->viajes->pluck('VIAJ_ID')->all());
        $pesos = static::pesos();
        $viajes = $j->viajes->filter(function (Viaje $v) use ($tot) {
            $paradas = $v->paradas->where('PRDA_ESTADO', '<>', 'DESCARTADA')->count();

            return $paradas > 0 || ! empty(array_filter($tot[$v->VIAJ_ID]['SUBE'] ?? []));
        })->values();
        $omitidos = $j->viajes->count() - $viajes->count();
        if ($omitidos) {
            $avisos[] = $omitidos === 1 ? '1 viaje sin paradas ni conteos no se pasa (su tiempo se reparte entre los demás).' : "$omitidos viajes sin paradas ni conteos no se pasan (su tiempo se reparte entre los demás).";
        }
        if (! $viajes->count() && $j->JORN_ESTADO !== 'ABIERTA') {
            $problemas[] = 'No hay viajes con paradas o conteos para pasar.';
        }

        // Reparto del horómetro por duración del viaje
        $finJ = $j->JORN_CERRADA ?: now();
        $dur = $viajes->map(fn (Viaje $v) => max(1, (int) round($v->VIAJ_INICIO->diffInSeconds($v->VIAJ_FIN ?: $finJ) / 60)))->all();
        $suma = array_sum($dur) ?: 1;
        $total = ($ini !== null && $fin !== null && $fin >= $ini) ? round($fin - $ini, 1) : 0.0;
        $acum = $ini ?? 0.0;
        $repartido = 0.0;

        $filas = [];
        foreach ($viajes as $i => $v) {
            $ultimo = $i === $viajes->count() - 1;
            $horas = $ultimo ? round($total - $repartido, 1) : round($total * $dur[$i] / $suma, 1);
            $repartido = round($repartido + $horas, 1);
            $anterior = $acum;
            $acum = round($acum + $horas, 1);
            $sube = $tot[$v->VIAJ_ID]['SUBE'] ?? [];
            $baja = $tot[$v->VIAJ_ID]['BAJA'] ?? [];
            $cant = [];
            $bultos = [];
            foreach (self::COLUMNAS as $cat => [$col, $peso]) {
                $n = max(0, (int) ($sube[$cat] ?? 0));
                $bultos[$col] = $n;
                $cant[$col] = $peso ? (int) round($n * $pesos[$peso]) : $n;
            }
            if (($sube['PERSONAS'] ?? 0) !== ($baja['PERSONAS'] ?? 0)) {
                $avisos[] = 'Viaje '.$v->VIAJ_NUMERO.': subieron '.($sube['PERSONAS'] ?? 0).' personas y bajaron '.($baja['PERSONAS'] ?? 0).'.';
            }
            if ($ind = static::indisponible($j->JORN_LANCHA, $v->VIAJ_INICIO)) {
                $problemas[] = 'Viaje '.$v->VIAJ_NUMERO.': la lancha figura indisponible ('.$ind->TIFL_CAUSAL_INDISPONIBILIDAD.') del '
                    .Carbon::parse($ind->TIFL_FECHA_INICIO)->format('d/m H:i').' al '.Carbon::parse($ind->TIFL_FECHA_FIN)->format('d/m H:i').'.';
            }
            $filas[] = [
                'viaje_id' => $v->VIAJ_ID, 'numero' => $v->VIAJ_NUMERO, 'inicio' => $v->VIAJ_INICIO, 'fin' => $v->VIAJ_FIN,
                'minutos' => $dur[$i], 'paradas' => $v->paradas->where('PRDA_ESTADO', '<>', 'DESCARTADA')->count(),
                'horas' => $horas, 'anterior' => $anterior, 'actual' => $acum,
                'cantidades' => $cant, 'bultos' => $bultos,
            ];
        }

        // ¿Ya lo digitaron a mano? (filas del mismo día y lancha que no vienen de un viaje de campo)
        $manuales = DB::table('TIEMPOS_FLUVIALES as t')->whereNull('t.TIFL_FECHAELIMINADO')
            ->where('t.TIFL_EMBARCACION', $j->JORN_LANCHA)->whereDate('t.TIFL_FECHA_INICIO', $j->JORN_FECHA)
            ->whereNotExists(fn ($q) => $q->from('FLU_VIAJES as v')->whereColumn('v.TIFL_ID', 't.TIFL_ID'))
            ->count();
        if ($manuales) {
            $avisos[] = "Ya hay $manuales ".($manuales === 1 ? 'viaje registrado' : 'viajes registrados').' a mano para esta lancha ese día en «Viajes registrados»: revisa que no se dupliquen.';
        }

        return [
            'listo' => ! $problemas, 'problemas' => array_values(array_unique($problemas)), 'avisos' => array_values(array_unique($avisos)),
            'ruta' => $ruta ? ['id' => $ruta->RUTA_ID, 'nombre' => $ruta->RUTA_NOMBRE, 'codigo' => $ruta->RUTA_CODIGO, 'texto' => $codigosRuta[$ruta->RUTA_CODIGO] ?? null] : null,
            'horometro_ini' => $ini, 'horometro_fin' => $fin, 'horas' => $total, 'filas' => $filas,
            'totales' => collect(array_keys(self::COLUMNAS))->mapWithKeys(fn ($c) => [self::COLUMNAS[$c][0] => collect($filas)->sum(fn ($f) => $f['cantidades'][self::COLUMNAS[$c][0]])])->all(),
            'pesos' => $pesos,
        ];
    }

    /** Pasa la jornada a TIEMPOS_FLUVIALES. Devuelve cuántas filas creó. */
    public static function consolidar(Jornada $j, array $o = []): int
    {
        return DB::transaction(function () use ($j, $o) {
            $j = Jornada::query()->whereKey($j->JORN_ID)->lockForUpdate()->firstOrFail();
            $plan = static::revisar($j, $o);
            if (! $plan['listo']) {
                throw ValidationException::withMessages(['jornada' => implode(' ', $plan['problemas'])]);
            }
            $autor = Jornada::autor();
            $historial = $j->JORN_CONSOLIDACION ?: [];
            $cambios = [];
            if (! empty($o['ruta_id']) && (int) $o['ruta_id'] !== (int) $j->RUTA_ID) {
                $cambios['ruta'] = [$j->RUTA_ID, (int) $o['ruta_id']];
                $j->RUTA_ID = (int) $o['ruta_id'];
            }
            foreach (['ini' => 'JORN_HOROMETROINI', 'fin' => 'JORN_HOROMETROFIN'] as $k => $col) {
                if ($j->$col === null || abs((float) $plan['horometro_'.$k] - (float) $j->$col) > 0.01) {
                    $cambios['horometro_'.$k] = [$j->$col, $plan['horometro_'.$k]];
                    $j->$col = $plan['horometro_'.$k];
                }
            }

            $ids = [];
            foreach ($plan['filas'] as $f) {
                $t = TiempoFluvial::query()->create([
                    'TIFL_FECHA_INICIO' => $f['inicio'],
                    'TIFL_EMBARCACION' => $j->JORN_LANCHA,
                    'EMPL_ID' => 1, // igual que el registro manual (TiempoFluvialController)
                    'TIFL_RUTA' => $plan['ruta']['codigo'],
                    'TIFL_METRICA_ANTERIOR' => number_format($f['anterior'], 1, '.', ''),
                    'TIFL_METRICA_ACTUAL' => number_format($f['actual'], 1, '.', ''),
                ] + $f['cantidades']);
                Viaje::query()->whereKey($f['viaje_id'])->update([
                    'TIFL_ID' => $t->TIFL_ID, 'VIAJ_ESTADO' => 'CONSOLIDADO', 'VIAJ_MODIFICADOPOR' => $autor, 'VIAJ_FECHAMODIFICADO' => now(),
                ]);
                $ids[] = $t->TIFL_ID;
            }

            $historial[] = ['accion' => 'CONSOLIDAR', 'por' => $autor, 'fecha' => now()->toIso8601String(), 'tifl' => $ids,
                'horas' => $plan['horas'], 'cambios' => $cambios ?: null, 'avisos' => $plan['avisos'] ?: null];
            $j->fill(['JORN_ESTADO' => 'CONSOLIDADA', 'JORN_CONSOLIDADA' => now(), 'JORN_CONSOLIDADAPOR' => $autor, 'JORN_CONSOLIDACION' => $historial])->save();

            return count($ids);
        });
    }

    /** Deshace la consolidación: borra (lógico) las filas creadas y deja la jornada CERRADA. */
    public static function revertir(Jornada $j, string $motivo): int
    {
        return DB::transaction(function () use ($j, $motivo) {
            $j = Jornada::query()->whereKey($j->JORN_ID)->lockForUpdate()->firstOrFail();
            if ($j->JORN_ESTADO !== 'CONSOLIDADA') {
                throw ValidationException::withMessages(['jornada' => 'La jornada no está consolidada.']);
            }
            $autor = Jornada::autor();
            $viajes = Viaje::query()->where('JORN_ID', $j->JORN_ID)->whereNotNull('TIFL_ID')->get();
            $editadas = 0;
            foreach ($viajes as $v) {
                if ($t = TiempoFluvial::query()->find($v->TIFL_ID)) {
                    if ($t->TIFL_FECHAMODIFICADO && $j->JORN_CONSOLIDADA && Carbon::parse($t->TIFL_FECHAMODIFICADO)->gt($j->JORN_CONSOLIDADA->copy()->addMinute())) {
                        $editadas++;
                    }
                    $t->delete();
                }
                $v->fill(['TIFL_ID' => null, 'VIAJ_ESTADO' => 'CERRADO'])->save();
            }
            $historial = $j->JORN_CONSOLIDACION ?: [];
            $historial[] = ['accion' => 'REVERTIR', 'por' => $autor, 'fecha' => now()->toIso8601String(), 'motivo' => mb_substr($motivo, 0, 300),
                'tifl' => $viajes->pluck('TIFL_ID')->all(), 'editadas' => $editadas];
            $j->fill(['JORN_ESTADO' => 'CERRADA', 'JORN_CONSOLIDADA' => null, 'JORN_CONSOLIDADAPOR' => null, 'JORN_CONSOLIDACION' => $historial])->save();

            return $viajes->count();
        });
    }

    /** Consolida varias jornadas (las que estén listas); devuelve [id => 'ok'|mensaje]. */
    public static function lote(array $ids): array
    {
        $r = [];
        foreach (Jornada::query()->vigentes()->whereIn('JORN_ID', $ids)->get() as $j) {
            try {
                $n = static::consolidar($j);
                $r[$j->JORN_ID] = ['ok' => true, 'filas' => $n];
            } catch (ValidationException $e) {
                $r[$j->JORN_ID] = ['ok' => false, 'mensaje' => collect($e->errors())->flatten()->join(' ')];
            }
        }

        return $r;
    }

    /** Bloquea cambios de oficina sobre jornadas ya consolidadas (hay que revertir primero). */
    public static function exigirEditable(Parada $p): void
    {
        $estado = DB::table('FLU_VIAJES as v')->join('FLU_JORNADAS as j', 'j.JORN_ID', '=', 'v.JORN_ID')
            ->where('v.VIAJ_ID', $p->VIAJ_ID)->value('j.JORN_ESTADO');
        if ($estado === 'CONSOLIDADA') {
            throw ValidationException::withMessages(['parada' => 'La jornada ya está consolidada en Viajes registrados: revierte la consolidación para hacer cambios.']);
        }
    }

    protected static function n($x): string
    {
        return number_format((float) $x, 1, ',', '.');
    }
}
