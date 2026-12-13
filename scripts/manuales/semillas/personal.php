<?php

// Personal · ejemplos para el manual (personas FICTICIAS, cédulas 1000000101…): empleados de ejemplo,
// periodos de nómina y solicitudes de Gestión Humana a TI (ingreso y retiro) en la mesa de ayuda.
// Las solicitudes se insertan directo (sin CasosServicio) para no disparar avisos ni integraciones.
use App\Modulos\GestionHumana\Backend\Servicios\SolicitudesTi\SolicitudesTiServicio;
use Illuminate\Support\Facades\DB;

$yo = auth()->user();
$ahora = now();
$traza = ['TERC_CREADOPOR' => 'manual', 'TERC_FECHACREADO' => $ahora];

// ── Empleados de ejemplo
$personas = [
    ['1000000101', 'LAURA MARCELA PÉREZ GIRALDO', 3, 1],   // auxiliar administrativo · operación logística
    ['1000000102', 'JUAN DAVID OSORIO MENA', 11, 1],       // conductor
    ['1000000103', 'DIANA CAROLINA RÍOS ARANGO', 14, 3],   // supervisor · servicios generales
    ['1000000104', 'ANDRÉS FELIPE CAICEDO LUNA', 4, 2],    // operario agrícola
];
$terc = [];
foreach ($personas as [$ced, $nom, $carg, $unne]) {
    $id = DB::table('TERCEROS')->where('TERC_IDENTIFICACION', $ced)->value('TERC_ID');
    $datos = ['TERC_NOMBRE' => $nom, 'CARG_ID' => $carg, 'UNNE_ID' => $unne, 'TERC_ACTIVO' => true, 'TERC_FECHAELIMINADO' => null, 'TERC_ELIMINADOPOR' => null];
    if ($id) {
        DB::table('TERCEROS')->where('TERC_ID', $id)->update($datos);
    } else {
        $id = DB::table('TERCEROS')->insertGetId(['TERC_IDENTIFICACION' => $ced] + $datos + $traza, 'TERC_ID');
    }
    $terc[$ced] = $id;
}
// Jefe de ejemplo: la supervisora
DB::table('TERCEROS')->whereIn('TERC_ID', [$terc['1000000101'], $terc['1000000102']])->update(['JEFE_ID' => $terc['1000000103']]);

// ── Periodos de nómina (quincenas del último trimestre del año en curso)
$anio = (int) $ahora->year;
foreach ([10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE'] as $mes => $nombreMes) {
    foreach ([1, 2] as $q) {
        $desde = \Carbon\Carbon::create($anio, $mes, $q === 1 ? 1 : 16);
        $hasta = $q === 1 ? $desde->copy()->day(15) : $desde->copy()->endOfMonth();
        $estado = $hasta->lt($ahora->copy()->startOfMonth()) ? 'LIQUIDADO' : ($desde->lte($ahora) ? 'ACTIVO' : 'INACTIVO');
        $desc = "NÓMINA {$nombreMes} {$anio} · QUINCENA {$q}";
        $fila = ['PERI_ID' => $mes, 'PENO_ANO' => $anio, 'PENO_FECHADESDE' => $desde->toDateString(), 'PENO_FECHAHASTA' => $hasta->toDateString(),
            'PENO_ESTADO' => $estado, 'PENO_FECHALIMITE' => $hasta->copy()->addDays(2)->setTime(18, 0), 'PENO_OBSERVACIONES' => 'Periodo de ejemplo para el manual',
            'PENO_ENABLED' => $estado === 'ACTIVO', 'PENO_FECHAELIMINADO' => null];
        if (DB::table('PERIODOSNOMINAS')->where('PENO_DESCRIPCION', $desc)->exists()) {
            DB::table('PERIODOSNOMINAS')->where('PENO_DESCRIPCION', $desc)->update($fila);
        } else {
            DB::table('PERIODOSNOMINAS')->insert(['PENO_DESCRIPCION' => $desc, 'PENO_CREADOPOR' => 'manual', 'PENO_FECHACREADO' => $ahora] + $fila);
        }
    }
}

// ── Solicitudes a TI (casos de la mesa, línea «Gestión de usuarios»)
DB::table('TIC_SOLICITUDES')->whereIn('TERC_ID', array_values($terc))->where('TISO_LINEA', 'Gestión de usuarios')->delete();
$casos = [
    ['1000000101', 'nueva', 'Ingreso de usuario', ['tipo' => 'CARGO_NUEVO', 'cargo' => 'AUXILIAR ADMINISTRATIVO', 'fecha' => $ahora->copy()->addDays(3)->toDateString(),
        'jefe' => 'DIANA CAROLINA RÍOS ARANGO', 'equipo' => 'ASIGNAR', 'sistemas' => ['HELPDESK', 'SAP']]],
    ['1000000102', 'en_curso', 'Ingreso de usuario', ['tipo' => 'REEMPLAZO', 'cargo' => 'CONDUCTOR', 'fecha' => $ahora->copy()->addDays(1)->toDateString(),
        'reemplaza' => ['nombre' => 'ANDRÉS FELIPE CAICEDO LUNA', 'cargo' => 'CONDUCTOR'], 'equipo' => 'REUTILIZAR']],
    ['1000000104', 'resuelta', 'Retiro de usuario', ['tipo' => 'RETIRO', 'cargo' => 'OPERARIO AGRICOLA', 'fecha' => $ahora->copy()->subDays(2)->toDateString(),
        'correo_actual' => 'andres.caicedo@ejemplo.co']],
];
foreach ($casos as [$ced, $estado, $tipoTi, $extra]) {
    $p = DB::table('TERCEROS')->where('TERC_ID', $terc[$ced])->first();
    $datos = array_filter(['tipo' => $extra['tipo'], 'cedula' => $ced, 'nombre' => $p->TERC_NOMBRE, 'empresa' => 'Proservis Temporales', 'ciudad' => 'CALI'] + $extra);
    $ingreso = $extra['tipo'] !== 'RETIRO';
    $creado = $ahora->copy()->subDays($estado === 'nueva' ? 0 : 2)->subHours(3);
    DB::table('TIC_SOLICITUDES')->insert([
        'TISO_TITULO' => SolicitudesTiServicio::asunto($datos), 'TISO_DESCRIPCION' => SolicitudesTiServicio::descripcion($datos),
        'TISO_PRIORIDAD' => 'media', 'TISO_ESTADO' => $estado, 'USER_ID' => $yo->id, 'TISO_ASIGNADO' => $estado === 'nueva' ? null : $yo->id,
        'TISO_VENCERESPUESTA' => $creado->copy()->addHours(4), 'TISO_VENCESOLUCION' => $datos['fecha'].($ingreso ? ' 08:00:00' : ' 18:00:00'),
        'TISO_FECHAPRIMERARESPUESTA' => $estado === 'nueva' ? null : $creado->copy()->addHour(), 'TISO_FECHARESOLUCION' => $estado === 'resuelta' ? $ahora->copy()->subDay() : null,
        'TISO_FECHAASIGNADO' => $estado === 'nueva' ? null : $creado->copy()->addHour(),
        'TISO_ORIGEN' => 'formulario', 'TISO_EMPRESA' => 'Proservis Temporales', 'TISO_LINEA' => 'Gestión de usuarios', 'TISO_TIPO' => $tipoTi,
        'TISO_SOLICITANTENOMBRE' => 'GESTIÓN HUMANA (EJEMPLO)', 'TISO_SOLICITANTECORREO' => 'gestion.humana@ejemplo.co',
        'TERC_ID' => $terc[$ced], 'TISO_DATOS' => json_encode($datos, JSON_UNESCAPED_UNICODE),
        // avisos marcados como ya enviados: el caso de ejemplo no dispara alertas
        'TISO_ALERTARESP' => $ahora, 'TISO_ALERTASLA' => $ahora, 'TISO_ALERTAPREVRESP' => $ahora, 'TISO_ALERTAPREVSLA' => $ahora,
        'TISO_CREADOPOR' => 'manual', 'TISO_FECHACREADO' => $creado,
    ]);
}
