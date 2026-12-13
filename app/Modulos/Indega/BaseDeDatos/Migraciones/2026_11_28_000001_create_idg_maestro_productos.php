<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INDEGA · Maestro de productos (Excel «MAESTRO DE PRODUCTOS.xlsx», hoja «Familias»): el estándar
 * de paletizado de cada SKU. El plan por capas usa el TENDIDO como cajas por cama oficiales y la
 * ALTURA como camas máximas apiladas. En el original vivía dentro de companies/{id}.maestro; aquí
 * va en su propia tabla para que el plan lea solo los SKU del marbete.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('IDG_MAESTRO_PRODUCTOS', function (Blueprint $t) {
            $t->increments('MAPM_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('MAPM_SKU', 30)->comment('Material SAP sin ceros a la izquierda.');
            $t->string('MAPM_DESCRIPCION', 200);
            $t->unsignedSmallInteger('MAPM_UNIDADES')->nullable()->comment('Unidades por caja/paquete.');
            $t->unsignedSmallInteger('MAPM_TENDIDO')->nullable()->comment('Cajas por cama.');
            $t->unsignedSmallInteger('MAPM_ALTURA')->nullable()->comment('Camas máximas apiladas.');
            $t->unsignedInteger('MAPM_ESTIBA')->nullable()->comment('Cajas de una estiba llena.');
            $t->string('MAPM_MEDIDA', 20)->nullable()->comment('CJ, PAQ…');
            $t->string('MAPM_TAMANO', 40)->nullable();
            $t->string('MAPM_TIPO', 40)->nullable();
            $t->string('MAPM_ENVASE', 60)->nullable();
            $t->string('MAPM_SEGMENTO', 60)->nullable();
            $this->setTraza($t, 'MAPM');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->unique(['BODE_ID', 'MAPM_SKU']);
        });
        $this->setComment('IDG_MAESTRO_PRODUCTOS', 'IDG_MAESTRO_PRODUCTOS: tendido (cajas por cama) y altura (camas máximas) de cada SKU, para el plan por capas');
    }

    public function down(): void
    {
        Schema::dropIfExists('IDG_MAESTRO_PRODUCTOS');
    }
};
