<?php

// Transporte fluvial · ejemplos para el manual (Control Fluvial estaba vacío en la copia): tripulación de campo,
// zonas del embalse, rutas con su secuencia, jornadas de campo (cerradas, con pendientes y una abierta),
// zonas capturadas en campo por aprobar y celulares autorizados. Idempotente: borra lo suyo y lo vuelve a crear.
use App\Models\User;
use App\Modulos\ControlFluvial\Backend\Modelos\Dispositivo;
use App\Modulos\ControlFluvial\Backend\Modelos\Jornada;
use App\Modulos\ControlFluvial\Backend\Modelos\Movimiento;
use App\Modulos\ControlFluvial\Backend\Modelos\Novedad;
use App\Modulos\ControlFluvial\Backend\Modelos\Parada;
use App\Modulos\ControlFluvial\Backend\Modelos\Rastro;
use App\Modulos\ControlFluvial\Backend\Modelos\Ruta;
use App\Modulos\ControlFluvial\Backend\Modelos\RutaZona;
use App\Modulos\ControlFluvial\Backend\Modelos\Viaje;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use App\Modulos\ControlFluvial\Backend\Servicios\CampoDispositivosServicio;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// ── Tripulación de ejemplo (app de campo) ──
$persona = function (string $usuario, string $nombre, string $cedula, string $rol) {
    $u = User::firstOrNew(['username' => $usuario]);
    $u->fill(['name' => $nombre, 'cedula' => $cedula, 'email' => $usuario.'@ejemplo.co', 'password' => Hash::make(Str::random(32))]);
    $u->password_changed_at = now();
    $u->save();
    $u->syncRoles([$rol]);

    return $u;
};
$patron = $persona('manual.patron', 'JHON JAIRO MINA CARABALÍ', '1000000011', 'patron-fluvial');
$auxiliar = $persona('manual.auxiliar', 'YESICA ANDREA OCORÓ', '1000000012', 'auxiliar-fluvial');
app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

// ── Limpia lo anterior (solo lo de este manual: marcado con NOTA «[manual]» o los usuarios de ejemplo) ──
$jornadas = Jornada::query()->whereIn('USER_ID', [$patron->id, $auxiliar->id])->pluck('JORN_ID');
DB::table('FLU_RASTRO')->whereIn('JORN_ID', $jornadas)->delete();
Jornada::query()->whereIn('JORN_ID', $jornadas)->delete(); // viajes, paradas, movimientos y novedades caen en cascada
Dispositivo::query()->whereIn('USER_ID', [$patron->id, $auxiliar->id])->delete();
DB::table('FLU_SINCRONIZACION')->where('SYNC_ENTIDAD', 'manual')->delete();
$rutasViejas = Ruta::query()->where('RUTA_NOTA', 'like', '%[manual]%')->pluck('RUTA_ID');
Ruta::query()->whereIn('RUTA_ID', $rutasViejas)->delete();
$zonasViejas = Zona::query()->where('ZONA_NOTA', 'like', '%[manual]%')->pluck('ZONA_ID');
Zona::query()->whereIn('ZONA_ID', $zonasViejas)->update(['ZONA_SIMILARID' => null, 'ZONA_FUSIONADACON' => null]);
Zona::query()->whereIn('ZONA_ID', $zonasViejas)->delete();

// ── Zonas del embalse (oficina → activas) ──
// [clave, nombre, nombre local, vereda, municipio, margen, tipo, lat, lng, radio, pk]
$catalogo = [
    ['suarez', 'Muelle de Suárez', 'El muelle', 'Cabecera municipal', 'Suárez', 'CABECERA', 'MUELLE', 2.9512, -76.6968, 250, 0],
    ['tejas', 'Casa de Teja', 'Casa de Tejas', 'Casa de Teja', 'Suárez', 'CABECERA', 'CABECERA', 2.9268, -76.7041, 300, 3.2],
    ['inguito', 'Inguitó', 'Inguito', 'Inguitó', 'Buenos Aires', 'OCCIDENTAL', 'EMBARQUE', 2.9045, -76.7182, 300, 6.4],
    ['barbara', 'Santa Bárbara', 'Santa Barbara', 'Santa Bárbara', 'Suárez', 'ORIENTAL', 'EMBARQUE', 2.8861, -76.7016, 300, 9.1],
    ['sanjose', 'San José', 'San José', 'San José', 'Suárez', 'ORIENTAL', 'EMBARQUE', 2.8642, -76.6935, 280, 12.0],
    ['arenal', 'Paso Arenal', 'El Arenal', 'Arenal', 'Suárez', 'OCCIDENTAL', 'EMBARQUE', 2.8527, -76.7104, 300, 13.6],
    ['mindala', 'Mindalá', 'Mindala', 'Mindalá', 'Suárez', 'OCCIDENTAL', 'EMBARQUE', 2.8344, -76.7067, 320, 16.2],
    ['vicente', 'San Vicente', 'San Vicente', 'San Vicente', 'Morales', 'ORIENTAL', 'EMBARQUE', 2.8189, -76.6862, 300, 18.5],
    ['primavera', 'La Primavera', 'Primavera', 'La Primavera', 'Morales', 'ISLA', 'EMBARQUE', 2.8023, -76.6941, 250, 20.9],
];
$z = [];
foreach ($catalogo as $i => [$k, $nombre, $local, $vereda, $mun, $margen, $tipo, $lat, $lng, $radio, $pk]) {
    $z[$k] = Zona::query()->create([
        'ZONA_NOMBRE' => $nombre, 'ZONA_NOMBRELOCAL' => $local, 'ZONA_VEREDA' => $vereda, 'ZONA_MUNICIPIO' => $mun,
        'ZONA_MARGEN' => $margen, 'ZONA_TIPO' => $tipo, 'ZONA_LAT' => $lat, 'ZONA_LNG' => $lng, 'ZONA_RADIO' => $radio,
        'ZONA_PK' => $pk, 'ZONA_ORDEN' => $i + 1, 'ZONA_ESTADO' => 'ACTIVA', 'ZONA_ORIGEN' => 'OFICINA', 'ZONA_NOTA' => '[manual] Ejemplo para el manual.',
    ]);
}

// ── Zonas capturadas en campo, por aprobar ──
$lecturas = fn ($n, $prec, $disp) => ['n' => $n, 'descartadas' => 2, 'segundos' => 30, 'precision_m' => $prec, 'dispersion_m' => $disp, 'dispositivo' => 'Android 14 · Chrome 131'];
$pend1 = Zona::query()->create([ // a 80 m de Santa Bárbara: conflicto (¿es la misma?)
    'ZONA_NOMBRE' => 'Playa Santa Bárbara baja', 'ZONA_NOMBRELOCAL' => 'La playita', 'ZONA_VEREDA' => 'Santa Bárbara', 'ZONA_MUNICIPIO' => 'Suárez',
    'ZONA_MARGEN' => 'ORIENTAL', 'ZONA_TIPO' => 'EMBARQUE', 'ZONA_LAT' => 2.8854, 'ZONA_LNG' => -76.7011, 'ZONA_RADIO' => 300,
    'ZONA_PRECISIONCAPTURA' => 7.5, 'ZONA_LECTURAS' => $lecturas(28, 7.5, 4.1), 'ZONA_ESTADO' => 'PENDIENTE', 'ZONA_ORIGEN' => 'CAMPO',
    'ZONA_SIMILARID' => $z['barbara']->ZONA_ID, 'ZONA_NOTA' => '[manual] Cuando el embalse baja la gente embarca aquí.',
    'ZONA_CREADOPOR' => $patron->username,
]);
$pend2 = Zona::query()->create([
    'ZONA_NOMBRE' => 'La Ceiba', 'ZONA_NOMBRELOCAL' => 'Donde don Aurelio', 'ZONA_VEREDA' => 'La Ceiba', 'ZONA_MUNICIPIO' => 'Suárez',
    'ZONA_MARGEN' => 'OCCIDENTAL', 'ZONA_TIPO' => 'EMBARQUE', 'ZONA_LAT' => 2.8768, 'ZONA_LNG' => -76.7212, 'ZONA_RADIO' => 300,
    'ZONA_PRECISIONCAPTURA' => 9.0, 'ZONA_LECTURAS' => $lecturas(30, 9.0, 6.3), 'ZONA_ESTADO' => 'PENDIENTE', 'ZONA_ORIGEN' => 'CAMPO',
    'ZONA_NOTA' => '[manual] Embarcadero nuevo de la vereda La Ceiba.', 'ZONA_CREADOPOR' => $auxiliar->username,
]);
Zona::query()->whereIn('ZONA_ID', [$pend1->ZONA_ID, $pend2->ZONA_ID])->update(['ZONA_FECHACREADO' => now()->subDay()->setTime(10, 42)]);

// ── Rutas y servicios (códigos del selector TIFL_RUTA) ──
$linea = fn (array $ks) => ['type' => 'LineString', 'coordinates' => array_map(fn ($k) => [round($z[$k]->ZONA_LNG + ($z[$k]->ZONA_MARGEN === 'ORIENTAL' ? -0.004 : ($z[$k]->ZONA_MARGEN === 'OCCIDENTAL' ? 0.004 : 0)), 6), $z[$k]->ZONA_LAT], $ks)];
$rutas = [];
foreach ([
    ['R004', 'Casa de Teja · Santa Bárbara · Inguitó', 'Oriental 1', '#0071b4', ['tejas', 'barbara', 'inguito'], ['06:00', '06:35', '07:05']],
    ['R008', 'Inguitó · Santa Bárbara · Casa de Teja', 'Oriental 1 (regreso)', '#16a34a', ['inguito', 'barbara', 'tejas'], ['13:00', '13:30', '14:05']],
    ['R005', 'Paso Arenal · Santa Bárbara · San José', 'Paso Arenal', '#d97706', ['arenal', 'barbara', 'sanjose'], ['07:00', '07:25', '07:50']],
    ['R006', 'Paso San Vicente · Mindalá', 'Sur', '#9333ea', ['vicente', 'mindala', 'primavera'], ['08:00', '08:30', '09:00']],
] as [$cod, $nombre, $serv, $color, $ks, $horas]) {
    $r = Ruta::query()->create(['RUTA_CODIGO' => $cod, 'RUTA_NOMBRE' => $nombre, 'RUTA_SERVICIO' => $serv, 'RUTA_COLOR' => $color,
        'RUTA_LINEAGUIA' => $linea($ks), 'RUTA_ACTIVA' => true, 'RUTA_NOTA' => '[manual] Ejemplo para el manual.']);
    foreach ($ks as $i => $k) {
        RutaZona::query()->create(['RUTA_ID' => $r->RUTA_ID, 'ZONA_ID' => $z[$k]->ZONA_ID, 'RUZO_ORDEN' => $i + 1, 'RUZO_OBLIGATORIA' => true, 'RUZO_HORAOBJETIVO' => $horas[$i]]);
    }
    $rutas[$cod] = $r;
}

// ── Jornadas de campo ──
$tripulacion = [['id' => $patron->id, 'nombre' => $patron->name, 'rol' => 'patron-fluvial'], ['id' => $auxiliar->id, 'nombre' => $auxiliar->name, 'rol' => 'auxiliar-fluvial']];
/**
 * $viajes: [ [ [zona|null, minutosDesdeInicio, minutosParada, estado, [SUBE cat=>n], [BAJA cat=>n], sitio?], … ], … ]
 */
$jornada = function (Carbon $dia, string $lancha, Ruta $ruta, string $estado, ?float $hIni, ?float $hFin, array $viajes, array $novedades = []) use ($patron, $tripulacion, $z) {
    $abre = $dia->copy()->setTime(5, 50);
    $j = Jornada::query()->create([
        'JORN_UUID' => (string) Str::uuid(), 'JORN_FECHA' => $dia->toDateString(), 'JORN_LANCHA' => $lancha, 'RUTA_ID' => $ruta->RUTA_ID,
        'USER_ID' => $patron->id, 'JORN_TRIPULACION' => $tripulacion, 'JORN_ESTADO' => $estado, 'JORN_ABIERTA' => $abre,
        'JORN_HOROMETROINI' => $hIni, 'JORN_HOROMETROFIN' => $hFin, 'JORN_SINFOTOINI' => 'Ejemplo del manual (sin foto).',
        'JORN_SINFOTOFIN' => $hFin ? 'Ejemplo del manual (sin foto).' : null, 'JORN_CREADOPOR' => $patron->username,
    ]);
    $t = $abre->copy()->addMinutes(10);
    foreach ($viajes as $n => $paradas) {
        $ini = $t->copy();
        $v = Viaje::query()->create(['VIAJ_UUID' => (string) Str::uuid(), 'JORN_ID' => $j->JORN_ID, 'RUTA_ID' => $ruta->RUTA_ID, 'VIAJ_NUMERO' => $n + 1,
            'VIAJ_ESTADO' => 'EN_CURSO', 'VIAJ_INICIO' => $ini, 'VIAJ_KM' => 7.5 + $n * 0.8, 'VIAJ_CREADOPOR' => $patron->username]);
        $puntos = [];
        foreach ($paradas as [$k, $min, $dur, $est, $sube, $baja, $sitio]) {
            $zona = $k ? $z[$k] : null;
            $lat = $zona ? $zona->ZONA_LAT - 0.0006 : 2.8795;
            $lng = $zona ? $zona->ZONA_LNG + ($zona->ZONA_MARGEN === 'OCCIDENTAL' ? 0.0015 : -0.0015) : -76.7168;
            $lleg = $ini->copy()->addMinutes($min);
            $p = Parada::query()->create([
                'PRDA_UUID' => (string) Str::uuid(), 'VIAJ_ID' => $v->VIAJ_ID, 'ZONA_ID' => $zona?->ZONA_ID, 'PRDA_LLEGADA' => $lleg,
                'PRDA_ZARPE' => $dur ? $lleg->copy()->addMinutes($dur) : null, 'PRDA_LAT' => $lat, 'PRDA_LNG' => $lng, 'PRDA_PRECISION' => 6,
                'PRDA_RADIO' => $zona?->ZONA_RADIO, 'PRDA_ORIGEN' => $zona ? 'GPS' : 'MANUAL', 'PRDA_ESTADO' => $est,
                'PRDA_NOMBRESITIO' => $sitio, 'PRDA_CREADOPOR' => $patron->username,
            ]);
            foreach (['SUBE' => $sube, 'BAJA' => $baja] as $tipo => $cats) {
                foreach ($cats as $cat => $cant) {
                    Movimiento::query()->create(['MOVI_UUID' => (string) Str::uuid(), 'PRDA_ID' => $p->PRDA_ID, 'VIAJ_ID' => $v->VIAJ_ID,
                        'MOVI_TIPO' => $tipo, 'MOVI_CATEGORIA' => $cat, 'MOVI_CANTIDAD' => $cant, 'MOVI_ORIGEN' => 'CONTEO',
                        'MOVI_AUTOR' => $patron->username, 'MOVI_DONDE' => 'CAMPO', 'MOVI_HORADISPOSITIVO' => $lleg->copy()->addMinutes(2), 'MOVI_CREADOPOR' => $patron->username]);
                }
            }
            $puntos[] = [$lat, $lng, $lleg, $dur];
        }
        // Rastro GPS: puntos cada ~2 min entre paradas
        $prev = null;
        foreach ($puntos as [$lat, $lng, $lleg, $dur]) {
            if ($prev) {
                [$la0, $ln0, $t0] = $prev;
                $pasos = max(2, (int) ($t0->diffInMinutes($lleg) / 2));
                for ($s = 1; $s <= $pasos; $s++) {
                    $f = $s / $pasos;
                    Rastro::query()->create(['JORN_ID' => $j->JORN_ID, 'VIAJ_ID' => $v->VIAJ_ID, 'RAST_LAT' => $la0 + ($lat - $la0) * $f,
                        'RAST_LNG' => $ln0 + ($lng - $ln0) * $f + sin($f * M_PI) * 0.002, 'RAST_PRECISION' => 8, 'RAST_VELOCIDAD' => 6.5,
                        'RAST_TOMADO' => $t0->copy()->addSeconds((int) ($t0->diffInSeconds($lleg) * $f))]);
                }
            }
            $prev = [$lat, $lng, $lleg->copy()->addMinutes($dur ?: 0)];
        }
        $t = $prev[2]->copy()->addMinutes(20);
        $v->fill(['VIAJ_ESTADO' => $estado === 'ABIERTA' && $n === count($viajes) - 1 ? 'EN_CURSO' : 'CERRADO',
            'VIAJ_FIN' => $estado === 'ABIERTA' && $n === count($viajes) - 1 ? null : $prev[2]])->save();
    }
    foreach ($novedades as [$tipo, $grav, $texto, $min]) {
        Novedad::query()->create(['NOVE_UUID' => (string) Str::uuid(), 'JORN_ID' => $j->JORN_ID, 'NOVE_TIPO' => $tipo, 'NOVE_GRAVEDAD' => $grav,
            'NOVE_DESCRIPCION' => $texto, 'NOVE_LAT' => 2.8901, 'NOVE_LNG' => -76.7090, 'NOVE_HORA' => $abre->copy()->addMinutes($min), 'NOVE_CREADOPOR' => $patron->username]);
    }
    if ($estado !== 'ABIERTA') {
        $j->fill(['JORN_CERRADA' => $t->copy()->subMinutes(5)])->save();
    }

    return $j;
};
$P = 'PERSONAS';
// 1) Cerrada y lista para consolidar (antier, BRISAS, Oriental 1)
$jornada(now()->subDays(2), 'E002', $rutas['R004'], 'CERRADA', 4521.3, 4529.8, [
    [['tejas', 0, 12, 'CONFIRMADA', [$P => 14, 'BULTOS_REMESA' => 6], [], null],
     ['barbara', 38, 8, 'CONFIRMADA', [$P => 5, 'BULTOS_AGRICOLA' => 9], [$P => 6], null],
     ['inguito', 70, 15, 'CONFIRMADA', [], [$P => 13, 'BULTOS_REMESA' => 6, 'BULTOS_AGRICOLA' => 9], null]],
    [['inguito', 0, 10, 'CONFIRMADA', [$P => 11, 'MOTOS' => 2], [], null],
     ['barbara', 32, 6, 'CONFIRMADA', [$P => 3], [$P => 4, 'MOTOS' => 1], null],
     ['tejas', 66, 10, 'CONFIRMADA', [], [$P => 10, 'MOTOS' => 1], null]],
]);
// 2) Cerrada con una parada sin confirmar y novedades por revisar (ayer, SIRENA, Paso Arenal)
$jornada(now()->subDay(), 'E005', $rutas['R005'], 'CERRADA', 3870.0, 3876.4, [
    [['arenal', 0, 10, 'CONFIRMADA', [$P => 9, 'SEMOVIENTES' => 2], [], null],
     [null, 22, 7, 'SIN_CONFIRMAR', [$P => 3], [], 'Playa La Ceiba'],
     ['barbara', 41, 8, 'CONFIRMADA', [$P => 4], [$P => 7, 'SEMOVIENTES' => 2], null],
     ['sanjose', 63, 12, 'CONFIRMADA', [], [$P => 9], null]],
], [
    ['AVERIA', 'ALTA', 'El motor se recalentó cerca de Santa Bárbara; seguimos a media marcha.', 75],
    ['CLIMA', 'MEDIA', 'Viento fuerte y oleaje en el centro del embalse.', 40],
]);
// 3) Abierta hoy (BELLA VISTA, regreso Oriental 1): viaje en curso
$jornada(now()->startOfDay(), 'E007', $rutas['R008'], 'ABIERTA', 6102.5, null, [
    [['inguito', 0, 9, 'CONFIRMADA', [$P => 12, 'BULTOS_REMESA' => 4], [], null],
     ['barbara', 34, 7, 'CONFIRMADA', [$P => 6], [$P => 3], null]],
]);

// ── Celulares autorizados ──
// El primero es el que se usa para la captura de la app de campo: su token se guarda en FLU_SINCRONIZACION (entidad «manual»).
$celular = function (User $u, string $uuid, string $nombre, ?Carbon $revocado, Carbon $sync, ?string &$token = null) {
    $aleatorio = Str::random(40);
    $token = $uuid.'.'.$aleatorio.'.'.CampoDispositivosServicio::firma($uuid.'.'.$aleatorio);
    Dispositivo::query()->create(['DISP_UUID' => $uuid, 'USER_ID' => $u->id, 'DISP_NOMBRE' => $nombre, 'DISP_CONSENTIMIENTO' => $sync->copy()->subDays(12),
        'DISP_TOKENHASH' => hash('sha256', $token), 'DISP_EXPIRA' => $revocado ? $revocado : now()->addHours(CampoDispositivosServicio::horas()),
        'DISP_REVOCADO' => $revocado, 'DISP_ULTIMOSYNC' => $sync, 'DISP_DESFASEMS' => 1200]);

    return $token;
};
$token = $celular($patron, '6f1d2c4a-0b7e-4c1a-9d55-7a1e0c3b9f01', 'Android 14 · Chrome 131', null, now()->subMinutes(18));
$celular($auxiliar, '6f1d2c4a-0b7e-4c1a-9d55-7a1e0c3b9f02', 'Android 13 · Chrome 130', null, now()->subHours(3));
$celular($patron, '6f1d2c4a-0b7e-4c1a-9d55-7a1e0c3b9f03', 'Android 11 · Chrome 118', now()->subDays(20), now()->subDays(21));
DB::table('FLU_SINCRONIZACION')->insert(['SYNC_UUID' => (string) Str::uuid(), 'SYNC_ENTIDAD' => 'manual', 'SYNC_ACCION' => 'token-captura',
    'SYNC_PAYLOAD' => json_encode(['token' => $token]), 'SYNC_RECIBIDO' => now(), 'USER_ID' => $patron->id, 'SYNC_RESULTADO' => 'Solo para las capturas del manual']);
