<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gestión Humana · solicitudes de usuario a TI (especificación §2): ingreso por reemplazo o cargo nuevo, e inactivación
 * por retiro. Reemplaza las colecciones Firestore «peticiones» y «usuarios» de Gestion-Humana-TI. La persona siempre es
 * un TERCERO (TERC_ID); nada se borra: cada cambio de estado queda en el historial.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        if (! Schema::hasTable('GH_SOLICITUDES_TI')) {
            Schema::create('GH_SOLICITUDES_TI', function (Blueprint $t) {
                $t->increments('GHST_ID');
                $t->string('GHST_TIPO', 20)->comment('REEMPLAZO | CARGO_NUEVO | RETIRO');
                $t->string('GHST_ESTADO', 20)->default('PENDIENTE')->comment('PENDIENTE | EN_PROCESO | COMPLETADA | RECHAZADA | ANULADA');
                $t->unsignedInteger('TERC_ID')->nullable()->comment('Persona que ingresa o se retira');
                $t->string('GHST_CEDULA', 20);
                $t->string('GHST_NOMBRE', 150);
                $t->string('GHST_EMPRESA', 80);
                $t->unsignedInteger('EMPL_ID')->nullable();
                $t->string('GHST_CIUDAD', 80)->nullable();
                $t->string('GHST_CARGO', 150)->nullable();
                $t->date('GHST_FECHA')->comment('Fecha de ingreso o de retiro');
                $t->string('GHST_CELULAR', 30)->nullable();
                $t->string('GHST_JEFE', 150)->nullable();
                $t->text('GHST_COMENTARIO')->nullable();
                $t->unsignedInteger('GHST_REEMPLAZATERC')->nullable()->comment('Tercero al que reemplaza');
                $t->string('GHST_REEMPLAZANOMBRE', 150)->nullable();
                $t->string('GHST_REEMPLAZACARGO', 150)->nullable();
                $t->string('GHST_REEMPLAZACORREO', 150)->nullable();
                $t->string('GHST_CORREOSOLICITADO', 150)->nullable()->comment('Cargo nuevo: correo que GH propone crear');
                $t->string('GHST_CORREOACTUAL', 150)->nullable()->comment('Retiro: correo a inactivar');
                $t->string('GHST_EQUIPO', 20)->nullable()->comment('ASIGNAR | REUTILIZAR | ALQUILAR | NO_REQUIERE');
                $t->json('GHST_SISTEMAS')->nullable()->comment('Sistemas que necesita (HELPDESK, TR3, SORTTIME, SAP, SOLVIX)');
                $t->unsignedBigInteger('GHST_SOLICITANTE')->nullable()->comment('users.id de quien pidió');
                $t->string('GHST_SOLICITANTENOMBRE', 150)->nullable();
                $t->string('GHST_SOLICITANTECORREO', 150)->nullable();
                $t->unsignedBigInteger('GHST_ATIENDE')->nullable()->comment('users.id de TI que la atiende');
                $t->timestamp('GHST_FECHATOMADA')->nullable();
                $t->timestamp('GHST_FECHACIERRE')->nullable();
                $t->string('GHST_CORREOASIGNADO', 150)->nullable()->comment('Correo que TI creó (ingreso)');
                $t->json('GHST_SISTEMASENTREGADOS')->nullable();
                $t->text('GHST_RESPUESTA')->nullable()->comment('Texto de la respuesta de TI (plantilla de credenciales, D4)');
                $t->string('GHST_RESPUESTAPARA', 500)->nullable();
                $t->string('GHST_RESPUESTAENVIO', 300)->nullable()->comment('Resultado del envío del correo de respuesta');
                $t->text('GHST_MOTIVO')->nullable()->comment('Motivo del rechazo o de la anulación');
                $this->setTraza($t, 'GHST');
                $t->index(['GHST_ESTADO', 'GHST_TIPO']);
                $t->index('GHST_CEDULA');
                $t->index('TERC_ID');
            });
            $this->setComment('GH_SOLICITUDES_TI', 'GH_SOLICITUDES_TI: Solicitudes de Gestión Humana a TI para crear, reemplazar o inactivar usuarios');
        }

        if (! Schema::hasTable('GH_SOLICITUDES_TI_HISTORIAL')) {
            Schema::create('GH_SOLICITUDES_TI_HISTORIAL', function (Blueprint $t) {
                $t->increments('GHSH_ID');
                $t->unsignedInteger('GHST_ID');
                $t->string('GHSH_ESTADOANTES', 20)->nullable();
                $t->string('GHSH_ESTADO', 20);
                $t->text('GHSH_NOTA')->nullable();
                $t->unsignedBigInteger('USER_ID')->nullable();
                $t->string('GHSH_AUTOR', 150)->nullable();
                $this->setTraza($t, 'GHSH');
                $t->foreign('GHST_ID')->references('GHST_ID')->on('GH_SOLICITUDES_TI');
                $t->index('GHST_ID');
            });
            $this->setComment('GH_SOLICITUDES_TI_HISTORIAL', 'GH_SOLICITUDES_TI_HISTORIAL: Cambios de estado y notas de cada solicitud a TI');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('GH_SOLICITUDES_TI_HISTORIAL');
        Schema::dropIfExists('GH_SOLICITUDES_TI');
    }
};
