<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Gestión Financiera · Informe gerencial (antes «Dashboard Financiero Consolidado» de Proservis y
| «Informe Gerencial & Dashboard Financiero» de Affine, en Apps Script).
| Un informe por empresa y periodo: estado de resultados, situación financiera, indicadores, ERI mensual,
| detalle de costos y gastos, unidades de negocio, clientes y recomendaciones (FIIN_DATOS, JSON).
*/
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('FIN_INFORMES', function (Blueprint $t) {
            $t->increments('FIIN_ID');
            $t->string('FIIN_EMPRESA', 30)->index()->comment('Empresa (config/cartera.php → empresas).');
            $t->date('FIIN_PERIODO')->comment('Fecha de corte del informe.');
            $t->string('FIIN_ACTUAL', 30)->comment('Etiqueta del periodo (p. ej. Jun-2026).');
            $t->string('FIIN_ANTERIOR', 30)->nullable()->comment('Etiqueta del comparativo (p. ej. Jun-2025).');
            $t->string('FIIN_UNIDAD', 20)->default('millones')->comment('Unidad de las cifras: miles o millones.');
            $t->json('FIIN_DATOS')->comment('eri, esf, indicadores, mensual, detalle, unidades, clientes, recomendaciones.');
            $t->text('FIIN_LECTURA')->nullable()->comment('Lectura del CFO (texto libre).');
            $t->string('FIIN_ARCHIVO', 300)->nullable();
            $t->string('FIIN_NOMBREORIGINAL', 255)->nullable();
            $this->setTraza($t, 'FIIN');
        });
        $this->setComment('FIN_INFORMES', 'Informes gerenciales de estados financieros por empresa y periodo');

        $this->crearPermisos([
            'fin-informes' => 'Estados financieros: cargar y editar informes gerenciales',
        ], ['owner' => ['fin-informes'], 'admin' => ['fin-informes'], 'tesoreria' => ['fin-informes']]);
    }

    public function down(): void
    {
        Schema::dropIfExists('FIN_INFORMES');
    }
};
