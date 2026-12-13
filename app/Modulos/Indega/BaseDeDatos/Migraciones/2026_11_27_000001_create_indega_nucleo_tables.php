<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * INDEGA · Núcleo operativo (armado de pedidos FEMSA), nativo en OpForce.
 *
 * Antes vivía en Firestore (colecciones companies, zones, membretes, armadores, sessions,
 * activity, jornadas). Equivalencias:
 *
 *   companies  → IDG_BODEGAS            (configuración operativa y estado de la jornada)
 *   zones      → IDG_FAMILIAS           (familia de producto = «zona» del código original)
 *   membretes  → IDG_MARBETES + IDG_MARBETES_PRODUCTOS
 *   armadores  → IDG_PERSONAL           (personal de piso; la persona es un TERCERO de OpForce)
 *   sessions   → IDG_SESIONES
 *   activity   → IDG_BITACORA           (solo se agrega, nunca se edita)
 *   jornadas   → IDG_JORNADAS
 *
 * Los tiempos operativos usan milisegundos (timestamp(3)) porque el cronómetro del armador
 * descuenta pausas y almuerzo al milisegundo, igual que en la app original.
 * *_FIREBASEID guarda el id del documento de origen de Firestore (datos migrados de la versión anterior).
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('IDG_BODEGAS', function (Blueprint $t) {
            $t->increments('BODE_ID')->comment('Llave primaria.');
            $t->string('BODE_NOMBRE', 120)->comment('Nombre de la bodega / empresa (ej. FEMSA Cali).');
            $t->string('BODE_DIRECCION', 200)->nullable();
            $t->string('BODE_LOGO', 300)->nullable()->comment('URL del logo que ve el armador.');
            $t->jsonb('BODE_CONFIG')->nullable()->comment('Turnos, almuerzo, metas, motivos de pausa, SKU prioritarios, cajas por cama, formatos, maestro y estiba.');
            $t->boolean('BODE_JORNADAACTIVA')->default(false)->comment('true = el administrador inició labores: los armadores pueden tomar marbetes.');
            $t->timestamp('BODE_JORNADAINICIO', 3)->nullable();
            $t->timestamp('BODE_JORNADAPAUSA', 3)->nullable()->comment('Desde cuándo está en pausa la jornada (null = no está en pausa).');
            $t->string('BODE_TURNOINICIO', 5)->nullable()->comment('HH:MM del turno elegido al iniciar.');
            $t->string('BODE_TURNOFIN', 5)->nullable();
            $t->string('BODE_FIREBASEID', 80)->nullable()->unique();
            $this->setTraza($t, 'BODE');
        });
        $this->setComment('IDG_BODEGAS', 'IDG_BODEGAS: bodegas de INDEGA (antes companies de Firestore) con su configuración y jornada');

        Schema::create('IDG_FAMILIAS', function (Blueprint $t) {
            $t->increments('FAMI_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('FAMI_CODIGO', 60)->comment('Código único en la bodega (ej. TBCOL07, PETPERSONAL).');
            $t->string('FAMI_NOMBRE', 120)->nullable();
            $t->string('FAMI_SECTOR', 2)->default('A');
            $t->decimal('FAMI_POSX', 10, 2)->default(0)->comment('Posición en el plano.');
            $t->decimal('FAMI_POSY', 10, 2)->default(0);
            $t->decimal('FAMI_ANCHO', 10, 2)->nullable()->comment('Solo zonas del plano físico (no se arrastran).');
            $t->decimal('FAMI_ALTO', 10, 2)->nullable();
            $t->string('FAMI_ESTADO', 12)->default('idle')->comment('idle|assigned|active|paused|done|incident');
            $t->string('FAMI_PRIORIDAD', 6)->nullable()->comment('alta|media|baja');
            $t->decimal('FAMI_METAUNDHORA', 8, 2)->nullable()->comment('Ritmo esperado und/h (regla de 3 del tiempo esperado).');
            $t->unsignedInteger('FAMI_PROMEDIOMIN')->nullable();
            $t->unsignedInteger('FAMI_SESIONES')->default(0);
            $t->jsonb('FAMI_REGLASSKUS')->nullable()->comment('SKU que pertenecen a la familia.');
            $t->jsonb('FAMI_REGLASPATRONES')->nullable()->comment('Textos de la descripción que pertenecen a la familia (sin mayúsculas).');
            $t->jsonb('FAMI_CATALOGO')->nullable()->comment('Catálogo del maestro de SKU [{codigo, descripcion}].');
            $t->jsonb('FAMI_PRODUCTOS')->nullable()->comment('Inventario de la última carga [{codigo, descripcion, cantidad}].');
            $t->timestamp('FAMI_MAESTROAT', 3)->nullable();
            $t->string('FAMI_INCIDENCIANOTA', 300)->nullable();
            $t->string('FAMI_INCIDENCIACLASE', 10)->nullable()->comment('proceso|persona|mitigada');
            $t->string('FAMI_FIREBASEID', 120)->nullable()->unique();
            $this->setTraza($t, 'FAMI');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
        });
        // Código único por bodega entre las familias vigentes (una eliminada no impide volver a crearla).
        DB::statement('CREATE UNIQUE INDEX idg_familias_codigo_unico ON "IDG_FAMILIAS" ("BODE_ID", "FAMI_CODIGO") WHERE "FAMI_FECHAELIMINADO" IS NULL');
        $this->setComment('IDG_FAMILIAS', 'IDG_FAMILIAS: familias de producto de cada bodega (antes zones)');

        Schema::create('IDG_PERSONAL', function (Blueprint $t) {
            $t->increments('PERS_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('TERC_ID')->comment('La persona: TERCEROS de OpForce (cédula y nombre).');
            $t->unsignedInteger('USER_ID')->nullable()->comment('Usuario de OpForce con el que entra a la app de piso.');
            $t->string('PERS_ROL', 12)->default('armador')->comment('armador|supervisor|patinador');
            $t->string('PERS_COLOR', 9)->nullable();
            $t->decimal('PERS_COSTOHORA', 12, 2)->nullable();
            $t->jsonb('PERS_FAMILIASSUPERVISA')->nullable()->comment('Supervisor: códigos de familias (vacío = todas).');
            $t->unsignedInteger('FAMI_ID')->nullable()->comment('Roster: familia donde el supervisor lo puso a trabajar.');
            $t->timestamp('PERS_MOVIDOAT', 3)->nullable()->comment('Último cambio de familia (aviso con sonido en el celular).');
            $t->string('PERS_MOVIDOPOR', 120)->nullable();
            $t->string('PERS_MOVIDOMOTIVO', 200)->nullable();
            $t->unsignedInteger('PERS_PRODH')->default(0)->comment('Und/h efectivas del turno (se recalcula al terminar cada marbete).');
            $t->unsignedInteger('PERS_CUMPL')->default(0);
            $t->unsignedInteger('PERS_INC')->default(0);
            $t->timestamp('PERS_STATSAT', 3)->nullable();
            $t->jsonb('PERS_ASISTENCIA')->nullable()->comment('{fecha, inicio, familia}: llegada del día.');
            $t->boolean('PERS_ACTIVO')->default(true);
            $t->string('PERS_FIREBASEID', 80)->nullable()->unique();
            $this->setTraza($t, 'PERS');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('TERC_ID')->references('TERC_ID')->on('TERCEROS');
            $t->foreign('USER_ID')->references('id')->on('users');
            $t->foreign('FAMI_ID')->references('FAMI_ID')->on('IDG_FAMILIAS')->nullOnDelete();
            $t->index(['BODE_ID', 'PERS_ROL']);
        });
        $this->setComment('IDG_PERSONAL', 'IDG_PERSONAL: armadores, supervisores y patinadores (antes armadores); la persona es un tercero');

        Schema::create('IDG_CARGAS', function (Blueprint $t) {
            $t->increments('CASA_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('CASA_ARCHIVOS', 500)->nullable();
            $t->unsignedInteger('CASA_MARBETES')->default(0);
            $t->unsignedInteger('CASA_UNIDADES')->default(0);
            $t->jsonb('CASA_FAMILIASNUEVAS')->nullable();
            $t->jsonb('CASA_FAMILIASACTUALIZADAS')->nullable();
            $t->string('CASA_POR', 120)->nullable()->comment('Nombre de quien la subió.');
            $t->string('CASA_FIREBASEID', 80)->nullable()->unique();
            $this->setTraza($t, 'CASA');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
        });
        $this->setComment('IDG_CARGAS', 'IDG_CARGAS: cada subida de PDF/Excel de SAP (Carga SAP)');

        Schema::create('IDG_MARBETES', function (Blueprint $t) {
            $t->increments('MARB_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('FAMI_ID')->comment('Familia donde queda en cola.');
            $t->unsignedInteger('CASA_ID')->nullable();
            $t->string('MARB_CODIGO', 80)->comment('Ej. M-TBCOL07-001.');
            $t->string('MARB_RUTA', 80)->nullable()->comment('Ruta/Transporte (KA2P33/402507384).');
            $t->string('MARB_RUTANOMBRE', 60)->nullable()->comment('Ruta/viaje impreso en grande (2P15/1).');
            $t->string('MARB_PLACA', 12)->nullable();
            $t->string('MARB_ETIQUETA', 40)->nullable();
            $t->string('MARB_PALLET', 10)->nullable();
            $t->string('MARB_PALLETTOTAL', 10)->nullable();
            $t->string('MARB_FECHAENTREGA', 20)->nullable()->comment('Tal cual viene de SAP (09.09.2026).');
            $t->string('MARB_FAMILIATEXTO', 80)->nullable()->comment('Familia impresa en el marbete.');
            $t->string('MARB_CAMION', 30)->nullable();
            $t->unsignedInteger('PERS_ID')->nullable()->comment('Armador que lo tiene / lo armó.');
            $t->string('MARB_ESTADO', 10)->default('pending')->comment('pending|active|completed|cancelled');
            $t->string('MARB_ASIGNADOPOR', 120)->nullable()->comment('Si lo asignó el supervisor: su nombre.');
            $t->unsignedInteger('MARB_TOTALPRODUCTOS')->default(0);
            $t->unsignedInteger('MARB_TOTALUNIDADES')->default(0);
            $t->timestamp('MARB_ASIGNADOAT', 3)->nullable();
            $t->timestamp('MARB_INICIOAT', 3)->nullable();
            $t->timestamp('MARB_TOMADOAT', 3)->nullable()->comment('Lo tomó el armador de la cola (no se lo asignaron).');
            $t->timestamp('MARB_FINAT', 3)->nullable();
            $t->unsignedBigInteger('MARB_DURACIONMS')->nullable()->comment('Duración BRUTA (fin − inicio).');
            $t->unsignedBigInteger('MARB_PAUSAMS')->default(0)->comment('No productivo: pausas cerradas (y almuerzo al terminar).');
            $t->unsignedInteger('MARB_PAUSAS')->default(0);
            $t->timestamp('MARB_PAUSADOAT', 3)->nullable()->comment('En pausa ahora: desde cuándo.');
            $t->jsonb('MARB_PAUSAMOTIVO')->nullable()->comment('{id, nombre, minutos} de la pausa abierta.');
            $t->jsonb('MARB_PAUSASDETALLE')->nullable()->comment('Pausas cerradas [{motivoId, nombre, minutos, desde, hasta, ms, excesoMs}].');
            $t->jsonb('MARB_PLANFEEDBACK')->nullable()->comment('¿El plan por capas cuadró? {ok, motivo, at}.');
            $t->timestamp('MARB_RECOGIDOAT', 3)->nullable()->comment('Patinador recogió el pallet.');
            $t->unsignedInteger('MARB_RECOGIDOPOR')->nullable();
            $t->timestamp('MARB_REVISADOAT', 3)->nullable()->comment('Supervisor revisó el pallet en piso.');
            $t->unsignedInteger('MARB_REVISADOPOR')->nullable();
            $t->string('MARB_REVISIONNOTA', 300)->nullable();
            $t->boolean('MARB_ARCHIVADO')->default(false)->comment('Archivado al finalizar la jornada (queda para análisis).');
            $t->timestamp('MARB_ARCHIVADOAT', 3)->nullable();
            $t->string('MARB_FIREBASEID', 80)->nullable()->unique();
            $this->setTraza($t, 'MARB');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('FAMI_ID')->references('FAMI_ID')->on('IDG_FAMILIAS');
            $t->foreign('CASA_ID')->references('CASA_ID')->on('IDG_CARGAS')->nullOnDelete();
            $t->foreign('PERS_ID')->references('PERS_ID')->on('IDG_PERSONAL')->nullOnDelete();
            $t->index(['BODE_ID', 'MARB_ARCHIVADO', 'MARB_ESTADO']);
            $t->index(['FAMI_ID', 'MARB_ESTADO']);
            $t->index(['PERS_ID', 'MARB_ESTADO']);
        });
        $this->setComment('IDG_MARBETES', 'IDG_MARBETES: órdenes de armado (antes membretes)');

        Schema::create('IDG_MARBETES_PRODUCTOS', function (Blueprint $t) {
            $t->increments('MAPR_ID');
            $t->unsignedInteger('MARB_ID');
            $t->unsignedSmallInteger('MAPR_ORDEN')->comment('Posición en el marbete (orden del PDF).');
            $t->string('MAPR_CODIGO', 40);
            $t->string('MAPR_DESCRIPCION', 200);
            $t->unsignedInteger('MAPR_CANTIDAD');
            $t->unsignedInteger('MAPR_CANTIDADREAL')->nullable();
            $t->string('MAPR_ESTADO', 10)->default('pending')->comment('pending|completed|incident');
            $t->timestamp('MAPR_COMPLETADOAT', 3)->nullable();
            $t->unsignedSmallInteger('MAPR_CAMAS')->nullable()->comment('Formato MBT: camas completas.');
            $t->unsignedSmallInteger('MAPR_SOBRA')->nullable();
            $t->unsignedSmallInteger('MAPR_GRUPO')->nullable();
            $t->jsonb('MAPR_PARTES')->nullable()->comment('Desglose [{cantidad, capa, at}].');
            $t->string('MAPR_INCIDENCIANOTA', 300)->nullable();
            $t->timestamp('MAPR_INCIDENCIARESUELTAAT', 3)->nullable();
            $t->string('MAPR_INCIDENCIARESUELTAPOR', 120)->nullable();
            $t->string('MAPR_INCIDENCIARESOLUCION', 300)->nullable();
            $t->timestamp('MAPR_AGREGADOAT', 3)->nullable()->comment('Complemento del administrador.');
            $t->string('MAPR_AGREGADOPOR', 120)->nullable();
            $t->timestamp('MAPR_QUITADOAT', 3)->nullable()->comment('Lo quitó el administrador (queda de historial).');
            $this->setTraza($t, 'MAPR');
            $t->foreign('MARB_ID')->references('MARB_ID')->on('IDG_MARBETES')->cascadeOnDelete();
            $t->index(['MARB_ID', 'MAPR_ORDEN']);
        });
        $this->setComment('IDG_MARBETES_PRODUCTOS', 'IDG_MARBETES_PRODUCTOS: productos (checklist) de cada marbete');

        Schema::create('IDG_SESIONES', function (Blueprint $t) {
            $t->increments('SESI_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('PERS_ID');
            $t->unsignedInteger('FAMI_ID')->nullable();
            $t->unsignedInteger('MARB_ID')->nullable();
            $t->string('SESI_FAMILIACODIGO', 60);
            $t->timestamp('SESI_INICIO', 3);
            $t->timestamp('SESI_FIN', 3)->nullable();
            $t->unsignedInteger('SESI_DURACION')->nullable()->comment('Segundos efectivos.');
            $t->unsignedBigInteger('SESI_PAUSAMS')->default(0);
            $t->unsignedInteger('SESI_PAUSAS')->default(0);
            $t->string('SESI_FIREBASEID', 80)->nullable()->unique();
            $this->setTraza($t, 'SESI');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('PERS_ID')->references('PERS_ID')->on('IDG_PERSONAL');
            $t->foreign('MARB_ID')->references('MARB_ID')->on('IDG_MARBETES')->nullOnDelete();
            $t->index(['PERS_ID', 'SESI_INICIO']);
        });
        $this->setComment('IDG_SESIONES', 'IDG_SESIONES: recorrido del armador en cada familia (antes sessions)');

        Schema::create('IDG_BITACORA', function (Blueprint $t) {
            $t->bigIncrements('BITA_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('BITA_TIPO', 40)->comment('membrete_claimed, sap_import, armador_zona_asignada…');
            $t->string('BITA_MENSAJE', 500);
            $t->string('BITA_FAMILIA', 60)->nullable();
            $t->unsignedInteger('PERS_ID')->nullable();
            $t->string('BITA_PERSONA', 150)->nullable();
            $t->bigInteger('BITA_CANTIDAD')->nullable();
            $t->string('BITA_ACTOR', 120)->nullable()->comment('Usuario de OpForce que hizo la acción.');
            $t->string('BITA_ACTORNOMBRE', 150)->nullable();
            $t->timestamp('BITA_FECHA', 3)->useCurrent();
            $t->string('BITA_FIREBASEID', 80)->nullable()->unique();
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->index(['BODE_ID', 'BITA_FECHA']);
        });
        $this->setComment('IDG_BITACORA', 'IDG_BITACORA: todo lo que pasa en la operación (solo se agrega)');

        Schema::create('IDG_JORNADAS', function (Blueprint $t) {
            $t->increments('JORN_ID');
            $t->unsignedInteger('BODE_ID');
            $t->timestamp('JORN_INICIO', 3);
            $t->timestamp('JORN_FIN', 3)->nullable();
            $t->string('JORN_TURNOINICIO', 5)->nullable();
            $t->string('JORN_TURNOFIN', 5)->nullable();
            $t->string('JORN_INICIADAPOR', 150)->nullable();
            $t->string('JORN_FINALIZADAPOR', 150)->nullable();
            $t->jsonb('JORN_RESUMEN')->nullable()->comment('Cierre: terminados, pendientes, en curso, por familia y armador.');
            $t->string('JORN_FIREBASEID', 80)->nullable()->unique();
            $this->setTraza($t, 'JORN');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
        });
        $this->setComment('IDG_JORNADAS', 'IDG_JORNADAS: turnos iniciados y cerrados con su resumen');
    }

    public function down(): void
    {
        foreach (['IDG_JORNADAS', 'IDG_BITACORA', 'IDG_SESIONES', 'IDG_MARBETES_PRODUCTOS', 'IDG_MARBETES', 'IDG_CARGAS', 'IDG_PERSONAL', 'IDG_FAMILIAS', 'IDG_BODEGAS'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
    }
};
