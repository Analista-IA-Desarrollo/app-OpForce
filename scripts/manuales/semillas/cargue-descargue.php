<?php

// Cargue y descargue · ejemplos para el manual: servicios de HOY (unos terminados y otros en curso) para que el
// monitor en vivo y la pantalla de registro no salgan vacíos. Usa empleados y empresa reales de la copia.
// Idempotente: borra lo suyo (TISE_CREADOPOR = 'manual.semilla') y lo vuelve a crear con la hora actual.
use Illuminate\Support\Facades\DB;

DB::table('TIEMPOSSERVICIOS')->where('TISE_CREADOPOR', 'manual.semilla')->delete();

$empl = (int) (DB::table('TIEMPOSSERVICIOS')->whereNull('TISE_FECHAELIMINADO')->orderByDesc('TISE_ID')->value('EMPL_ID') ?: 1);
// Los empleados que más servicios tienen en el último mes
$terceros = DB::table('TIEMPOSSERVICIOS')->where('TISE_FECHAMEDICION', '>=', now()->subDays(40)->toDateString())
    ->groupBy('TERC_ID')->orderByRaw('count(*) desc')->limit(5)->pluck('TERC_ID')->all();
$meta = (int) (function_exists('getGlobalParameter') ? getGlobalParameter('META_MINUTOS_FEMSA', 60) : 60);
$turno = fn ($h) => $h >= 6 && $h < 14 ? 'T1' : ($h >= 14 && $h < 22 ? 'T2' : 'T3');

// [tercero, andén, vehículo, proceso, transporte, origen, destino, empezó hace (min), duró (min) | null = en curso]
$filas = [
    [0, '1', 'SXK482', 'CARGUE', 'TT002', 'NO APLICA', 'PEREIRA', 150, 41],
    [1, '3', 'TMR217', 'DESCARGUE', 'TT001', 'BOGOTA', 'NO APLICA', 120, 72],
    [2, '2', 'WGN905', 'CARGUE', 'TT002', 'NO APLICA', 'BUGA', 55, null],
    [3, '4', 'SNP331', 'DESCARGUE', 'TT001', 'TOCANCIPA', 'NO APLICA', 32, null],
    [4 % max(1, count($terceros)), '1', 'TJK640', 'CARGUE', 'TT002', 'NO APLICA', 'TULUA', 12, null],
];
foreach ($filas as [$t, $anden, $veh, $proc, $tt, $orig, $dest, $hace, $duro]) {
    $ini = now()->subMinutes($hace)->startOfMinute();
    $fin = $duro ? $ini->copy()->addMinutes($duro)->addSeconds(17) : null;
    DB::table('TIEMPOSSERVICIOS')->insert([
        'EMPL_ID' => $empl, 'TERC_ID' => $terceros[$t] ?? $terceros[0], 'TISE_TURNO' => $turno((int) $ini->format('G')),
        'TISE_FECHAMEDICION' => $ini->toDateString(), 'TISE_INICIOJORNADA' => $ini->format('H:i:s'), 'TISE_ANDEN' => $anden,
        'TISE_VEHICULO' => $veh, 'TISE_PROCESO' => $proc, 'TISE_ORIGEN' => $orig, 'TISE_DESTINO' => $dest,
        'TISE_FINJORNADA' => $fin?->format('H:i:s'), 'TISE_METRICA' => $duro ? round($duro + 17 / 60, 2) : null,
        'TISE_PROGRESO' => $duro ? round(($duro + 17 / 60) / $meta * 100, 2) : null,
        'TISE_CALIFICACION' => $duro ? ($duro <= $meta ? 'OK' : 'NC') : null, 'TISE_TIPO_TRANSPORTE' => $tt,
        'TISE_CREADOPOR' => 'manual.semilla', 'TISE_FECHACREADO' => $ini,
    ]);
}
