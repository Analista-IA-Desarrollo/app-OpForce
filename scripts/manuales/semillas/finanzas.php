<?php

// Finanzas · ejemplos para el manual (datos FICTICIOS): auxiliar contable de ejemplo cargado en Tesorería,
// plan de cuentas, reportes de plantilla, un corte de cartera con facturas y notas crédito, y un informe gerencial.
use App\Modulos\Cartera\Backend\Modelos\Corte;
use App\Modulos\Cartera\Backend\Modelos\Documento;
use App\Modulos\Cartera\Backend\Modelos\Estado;
use App\Modulos\Informes\Backend\Modelos\Informe;
use App\Modulos\Informes\Backend\Servicios\InformesServicio;
use App\Modulos\Informes\Backend\Servicios\PlantillaServicio;
use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Modelos\Cuenta;
use App\Modulos\Tesoreria\Backend\Modelos\Fuente;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;
use App\Modulos\Tesoreria\Backend\Servicios\CargasServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ConstructorConsultaServicio;
use App\Modulos\Tesoreria\Backend\Servicios\PlantillaEjemploServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ReportesPlantillasServicio;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

$NOMBRE = 'Auxiliar_contable_EJEMPLO_manual_2026.xlsx';

// ── Tesorería: plan de cuentas (lo que traería la hoja PARAMETROS)
$cuentas = [
    ['41555001', 'Salarios (ingreso por mano de obra)', 'INGRESOS OPERACIONALES', 'MANO OBRA', '1', 'FACTURACION'],
    ['41359501', 'Venta de otros productos', 'INGRESOS OPERACIONALES', 'COMERCIO AL POR MAYOR Y AL POR MENOR', '1', 'FACTURACION'],
    ['42100501', 'Intereses financieros', 'INGRESOS NO OPERACIONALES', 'FINANCIEROS', '2', 'OTROS INGRESOS'],
    ['72050601', 'Sueldos personal operativo', 'COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS', 'MANO OBRA DIRECTA', '3', 'COSTO'],
    ['72052701', 'Auxilio de transporte operativo', 'COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS', 'MANO OBRA DIRECTA', '3', 'COSTO'],
    ['51050601', 'Sueldos administrativos', 'OPERACIONALES DE ADMINISTRACION', 'GASTOS DE PERSONAL', '4', 'GASTO'],
    ['51352501', 'Servicios públicos oficina', 'OPERACIONALES DE ADMINISTRACION', 'SERVICIOS', '4', 'GASTO'],
    ['52050601', 'Comisiones comerciales', 'OPERACIONALES DE VENTAS', 'GASTOS DE PERSONAL', '5', 'GASTO'],
    ['53050501', 'Gastos bancarios', 'GASTOS NO OPERACIONALES', 'FINANCIEROS', '6', 'GASTO'],
];
foreach ($cuentas as [$c, $n, $g1, $g2, $g3, $g4]) {
    Cuenta::withTrashed()->updateOrCreate(['FICU_CUENTA' => $c], [
        'FICU_NOMBRE' => $n, 'FICU_GRUPO1' => $g1, 'FICU_GRUPO2' => $g2, 'FICU_GRUPO3' => $g3, 'FICU_GRUPO4' => $g4, 'FICU_ACTIVO' => true, 'FICU_FECHAELIMINADO' => null,
    ]);
}

// ── Tesorería: carga del auxiliar de ejemplo (la plantilla ficticia que trae el sistema). Borra la anterior del manual.
$servicio = app(CargasServicio::class);
foreach (Carga::where('FICA_NOMBREORIGINAL', $NOMBRE)->get() as $vieja) {
    $servicio->eliminar($vieja);
}
$fuente = Fuente::where('FIFU_CLAVE', AuxiliarSap::CLAVE)->firstOrFail();
$ruta = app(PlantillaEjemploServicio::class)->generar($fuente);
$carga = $servicio->subir(new UploadedFile($ruta, $NOMBRE, null, null, true), $fuente, 2026, null);
$servicio->procesar($carga);
@unlink($ruta);

// Reportes de plantilla (consolidado, margen por cliente…) compartidos con Tesorería
ReportesPlantillasServicio::crearPara(auth()->id(), app(ConstructorConsultaServicio::class), 'tesoreria');

// ── Cartera: corte de ejemplo de Siamo con facturas por vencer, vencidas y notas crédito
$EMP = 'proservis';
Documento::whereIn('FICC_ID', Corte::withTrashed()->where('FICC_NOMBREORIGINAL', 'CLIENTES_EJEMPLO_MANUAL.xlsx')->pluck('FICC_ID'))->delete();
Corte::withTrashed()->where('FICC_NOMBREORIGINAL', 'CLIENTES_EJEMPLO_MANUAL.xlsx')->forceDelete();
Corte::where('FICC_EMPRESA', $EMP)->where('FICC_ACTIVO', true)->update(['FICC_ACTIVO' => false]);
$hoy = now()->startOfDay();
$corte = Corte::create(['FICC_EMPRESA' => $EMP, 'FICC_FECHACORTE' => $hoy->toDateString(), 'FICC_NOMBREORIGINAL' => 'CLIENTES_EJEMPLO_MANUAL.xlsx',
    'FICC_ARCHIVO' => null, 'FICC_HOJA' => 'Cartera', 'FICC_FILAS' => 0, 'FICC_ACTIVO' => true]);
$clientes = [
    ['CL0901', 'ALIMENTOS DEL VALLE EJEMPLO S.A.S'], ['CL0902', 'ENERGÍA FICTICIA DE COLOMBIA S.A. E.S.P'], ['CL0903', 'UNIVERSIDAD MODELO (EJEMPLO)'],
    ['CL0904', 'LOGÍSTICA DEMO S.A.S'], ['CL0905', 'PUERTO SECO DEMO S.A'], ['CL0906', 'CLÍNICA EJEMPLO DEL PACÍFICO'], ['CL0907', 'INGENIO AZUCARERO FICTICIO'],
];
// [días desde la emisión, valor en millones]: positivo = factura, negativo = nota crédito
$docs = [
    'CL0901' => [[10, 86], [40, 92], [75, 64], [-1, -6]],
    'CL0902' => [[5, 210], [35, 198], [65, 140], [100, 58], [140, 22]],
    'CL0903' => [[12, 48], [44, 51]],
    'CL0904' => [[20, 33], [95, 27], [-1, -4]],
    'CL0905' => [[8, 71], [38, 66], [130, 41]],
    'CL0906' => [[15, 39], [55, 37], [85, 35]],
    'CL0907' => [[3, 120], [33, 115], [-1, -12]],
];
$filas = 0;
$num = 70100;
foreach ($clientes as [$cod, $nom]) {
    foreach ($docs[$cod] as [$dias, $mill]) {
        $nc = $mill < 0;
        $emitida = $hoy->copy()->subDays($nc ? 20 : $dias);
        $venc = $emitida->copy()->addDays(30);
        $mora = $nc ? 0 : $hoy->diffInDays($venc, false) * -1; // días vencida (negativo = por vencer)
        $v = $mill * 1_000_000 + ($nc ? 0 : ($num % 7) * 137_000);
        $t = ['sv' => 0, 'a' => 0, 'b' => 0, 'c' => 0, 'd' => 0, 'e' => 0];
        $k = $nc || $mora <= 0 ? 'sv' : ($mora <= 30 ? 'a' : ($mora <= 60 ? 'b' : ($mora <= 90 ? 'c' : ($mora <= 120 ? 'd' : 'e'))));
        $t[$k] = $v;
        Documento::create(['FICC_ID' => $corte->FICC_ID, 'FICD_CODIGO' => $cod, 'FICD_NOMBRE' => $nom, 'FICD_TIPODOC' => $nc ? 'NC' : 'FV',
            'FICD_REFERENCIA' => ($nc ? 'NC-' : 'FV-').(++$num), 'FICD_COMENTARIO' => $nc ? 'Descuento por ajuste de tarifa (ejemplo)' : 'Servicio del mes (ejemplo)',
            'FICD_FCONTAB' => $emitida->toDateString(), 'FICD_FVENC' => $venc->toDateString(), 'FICD_TOTAL' => $v,
            'FICD_SINVENCER' => $t['sv'], 'FICD_D030' => $t['a'], 'FICD_D3160' => $t['b'], 'FICD_D6190' => $t['c'], 'FICD_D91120' => $t['d'], 'FICD_MAS120' => $t['e']]);
        $filas++;
    }
}
$corte->update(['FICC_FILAS' => $filas]);
// Gestión registrada en dos facturas (estado de pago + observación)
$refs = Documento::where('FICC_ID', $corte->FICC_ID)->where('FICD_TOTAL', '>', 0)->orderByDesc('FICD_D91120')->orderByDesc('FICD_MAS120')->limit(2)->pluck('FICD_REFERENCIA', 'FICD_CODIGO');
$obs = ['PARCIAL' => 'Abonó el 50 %; el resto queda para el 15 del próximo mes (ejemplo).', 'PENDIENTE' => 'Se llamó al cliente; promete pago esta semana (ejemplo).'];
foreach ($refs->values() as $i => $ref) {
    $estado = array_keys($obs)[$i];
    Estado::withTrashed()->updateOrCreate(['FICE_EMPRESA' => $EMP, 'FICE_TIPO' => 'F', 'FICE_REFERENCIA' => $ref],
        ['FICE_CODIGO' => $refs->search($ref), 'FICE_ESTADO' => $estado, 'FICE_OBSERVACION' => $obs[$estado], 'FICE_FECHAELIMINADO' => null]);
}
Cache::forget('cartera.datos.'.$corte->FICC_ID);

// ── Informe gerencial: el ejemplo de la plantilla, cargado para el último mes cerrado
$periodo = now()->subMonthNoOverflow()->endOfMonth();
Informe::withTrashed()->where('FIIN_NOMBREORIGINAL', 'Informe_gerencial_EJEMPLO_manual.xlsx')->forceDelete();
$tmp = tempnam(sys_get_temp_dir(), 'inf').'.xlsx';
file_put_contents($tmp, PlantillaServicio::excel());
$mes = fn ($c) => ucfirst(str_replace('.', '', $c->locale('es')->isoFormat('MMM YYYY')));
$datosInf = InformesServicio::leer($tmp, 'xlsx');
// Dos cortes (el mes anterior y el último cerrado) para que aparezca el selector de mes
foreach ([$periodo->copy()->subMonthNoOverflow()->endOfMonth(), $periodo] as $p) {
    Informe::where('FIIN_EMPRESA', $EMP)->whereDate('FIIN_PERIODO', $p->toDateString())->forceDelete();
    Informe::create(['FIIN_EMPRESA' => $EMP, 'FIIN_PERIODO' => $p->toDateString(), 'FIIN_ACTUAL' => $mes($p), 'FIIN_ANTERIOR' => $mes($p->copy()->subYear()),
        'FIIN_UNIDAD' => 'millones', 'FIIN_DATOS' => $datosInf, 'FIIN_ARCHIVO' => null, 'FIIN_NOMBREORIGINAL' => 'Informe_gerencial_EJEMPLO_manual.xlsx']);
}
@unlink($tmp);
