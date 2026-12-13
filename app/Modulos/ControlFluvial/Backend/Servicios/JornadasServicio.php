<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Modulos\ControlFluvial\Backend\Modelos\Jornada;
use App\Modulos\ControlFluvial\Backend\Modelos\Movimiento;
use App\Modulos\ControlFluvial\Backend\Modelos\Novedad;
use App\Modulos\ControlFluvial\Backend\Modelos\Parada;
use App\Modulos\ControlFluvial\Backend\Modelos\Rastro;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Oficina · jornadas que llegan de campo: lista con totales, detalle (viajes, paradas, conteos con su
 * auditoría, novedades y rastro) y lo que hace el supervisor: confirmar o descartar paradas sin confirmar
 * y registrar ajustes (movimientos de origen AJUSTE con motivo: nunca se edita lo que contó la tripulación).
 * Los totales oficiales salen siempre de FLU_MOVIMIENTOS (conteos + ajustes).
 */
class JornadasServicio
{
    public const CATEGORIAS = Movimiento::CATEGORIAS;

    /** Nombre de cada lancha (selector TIFL_EMBARCACION). */
    public static function lanchas(): array
    {
        return collect(CampoCatalogosServicio::lanchas())->pluck('nombre', 'codigo')->all();
    }

    /** Totales por jornada: [JORN_ID => ['SUBE' => [cat => n], 'BAJA' => …]] */
    protected static function totalesPorJornada(array $ids): array
    {
        if (! $ids) {
            return [];
        }
        $r = [];
        $filas = DB::table('FLU_MOVIMIENTOS as m')
            ->join('FLU_VIAJES as v', 'v.VIAJ_ID', '=', 'm.VIAJ_ID')
            ->join('FLU_PARADAS as p', 'p.PRDA_ID', '=', 'm.PRDA_ID')
            ->whereIn('v.JORN_ID', $ids)->where('p.PRDA_ESTADO', '<>', 'DESCARTADA')
            ->groupBy('v.JORN_ID', 'm.MOVI_TIPO', 'm.MOVI_CATEGORIA')
            ->selectRaw('v."JORN_ID" as j, m."MOVI_TIPO" as t, m."MOVI_CATEGORIA" as c, sum(m."MOVI_CANTIDAD") as n')
            ->get();
        foreach ($filas as $f) {
            $r[$f->j][$f->t][$f->c] = (int) $f->n;
        }

        return $r;
    }

    public static function lista(array $f): array
    {
        $desde = Carbon::parse($f['desde'] ?? now()->subDays(6)->toDateString())->toDateString();
        $hasta = Carbon::parse($f['hasta'] ?? now()->toDateString())->toDateString();
        $q = Jornada::query()->vigentes()->with(['ruta:RUTA_ID,RUTA_NOMBRE,RUTA_SERVICIO,RUTA_COLOR,RUTA_CODIGO', 'usuario:id,name,username'])
            ->whereBetween('JORN_FECHA', [$desde, $hasta])
            ->when(! empty($f['lancha']), fn ($q) => $q->where('JORN_LANCHA', $f['lancha']))
            ->when(! empty($f['estado']), fn ($q) => $q->where('JORN_ESTADO', $f['estado']))
            ->when(! empty($f['ruta']), fn ($q) => $q->where('RUTA_ID', (int) $f['ruta']))
            ->orderByDesc('JORN_FECHA')->orderByDesc('JORN_ABIERTA')->limit(500);
        $jornadas = $q->get();
        $ids = $jornadas->pluck('JORN_ID')->all();
        $tot = static::totalesPorJornada($ids);
        $cuentas = $ids ? DB::table('FLU_VIAJES as v')->leftJoin('FLU_PARADAS as p', 'p.VIAJ_ID', '=', 'v.VIAJ_ID')
            ->whereIn('v.JORN_ID', $ids)->groupBy('v.JORN_ID')
            ->selectRaw('v."JORN_ID" as j, count(distinct v."VIAJ_ID") as viajes,
                count(p."PRDA_ID") filter (where p."PRDA_ESTADO" <> \'DESCARTADA\') as paradas,
                count(p."PRDA_ID") filter (where p."PRDA_ESTADO" = \'SIN_CONFIRMAR\') as sin_confirmar,
                count(p."PRDA_ID") filter (where p."PRDA_SOSPECHOSO") as sospechosas')
            ->get()->keyBy('j') : collect();
        $novedades = $ids ? Novedad::query()->whereIn('JORN_ID', $ids)->groupBy('JORN_ID')->selectRaw('"JORN_ID" as j, count(*) as n, count(*) filter (where "NOVE_GRAVEDAD" = \'ALTA\') as altas')->get()->keyBy('j') : collect();
        $ultimo = $ids ? DB::table('FLU_RASTRO')->whereIn('JORN_ID', $ids)->groupBy('JORN_ID')->selectRaw('"JORN_ID" as j, max("RAST_TOMADO") as t')->pluck('t', 'j') : collect();
        $nombres = static::lanchas();

        $filas = $jornadas->map(function (Jornada $j) use ($tot, $cuentas, $novedades, $ultimo, $nombres) {
            $t = $tot[$j->JORN_ID] ?? [];
            $c = $cuentas[$j->JORN_ID] ?? null;
            $n = $novedades[$j->JORN_ID] ?? null;

            return [
                'id' => $j->JORN_ID, 'fecha' => $j->JORN_FECHA?->toDateString(), 'lancha' => $j->JORN_LANCHA, 'lancha_nombre' => $nombres[$j->JORN_LANCHA] ?? $j->JORN_LANCHA,
                'ruta' => $j->ruta ? trim(($j->ruta->RUTA_SERVICIO ? $j->ruta->RUTA_SERVICIO.' · ' : '').$j->ruta->RUTA_NOMBRE) : null, 'color' => $j->ruta?->RUTA_COLOR,
                'patron' => $j->usuario?->name ?: $j->usuario?->username, 'estado' => $j->JORN_ESTADO,
                'abierta' => $j->JORN_ABIERTA, 'cerrada' => $j->JORN_CERRADA,
                'horas' => $j->JORN_CERRADA ? round($j->JORN_ABIERTA->diffInMinutes($j->JORN_CERRADA) / 60, 1) : null,
                'horometro' => $j->JORN_HOROMETROFIN !== null && $j->JORN_HOROMETROINI !== null ? round($j->JORN_HOROMETROFIN - $j->JORN_HOROMETROINI, 1) : null,
                'viajes' => (int) ($c->viajes ?? 0), 'paradas' => (int) ($c->paradas ?? 0), 'sin_confirmar' => (int) ($c->sin_confirmar ?? 0), 'sospechosas' => (int) ($c->sospechosas ?? 0),
                'suben' => $t['SUBE'] ?? [], 'bajan' => $t['BAJA'] ?? [],
                'novedades' => (int) ($n->n ?? 0), 'novedades_altas' => (int) ($n->altas ?? 0),
                'ultimo_dato' => isset($ultimo[$j->JORN_ID]) ? Carbon::parse($ultimo[$j->JORN_ID]) : null,
                // Lista para pasar a TIEMPOS_FLUVIALES (la revisión completa se hace al consolidar)
                'consolidable' => $j->JORN_ESTADO === 'CERRADA' && ! (int) ($c->sin_confirmar ?? 0) && $j->ruta?->RUTA_CODIGO
                    && $j->JORN_HOROMETROINI !== null && $j->JORN_HOROMETROFIN !== null && $j->JORN_HOROMETROFIN >= $j->JORN_HOROMETROINI,
                'falta' => $j->JORN_ESTADO !== 'CERRADA' ? null : collect([
                    (int) ($c->sin_confirmar ?? 0) ? 'paradas sin confirmar' : null,
                    ! $j->ruta ? 'ruta' : (! $j->ruta->RUTA_CODIGO ? 'código de ruta' : null),
                    $j->JORN_HOROMETROINI === null || $j->JORN_HOROMETROFIN === null ? 'horómetro' : ($j->JORN_HOROMETROFIN < $j->JORN_HOROMETROINI ? 'horómetro (final < inicial)' : null),
                ])->filter()->join(', '),
            ];
        })->all();

        $kpi = [
            'jornadas' => count($filas),
            'abiertas' => collect($filas)->where('estado', 'ABIERTA')->count(),
            'viajes' => collect($filas)->sum('viajes'),
            'paradas' => collect($filas)->sum('paradas'),
            'personas' => collect($filas)->sum(fn ($x) => $x['suben']['PERSONAS'] ?? 0),
            'sin_confirmar' => Parada::query()->where('PRDA_ESTADO', 'SIN_CONFIRMAR')->count(),
            'por_consolidar' => collect($filas)->where('estado', 'CERRADA')->count(),
            'consolidables' => collect($filas)->where('consolidable', true)->count(),
        ];

        return ['filas' => $filas, 'kpi' => $kpi, 'desde' => $desde, 'hasta' => $hasta];
    }

    /** Todo lo de una jornada para la pantalla de detalle. */
    public static function detalle(Jornada $j): array
    {
        $j->load(['ruta', 'usuario:id,name,username', 'viajes.paradas.zona:ZONA_ID,ZONA_NOMBRE,ZONA_NOMBRELOCAL,ZONA_LAT,ZONA_LNG,ZONA_RADIO,ZONA_TIPO',
            'viajes.paradas.movimientos', 'novedades']);
        $nombres = static::lanchas();
        $totales = ['SUBE' => array_fill_keys(self::CATEGORIAS, 0), 'BAJA' => array_fill_keys(self::CATEGORIAS, 0)];
        $viajes = $j->viajes->map(function ($v) use (&$totales) {
            $tv = ['SUBE' => array_fill_keys(self::CATEGORIAS, 0), 'BAJA' => array_fill_keys(self::CATEGORIAS, 0)];
            $paradas = $v->paradas->map(function (Parada $p) use (&$tv, &$totales) {
                $tp = ['SUBE' => [], 'BAJA' => []];
                foreach ($p->movimientos as $m) {
                    $tp[$m->MOVI_TIPO][$m->MOVI_CATEGORIA] = ($tp[$m->MOVI_TIPO][$m->MOVI_CATEGORIA] ?? 0) + $m->MOVI_CANTIDAD;
                    if ($p->PRDA_ESTADO !== 'DESCARTADA') {
                        $tv[$m->MOVI_TIPO][$m->MOVI_CATEGORIA] += $m->MOVI_CANTIDAD;
                        $totales[$m->MOVI_TIPO][$m->MOVI_CATEGORIA] += $m->MOVI_CANTIDAD;
                    }
                }

                return [
                    'id' => $p->PRDA_ID, 'zona_id' => $p->ZONA_ID, 'zona' => $p->zona ? ($p->zona->ZONA_NOMBRELOCAL ?: $p->zona->ZONA_NOMBRE) : null,
                    'sitio' => $p->PRDA_NOMBRESITIO, 'llegada' => $p->PRDA_LLEGADA, 'zarpe' => $p->PRDA_ZARPE,
                    'minutos' => $p->PRDA_ZARPE ? (int) round($p->PRDA_LLEGADA->diffInSeconds($p->PRDA_ZARPE) / 60) : null,
                    'lat' => $p->PRDA_LAT, 'lng' => $p->PRDA_LNG, 'precision' => $p->PRDA_PRECISION, 'radio' => $p->PRDA_RADIO,
                    'origen' => $p->PRDA_ORIGEN, 'estado' => $p->PRDA_ESTADO, 'sospechoso' => $p->PRDA_SOSPECHOSO, 'indicios' => $p->PRDA_INDICIOS ?: [],
                    'revisado_por' => $p->PRDA_REVISADOPOR, 'revision' => $p->PRDA_FECHAREVISION, 'nota_revision' => $p->PRDA_NOTAREVISION,
                    'totales' => $tp,
                    'movimientos' => $p->movimientos->map(fn (Movimiento $m) => [
                        'id' => $m->MOVI_ID, 'tipo' => $m->MOVI_TIPO, 'categoria' => $m->MOVI_CATEGORIA, 'cantidad' => $m->MOVI_CANTIDAD,
                        'origen' => $m->MOVI_ORIGEN, 'donde' => $m->MOVI_DONDE, 'motivo' => $m->MOVI_MOTIVO, 'autor' => $m->MOVI_AUTOR,
                        'hora_dispositivo' => $m->MOVI_HORADISPOSITIVO, 'hora_servidor' => $m->MOVI_FECHACREADO,
                    ])->all(),
                ];
            })->all();

            return [
                'id' => $v->VIAJ_ID, 'numero' => $v->VIAJ_NUMERO, 'estado' => $v->VIAJ_ESTADO, 'inicio' => $v->VIAJ_INICIO, 'fin' => $v->VIAJ_FIN,
                'km' => $v->VIAJ_KM, 'tifl' => $v->TIFL_ID, 'paradas' => $paradas, 'totales' => $tv,
            ];
        })->all();

        $rastro = Rastro::query()->where('JORN_ID', $j->JORN_ID)->orderBy('RAST_TOMADO')->limit(20000)
            ->get(['RAST_LAT', 'RAST_LNG', 'RAST_PRECISION', 'RAST_VELOCIDAD', 'RAST_TOMADO', 'VIAJ_ID'])
            ->map(fn ($r) => [round($r->RAST_LAT, 6), round($r->RAST_LNG, 6), $r->RAST_TOMADO->getTimestamp(), $r->VIAJ_ID, $r->RAST_VELOCIDAD])->all();

        return [
            'jornada' => $j, 'lancha_nombre' => $nombres[$j->JORN_LANCHA] ?? $j->JORN_LANCHA,
            'viajes' => $viajes, 'totales' => $totales, 'rastro' => $rastro,
            'novedades' => $j->novedades->map(fn (Novedad $n) => [
                'id' => $n->NOVE_ID, 'tipo' => $n->NOVE_TIPO, 'gravedad' => $n->NOVE_GRAVEDAD, 'descripcion' => $n->NOVE_DESCRIPCION, 'hora' => $n->NOVE_HORA,
                'lat' => $n->NOVE_LAT, 'lng' => $n->NOVE_LNG, 'foto' => (bool) $n->NOVE_FOTO, 'autor' => $n->NOVE_CREADOPOR, 'revisada' => (bool) $n->NOVE_FECHAREVISION,
            ])->all(),
            'paradas_mapa' => collect($viajes)->flatMap(fn ($v) => collect($v['paradas'])->map(fn ($p) => [
                'id' => $p['id'], 'viaje' => $v['numero'], 'lat' => $p['lat'], 'lng' => $p['lng'], 'nombre' => $p['zona'] ?: ($p['sitio'] ?: 'Sitio sin zona'),
                'estado' => $p['estado'], 'llegada' => $p['llegada']?->format('H:i'), 'suben' => $p['totales']['SUBE']['PERSONAS'] ?? 0, 'bajan' => $p['totales']['BAJA']['PERSONAS'] ?? 0,
            ]))->filter(fn ($p) => $p['lat'] !== null)->values()->all(),
        ];
    }

    /** Bandeja del supervisor: paradas sin confirmar y novedades graves sin revisar. */
    public static function bandeja(): array
    {
        $nombres = static::lanchas();
        $paradas = Parada::query()->where('PRDA_ESTADO', 'SIN_CONFIRMAR')
            ->with(['viaje.jornada.usuario:id,name,username', 'zona:ZONA_ID,ZONA_NOMBRE,ZONA_NOMBRELOCAL', 'movimientos'])
            ->orderByDesc('PRDA_LLEGADA')->limit(300)->get()
            ->map(fn (Parada $p) => [
                'id' => $p->PRDA_ID, 'jornada' => $p->viaje?->JORN_ID, 'viaje' => $p->viaje?->VIAJ_NUMERO,
                'fecha' => $p->viaje?->jornada?->JORN_FECHA?->toDateString(), 'lancha' => $nombres[$p->viaje?->jornada?->JORN_LANCHA] ?? $p->viaje?->jornada?->JORN_LANCHA,
                'patron' => $p->viaje?->jornada?->usuario?->name, 'zona_id' => $p->ZONA_ID,
                'zona' => $p->zona ? ($p->zona->ZONA_NOMBRELOCAL ?: $p->zona->ZONA_NOMBRE) : ($p->PRDA_NOMBRESITIO ?: 'Sitio sin zona'),
                'llegada' => $p->PRDA_LLEGADA, 'zarpe' => $p->PRDA_ZARPE, 'minutos' => $p->PRDA_ZARPE ? (int) round($p->PRDA_LLEGADA->diffInSeconds($p->PRDA_ZARPE) / 60) : null,
                'lat' => $p->PRDA_LAT, 'lng' => $p->PRDA_LNG, 'precision' => $p->PRDA_PRECISION, 'sospechoso' => $p->PRDA_SOSPECHOSO,
                'conteos' => $p->movimientos->sum(fn ($m) => abs($m->MOVI_CANTIDAD)),
            ])->all();
        $novedades = Novedad::query()->whereNull('NOVE_FECHAREVISION')->whereIn('NOVE_GRAVEDAD', ['ALTA', 'MEDIA'])
            ->where('NOVE_HORA', '>=', now()->subDays(30))->with('jornada:JORN_ID,JORN_LANCHA,JORN_FECHA')
            ->orderByRaw('case "NOVE_GRAVEDAD" when \'ALTA\' then 0 else 1 end')->orderByDesc('NOVE_HORA')->limit(200)->get()
            ->map(fn (Novedad $n) => [
                'id' => $n->NOVE_ID, 'jornada' => $n->JORN_ID, 'lancha' => $nombres[$n->jornada?->JORN_LANCHA] ?? $n->jornada?->JORN_LANCHA,
                'tipo' => $n->NOVE_TIPO, 'gravedad' => $n->NOVE_GRAVEDAD, 'descripcion' => $n->NOVE_DESCRIPCION, 'hora' => $n->NOVE_HORA,
                'foto' => (bool) $n->NOVE_FOTO, 'autor' => $n->NOVE_CREADOPOR,
            ])->all();

        return ['paradas' => $paradas, 'novedades' => $novedades];
    }

    /** Supervisor: confirma una parada (y elige la zona si no la tenía). */
    public static function confirmar(Parada $p, ?int $zonaId, ?string $nota): Parada
    {
        ConsolidacionServicio::exigirEditable($p);
        if ($p->PRDA_ESTADO === 'DESCARTADA') {
            throw ValidationException::withMessages(['parada' => 'La parada está descartada.']);
        }
        if ($zonaId) {
            abort_unless(Zona::query()->vigentes()->whereKey($zonaId)->exists(), 422, 'La zona no existe.');
            if ($zonaId !== $p->ZONA_ID) {
                $nota = trim(($nota ? $nota.' · ' : '').'Zona cambiada en oficina (antes: '.($p->ZONA_ID ?: 'sin zona').').');
                $p->ZONA_ID = $zonaId;
            }
        }
        $p->fill(['PRDA_ESTADO' => 'CONFIRMADA', 'PRDA_REVISADOPOR' => Parada::autor(), 'PRDA_FECHAREVISION' => now(), 'PRDA_NOTAREVISION' => $nota ? mb_substr($nota, 0, 300) : null])->save();

        return $p;
    }

    public static function descartar(Parada $p, string $nota): Parada
    {
        ConsolidacionServicio::exigirEditable($p);
        if ($p->movimientos()->where('MOVI_CANTIDAD', '<>', 0)->exists()) {
            $neto = (int) $p->movimientos()->sum(DB::raw('abs("MOVI_CANTIDAD")'));
            if ($neto > 0) {
                throw ValidationException::withMessages(['parada' => 'La parada tiene conteos: no se descarta. Si están mal, registra un ajuste.']);
            }
        }
        $p->fill(['PRDA_ESTADO' => 'DESCARTADA', 'PRDA_REVISADOPOR' => Parada::autor(), 'PRDA_FECHAREVISION' => now(), 'PRDA_NOTAREVISION' => mb_substr($nota, 0, 300)])->save();

        return $p;
    }

    /** Ajuste desde la oficina: un movimiento más (cantidad ±) con motivo. Nunca se edita lo de campo. */
    public static function ajustar(Parada $p, string $tipo, string $categoria, int $cantidad, string $motivo): Movimiento
    {
        ConsolidacionServicio::exigirEditable($p);
        if ($cantidad === 0) {
            throw ValidationException::withMessages(['cantidad' => 'El ajuste no puede ser cero.']);
        }
        $actual = (int) $p->movimientos()->where('MOVI_TIPO', $tipo)->where('MOVI_CATEGORIA', $categoria)->sum('MOVI_CANTIDAD');
        if ($actual + $cantidad < 0) {
            throw ValidationException::withMessages(['cantidad' => 'Con ese ajuste el total quedaría negativo (hoy hay '.$actual.').']);
        }
        // Coherencia a bordo: en el viaje no puede bajar más de lo que subió (paradas en orden de llegada)
        $paradas = Parada::query()->where('VIAJ_ID', $p->VIAJ_ID)->where('PRDA_ESTADO', '<>', 'DESCARTADA')
            ->orderBy('PRDA_LLEGADA')->orderBy('PRDA_ID')->with(['movimientos' => fn ($q) => $q->where('MOVI_CATEGORIA', $categoria)])->get();
        $abordo = 0;
        foreach ($paradas as $x) {
            foreach ($x->movimientos as $m) {
                $abordo += ($m->MOVI_TIPO === 'SUBE' ? 1 : -1) * (int) $m->MOVI_CANTIDAD;
            }
            if ($x->PRDA_ID === $p->PRDA_ID) {
                $abordo += ($tipo === 'SUBE' ? 1 : -1) * $cantidad;
            }
            if ($abordo < 0) {
                throw ValidationException::withMessages(['cantidad' => 'Con ese ajuste bajarían más de los que subieron en el viaje (en «'
                    .($x->zona->ZONA_NOMBRE ?? $x->PRDA_NOMBRESITIO ?? 'una parada').'»). Ajusta también lo que subió.']);
            }
        }

        return Movimiento::query()->create([
            'MOVI_UUID' => (string) Str::uuid(), 'PRDA_ID' => $p->PRDA_ID, 'VIAJ_ID' => $p->VIAJ_ID,
            'MOVI_TIPO' => $tipo, 'MOVI_CATEGORIA' => $categoria, 'MOVI_CANTIDAD' => $cantidad,
            'MOVI_ORIGEN' => 'AJUSTE', 'MOVI_MOTIVO' => mb_substr($motivo, 0, 300), 'MOVI_AUTOR' => Movimiento::autor(), 'MOVI_DONDE' => 'OFICINA',
            'MOVI_HORADISPOSITIVO' => now(),
        ]);
    }
}
