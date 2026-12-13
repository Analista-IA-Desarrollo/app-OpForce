<?php

// Inventario de equipos y actas · equipos de ejemplo (serial ZM-…), mantenimientos preventivos (hechos, programados y
// vencidos) y actas de entrega/devolución. Idempotente: borra antes todo lo que cuelga de los equipos ZM-.
use App\Modulos\Infraestructura\Backend\Modelos\Acta;
use App\Modulos\Infraestructura\Backend\Modelos\Mantenimiento;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\InventarioTiServicio as Inv;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use Illuminate\Support\Facades\DB;

$viejos = DB::table('ACTIVOS_FICHAS')->where('ACFI_SERIAL', 'like', 'ZM-%')->pluck('ACFI_ID')->all();
if ($viejos) {
    $actas = DB::table('INFRA_ACTAS_ITEMS')->whereIn('ACFI_ID', $viejos)->pluck('INAC_ID')->all();
    DB::table('INFRA_ACTAS_ITEMS')->whereIn('INAC_ID', $actas)->delete();
    DB::table('INFRA_ACTAS')->whereIn('INAC_ID', $actas)->delete();
    $mants = DB::table('INFRA_MANTENIMIENTOS')->whereIn('ACFI_ID', $viejos)->pluck('INMA_ID')->all();
    DB::table('INFRA_MANT_ARCHIVOS')->whereIn('INMA_ID', $mants)->delete();
    DB::table('INFRA_MANTENIMIENTOS')->whereIn('INMA_ID', $mants)->delete();
    DB::table('INFRA_HISTORIAL')->whereIn('ACFI_ID', $viejos)->delete();
    DB::table('INFRA_ESPECIFICACIONES')->whereIn('ACFI_ID', $viejos)->delete();
    DB::table('TIC_SOLICITUDES')->whereIn('ACFI_ID', $viejos)->update(['ACFI_ID' => null]);
    DB::table('ACTIVOS_FICHAS')->whereIn('ACFI_ID', $viejos)->delete();
}

$perm = ['sensibles' => true, 'costos' => true];
$hoy = now();
$equipos = [
    // Empresa, Ciudad, Proceso, Cargo, Usuario, Tipo, Etiqueta, Marca, Modelo, Serial, Host, SO, Procesador, RAM, Disco, TipoDisco, Antivirus, Office, Compra, Valor, Ult. mant. (meses atrás)
    ['Siamo Servicios', 'Buenaventura', 'Logística', 'Auxiliar de bodega', 'Ana María Torres', 'portatil', 'BUN-PT-014', 'Lenovo', 'ThinkPad E14 Gen 5', 'ZM-PF4A21', 'BUN-ATORRES', 'Windows 11 Pro', 'Intel Core i5-1335U', 16, 512, 'Sólido', 'Sí', 'Microsoft 365', '2024-03-12', 3650000, 5],
    ['Siamo Servicios', 'Buenaventura', 'Operaciones', 'Coordinador de operaciones', 'Carlos Mejía Rojas', 'portatil', 'BUN-PT-009', 'HP', 'ProBook 440 G9', 'ZM-5CD2231', 'BUN-CMEJIA', 'Windows 11 Pro', 'Intel Core i7-1255U', 16, 512, 'Sólido', 'Sí', 'Microsoft 365', '2023-08-01', 4200000, 13],
    ['Siamo Servicios', 'Cali', 'Gestión Humana', 'Analista de nómina', 'Luisa Fernanda Ortiz', 'computador', 'CLO-PC-021', 'Dell', 'OptiPlex 3080', 'ZM-7HJK2Q3', 'CLO-LORTIZ', 'Windows 10 Pro', 'Intel Core i5-10500', 8, 1000, 'Mecánico', 'Sí', 'Office 2019', '2020-11-20', 2900000, 11],
    ['Affine', 'Cali', 'Contabilidad', 'Contador', 'Jorge Iván Cárdenas', 'portatil', 'AFF-PT-003', 'Lenovo', 'IdeaPad 3', 'ZM-MP1X9K', 'AFF-JCARDENAS', 'Windows 11 Home', 'AMD Ryzen 5 5500U', 8, 256, 'Sólido', 'No', 'Microsoft 365', '2022-02-15', 2600000, 2],
    ['Proservis Temporales', 'Yumbo', 'Mantenimiento', 'Técnico de mantenimiento', 'Paola Andrea Gil', 'computador', 'YUM-PC-004', 'HP', 'ProDesk 400 G7', 'ZM-MXL0453', 'YUM-PGIL', 'Windows 10 Pro', 'Intel Core i3-10100', 4, 500, 'Mecánico', 'Sí', 'Office 2016', '2019-06-10', 2100000, 0],
    ['Siamo Servicios', 'Buenaventura', 'Logística', 'Bodega', '', 'impresora', 'BUN-IMP-002', 'Epson', 'EcoTank L6270', 'ZM-X8KJ0021', '', '', '', 0, 0, '', '', '', '2023-01-18', 1450000, 3],
    ['Siamo Servicios', 'Cali', 'Tecnología', 'Sala de servidores', '', 'servidor', 'CLO-SRV-001', 'Dell', 'PowerEdge T350', 'ZM-9TR4SV1', 'CLO-SRV-ARCHIVOS', 'Windows Server 2022', 'Intel Xeon E-2334', 32, 4000, 'Sólido', 'Sí', '', '2023-05-30', 18500000, 6],
    ['Affine', 'Cali', 'Comercial', 'Ejecutiva comercial', 'Mónica Ríos Velasco', 'celular', 'AFF-CEL-011', 'Samsung', 'Galaxy A54', 'ZM-R58W31', '', 'Android 14', '', 8, 128, '', '', '', '2024-07-08', 1650000, 0],
];
$ids = [];
foreach ($equipos as [$emp, $ciu, $proc, $cargo, $usu, $tipo, $etq, $marca, $mod, $serial, $host, $so, $cpu, $ram, $disco, $td, $av, $office, $compra, $valor, $ult]) {
    $ids[$serial] = Inv::guardar([
        'Empresa' => $emp, 'Ciudad' => $ciu, 'Proceso' => $proc, 'Cargo' => $cargo, 'Usuario' => $usu, 'Tipo' => $tipo, 'Etiqueta' => $etq, 'Estado' => 'Activo',
        'Marca' => $marca, 'Modelo' => $mod, 'Serial' => $serial, 'NombreEquipo' => $host, 'SO' => $so, 'Procesador' => $cpu, 'RamGB' => $ram, 'DiscoGB' => $disco,
        'TipoDisco' => $td, 'Antivirus' => $av, 'Office' => $office, 'FormaCompra' => 'De contado', 'ValorCompra' => $valor, 'Proveedor' => 'Suministros Industriales SAS',
        'FechaFactura' => $compra, 'FechaIngreso' => $compra, 'UltMantenimiento' => $ult ? $hoy->copy()->subMonths($ult)->format('Y-m-d') : '',
        'Correo' => $usu === 'Ana María Torres' ? 'ana.torres@ejemplo.co' : '', 'Observaciones' => $tipo === 'celular' ? 'Con forro y vidrio templado.' : '',
    ], null, $perm, '', false);
}

// Mantenimientos preventivos: uno hecho la semana pasada (acta por revisar), varios programados y uno vencido
$m = fn (string $serial, $prog, ?int $hora, $hecha = null, ?string $acta = null) => Mantenimiento::create([
    'ACFI_ID' => $ids[$serial], 'EMPL_ID' => ConfiguracionTiServicio::emplId('Siamo Servicios'), 'INMA_EMPRESA' => 'Siamo Servicios',
    'INMA_PROGRAMADA' => $prog->format('Y-m-d'), 'INMA_HORA' => $hora, 'INMA_RESPONSABLE' => 402, 'INMA_HECHA' => $hecha?->format('Y-m-d'),
    'INMA_MINUTOS' => $hecha ? 45 : null, 'INMA_ACTAESTADO' => $acta, 'INMA_NOTAS' => $hecha ? 'Limpieza interna, actualización de Windows y revisión de antivirus.' : null,
]);
$lunes = $hoy->copy()->next('Monday');
$m('ZM-PF4A21', $hoy->copy()->subDays(7), 480, $hoy->copy()->subDays(6), 'Por revisar');
$m('ZM-5CD2231', $lunes, 480);
$m('ZM-7HJK2Q3', $lunes, 540);
$m('ZM-MXL0453', $lunes->copy()->addDay(), 600);
$m('ZM-9TR4SV1', $hoy->copy()->subDays(10), 900);
$m('ZM-MP1X9K', $hoy->copy()->addMonths(10), null);

// Actas: una entrega por firmar, una entrega firmada y una devolución
$acta = function (string $tipo, string $persona, string $doc, string $cargo, array $items, string $estado, $fecha) {
    $a = Acta::create(['INAC_TIPO' => $tipo, 'INAC_FECHA' => $fecha->format('Y-m-d'), 'EMPL_ID' => ConfiguracionTiServicio::emplId('Siamo Servicios'),
        'INAC_PERSONANOMBRE' => $persona, 'INAC_PERSONADOCUMENTO' => $doc, 'INAC_PERSONACARGO' => $cargo, 'INAC_RESPONSABLE' => 304, 'INAC_ESTADO' => $estado,
        'INAC_OBSERVACIONES' => $tipo === 'entrega' ? 'Se entrega con cargador y maletín.' : null, 'INAC_FECHAFIRMA' => $estado === 'firmada' ? $fecha : null]);
    foreach ($items as [$acfi, $fisico, $acc]) {
        $a->items()->create(['ACFI_ID' => $acfi, 'INAI_ESTADOFISICO' => $fisico, 'INAI_ACCESORIOS' => $acc]);
    }

    return $a;
};
$acta('entrega', 'Ana María Torres', '1000000001', 'Auxiliar de bodega', [[$ids['ZM-PF4A21'], 'bueno', 'Cargador, maletín y mouse']], 'pendiente', $hoy);
$acta('entrega', 'Mónica Ríos Velasco', '1000000002', 'Ejecutiva comercial', [[$ids['ZM-R58W31'], 'nuevo', 'Cargador, forro y vidrio templado']], 'firmada', $hoy->copy()->subDays(20));
$acta('devolucion', 'Pedro Pablo Salazar', '1000000003', 'Auxiliar contable', [[$ids['ZM-MP1X9K'], 'regular', 'Cargador']], 'firmada', $hoy->copy()->subDays(35));
