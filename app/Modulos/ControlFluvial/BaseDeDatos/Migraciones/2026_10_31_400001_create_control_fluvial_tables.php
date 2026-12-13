<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/*
| EcoGestion · Operaciones · Control Fluvial (Fase 1: zonas + mapa + captura desde el celular).
|
| Zonas (veredas / puntos de embarque) con su historial, rutas y servicios con su secuencia de
| zonas y línea guía, capas propias del mapa (contorno del embalse), parámetros editables,
| dispositivos (celulares personales con token offline) y la bitácora append-only de sincronización.
| Las lanchas NO se duplican: son equipos de Mantenimiento (MTTO_ALIAS EMBARCACION → TIFL_EMBARCACION)
| y las rutas enlazan con el selector TIFL_RUTA por código. TIEMPOS_FLUVIALES sigue igual.
| Fase 2 (jornadas, viajes, paradas, movimientos, novedades, rastro) se agrega con otras migraciones.
*/
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('FLU_ZONAS', function (Blueprint $t) {
            $t->increments('ZONA_ID')->comment('Llave primaria.');
            $t->uuid('ZONA_UUID')->unique()->comment('Identificador global (puede nacer en el celular).');
            $t->string('ZONA_NOMBRE', 120)->comment('Nombre oficial de la zona.');
            $t->string('ZONA_NOMBRELOCAL', 120)->nullable()->comment('Como la llama la gente / la tripulación.');
            $t->string('ZONA_VEREDA', 120)->nullable();
            $t->string('ZONA_MUNICIPIO', 80)->nullable();
            $t->string('ZONA_MARGEN', 12)->nullable()->comment('ORIENTAL | OCCIDENTAL | ISLA | CABECERA');
            $t->string('ZONA_TIPO', 12)->default('EMBARQUE')->comment('EMBARQUE | CABECERA | MUELLE | REFERENCIA');
            $t->decimal('ZONA_LAT', 10, 7)->comment('Latitud del centro (tierra adentro, cabecera del camino).');
            $t->decimal('ZONA_LNG', 10, 7)->comment('Longitud del centro.');
            $t->unsignedInteger('ZONA_RADIO')->default(300)->comment('Radio de la geocerca en metros.');
            $t->decimal('ZONA_PRECISIONCAPTURA', 7, 1)->nullable()->comment('Precisión GPS lograda al capturar (m).');
            $t->jsonb('ZONA_POLIGONO')->nullable()->comment('GeoJSON Polygon opcional (playas largas).');
            $t->decimal('ZONA_PK', 7, 2)->nullable()->comment('Km de referencia a lo largo del embalse.');
            $t->unsignedInteger('ZONA_ORDEN')->default(0);
            $t->string('ZONA_ESTADO', 10)->default('BORRADOR')->comment('BORRADOR | PENDIENTE | ACTIVA | INACTIVA');
            $t->string('ZONA_FOTO', 255)->nullable()->comment('Ruta en storage privado (disco local).');
            $t->string('ZONA_ORIGEN', 8)->default('OFICINA')->comment('OFICINA | EXCEL | CAMPO | PASIVA');
            $t->string('ZONA_NOTA', 500)->nullable();
            $t->jsonb('ZONA_LECTURAS')->nullable()->comment('Resumen de la captura en campo: {n, descartadas, segundos, dispersion_m, …}.');
            $t->boolean('ZONA_SOSPECHOSO')->default(false)->comment('Indicios de ubicación simulada en la captura.');
            $t->unsignedInteger('ZONA_SIMILARID')->nullable()->comment('Zona que el usuario de campo dijo que podría ser la misma.');
            $t->foreign('ZONA_SIMILARID')->references('ZONA_ID')->on('FLU_ZONAS')->nullOnDelete();
            $t->string('ZONA_RESOLUCION', 10)->nullable()->comment('Para las de campo: APROBADA | FUSIONADA | RECHAZADA');
            $t->unsignedInteger('ZONA_FUSIONADACON')->nullable()->comment('Zona en la que se fusionó.');
            $t->foreign('ZONA_FUSIONADACON')->references('ZONA_ID')->on('FLU_ZONAS')->nullOnDelete();
            $t->string('ZONA_REVISADOPOR')->nullable();
            $t->timestamp('ZONA_FECHAREVISION')->nullable();
            $t->uuid('DISP_UUID')->nullable()->comment('Dispositivo que la capturó.');
            $this->setTraza($t, 'ZONA');
            $t->index('ZONA_ESTADO');
            $t->index('ZONA_MARGEN');
        });
        $this->setComment('FLU_ZONAS', 'FLU_ZONAS: Zonas del embalse (veredas y puntos de embarque) con su geocerca');

        Schema::create('FLU_ZONAS_HISTORIAL', function (Blueprint $t) {
            $t->bigIncrements('ZOHI_ID');
            $t->unsignedInteger('ZONA_ID');
            $t->foreign('ZONA_ID')->references('ZONA_ID')->on('FLU_ZONAS')->cascadeOnDelete();
            $t->string('ZOHI_ACCION', 12)->comment('CREAR | EDITAR | ESTADO | APROBAR | FUSIONAR | RECHAZAR | IMPORTAR');
            $t->jsonb('ZOHI_ANTES')->nullable()->comment('Centro, radio, polígono y estado antes del cambio.');
            $t->jsonb('ZOHI_DESPUES')->nullable();
            $t->string('ZOHI_NOTA', 500)->nullable();
            $this->setTraza($t, 'ZOHI');
            $t->index(['ZONA_ID', 'ZOHI_FECHACREADO']);
        });
        $this->setComment('FLU_ZONAS_HISTORIAL', 'FLU_ZONAS_HISTORIAL: Cambios de centro, radio, polígono y estado de cada zona');

        Schema::create('FLU_RUTAS', function (Blueprint $t) {
            $t->increments('RUTA_ID');
            $t->string('RUTA_CODIGO', 20)->nullable()->unique()->comment('Código del selector TIFL_RUTA (R001…) cuando exista.');
            $t->string('RUTA_NOMBRE', 150);
            $t->string('RUTA_SERVICIO', 80)->nullable()->comment('Nombre del servicio (p. ej. «Oriental 1»).');
            $t->string('RUTA_COLOR', 9)->default('#0071b4');
            $t->jsonb('RUTA_LINEAGUIA')->nullable()->comment('GeoJSON LineString sobre el agua.');
            $t->string('RUTA_NOTA', 500)->nullable();
            $t->boolean('RUTA_ACTIVA')->default(true);
            $this->setTraza($t, 'RUTA');
        });
        $this->setComment('FLU_RUTAS', 'FLU_RUTAS: Rutas y servicios fluviales (secuencia de zonas y línea guía)');

        Schema::create('FLU_RUTA_ZONAS', function (Blueprint $t) {
            $t->increments('RUZO_ID');
            $t->unsignedInteger('RUTA_ID');
            $t->foreign('RUTA_ID')->references('RUTA_ID')->on('FLU_RUTAS')->cascadeOnDelete();
            $t->unsignedInteger('ZONA_ID');
            $t->foreign('ZONA_ID')->references('ZONA_ID')->on('FLU_ZONAS')->cascadeOnDelete();
            $t->unsignedSmallInteger('RUZO_ORDEN')->default(1);
            $t->boolean('RUZO_OBLIGATORIA')->default(true);
            $t->time('RUZO_HORAOBJETIVO')->nullable()->comment('Hora objetivo de paso (puntualidad, Fase 4).');
            $t->index(['RUTA_ID', 'RUZO_ORDEN']);
            $t->index('ZONA_ID');
        });
        $this->setComment('FLU_RUTA_ZONAS', 'FLU_RUTA_ZONAS: Secuencia ordenada de zonas de cada ruta');

        Schema::create('FLU_CAPAS', function (Blueprint $t) {
            $t->increments('CAPA_ID');
            $t->string('CAPA_CLAVE', 40)->unique()->comment('embalse | orilla-max | orilla-min | referencias …');
            $t->string('CAPA_NOMBRE', 120);
            $t->jsonb('CAPA_GEOJSON')->nullable()->comment('GeoJSON (Feature/FeatureCollection/geometría).');
            $t->json('CAPA_ESTILO')->nullable()->comment('Estilo Leaflet: color, weight, fillColor, fillOpacity, dashArray.');
            $t->unsignedInteger('CAPA_VERSION')->default(1)->comment('Sube al guardar: invalida la caché del celular.');
            $t->boolean('CAPA_VISIBLE')->default(true);
            $t->unsignedSmallInteger('CAPA_ORDEN')->default(0);
            $this->setTraza($t, 'CAPA');
        });
        $this->setComment('FLU_CAPAS', 'FLU_CAPAS: Capas propias del mapa del embalse (contorno, orillas, referencias)');

        Schema::create('FLU_PARAMETROS', function (Blueprint $t) {
            $t->increments('PARA_ID');
            $t->string('PARA_CLAVE', 40)->unique();
            $t->string('PARA_VALOR', 100);
            $t->string('PARA_NOMBRE', 120);
            $t->string('PARA_UNIDAD', 20)->nullable();
            $t->string('PARA_TIPO', 8)->default('entero')->comment('entero | decimal | texto');
            $t->decimal('PARA_MIN', 12, 4)->nullable();
            $t->decimal('PARA_MAX', 12, 4)->nullable();
            $t->string('PARA_GRUPO', 40)->nullable();
            $t->string('PARA_AYUDA', 300)->nullable();
            $t->unsignedSmallInteger('PARA_ORDEN')->default(0);
            $this->setTraza($t, 'PARA');
        });
        $this->setComment('FLU_PARAMETROS', 'FLU_PARAMETROS: Parámetros de GPS, geocercas, captura y mapa de Control Fluvial');

        Schema::create('FLU_DISPOSITIVOS', function (Blueprint $t) {
            $t->increments('DISP_ID');
            $t->uuid('DISP_UUID')->unique();
            $t->unsignedBigInteger('USER_ID');
            $t->foreign('USER_ID')->references('id')->on('users')->cascadeOnDelete();
            $t->string('DISP_NOMBRE', 150)->nullable()->comment('User agent resumido.');
            $t->timestamp('DISP_CONSENTIMIENTO')->nullable()->comment('Fecha del consentimiento explícito.');
            $t->string('DISP_TOKENHASH', 100)->nullable()->comment('Hash del token offline vigente.');
            $t->timestamp('DISP_EXPIRA')->nullable();
            $t->timestamp('DISP_REVOCADO')->nullable();
            $t->timestamp('DISP_ULTIMOSYNC')->nullable();
            $t->bigInteger('DISP_DESFASEMS')->nullable()->comment('Reloj del dispositivo − reloj del servidor (ms).');
            $this->setTraza($t, 'DISP');
            $t->index('USER_ID');
        });
        $this->setComment('FLU_DISPOSITIVOS', 'FLU_DISPOSITIVOS: Celulares autorizados para la app de campo (token offline revocable)');

        Schema::create('FLU_SINCRONIZACION', function (Blueprint $t) {
            $t->bigIncrements('SYNC_ID');
            $t->uuid('SYNC_UUID')->unique()->comment('uuid del evento en el dispositivo (idempotencia).');
            $t->string('SYNC_ENTIDAD', 30)->comment('zona | (Fase 2: jornada, parada, movimiento, rastro…)');
            $t->string('SYNC_ACCION', 30);
            $t->jsonb('SYNC_PAYLOAD')->nullable();
            $t->timestamp('SYNC_RECIBIDO')->useCurrent();
            $t->uuid('DISP_UUID')->nullable();
            $t->unsignedBigInteger('USER_ID')->nullable();
            $t->foreign('USER_ID')->references('id')->on('users')->nullOnDelete();
            $t->string('SYNC_RESULTADO', 300)->nullable();
            $t->timestamp('SYNC_HORADISPOSITIVO')->nullable();
            $t->index(['SYNC_ENTIDAD', 'SYNC_RECIBIDO']);
            $t->index('DISP_UUID');
        });
        $this->setComment('FLU_SINCRONIZACION', 'FLU_SINCRONIZACION: Bitácora append-only de lo que suben los celulares');

        $this->parametros();
        $this->rolesYPermisos();
    }

    protected function parametros(): void
    {
        $orden = 0;
        foreach (config('control_fluvial.parametros', []) as $clave => [$valor, $nombre, $unidad, $tipo, $min, $max, $grupo, $ayuda]) {
            DB::table('FLU_PARAMETROS')->insertOrIgnore([
                'PARA_CLAVE' => $clave, 'PARA_VALOR' => (string) $valor, 'PARA_NOMBRE' => $nombre, 'PARA_UNIDAD' => $unidad ?: null,
                'PARA_TIPO' => $tipo, 'PARA_MIN' => $min, 'PARA_MAX' => $max, 'PARA_GRUPO' => $grupo, 'PARA_AYUDA' => $ayuda,
                'PARA_ORDEN' => ++$orden, 'PARA_CREADOPOR' => 'SISTEMA', 'PARA_FECHACREADO' => now(),
            ]);
        }
    }

    protected function rolesYPermisos(): void
    {
        foreach (['patron-fluvial' => 'Patrón fluvial (app de campo)', 'auxiliar-fluvial' => 'Auxiliar fluvial (app de campo)'] as $rol => $desc) {
            if (! DB::table('roles')->where('name', $rol)->exists()) {
                DB::table('roles')->insert(['name' => $rol, 'display_name' => $desc, 'description' => $desc,
                    'guard_name' => 'web', 'ROLE_CREADOPOR' => 'SYSTEM', 'ROLE_FECHACREADO' => now()]);
            }
        }
        $todos = ['cf-campo', 'cf-ver', 'cf-supervisar', 'cf-admin'];
        $this->crearPermisos([
            'cf-campo' => 'Control Fluvial: usar la app de campo (patrón / auxiliar)',
            'cf-ver' => 'Control Fluvial: ver el mapa, las zonas y las rutas',
            'cf-supervisar' => 'Control Fluvial: aprobar zonas pendientes y resolver conflictos',
            'cf-admin' => 'Control Fluvial: zonas, rutas, capas, parámetros e importación',
        ], [
            'owner' => $todos,
            'admin' => $todos,
            'patron-fluvial' => ['cf-campo', 'cf-ver'],
            'auxiliar-fluvial' => ['cf-campo', 'cf-ver'],
            'coordfluvial' => ['cf-ver', 'cf-supervisar'],
            'superfluvial' => ['cf-ver', 'cf-supervisar'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('FLU_SINCRONIZACION');
        Schema::dropIfExists('FLU_DISPOSITIVOS');
        Schema::dropIfExists('FLU_PARAMETROS');
        Schema::dropIfExists('FLU_CAPAS');
        Schema::dropIfExists('FLU_RUTA_ZONAS');
        Schema::dropIfExists('FLU_RUTAS');
        Schema::dropIfExists('FLU_ZONAS_HISTORIAL');
        Schema::dropIfExists('FLU_ZONAS');
        $ids = DB::table('permissions')->whereIn('name', ['cf-campo', 'cf-ver', 'cf-supervisar', 'cf-admin'])->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
