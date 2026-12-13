<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Cartera por empresa (Proservis Temporales, Siamo Servicios, Affine): cada corte y cada estado de pago
| pertenecen a una empresa. Lo existente queda en «proservis».
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('FIN_CARTERA_CORTES', function (Blueprint $t) {
            $t->string('FICC_EMPRESA', 30)->default('proservis')->index()->comment('Empresa dueña de la cartera (config/cartera.php → empresas).');
        });
        Schema::table('FIN_CARTERA_ESTADOS', function (Blueprint $t) {
            $t->string('FICE_EMPRESA', 30)->default('proservis')->comment('Empresa del documento.');
            $t->dropUnique(['FICE_TIPO', 'FICE_REFERENCIA']);
            $t->unique(['FICE_EMPRESA', 'FICE_TIPO', 'FICE_REFERENCIA']);
        });
    }

    public function down(): void
    {
        Schema::table('FIN_CARTERA_ESTADOS', function (Blueprint $t) {
            $t->dropUnique(['FICE_EMPRESA', 'FICE_TIPO', 'FICE_REFERENCIA']);
            $t->unique(['FICE_TIPO', 'FICE_REFERENCIA']);
            $t->dropColumn('FICE_EMPRESA');
        });
        Schema::table('FIN_CARTERA_CORTES', fn (Blueprint $t) => $t->dropColumn('FICC_EMPRESA'));
    }
};
