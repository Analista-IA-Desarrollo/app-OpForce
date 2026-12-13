<?php

// Control de cargues · ejemplos para el manual: el monitor solo muestra los cargues de HOY.
// Copia 6 cargues reales recientes (vehículo, muelle, cliente, auxiliares y producto) a la fecha de hoy,
// en distintos momentos: finalizados, en cargue, pausado y pendiente. Se marcan con CARG_OBSERVACIONES
// para poder borrarlos y volver a crearlos (idempotente).
use Illuminate\Support\Facades\DB;

$marca = 'Ejemplo para el manual';
$viejos = DB::table('CC_CARGUES')->where('CARG_OBSERVACIONES', $marca)->pluck('CARG_ID');
DB::table('CC_PAUSAS_CARGUES')->whereIn('CARG_ID', $viejos)->delete();
DB::table('CC_CARGUES_AUXILIARES')->whereIn('CARG_ID', $viejos)->delete();
DB::table('CC_LOTES')->whereIn('CPRO_ID', DB::table('CC_CARGUES_PRODUCTOS')->whereIn('CARG_ID', $viejos)->pluck('CPRO_ID'))->delete();
DB::table('CC_CARGUES_PRODUCTOS')->whereIn('CARG_ID', $viejos)->delete();
DB::table('CC_CARGUES')->whereIn('CARG_ID', $viejos)->delete();

// Los 6 cargues reales más recientes con auxiliares, del muelle 4/5 (planta 1)
$base = DB::table('CC_CARGUES as c')
    ->where(fn ($q) => $q->where('CARG_OBSERVACIONES', '!=', $marca)->orWhereNull('CARG_OBSERVACIONES'))
    ->whereNull('CARG_FECHAELIMINADO')
    ->orderByDesc('CARG_ID')->limit(40)->get()
    ->filter(fn ($c) => DB::table('CC_CARGUES_AUXILIARES')->where('CARG_ID', $c->CARG_ID)->exists())
    ->take(6)->values();

$ahora = now()->startOfMinute();
// [inicio, fin, pausa abierta desde (min atrás)]
$momentos = [
    [$ahora->copy()->subMinutes(300), $ahora->copy()->subMinutes(210), null],   // finalizado
    [$ahora->copy()->subMinutes(200), $ahora->copy()->subMinutes(120), null],   // finalizado
    [$ahora->copy()->subMinutes(75), null, null],                               // en cargue
    [$ahora->copy()->subMinutes(40), null, null],                               // en cargue
    [$ahora->copy()->subMinutes(95), null, 25],                                 // pausado
    [$ahora->copy()->addMinutes(240), null, null],                              // pendiente (programado)
];
$pactados = [420, 380, 510, 300, 450, 360];

foreach ($base as $i => $c) {
    [$ini, $fin, $pausa] = $momentos[$i];
    $id = DB::table('CC_CARGUES')->insertGetId([
        'VEHI_ID' => $c->VEHI_ID, 'TERC_ID' => $c->TERC_ID, 'MUEL_ID' => $c->MUEL_ID, 'CLIENTE_ID' => $c->CLIENTE_ID,
        'CARG_BULTOS_PACTADOS' => $pactados[$i], 'CARG_BULTOS_REALES' => $fin ? $pactados[$i] - ($i === 1 ? 6 : 0) : null,
        'CARG_BULTOS_FALTANTES' => $i === 1 ? 6 : 0, 'CARG_BULTOS_SOBRANTES' => 0,
        'CARG_FECHA' => today()->toDateString(), 'CARG_HORAINICIOCARGUE' => $ini, 'CARG_HORAFINCARGUE' => $fin,
        'CARG_ESTADO' => 'ACTIVO', 'CARG_OBSERVACIONES' => $marca, 'CARG_DESTINO' => $c->CARG_DESTINO,
        'CARG_TIPO_ACTIVIDAD' => $c->CARG_TIPO_ACTIVIDAD ?: 'CARGUE',
        'CARG_CREADOPOR' => 'manual', 'CARG_FECHACREADO' => now(),
    ], 'CARG_ID');
    foreach (DB::table('CC_CARGUES_AUXILIARES')->where('CARG_ID', $c->CARG_ID)->get() as $a) {
        DB::table('CC_CARGUES_AUXILIARES')->insert(['CARG_ID' => $id, 'TERC_ID' => $a->TERC_ID, 'CAUX_ESTADO' => 'ACTIVO',
            'CAUX_CREADOPOR' => 'manual', 'CAUX_FECHACREADO' => now()]);
    }
    foreach (DB::table('CC_CARGUES_PRODUCTOS')->where('CARG_ID', $c->CARG_ID)->get() as $p) {
        $cpro = DB::table('CC_CARGUES_PRODUCTOS')->insertGetId(['CARG_ID' => $id, 'PROD_ID' => $p->PROD_ID, 'CPRO_CANTIDAD' => $pactados[$i],
            'CPRO_CREADOPOR' => 'manual', 'CPRO_FECHACREADO' => now()], 'CPRO_ID');
        // Lotes (para el checklist): dos lotes de ejemplo que suman los bultos pactados
        $mitad = intdiv($pactados[$i], 2);
        foreach ([['C'.now()->format('dmy').'1'.$i, $mitad], ['C'.now()->format('dmy').'2'.$i, $pactados[$i] - $mitad]] as [$num, $bultos]) {
            DB::table('CC_LOTES')->insert(['CPRO_ID' => $cpro, 'LOTE_NUMERO' => $num, 'LOTE_CANTIDAD' => $bultos,
                'LOTE_BULTOS_PACTADOS' => $bultos, 'LOTE_BULTOS_REALES' => $bultos, 'LOTE_PESO_REAL_KG' => $bultos * 25,
                'LOTE_DESCOSIDOS' => 0, 'LOTE_ROTOS' => 0, 'LOTE_CREADOPOR' => 'manual', 'LOTE_FECHACREADO' => now()]);
        }
    }
    if ($pausa) {
        DB::table('CC_PAUSAS_CARGUES')->insert(['CARG_ID' => $id, 'VEHI_ID' => $c->VEHI_ID,
            'CPAU_FECHAHORAINICIO' => $ahora->copy()->subMinutes($pausa), 'CPAU_CAUSA' => 'Espera de vehículo',
            'CPAU_OBSERVACIONES' => 'El conductor salió a báscula; se retoma al volver.', 'CPAU_CREADOPOR' => 'manual', 'CPAU_FECHACREADO' => now()]);
    }
    if ($i === 1) {
        DB::table('CC_PAUSAS_CARGUES')->insert(['CARG_ID' => $id, 'VEHI_ID' => $c->VEHI_ID,
            'CPAU_FECHAHORAINICIO' => $ini->copy()->addMinutes(20), 'CPAU_FECHAHORAFIN' => $ini->copy()->addMinutes(35), 'CPAU_MINUTOS' => 15,
            'CPAU_CAUSA' => 'Otro', 'CPAU_OBSERVACIONES' => 'Cambio de estiba.', 'CPAU_CREADOPOR' => 'manual', 'CPAU_FECHACREADO' => now()]);
    }
}
