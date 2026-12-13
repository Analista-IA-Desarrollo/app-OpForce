<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Control Fluvial · Fase 2: la jornada en el agua.
|
| JORNADA (un día de una lancha) → VIAJES (cabecera → cabecera) → PARADAS (llegada / zarpe en una zona,
| detectadas por geocerca o manuales) → MOVIMIENTOS (suben / bajan N de una categoría). Más NOVEDADES y
| el RASTRO GPS. Todo nace en el celular con su uuid (idempotencia) y llega por la cola de sincronización;
| el servidor no edita lo que llega: las correcciones son movimientos de origen AJUSTE con autor y motivo.
| D3: solo conteo (sin datos personales de pasajeros). D7: horómetro con foto en cada jornada.
| Prefijos: JORN, VIAJ, PRDA (PARA ya lo usa FLU_PARAMETROS), MOVI, NOVE, RAST.
*/
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('FLU_JORNADAS', function (Blueprint $t) {
            $t->increments('JORN_ID');
            $t->uuid('JORN_UUID')->unique()->comment('Nace en el celular.');
            $t->date('JORN_FECHA')->comment('Día de trabajo (hora local del celular al abrir).');
            $t->string('JORN_LANCHA', 20)->comment('Código de la embarcación (selector TIFL_EMBARCACION).');
            $t->unsignedInteger('RUTA_ID')->nullable()->comment('Ruta / servicio que va a hacer.');
            $t->foreign('RUTA_ID')->references('RUTA_ID')->on('FLU_RUTAS')->nullOnDelete();
            $t->unsignedBigInteger('USER_ID')->comment('Quien abrió la jornada (patrón o auxiliar).');
            $t->foreign('USER_ID')->references('id')->on('users');
            $t->jsonb('JORN_TRIPULACION')->nullable()->comment('[{id, nombre, rol}] a bordo.');
            $t->string('JORN_ESTADO', 12)->default('ABIERTA')->comment('ABIERTA | CERRADA | CONSOLIDADA');
            $t->timestamp('JORN_ABIERTA')->comment('Hora del celular al abrir.');
            $t->timestamp('JORN_CERRADA')->nullable()->comment('Hora del celular al cerrar.');
            $t->decimal('JORN_HOROMETROINI', 10, 1)->nullable();
            $t->decimal('JORN_HOROMETROFIN', 10, 1)->nullable();
            $t->string('JORN_FOTOINI', 255)->nullable()->comment('Foto del horómetro al abrir (storage local).');
            $t->string('JORN_FOTOFIN', 255)->nullable()->comment('Foto del horómetro al cerrar.');
            $t->string('JORN_SINFOTOINI', 200)->nullable()->comment('Motivo si no se pudo tomar la foto al abrir.');
            $t->string('JORN_SINFOTOFIN', 200)->nullable()->comment('Motivo si no se pudo tomar la foto al cerrar.');
            $t->jsonb('JORN_RESUMEN')->nullable()->comment('Resumen que calculó el celular al cerrar (referencia; el oficial se calcula de los movimientos).');
            $t->string('JORN_NOTA', 500)->nullable();
            $t->uuid('DISP_UUID')->nullable();
            $this->setTraza($t, 'JORN');
            $t->index(['JORN_FECHA', 'JORN_LANCHA']);
            $t->index('JORN_ESTADO');
        });
        $this->setComment('FLU_JORNADAS', 'FLU_JORNADAS: Jornada de trabajo de una lancha (se abre y se cierra en el celular)');

        Schema::create('FLU_VIAJES', function (Blueprint $t) {
            $t->increments('VIAJ_ID');
            $t->uuid('VIAJ_UUID')->unique();
            $t->unsignedInteger('JORN_ID');
            $t->foreign('JORN_ID')->references('JORN_ID')->on('FLU_JORNADAS')->cascadeOnDelete();
            $t->unsignedInteger('RUTA_ID')->nullable();
            $t->foreign('RUTA_ID')->references('RUTA_ID')->on('FLU_RUTAS')->nullOnDelete();
            $t->unsignedSmallInteger('VIAJ_NUMERO')->default(1);
            $t->string('VIAJ_ESTADO', 12)->default('EN_CURSO')->comment('EN_CURSO | CERRADO | CONSOLIDADO');
            $t->timestamp('VIAJ_INICIO');
            $t->timestamp('VIAJ_FIN')->nullable();
            $t->decimal('VIAJ_KM', 8, 2)->nullable()->comment('Distancia recorrida según el rastro del celular.');
            $t->unsignedInteger('TIFL_ID')->nullable()->comment('Fila consolidada en TIEMPOS_FLUVIALES (Fase 3).');
            $this->setTraza($t, 'VIAJ');
            $t->index(['JORN_ID', 'VIAJ_NUMERO']);
        });
        $this->setComment('FLU_VIAJES', 'FLU_VIAJES: Tramos cabecera → cabecera de una jornada');

        Schema::create('FLU_PARADAS', function (Blueprint $t) {
            $t->increments('PRDA_ID');
            $t->uuid('PRDA_UUID')->unique();
            $t->unsignedInteger('VIAJ_ID');
            $t->foreign('VIAJ_ID')->references('VIAJ_ID')->on('FLU_VIAJES')->cascadeOnDelete();
            $t->unsignedInteger('ZONA_ID')->nullable()->comment('Zona detectada o elegida (null = sitio sin zona).');
            $t->foreign('ZONA_ID')->references('ZONA_ID')->on('FLU_ZONAS')->nullOnDelete();
            $t->timestamp('PRDA_LLEGADA')->comment('Hora del celular al entrar a la zona.');
            $t->timestamp('PRDA_ZARPE')->nullable()->comment('Hora del celular al salir (histéresis) o al pulsar Zarpar.');
            $t->decimal('PRDA_LAT', 10, 7)->nullable();
            $t->decimal('PRDA_LNG', 10, 7)->nullable();
            $t->decimal('PRDA_PRECISION', 7, 1)->nullable();
            $t->unsignedInteger('PRDA_RADIO')->nullable()->comment('Radio vigente de la zona al momento (no se reinterpreta el pasado).');
            $t->string('PRDA_ORIGEN', 8)->default('GPS')->comment('GPS | MANUAL');
            $t->string('PRDA_ESTADO', 14)->default('PROPUESTA')->comment('PROPUESTA | CONFIRMADA | SIN_CONFIRMAR | DESCARTADA');
            $t->boolean('PRDA_SOSPECHOSO')->default(false)->comment('Indicios de ubicación simulada.');
            $t->jsonb('PRDA_INDICIOS')->nullable();
            $t->string('PRDA_NOMBRESITIO', 120)->nullable()->comment('Nombre dicho en campo si no había zona.');
            $t->string('PRDA_REVISADOPOR')->nullable();
            $t->timestamp('PRDA_FECHAREVISION')->nullable();
            $t->string('PRDA_NOTAREVISION', 300)->nullable();
            $this->setTraza($t, 'PRDA');
            $t->index(['VIAJ_ID', 'PRDA_LLEGADA']);
            $t->index('PRDA_ESTADO');
            $t->index('ZONA_ID');
        });
        $this->setComment('FLU_PARADAS', 'FLU_PARADAS: Llegada y zarpe de una lancha en una zona');

        Schema::create('FLU_MOVIMIENTOS', function (Blueprint $t) {
            $t->bigIncrements('MOVI_ID');
            $t->uuid('MOVI_UUID')->unique();
            $t->unsignedInteger('PRDA_ID');
            $t->foreign('PRDA_ID')->references('PRDA_ID')->on('FLU_PARADAS')->cascadeOnDelete();
            $t->unsignedInteger('VIAJ_ID')->comment('Redundante para sumar rápido por viaje.');
            $t->string('MOVI_TIPO', 4)->comment('SUBE | BAJA');
            $t->string('MOVI_CATEGORIA', 20)->comment('PERSONAS | SEMOVIENTES | MOTOS | BULTOS_REMESA | BULTOS_AGRICOLA | BULTOS_CONSTRUCCION');
            $t->integer('MOVI_CANTIDAD')->comment('Positivo; en un AJUSTE puede ser negativo.');
            $t->string('MOVI_ORIGEN', 8)->default('CONTEO')->comment('CONTEO (en la parada) | AJUSTE (corrección posterior)');
            $t->string('MOVI_MOTIVO', 300)->nullable()->comment('Obligatorio en AJUSTE.');
            $t->string('MOVI_AUTOR', 100)->comment('Usuario que contó o corrigió.');
            $t->string('MOVI_DONDE', 8)->default('CAMPO')->comment('CAMPO | OFICINA');
            $t->timestamp('MOVI_HORADISPOSITIVO')->nullable();
            $this->setTraza($t, 'MOVI');
            $t->index(['VIAJ_ID', 'MOVI_CATEGORIA']);
        });
        $this->setComment('FLU_MOVIMIENTOS', 'FLU_MOVIMIENTOS: Conteos que suben y bajan en cada parada (y sus ajustes)');

        Schema::create('FLU_NOVEDADES', function (Blueprint $t) {
            $t->increments('NOVE_ID');
            $t->uuid('NOVE_UUID')->unique();
            $t->unsignedInteger('JORN_ID');
            $t->foreign('JORN_ID')->references('JORN_ID')->on('FLU_JORNADAS')->cascadeOnDelete();
            $t->unsignedInteger('VIAJ_ID')->nullable();
            $t->foreign('VIAJ_ID')->references('VIAJ_ID')->on('FLU_VIAJES')->nullOnDelete();
            $t->unsignedInteger('PRDA_ID')->nullable();
            $t->foreign('PRDA_ID')->references('PRDA_ID')->on('FLU_PARADAS')->nullOnDelete();
            $t->string('NOVE_TIPO', 12)->comment('CLIMA | AVERIA | RETRASO | SEGURIDAD | OTRO');
            $t->string('NOVE_GRAVEDAD', 6)->default('MEDIA')->comment('BAJA | MEDIA | ALTA');
            $t->string('NOVE_DESCRIPCION', 500)->nullable();
            $t->string('NOVE_FOTO', 255)->nullable();
            $t->decimal('NOVE_LAT', 10, 7)->nullable();
            $t->decimal('NOVE_LNG', 10, 7)->nullable();
            $t->timestamp('NOVE_HORA');
            $t->string('NOVE_REVISADOPOR')->nullable();
            $t->timestamp('NOVE_FECHAREVISION')->nullable();
            $t->string('NOVE_NOTAREVISION', 300)->nullable();
            $this->setTraza($t, 'NOVE');
            $t->index(['JORN_ID', 'NOVE_HORA']);
        });
        $this->setComment('FLU_NOVEDADES', 'FLU_NOVEDADES: Novedades del viaje (clima, avería, retraso, seguridad…)');

        Schema::create('FLU_RASTRO', function (Blueprint $t) {
            $t->bigIncrements('RAST_ID');
            $t->unsignedInteger('JORN_ID');
            $t->foreign('JORN_ID')->references('JORN_ID')->on('FLU_JORNADAS')->cascadeOnDelete();
            $t->unsignedInteger('VIAJ_ID')->nullable();
            $t->decimal('RAST_LAT', 10, 7);
            $t->decimal('RAST_LNG', 10, 7);
            $t->decimal('RAST_PRECISION', 7, 1)->nullable();
            $t->decimal('RAST_VELOCIDAD', 6, 2)->nullable()->comment('m/s');
            $t->smallInteger('RAST_RUMBO')->nullable();
            $t->timestamp('RAST_TOMADO')->comment('Hora del celular.');
            $t->timestamp('RAST_SUBIDO')->useCurrent();
            $t->index(['JORN_ID', 'RAST_TOMADO']);
        });
        $this->setComment('FLU_RASTRO', 'FLU_RASTRO: Posiciones GPS de la lancha durante la jornada (solo con jornada abierta)');

        // Parámetros nuevos de la Fase 2 (los existentes no se tocan).
        $orden = (int) DB::table('FLU_PARAMETROS')->max('PARA_ORDEN');
        foreach (config('control_fluvial.parametros', []) as $clave => [$valor, $nombre, $unidad, $tipo, $min, $max, $grupo, $ayuda]) {
            DB::table('FLU_PARAMETROS')->insertOrIgnore([
                'PARA_CLAVE' => $clave, 'PARA_VALOR' => (string) $valor, 'PARA_NOMBRE' => $nombre, 'PARA_UNIDAD' => $unidad ?: null,
                'PARA_TIPO' => $tipo, 'PARA_MIN' => $min, 'PARA_MAX' => $max, 'PARA_GRUPO' => $grupo, 'PARA_AYUDA' => $ayuda,
                'PARA_ORDEN' => ++$orden, 'PARA_CREADOPOR' => 'SISTEMA', 'PARA_FECHACREADO' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('FLU_RASTRO');
        Schema::dropIfExists('FLU_NOVEDADES');
        Schema::dropIfExists('FLU_MOVIMIENTOS');
        Schema::dropIfExists('FLU_PARADAS');
        Schema::dropIfExists('FLU_VIAJES');
        Schema::dropIfExists('FLU_JORNADAS');
    }
};
