<?php

namespace App\Modulos\Transporte\Backend\Servicios\CargueT2;

use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Comparativa SAP ↔ T2: los marbetes del turno (cargados desde SAP en Indega) frente al tablero del día.
 * Traducción de Indega `orden-t2.ts › compararSapT2 / resumenMarbetesRuta`.
 *
 * Lectura de SOLO LECTURA de las tablas de Indega (IDG_MARBETES, IDG_FAMILIAS): no usa clases de Indega
 * ni escribe nada. Si Indega no está instalado (sin tablas), la pestaña dice que no hay datos.
 * El cruce marbete → ruta es el mismo que ordena la cola (OrdenT2Servicio::buscarRuta).
 */
class ComparativaSapT2
{
    public static function disponible(): bool
    {
        try {
            return Schema::hasTable('IDG_MARBETES');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Marbetes vivos del turno (no archivados, no cancelados, no borrados): ruta, nombre, estado, familia, pallet. */
    public static function marbetesDelTurno(): array
    {
        if (! static::disponible()) {
            return [];
        }
        $q = DB::table('IDG_MARBETES as m')
            ->where('m.MARB_ARCHIVADO', false)
            ->where('m.MARB_ESTADO', '!=', 'cancelled')
            ->whereNull('m.MARB_FECHAELIMINADO');
        if (Schema::hasTable('IDG_FAMILIAS')) {
            $q->leftJoin('IDG_FAMILIAS as f', 'f.FAMI_ID', '=', 'm.FAMI_ID')->addSelect('f.FAMI_CODIGO as familia');
        }

        return $q->addSelect('m.MARB_RUTA as ruta', 'm.MARB_RUTANOMBRE as rutaNombre', 'm.MARB_ESTADO as estado', 'm.MARB_PALLET as pallet', 'm.PERS_ID as armador')
            ->get()->map(fn ($m) => (array) $m)->all();
    }

    /** Marbetes vivos de una ruta del plan, uno por uno (detalle de la ruta en el Control de rutas). */
    public static function deRuta(?array $plan, string $codigo): array
    {
        if (! static::disponible() || ! $plan || empty($plan['rutas'])) {
            return [];
        }
        $plan = isset($plan['indice']) ? $plan : T2::conIndice($plan);
        $q = DB::table('IDG_MARBETES as m')
            ->where('m.MARB_ARCHIVADO', false)
            ->where('m.MARB_ESTADO', '!=', 'cancelled')
            ->whereNull('m.MARB_FECHAELIMINADO')
            ->select('m.MARB_ID as id', 'm.MARB_CODIGO as codigo', 'm.MARB_RUTA as ruta', 'm.MARB_RUTANOMBRE as rutaNombre', 'm.MARB_ESTADO as estado',
                'm.MARB_PALLET as pallet', 'm.MARB_PALLETTOTAL as palletTotal', 'm.MARB_TOTALPRODUCTOS as productos', 'm.MARB_TOTALUNIDADES as unidades',
                'm.MARB_FAMILIATEXTO as familiaTexto', 'm.MARB_FINAT as fin', 'm.MARB_RECOGIDOAT as recogido');
        if (Schema::hasTable('IDG_FAMILIAS')) {
            $q->leftJoin('IDG_FAMILIAS as f', 'f.FAMI_ID', '=', 'm.FAMI_ID')->addSelect('f.FAMI_CODIGO as familia', 'f.FAMI_NOMBRE as familiaNombre');
        }
        if (Schema::hasTable('IDG_PERSONAL') && Schema::hasTable('TERCEROS')) {
            $q->leftJoin('IDG_PERSONAL as p', 'p.PERS_ID', '=', 'm.PERS_ID')->leftJoin('TERCEROS as t', 't.TERC_ID', '=', 'p.TERC_ID')->addSelect('t.TERC_NOMBRE as armador');
        }
        $orden = ['active' => 0, 'pending' => 1, 'completed' => 2];

        return collect($q->get())->map(fn ($m) => (array) $m)
            ->filter(fn ($m) => (T2::buscarRuta($plan, $m['ruta'] ?? null, $m['rutaNombre'] ?? null)['codigo'] ?? null) === $codigo)
            ->sortBy(fn ($m) => sprintf('%d|%s|%s', $orden[$m['estado']] ?? 3, $m['familia'] ?? $m['familiaTexto'] ?? '', str_pad((string) $m['pallet'], 6, ' ', STR_PAD_LEFT)))
            ->values()->all();
    }

    /** Resumen por código de ruta del plan: ['P33' => ['marbetes','listos','enCurso','pendientes','familias' => [...]]]. */
    public static function porRuta(?array $plan, array $marbetes): array
    {
        $out = [];
        if (! $plan || empty($plan['rutas'])) {
            return $out;
        }
        $plan = isset($plan['indice']) ? $plan : T2::conIndice($plan);
        foreach ($marbetes as $m) {
            $r = T2::buscarRuta($plan, $m['ruta'] ?? null, $m['rutaNombre'] ?? null);
            if ($r) {
                static::sumar($out[$r['codigo']], $m);
            }
        }
        foreach ($out as &$x) {
            $x['familias'] = array_values($x['familias']);
        }
        unset($x);

        return $out;
    }

    /** ['filas' => [...], 'sinT2' => [...], 'sinMarbetes' => [...], 'totalMarbetes' => n] */
    public static function comparar(?array $plan, array $marbetes): array
    {
        $plan = $plan ? (isset($plan['indice']) ? $plan : T2::conIndice($plan)) : null;
        $por = [];
        $sin = [];
        foreach ($marbetes as $m) {
            $r = $plan ? T2::buscarRuta($plan, $m['ruta'] ?? null, $m['rutaNombre'] ?? null) : null;
            if ($r) {
                static::sumar($por[$r['codigo']], $m);

                continue;
            }
            $k = trim((string) (($m['rutaNombre'] ?? '') ?: ($m['ruta'] ?? ''))) ?: 'Sin ruta';
            $sin[$k] ??= ['ruta' => $k, 'marbetes' => 0, 'familias' => []];
            $sin[$k]['marbetes']++;
            if (! empty($m['familia'])) {
                $sin[$k]['familias'][$m['familia']] = true;
            }
        }
        $filas = [];
        $sinMarbetes = [];
        $rutas = $plan['rutas'] ?? [];
        usort($rutas, fn ($a, $b) => ($a['posicion_global'] ?? 0) <=> ($b['posicion_global'] ?? 0));
        foreach ($rutas as $r) {
            $x = $por[$r['codigo']] ?? null;
            $base = ['codigo' => $r['codigo'], 'anden' => $r['anden'], 'orden' => (int) $r['orden'], 'sale' => (int) ($r['posicion_global'] ?? 0), 'estado' => $r['estado']];
            if (! $x) {
                $sinMarbetes[] = $base;

                continue;
            }
            $x['familias'] = array_values($x['familias']);
            $filas[] = $base + $x;
        }
        $sinT2 = array_values(array_map(function ($x) {
            $f = array_keys($x['familias']);
            sort($f);

            return ['ruta' => $x['ruta'], 'marbetes' => $x['marbetes'], 'familias' => $f];
        }, $sin));
        usort($sinT2, fn ($a, $b) => ($b['marbetes'] <=> $a['marbetes']) ?: strcmp($a['ruta'], $b['ruta']));

        return ['filas' => $filas, 'sinT2' => $sinT2, 'sinMarbetes' => $sinMarbetes, 'totalMarbetes' => count($marbetes)];
    }

    protected static function sumar(?array &$x, array $m): void
    {
        $x ??= ['marbetes' => 0, 'listos' => 0, 'enCurso' => 0, 'pendientes' => 0, 'familias' => []];
        $x['marbetes']++;
        $estado = $m['estado'] ?? 'pending';
        $tipo = $estado === 'completed' ? 'listos' : ($estado === 'active' ? 'enCurso' : 'pendientes');
        $x[$tipo]++;
        $fam = $m['familia'] ?? null;
        if ($fam) {
            $x['familias'][$fam] ??= ['code' => $fam, 'marbetes' => 0, 'listos' => 0];
            $x['familias'][$fam]['marbetes']++;
            if ($tipo === 'listos') {
                $x['familias'][$fam]['listos']++;
            }
        }
    }
}
