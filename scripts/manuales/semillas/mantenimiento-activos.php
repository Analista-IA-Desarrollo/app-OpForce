<?php

// Mantenimiento y activos · ejemplos para el manual: ubicaciones, equipos con plan y lecturas (semáforo variado),
// OT preventivas, una correctiva con el equipo detenido, OT cerradas con costo, una OT «POR AUTORIZAR» para compras,
// una orden de compra y traslados. Se borra lo propio (por código de equipo) antes de crear: puede correr dos veces.
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use Illuminate\Support\Facades\DB;

$codigos = ['EMB-01', 'MOT-01', 'MOT-02', 'BUS-01', 'MON-01', 'GUA-01', 'GUA-02', 'GUA-03', 'PEL-01', 'AA-01'];
$viejos = DB::table('ACTIVOS_FICHAS')->whereIn('ACFI_CODIGO', $codigos)->pluck('ACFI_ID')->all();
if ($viejos) {
    $ots = DB::table('ORDENES_TRABAJOS')->whereIn('ACFI_ID', $viejos)->pluck('ORTR_ID')->all();
    DB::table('MTTO_PROGRAMACION')->whereIn('ACFI_ID', $viejos)->delete();
    DB::table('MANTENIMIENTOS_INSUMOS')->whereIn('ORTR_ID', $ots ?: [0])->delete();
    DB::table('ORDENES_COMPRAS')->whereIn('ORTR_ID', $ots ?: [0])->delete();
    DB::table('ORDENES_TRABAJOS')->whereIn('ORTR_ID', $ots ?: [0])->delete();
    DB::table('MTTO_LECTURAS')->whereIn('ACFI_ID', $viejos)->delete();
    DB::table('MTTO_PLANES')->whereIn('ACFI_ID', $viejos)->delete();
    DB::table('MTTO_ESPECIFICACIONES')->whereIn('ACFI_ID', $viejos)->delete();
    DB::table('MTTO_ALIAS')->whereIn('ACFI_ID', $viejos)->delete();
    DB::table('ACTIVOS_TRASLADOS')->whereIn('ACFI_ID', $viejos)->delete();
    DB::table('ACTIVOS_FICHAS')->whereIn('ACFI_PADRE_ID', $viejos)->update(['ACFI_PADRE_ID' => null]);
    DB::table('ACTIVOS_FICHAS')->whereIn('ACFI_ID', $viejos)->delete();
}
DB::table('ORDENES_COMPRAS')->where('ORCO_OBSERVACIONES', 'like', '[manual]%')->delete();

// Ubicaciones
$ubic = [];
foreach ([['BUN-MUE', 'MUELLE BUENAVENTURA', 1010], ['BUN-BOD', 'BODEGA BUENAVENTURA', 1010], ['YUM-PLA', 'PLANTA YUMBO', 1044], ['CAL-OFI', 'OFICINA CALI', 1004]] as [$c, $d, $ciud]) {
    $id = DB::table('ACTIVOS_LOCACIONES')->where('ACLO_CODIGO', $c)->value('ACLO_ID');
    if (! $id) {
        $id = DB::table('ACTIVOS_LOCACIONES')->insertGetId(['ACLO_CODIGO' => $c, 'ACLO_DESCRIPCION' => $d, 'CIUD_ID' => $ciud, 'ACLO_CREADOPOR' => 'SISTEMA', 'ACLO_FECHACREADO' => now()], 'ACLO_ID');
    }
    $ubic[$c] = $id;
}

$hoy = now()->startOfDay();
$prov = fn ($n) => DB::table('PROVEEDORES')->orderBy('PROV_ID')->skip($n)->value('PROV_ID');

// Lecturas de los últimos 60 días, subiendo $porDia al día desde $inicio
$historial = function (int $id, float $inicio, float $porDia) use ($hoy) {
    foreach ([60, 45, 30, 20, 10, 3] as $i => $d) {
        LecturasServicio::registrar($id, round($inicio + (60 - $d) * $porDia), $hoy->copy()->subDays($d)->setTime(7, 30), 'MANUAL', null, null, ['confirmada' => true, 'recalcular' => false, 'propagar' => false, 'nota' => $i === 0 ? 'Lectura inicial' : null]);
    }
};
$crear = fn (array $d) => EquiposServicio::crear($d + ['empl_id' => 1]);

// 1) Lancha con dos motores (padre e hijos)
$emb = $crear(['tipo' => 'embarcacion', 'codigo' => 'EMB-01', 'nombre' => 'Lancha Bahía Azul', 'marca' => 'Astilleros del Pacífico', 'modelo' => 'Panga 32 pies',
    'aclo_id' => $ubic['BUN-MUE'], 'fecha_compra' => '2022-03-15', 'precio_compra' => 185000000, 'especificaciones' => ['matricula' => 'CP-01-2345-B'],
    'ultimos' => [], 'lectura' => null]);
foreach (['MOT-01' => 'Motor babor', 'MOT-02' => 'Motor estribor'] as $cod => $nom) {
    $m = $crear(['tipo' => 'motor-fb-4t', 'codigo' => $cod, 'nombre' => $nom.' Bahía Azul', 'marca' => 'Yamaha', 'modelo' => 'F200 XCA', 'serial' => '6P2X-'.substr(md5($cod), 0, 6),
        'padre_id' => $emb->ACFI_ID, 'aclo_id' => $ubic['BUN-MUE'], 'fecha_compra' => '2022-03-15', 'precio_compra' => 72000000, 'especificaciones' => ['potencia' => '200 HP']]);
    $historial($m->ACFI_ID, $cod === 'MOT-01' ? 1420 : 1395, 4.2);
}
$historial($emb->ACFI_ID, 1420, 4.2);

// 2) Bus, montacargas, guadañas, planta y aire
$bus = $crear(['tipo' => 'bus-diesel', 'codigo' => 'BUS-01', 'nombre' => 'Buseta de personal', 'marca' => 'Chevrolet', 'modelo' => 'NPR 2021', 'aclo_id' => $ubic['BUN-BOD'],
    'fecha_compra' => '2021-07-01', 'precio_compra' => 230000000, 'especificaciones' => ['placa' => 'WCP-482']]);
$historial($bus->ACFI_ID, 84200, 160);
$mon = $crear(['tipo' => 'montacargas-combustion', 'codigo' => 'MON-01', 'nombre' => 'Montacargas 3 t', 'marca' => 'Toyota', 'modelo' => '8FGU30', 'aclo_id' => $ubic['BUN-BOD'],
    'fecha_compra' => '2020-11-20', 'precio_compra' => 98000000, 'especificaciones' => ['placa' => 'MC-0193']]);
$historial($mon->ACFI_ID, 6120, 6.5);
$guas = [];
foreach (['GUA-01', 'GUA-02', 'GUA-03'] as $i => $cod) {
    $guas[] = $g = $crear(['tipo' => 'guadana-2t', 'codigo' => $cod, 'nombre' => 'Guadaña '.$cod, 'marca' => 'Stihl', 'modelo' => 'FS 280', 'aclo_id' => $ubic['YUM-PLA'], 'fecha_compra' => '2024-02-10', 'precio_compra' => 2900000]);
    $historial($g->ACFI_ID, 180 + 40 * $i, 1.5 + $i);
}
$pel = $crear(['tipo' => 'planta-electrica', 'codigo' => 'PEL-01', 'nombre' => 'Planta eléctrica 60 kVA', 'marca' => 'Cummins', 'modelo' => 'C60 D6', 'aclo_id' => $ubic['YUM-PLA'], 'fecha_compra' => '2019-05-02', 'precio_compra' => 68000000]);
$historial($pel->ACFI_ID, 2210, 0.6);
$aa = $crear(['tipo' => 'aire-acondicionado', 'codigo' => 'AA-01', 'nombre' => 'Aire acondicionado sala de juntas', 'marca' => 'LG', 'modelo' => 'Dual Inverter 24000 BTU', 'aclo_id' => $ubic['CAL-OFI'], 'fecha_compra' => '2023-01-12', 'precio_compra' => 4200000]);

// Fechas de la última vez de cada rutina: unas vencidas, otras próximas, otras al día
$atras = function ($f, array $porNombre) use ($hoy) {
    foreach (DB::table('MTTO_PLANES')->where('ACFI_ID', $f->ACFI_ID)->get() as $pl) {
        $dias = 20;
        foreach ($porNombre as $txt => $d) {
            if (stripos($pl->MTPL_NOMBRE, $txt) !== false) {
                $dias = $d;
            }
        }
        $actual = (float) DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $f->ACFI_ID)->value('ACFI_LECTURAACTUAL');
        $lect = $pl->MTPL_CADAHORAS ? max(0, $actual - $pl->MTPL_CADAHORAS * min(1.3, $dias / max(1, (float) ($pl->MTPL_CADADIAS ?: 90))))
            : ($pl->MTPL_CADAKM ? max(0, $actual - $pl->MTPL_CADAKM * min(1.3, $dias / max(1, (float) ($pl->MTPL_CADADIAS ?: 180)))) : null);
        DB::table('MTTO_PROGRAMACION')->where('MTPL_ID', $pl->MTPL_ID)->update(['MTPR_ULTIMAFECHA' => $hoy->copy()->subDays($dias)->toDateString(), 'MTPR_ULTIMALECTURA' => $actual ? round($lect ?? $actual) : null]);
    }
};
$atras($emb, ['Casco' => 200, 'Inspec' => 25]);
$atras(DB::table('ACTIVOS_FICHAS')->where('ACFI_CODIGO', 'MOT-01')->first(), ['aceite de motor' => 110, 'impeller' => 300, 'Inspección' => 40, 'filtros' => 60]);
$atras(DB::table('ACTIVOS_FICHAS')->where('ACFI_CODIGO', 'MOT-02')->first(), ['aceite de motor' => 30, 'bujías' => 100]);
$atras($bus, ['aceite' => 80, 'SOAT' => 350, 'técnico' => 200, 'frenos' => 40, 'extintor' => 330]);
$atras($mon, ['250' => 45, '500' => 120, 'diaria' => 1]);
$atras($guas[0], ['filtro' => 40, 'bujía' => 10]);
$atras($guas[1], ['filtro' => 5]);
$atras($guas[2], ['filtro' => 20, 'Revisión' => 170]);
$atras($pel, ['vacío' => 20, 'aceite' => 150, 'carga' => 95]);
$atras($aa, ['filtros' => 95, 'completo' => 120]);
ProgramadorServicio::recalcular();

// OT preventivas de lo vencido y lo próximo (como hace el programador cada noche)
ProgramadorServicio::generarOts();

// Correctiva: el montacargas se dañó y quedó en mantenimiento
ProgramadorServicio::crearOt(['acfi_id' => $mon->ACFI_ID, 'tipo' => 'CORRECTIVO', 'prioridad' => 'ALTA', 'estado_operativo' => 'EN MANTENIMIENTO',
    'descripcion' => 'Fuga de aceite hidráulico en el cilindro de levante. El mástil baja solo con carga.', 'falla' => 'Fuga hidráulica',
    'tecnico' => 'Jhon Fredy Riascos', 'fecha_estimada' => $hoy->copy()->addDays(2)->toDateString(), 'checklist' => ['Revisar sellos del cilindro', 'Cambiar sellos', 'Completar nivel de aceite', 'Prueba con carga']]);
DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $aa->ACFI_ID)->update(['ACFI_ESTADOOPERATIVO' => 'FUERA DE SERVICIO']);
ProgramadorServicio::crearOt(['acfi_id' => $aa->ACFI_ID, 'tipo' => 'CORRECTIVO', 'prioridad' => 'MEDIA', 'descripcion' => 'No enfría. Posible falta de gas refrigerante.', 'falla' => 'No enfría',
    'fecha_estimada' => $hoy->copy()->subDays(2)->toDateString()]);

// OT cerradas este mes y el anterior (costo del mes, cumplimiento y hoja de vida)
$cerrada = function ($f, $desc, $fecha, $mano, $insumos, $lectura = null) {
    $ot = ProgramadorServicio::crearOt(['acfi_id' => $f->ACFI_ID, 'tipo' => 'PREVENTIVO', 'descripcion' => $desc, 'fecha_estimada' => $fecha->toDateString(), 'tecnico' => 'Taller Náutico del Pacífico']);
    ProgramadorServicio::cerrarOt($ot, ['fecha' => $fecha->copy()->setTime(15, 0), 'lectura' => $lectura, 'costo_mano_obra' => $mano, 'horas_parada' => 4, 'observaciones' => 'Trabajo realizado sin novedad.',
        'tecnico' => 'Taller Náutico del Pacífico', 'insumos' => $insumos]);
};
$cerrada($bus, 'Cambio de aceite de motor y filtro — BUS-01', $hoy->copy()->subDays(6), 180000, [['descripcion' => 'Aceite 15W40 (galón)', 'cantidad' => 4, 'unidad' => 'GAL', 'valor_unitario' => 98000, 'marca' => 'Mobil'], ['descripcion' => 'Filtro de aceite', 'cantidad' => 1, 'unidad' => 'UND', 'valor_unitario' => 65000, 'marca' => 'Fleetguard']]);
$m2 = DB::table('ACTIVOS_FICHAS')->where('ACFI_CODIGO', 'MOT-02')->first();
$cerrada(App\Modulos\Activos\Backend\Modelos\ActivoFicha::find($m2->ACFI_ID), 'Cambio de aceite de motor y filtro — MOT-02', $hoy->copy()->subDays(12), 150000, [['descripcion' => 'Aceite Yamalube 10W30 (cuarto)', 'cantidad' => 7, 'unidad' => 'UND', 'valor_unitario' => 52000, 'marca' => 'Yamalube']]);
$cerrada($pel, 'Prueba con carga y transferencia — PEL-01', $hoy->copy()->subMonthNoOverflow()->subDays(3), 220000, []);
$cerrada($guas[1], 'Limpieza de filtro de aire — GUA-02', $hoy->copy()->subMonthNoOverflow()->subDays(8), 30000, [['descripcion' => 'Filtro de aire FS 280', 'cantidad' => 1, 'unidad' => 'UND', 'valor_unitario' => 38000, 'marca' => 'Stihl']]);

// OT con taller externo e insumos cotizados: «POR AUTORIZAR» (la autoriza compras) y una aprobada con su orden de compra
$externa = function ($f, $desc, $estado, $prov, array $insumos, $dias) {
    $ot = new OrdenTrabajo;
    $ot->forceFill(['ORTR_DESCRIPCION' => $desc, 'ORTR_FECHAESTIMADA' => now()->addDays($dias)->toDateString(), 'ORTR_ESTADO' => $estado, 'ACFI_ID' => $f->ACFI_ID,
        'ORTR_TIPO' => 'CORRECTIVO', 'ORTR_PRIORIDAD' => 'ALTA', 'ORTR_ORIGEN' => 'MANUAL', 'ORTR_EXTERNOCHECK' => true, 'ORTR_INSUMOSCHECK' => true, 'PROV_ID' => $prov,
        'ORTR_OBSERVACIONES' => 'Cotización del taller adjunta.', 'ORTR_CREADOPOR' => 'jefe.mantenimiento'])->save();
    foreach ($insumos as [$d, $c, $u, $v]) {
        DB::table('MANTENIMIENTOS_INSUMOS')->insert(['MAIN_DESCRIPCION' => $d, 'MAIN_MARCA' => 'ORIGINAL', 'MAIN_CANTIDAD' => $c, 'MAIN_UNIDADMEDIDA' => $u, 'ORTR_ID' => $ot->ORTR_ID, 'PROV_ID' => $prov,
            'MAIN_VALORUNITARIO' => $v, 'MAIN_CANTIDADCOMPRA' => $c, 'MAIN_VALORIVA' => round($v * $c * 0.19), 'MAIN_VALORTOTAL' => round($v * $c * 1.19), 'MAIN_CREADOPOR' => 'SISTEMA', 'MAIN_FECHACREADO' => now()]);
    }

    return $ot;
};
$m1 = App\Modulos\Activos\Backend\Modelos\ActivoFicha::where('ACFI_CODIGO', 'MOT-01')->first();
$externa($m1, 'Reparación de la unidad de potencia (trim) del motor babor en taller autorizado Yamaha.', 'POR AUTORIZAR', $prov(1),
    [['KIT SELLOS UNIDAD TRIM', 1, 'KIT', 680000], ['ACEITE ATF TRIM (CUARTO)', 2, 'UND', 45000], ['MANO DE OBRA TALLER', 1, 'SERV', 450000]], 3);
$aprob = $externa($bus, 'Cambio de pastillas y discos de freno delanteros en taller externo.', 'APROBADA', $prov(2),
    [['PASTILLAS FRENO DELANTERAS', 1, 'JGO', 320000], ['DISCO DE FRENO', 2, 'UND', 410000]], -4);
DB::table('ORDENES_TRABAJOS')->where('ORTR_ID', $aprob->ORTR_ID)->update(['ORTR_FECHAEJECUCION' => now()->subDays(3)->toDateString(), 'ORTR_FECHACIERRE' => now()->subDays(3)]);
DB::table('ORDENES_COMPRAS')->insert(['ORCO_FECHAAUTORIZADO' => now()->subDays(5)->toDateString(), 'ORCO_VALOR' => round((320000 + 820000) * 1.19), 'USER_ID' => auth()->id(),
    'ORTR_ID' => $aprob->ORTR_ID, 'EMPL_ID' => 1, 'PROV_ID' => $prov(2), 'ORCO_OBSERVACIONES' => '[manual] Frenos buseta de personal BUS-01', 'ORCO_CREADOPOR' => 'SISTEMA', 'ORCO_FECHACREADO' => now()->subDays(5)]);
DB::table('ORDENES_COMPRAS')->insert(['ORCO_FECHAAUTORIZADO' => now()->subDays(20)->toDateString(), 'ORCO_VALOR' => 5950000, 'USER_ID' => auth()->id(),
    'EMPL_ID' => 1, 'PROV_ID' => $prov(3), 'ORCO_OBSERVACIONES' => '[manual] Repuestos de stock para montacargas', 'ORCO_CREADOPOR' => 'SISTEMA', 'ORCO_FECHACREADO' => now()->subDays(20)]);

// Traslados: uno por decidir y uno aprobado
DB::table('ACTIVOS_TRASLADOS')->insert([
    ['ACTR_FECHADESDE' => now()->addDays(3)->toDateString(), 'ACTR_FECHAHASTA' => now()->addDays(30)->toDateString(), 'ACFI_ID' => $guas[2]->ACFI_ID, 'ACLO_ID' => $ubic['BUN-BOD'],
        'USER_ID' => auth()->id(), 'ACTR_ESTADO' => 'EN PROCESO', 'ACTR_FECHADECISION' => null, 'ACTR_OBSERVACIONES' => 'Apoyo a la limpieza del patio de contenedores.', 'ACTR_CREADOPOR' => 'SISTEMA', 'ACTR_FECHACREADO' => now()],
    ['ACTR_FECHADESDE' => now()->subDays(20)->toDateString(), 'ACTR_FECHAHASTA' => now()->addDays(40)->toDateString(), 'ACFI_ID' => $pel->ACFI_ID, 'ACLO_ID' => $ubic['YUM-PLA'],
        'USER_ID' => auth()->id(), 'ACTR_ESTADO' => 'APROBADA', 'ACTR_FECHADECISION' => now()->subDays(21)->toDateString(), 'ACTR_OBSERVACIONES' => 'Respaldo de energía en la planta.', 'ACTR_CREADOPOR' => 'SISTEMA', 'ACTR_FECHACREADO' => now()->subDays(22)],
]);
