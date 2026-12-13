<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * EcoGestion · Tecnología e Infraestructura.
 *
 * TIC (mesa de servicios): las personas piden soporte, accesos, equipos, manuales o
 * desarrollos; TIC atiende con tiempos de respuesta (ANS) por categoría. Los
 * desarrollos grandes pasan a ser proyectos con tareas. La biblioteca guarda los
 * manuales y guías de cada proceso.
 *
 * Infraestructura: los equipos de cómputo y comunicaciones son activos de la empresa
 * (ACTIVOS_FICHAS, un solo inventario de activos) con su ficha técnica en
 * INFRA_ESPECIFICACIONES; las entregas, devoluciones y bajas quedan en actas firmadas.
 */
class CreateTecnologiaTables extends Migration
{
    use MigrationTrait;

    public function up()
    {
        /* ---------------------------------------------------------------- TIC */
        Schema::create('TIC_CATEGORIAS', function (Blueprint $t) {
            $t->increments('TICA_ID');
            $t->string('TICA_NOMBRE', 100);
            $t->string('TICA_TIPO', 20)->default('soporte')->comment('soporte | acceso | equipo | desarrollo | manual | otro');
            $t->string('TICA_DESCRIPCION', 300)->nullable();
            $t->string('TICA_ICONO', 60)->default('fas fa-headset');
            $t->unsignedSmallInteger('TICA_HORASRESPUESTA')->default(4)->comment('ANS: horas hábiles para la primera respuesta');
            $t->unsignedSmallInteger('TICA_HORASSOLUCION')->default(24)->comment('ANS: horas hábiles para resolver');
            $t->boolean('TICA_ACTIVA')->default(true);
            $this->setTraza($t, 'TICA');
        });
        $this->setComment('TIC_CATEGORIAS', 'TIC_CATEGORIAS: Tipos de solicitud a TIC con sus tiempos de respuesta (ANS)');

        // Otra versión del módulo (tabla TIC_PROYECTOS con TPY_*) se renombra; sus datos
        // se pasan a esta estructura en la migración de fusión (2026_10_28_400001).
        if (Schema::hasTable('TIC_PROYECTOS') && Schema::hasColumn('TIC_PROYECTOS', 'TPY_ID')) {
            Schema::rename('TIC_PROYECTOS', 'TIC_PROYECTOS_V1');
        }
        Schema::create('TIC_PROYECTOS', function (Blueprint $t) {
            $t->increments('TIPR_ID');
            $t->string('TIPR_NOMBRE', 150);
            $t->text('TIPR_DESCRIPCION')->nullable();
            $t->string('TIPR_OBJETIVO', 500)->nullable();
            $t->string('TIPR_PROCESO', 40)->nullable()->comment('Proceso beneficiado (clave de dominio en config/areas.php)');
            $t->string('TIPR_FASE', 20)->default('idea')->comment('idea | analisis | desarrollo | pruebas | implementacion | cerrado | pausado');
            $t->string('TIPR_PRIORIDAD', 10)->default('media')->comment('baja | media | alta | critica');
            $t->unsignedBigInteger('TIPR_RESPONSABLE')->nullable()->comment('USERS.id');
            $t->string('TIPR_PATROCINADOR', 150)->nullable();
            $t->date('TIPR_FECHAINICIO')->nullable();
            $t->date('TIPR_FECHAFINPLAN')->nullable();
            $t->date('TIPR_FECHAFINREAL')->nullable();
            $t->unsignedBigInteger('EMPL_ID')->nullable();
            $this->setTraza($t, 'TIPR');
            $t->index('TIPR_FASE');
        });
        $this->setComment('TIC_PROYECTOS', 'TIC_PROYECTOS: Portafolio de proyectos y desarrollos de TIC');

        Schema::create('TIC_PROYECTOS_TAREAS', function (Blueprint $t) {
            $t->increments('TIPT_ID');
            $t->unsignedInteger('TIPR_ID');
            $t->foreign('TIPR_ID')->references('TIPR_ID')->on('TIC_PROYECTOS')->cascadeOnDelete();
            $t->string('TIPT_NOMBRE', 200);
            $t->unsignedBigInteger('TIPT_RESPONSABLE')->nullable()->comment('USERS.id');
            $t->date('TIPT_FECHALIMITE')->nullable();
            $t->boolean('TIPT_HECHA')->default(false);
            $t->timestamp('TIPT_FECHAHECHA')->nullable();
            $t->unsignedSmallInteger('TIPT_ORDEN')->default(0);
            $this->setTraza($t, 'TIPT');
        });
        $this->setComment('TIC_PROYECTOS_TAREAS', 'TIC_PROYECTOS_TAREAS: Tareas de cada proyecto (el avance se calcula con ellas)');

        Schema::create('TIC_SOLICITUDES', function (Blueprint $t) {
            $t->increments('TISO_ID');
            $t->unsignedInteger('TICA_ID')->nullable();
            $t->foreign('TICA_ID')->references('TICA_ID')->on('TIC_CATEGORIAS')->nullOnDelete();
            $t->string('TISO_TITULO', 150);
            $t->text('TISO_DESCRIPCION');
            $t->string('TISO_PRIORIDAD', 10)->default('media')->comment('baja | media | alta | critica');
            $t->string('TISO_ESTADO', 15)->default('nueva')->comment('nueva | asignada | en_curso | en_espera | resuelta | cerrada | cancelada');
            $t->unsignedBigInteger('USER_ID')->comment('Quién pide (USERS.id)');
            $t->unsignedBigInteger('TISO_ASIGNADO')->nullable()->comment('Quién atiende (USERS.id)');
            $t->unsignedBigInteger('EMPL_ID')->nullable();
            $t->string('TISO_PROCESO', 40)->nullable()->comment('Proceso del solicitante (clave de dominio)');
            $t->timestamp('TISO_VENCERESPUESTA')->nullable();
            $t->timestamp('TISO_VENCESOLUCION')->nullable();
            $t->timestamp('TISO_FECHAPRIMERARESPUESTA')->nullable();
            $t->timestamp('TISO_FECHARESOLUCION')->nullable();
            $t->timestamp('TISO_FECHACIERRE')->nullable();
            $t->unsignedSmallInteger('TISO_CALIFICACION')->nullable()->comment('1 a 5');
            $t->string('TISO_COMENTARIOCALIFICACION', 500)->nullable();
            $t->unsignedInteger('TIPR_ID')->nullable()->comment('Proyecto que nació de la solicitud');
            $t->foreign('TIPR_ID')->references('TIPR_ID')->on('TIC_PROYECTOS')->nullOnDelete();
            $this->setTraza($t, 'TISO');
            $t->index(['TISO_ESTADO', 'TISO_ASIGNADO']);
            $t->index('USER_ID');
        });
        $this->setComment('TIC_SOLICITUDES', 'TIC_SOLICITUDES: Solicitudes a la mesa de servicios TIC');

        Schema::create('TIC_SOLICITUDES_NOTAS', function (Blueprint $t) {
            $t->increments('TISN_ID');
            $t->unsignedInteger('TISO_ID');
            $t->foreign('TISO_ID')->references('TISO_ID')->on('TIC_SOLICITUDES')->cascadeOnDelete();
            $t->unsignedBigInteger('USER_ID')->nullable();
            $t->string('TISN_TIPO', 15)->default('comentario')->comment('comentario | interna | estado | sistema');
            $t->text('TISN_TEXTO');
            $t->string('TISN_ARCHIVO')->nullable();
            $t->string('TISN_ARCHIVONOMBRE')->nullable();
            $this->setTraza($t, 'TISN');
        });
        $this->setComment('TIC_SOLICITUDES_NOTAS', 'TIC_SOLICITUDES_NOTAS: Conversación, notas internas y cambios de estado de cada solicitud');

        Schema::create('TIC_ARTICULOS', function (Blueprint $t) {
            $t->increments('TIAR_ID');
            $t->string('TIAR_TITULO', 200);
            $t->string('TIAR_RESUMEN', 400)->nullable();
            $t->text('TIAR_CONTENIDO')->nullable()->comment('Texto en formato Markdown');
            $t->string('TIAR_TIPO', 15)->default('manual')->comment('manual | guia | faq | politica');
            $t->string('TIAR_PROCESO', 40)->nullable()->comment('Proceso al que pertenece (clave de dominio)');
            $t->string('TIAR_ESTADO', 12)->default('publicado')->comment('borrador | publicado');
            $t->string('TIAR_ARCHIVO')->nullable()->comment('Adjunto (PDF o video)');
            $t->string('TIAR_ARCHIVONOMBRE')->nullable();
            $t->unsignedInteger('TIAR_VISTAS')->default(0);
            $t->unsignedBigInteger('USER_ID')->nullable()->comment('Autor');
            $this->setTraza($t, 'TIAR');
        });
        $this->setComment('TIC_ARTICULOS', 'TIC_ARTICULOS: Biblioteca de manuales, guías y preguntas frecuentes');

        /* ---------------------------------------------------- Infraestructura */
        // Un solo inventario de activos: los equipos de TI son ACTIVOS_FICHAS de un grupo tecnológico.
        Schema::table('ACTIVOS_GRUPOS', function (Blueprint $t) {
            if (! Schema::hasColumn('ACTIVOS_GRUPOS', 'ACGR_TECNOLOGIA')) {
                $t->boolean('ACGR_TECNOLOGIA')->default(false)->comment('Grupo de equipos de cómputo y comunicaciones (Infraestructura)');
            }
        });
        // Datos que un equipo de TI puede no tener (peso, precio, garantía…) dejan de ser obligatorios.
        foreach (['ACFI_SERIAL', 'ACFI_MARCA', 'ACFI_MODELO', 'ACFI_FECHACOMPRA', 'ACFI_VIDAUTIL', 'ACFI_PESO', 'ACFI_PRECIOCOMPRA', 'ACFI_FECHAGARANTIA', 'PROV_ID', 'ACLO_ID', 'TERC_ID'] as $col) {
            if (Schema::hasColumn('ACTIVOS_FICHAS', $col)) {
                DB::statement('ALTER TABLE "ACTIVOS_FICHAS" ALTER COLUMN "'.$col.'" DROP NOT NULL');
            }
        }

        Schema::create('INFRA_ESPECIFICACIONES', function (Blueprint $t) {
            $t->increments('INES_ID');
            $t->unsignedBigInteger('ACFI_ID')->unique();
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->cascadeOnDelete();
            $t->string('INES_TIPO', 20)->default('computador')->comment('computador | portatil | celular | tablet | impresora | monitor | red | servidor | otro');
            $t->string('INES_PROCESADOR', 100)->nullable();
            $t->unsignedSmallInteger('INES_RAMGB')->nullable();
            $t->string('INES_ALMACENAMIENTO', 60)->nullable();
            $t->string('INES_SISTEMAOPERATIVO', 60)->nullable();
            $t->string('INES_HOSTNAME', 60)->nullable();
            $t->string('INES_IP', 45)->nullable();
            $t->string('INES_MAC', 30)->nullable();
            $t->string('INES_IMEI', 30)->nullable();
            $t->string('INES_LINEA', 20)->nullable()->comment('Número de línea celular');
            $t->string('INES_LICENCIAS', 500)->nullable();
            $t->string('INES_ESTADOTECNICO', 15)->default('operativo')->comment('operativo | reparacion | baja');
            $this->setTraza($t, 'INES');
        });
        $this->setComment('INFRA_ESPECIFICACIONES', 'INFRA_ESPECIFICACIONES: Ficha técnica de los equipos de TI (1 a 1 con ACTIVOS_FICHAS)');

        Schema::create('INFRA_ACTAS', function (Blueprint $t) {
            $t->increments('INAC_ID');
            $t->string('INAC_TIPO', 12)->default('entrega')->comment('entrega | devolucion | traslado | baja');
            $t->date('INAC_FECHA');
            $t->unsignedBigInteger('EMPL_ID')->nullable();
            $t->unsignedBigInteger('TERC_ID')->nullable()->comment('Empleado que recibe o devuelve (TERCEROS)');
            $t->string('INAC_PERSONANOMBRE', 150)->comment('Nombre de quien recibe o devuelve');
            $t->string('INAC_PERSONADOCUMENTO', 30)->nullable();
            $t->string('INAC_PERSONACARGO', 100)->nullable();
            $t->unsignedBigInteger('INAC_RESPONSABLE')->nullable()->comment('USERS.id de TIC que entrega o recibe');
            $t->string('INAC_OBSERVACIONES', 1000)->nullable();
            $t->string('INAC_ESTADO', 12)->default('pendiente')->comment('pendiente | firmada | anulada');
            $t->text('INAC_FIRMAPERSONA')->nullable()->comment('Firma (imagen PNG en base64)');
            $t->text('INAC_FIRMARESPONSABLE')->nullable();
            $t->timestamp('INAC_FECHAFIRMA')->nullable();
            $this->setTraza($t, 'INAC');
        });
        $this->setComment('INFRA_ACTAS', 'INFRA_ACTAS: Actas de entrega, devolución, traslado y baja de equipos');

        Schema::create('INFRA_ACTAS_ITEMS', function (Blueprint $t) {
            $t->increments('INAI_ID');
            $t->unsignedInteger('INAC_ID');
            $t->foreign('INAC_ID')->references('INAC_ID')->on('INFRA_ACTAS')->cascadeOnDelete();
            $t->unsignedBigInteger('ACFI_ID');
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS');
            $t->string('INAI_ESTADOFISICO', 12)->default('bueno')->comment('nuevo | bueno | regular | malo');
            $t->string('INAI_ACCESORIOS', 300)->nullable();
            $t->string('INAI_OBSERVACION', 300)->nullable();
        });
        $this->setComment('INFRA_ACTAS_ITEMS', 'INFRA_ACTAS_ITEMS: Equipos incluidos en cada acta');

        /* ----------------------------------------------------- datos iniciales */
        $ahora = now();
        $cats = [
            ['Soporte técnico', 'soporte', 'Algo no funciona: equipo, correo, impresora, internet, una aplicación.', 'fas fa-screwdriver-wrench', 2, 8],
            ['Acceso o usuario', 'acceso', 'Crear usuario, dar permisos, restablecer contraseña.', 'fas fa-key', 4, 8],
            ['Equipo o accesorio', 'equipo', 'Pedir un computador, celular, diadema o accesorio.', 'fas fa-laptop', 8, 40],
            ['Nuevo desarrollo o mejora', 'desarrollo', 'Un reporte, una pantalla o un sistema nuevo para tu proceso.', 'fas fa-code', 16, 160],
            ['Manual o capacitación', 'manual', 'Un manual, una guía o una capacitación sobre una herramienta.', 'fas fa-book-open', 8, 40],
            ['Otro', 'otro', 'Cualquier otra necesidad de tecnología.', 'fas fa-circle-question', 8, 24],
        ];
        foreach ($cats as [$n, $tipo, $d, $ico, $r, $s]) {
            DB::table('TIC_CATEGORIAS')->insert([
                'TICA_NOMBRE' => $n, 'TICA_TIPO' => $tipo, 'TICA_DESCRIPCION' => $d, 'TICA_ICONO' => $ico,
                'TICA_HORASRESPUESTA' => $r, 'TICA_HORASSOLUCION' => $s, 'TICA_CREADOPOR' => 'SYSTEM', 'TICA_FECHACREADO' => $ahora,
            ]);
        }

        $this->crearPermisos([
            'tic-solicitar' => 'TIC: pedir ayuda a la mesa de servicios y consultar manuales',
            'tic-gestionar' => 'TIC: atender solicitudes, proyectos y escribir manuales',
            'tic-admin' => 'TIC: categorías y tiempos de respuesta',
            'infra-ver' => 'Infraestructura: ver equipos y actas',
            'infra-gestionar' => 'Infraestructura: registrar equipos y hacer actas',
        ], [
            '*' => ['tic-solicitar'],
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('INFRA_ACTAS_ITEMS');
        Schema::dropIfExists('INFRA_ACTAS');
        Schema::dropIfExists('INFRA_ESPECIFICACIONES');
        if (Schema::hasColumn('ACTIVOS_GRUPOS', 'ACGR_TECNOLOGIA')) {
            Schema::table('ACTIVOS_GRUPOS', fn (Blueprint $t) => $t->dropColumn('ACGR_TECNOLOGIA'));
        }
        Schema::dropIfExists('TIC_ARTICULOS');
        Schema::dropIfExists('TIC_SOLICITUDES_NOTAS');
        Schema::dropIfExists('TIC_SOLICITUDES');
        Schema::dropIfExists('TIC_PROYECTOS_TAREAS');
        Schema::dropIfExists('TIC_PROYECTOS');
        Schema::dropIfExists('TIC_CATEGORIAS');
    }
}
