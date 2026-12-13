<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bitácora de envíos de órdenes de compra a SAP (un registro por orden, con sus intentos). */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('CMP_SAP_ENVIOS', function (Blueprint $t) {
            $t->increments('SAPE_ID');
            $t->unsignedInteger('OCOM_ID');
            $t->foreign('OCOM_ID')->references('OCOM_ID')->on('CMP_ORDENES')->cascadeOnDelete();
            $t->unsignedBigInteger('EMPL_ID')->nullable();
            $t->string('SAPE_ESTADO', 20)->default('pendiente')->comment('pendiente | enviando | enviado | error');
            $t->string('SAPE_CONECTOR', 30)->comment('simulado | service_layer | http');
            $t->string('SAPE_BASEDATOS', 60)->nullable()->comment('CompanyDB de SAP usada.');
            $t->string('SAPE_CARDCODE', 30)->nullable();
            $t->string('SAPE_DOCENTRY', 30)->nullable()->comment('Número interno del documento en SAP.');
            $t->string('SAPE_DOCNUM', 30)->nullable()->comment('Número visible de la orden en SAP.');
            $t->unsignedSmallInteger('SAPE_INTENTOS')->default(0);
            $t->json('SAPE_DOCUMENTO')->nullable()->comment('JSON enviado a SAP.');
            $t->json('SAPE_RESPUESTA')->nullable();
            $t->text('SAPE_ERROR')->nullable();
            $t->timestamp('SAPE_FECHAENVIADO')->nullable();
            $this->setTraza($t, 'SAPE');
            $t->index(['EMPL_ID', 'SAPE_ESTADO']);
            $t->unique('OCOM_ID');
        });
        $this->setComment('CMP_SAP_ENVIOS', 'CMP_SAP_ENVIOS: Envíos de órdenes de compra a SAP Business One y su resultado');

        Schema::table('CMP_ORDENES', function (Blueprint $t) {
            $t->string('OCOM_SAPDOCNUM', 30)->nullable()->comment('Número de la orden en SAP, cuando se envió.');
        });
    }

    public function down(): void
    {
        Schema::table('CMP_ORDENES', fn (Blueprint $t) => $t->dropColumn('OCOM_SAPDOCNUM'));
        Schema::dropIfExists('CMP_SAP_ENVIOS');
    }
};
