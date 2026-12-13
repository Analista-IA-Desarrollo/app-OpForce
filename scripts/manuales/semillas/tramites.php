<?php

// Trámites · ejemplo con aprobación para el manual: «PERMISO DE TRABAJO EN ALTURAS» (2 fases: la solicitud del
// trabajador y la autorización de SST), un autorizador de ejemplo (manual.sst) y tres radicados de Ana María Torres:
// recién iniciado (fase 1), esperando autorización (fase 2) y finalizado.
use App\Models\User;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteAutorizador;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicadoHistoricoFase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

$admin = auth()->user();
$ana = User::where('username', 'manual.empleado')->firstOrFail();

// Autorizador de ejemplo: coordinador de SST (rol sst: ve todos los radicados de los trámites de su rol)
$sst = User::firstOrNew(['username' => 'manual.sst']);
$sst->fill(['name' => 'JORGE ELIÉCER MURILLO', 'cedula' => '1000000003', 'email' => 'jorge.murillo@ejemplo.co']);
if (! $sst->exists) {
    $sst->password = Hash::make(Str::random(32));
}
$sst->password_changed_at = now();
$sst->save();
$sst->syncRoles(['empleado', 'sst']);
app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

// Terceros (el trámite se radica a nombre del tercero con la cédula del usuario)
$tAna = Tercero::withTrashed()->firstOrNew(['TERC_IDENTIFICACION' => $ana->cedula]);
if (! $tAna->exists) {
    $tAna->fill(['TERC_NOMBRE' => $ana->name, 'TERC_ACTIVO' => true])->save();
}
$tSst = Tercero::withTrashed()->firstOrNew(['TERC_IDENTIFICACION' => $sst->cedula]);
$tSst->fill(['TERC_NOMBRE' => $sst->name, 'TERC_ACTIVO' => true])->save();

// El trámite y sus fases
$tram = Tramite::withTrashed()->firstOrNew(['TRAM_NOMBRE' => 'PERMISO DE TRABAJO EN ALTURAS']);
$tram->fill(['TRAM_DESCRIPCION' => 'SOLICITUD Y AUTORIZACIÓN DE TRABAJOS A MÁS DE 1,5 METROS DE ALTURA', 'TRAM_AREA' => 'SST'])->save();
if ($tram->trashed()) {
    $tram->restore();
}
$tram->roles()->sync(Role::whereIn('name', ['admin', 'empleado', 'sst'])->pluck('id'));

$f1 = TramiteFase::withTrashed()->updateOrCreate(['TRAM_ID' => $tram->TRAM_ID, 'TRFA_ORDEN' => 1], [
    'TRFA_NOMBRE' => 'SOLICITUD DEL TRABAJADOR', 'TRFA_DESCRIPCION' => 'EL TRABAJADOR DESCRIBE EL TRABAJO QUE VA A REALIZAR',
    'TRFA_REQPREREQUISITO' => 'NO', 'TRFA_REQAUTORIZACION' => 'NO', 'TRFA_ANSDIAS' => 1, 'TRFA_FECHAELIMINADO' => null,
]);
$f2 = TramiteFase::withTrashed()->updateOrCreate(['TRAM_ID' => $tram->TRAM_ID, 'TRFA_ORDEN' => 2], [
    'TRFA_NOMBRE' => 'AUTORIZACIÓN SST', 'TRFA_DESCRIPCION' => 'SST REVISA Y APRUEBA O RECHAZA EL PERMISO',
    'TRFA_REQPREREQUISITO' => 'NO', 'TRFA_REQAUTORIZACION' => 'SI', 'TRFA_ANSDIAS' => 1, 'TRFA_FECHAELIMINADO' => null,
]);
TramiteAutorizador::withTrashed()->updateOrCreate(['TRFA_ID' => $f2->TRFA_ID, 'TERC_ID' => $tSst->TERC_ID], ['TRAU_FECHAELIMINADO' => null]);

$campos = [
    [$f1, 'FECHA_TRABAJO', 'Fecha del trabajo', 'date', '12 col-md-4', 1, []],
    [$f1, 'LUGAR', 'Lugar o equipo', 'text', '12 col-md-4', 2, []],
    [$f1, 'ALTURA', 'Altura aproximada (m)', 'number', '12 col-md-4', 3, []],
    [$f1, 'CURSO_VIGENTE', '¿Tiene el curso de alturas vigente?', 'select', '12 col-md-4', 4, ['TRCA_ISDATASTATIC' => 'SI', 'TRCA_DATASTATIC' => 'SI,NO']],
    [$f1, 'DESCRIPCION', 'Descripción del trabajo', 'textarea', '12', 5, []],
    [$f2, 'DECISION', 'Decisión', 'select', '12 col-md-4', 1, ['TRCA_ISDATASTATIC' => 'SI', 'TRCA_DATASTATIC' => 'APROBADO,RECHAZADO', 'TRCA_ISDECISIVE' => 'SI', 'TRCA_DECISIVEVALUE' => 'APROBADO']],
    [$f2, 'OBSERVACIONES_SST', 'Observaciones de SST', 'textarea', '12', 2, []],
];
$c = [];
foreach ($campos as [$fase, $name, $label, $type, $size, $orden, $extra]) {
    $c[$name] = TramiteCampo::withTrashed()->updateOrCreate(['TRFA_ID' => $fase->TRFA_ID, 'TRCA_NAME' => $name], $extra + [
        'TRCA_LABEL' => $label, 'TRCA_TYPE' => $type, 'TRCA_REQUIRED' => 'SI', 'TRCA_SIZE' => $size,
        'TRCA_LENGTH' => $type === 'textarea' ? 300 : 100, 'TRCA_ORDER' => $orden, 'TRCA_FECHAELIMINADO' => null,
    ]);
}

// Borra los radicados de ejemplo anteriores (idempotente)
$viejos = TramiteRadicado::withoutGlobalScopes()->withTrashed()->where('TRAM_ID', $tram->TRAM_ID)->pluck('TRRA_ID');
DB::table('TRAMITESDATOS')->whereIn('TRRA_ID', $viejos)->delete();
DB::table('TRAMITESRADICADOS_HISTORICOFASES')->whereIn('TRRA_ID', $viejos)->delete();
DB::table('TRAMITESRADICADOS')->whereIn('TRRA_ID', $viejos)->delete();

// Los radicados los crea Ana (TRRA_CREADOPOR = manual.empleado → salen en su lista)
auth()->login($ana);
$diligenciar = function ($r, $fase, array $valores) use ($tram, $c) {
    foreach ($valores as $campo => $valor) {
        TramiteDato::create(['TRAM_ID' => $tram->TRAM_ID, 'TRRA_ID' => $r->TRRA_ID, 'TRFA_ID' => $fase->TRFA_ID, 'TRCA_ID' => $c[$campo]->TRCA_ID, 'TRDA_VALOR' => $valor]);
    }
    TramiteRadicadoHistoricoFase::create(['TRRA_ID' => $r->TRRA_ID, 'TRFA_ID' => $fase->TRFA_ID]);
};
$radicar = function ($haceDias, ?array $solicitud) use ($tram, $tAna, $f1, $diligenciar) {
    $r = TramiteRadicado::create(['TRAM_ID' => $tram->TRAM_ID, 'TERC_ID' => $tAna->TERC_ID, 'TRRA_FINALIZADO' => false]);
    DB::table('TRAMITESRADICADOS')->where('TRRA_ID', $r->TRRA_ID)->update(['TRRA_FECHACREADO' => now()->subDays($haceDias)->setTime(7, 40)]);
    if ($solicitud) {
        $diligenciar($r, $f1, $solicitud);
    }

    return $r;
};
$solicitud = fn ($fecha, $lugar, $alto, $desc) => ['FECHA_TRABAJO' => $fecha, 'LUGAR' => $lugar, 'ALTURA' => $alto, 'CURSO_VIGENTE' => 'SI', 'DESCRIPCION' => $desc];

// 1) Finalizado: SST ya aprobó
$fin = $radicar(7, $solicitud(now()->subDays(6)->toDateString(), 'Bodega 2 · estantería alta', '4', 'Cambio de luminarias en la estantería alta de la bodega 2.'));
auth()->login($sst);
// el campo decisivo guarda la respuesta y, aparte, el resultado (APROBADA / NO APROBADA), como TramiteDatoControlador
$diligenciar($fin, $f2, ['DECISION' => 'APROBADO', 'OBSERVACIONES_SST' => 'Aprobado. Usar arnés con doble eslinga y línea de vida.']);
TramiteDato::create(['TRAM_ID' => $tram->TRAM_ID, 'TRRA_ID' => $fin->TRRA_ID, 'TRFA_ID' => $f2->TRFA_ID, 'TRCA_ID' => $c['DECISION']->TRCA_ID, 'TRDA_VALOR' => 'APROBADA']);
DB::table('TRAMITESRADICADOS')->where('TRRA_ID', $fin->TRRA_ID)->update(['TRRA_FINALIZADO' => true]);
auth()->login($ana);

// 2) Esperando la autorización de SST
$radicar(0, $solicitud(now()->addDay()->toDateString(), 'Cubierta del almacén principal', '6', 'Limpieza de canales y revisión de tejas en la cubierta del almacén.'));

// 3) Recién iniciado: aún sin la solicitud diligenciada
$radicar(0, null);

auth()->login($admin);
