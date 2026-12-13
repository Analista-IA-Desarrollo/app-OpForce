<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Gestión Financiera · Cartera (reescritura del «Dashboard Cartera» de Apps Script).
|  · FIN_CARTERA_CORTES: cada Excel de cartera subido (CLIENTES_PT_DD_MES_AAAA.xlsx). El último queda activo.
|  · FIN_CARTERA_DOCS: una fila por factura, nota crédito o comprobante del corte (la hoja «Cartera»).
|  · FIN_CARTERA_ESTADOS: estado de pago y observaciones por referencia (antes hojas ocultas Estados_Facturas / Estados_NC).
|    Se conservan entre cortes: la misma referencia mantiene su estado aunque se suba un archivo nuevo.
| Permiso: fin-cartera (subir cortes y registrar estados). Ver el dashboard: fin-ver o fin-cartera.
*/
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('FIN_CARTERA_CORTES', function (Blueprint $t) {
            $t->increments('FICC_ID');
            $t->date('FICC_FECHACORTE')->comment('Fecha de corte de la cartera.');
            $t->string('FICC_NOMBREORIGINAL', 255)->comment('Nombre del archivo subido.');
            $t->string('FICC_ARCHIVO', 300)->nullable()->comment('Ruta del original en el disco privado.');
            $t->string('FICC_HOJA', 80)->nullable()->comment('Hoja leída.');
            $t->unsignedInteger('FICC_FILAS')->default(0)->comment('Documentos importados.');
            $t->boolean('FICC_ACTIVO')->default(false)->comment('Corte que muestra el dashboard.');
            $this->setTraza($t, 'FICC');
        });
        $this->setComment('FIN_CARTERA_CORTES', 'Cortes de cartera subidos (Excel de SAP)');

        Schema::create('FIN_CARTERA_DOCS', function (Blueprint $t) {
            $t->increments('FICD_ID');
            $t->unsignedInteger('FICC_ID')->index();
            $t->string('FICD_CODIGO', 40)->comment('Código SN del cliente.');
            $t->string('FICD_NOMBRE', 200)->comment('Nombre SN del cliente.');
            $t->string('FICD_TIPODOC', 30)->nullable()->comment('FacVta, NC, CC, RC…');
            $t->string('FICD_REFERENCIA', 80)->nullable()->comment('No. de referencia del documento.');
            $t->text('FICD_COMENTARIO')->nullable()->comment('Comentario SAP.');
            $t->date('FICD_FCONTAB')->nullable()->comment('Fecha de contabilización.');
            $t->date('FICD_FVENC')->nullable()->comment('Fecha de vencimiento.');
            foreach (['TOTAL' => 'total cartera', 'SINVENCER' => 'Sin vencer', 'D030' => '0-30', 'D3160' => '31-60', 'D6190' => '61-90', 'D91120' => '91-120', 'MAS120' => 'más de 120'] as $c => $txt) {
                $t->bigInteger('FICD_'.$c)->default(0)->comment($txt.' (pesos).');
            }
            $t->foreign('FICC_ID')->references('FICC_ID')->on('FIN_CARTERA_CORTES')->cascadeOnDelete();
            $t->index(['FICC_ID', 'FICD_CODIGO']);
        });
        $this->setComment('FIN_CARTERA_DOCS', 'Documentos de cartera de cada corte');

        Schema::create('FIN_CARTERA_ESTADOS', function (Blueprint $t) {
            $t->increments('FICE_ID');
            $t->string('FICE_TIPO', 2)->comment('F = factura, NC = nota crédito.');
            $t->string('FICE_REFERENCIA', 120)->comment('Referencia del documento (o código_fecha si no tiene).');
            $t->string('FICE_CODIGO', 40)->nullable()->comment('Código del cliente.');
            $t->string('FICE_ESTADO', 20)->default('PENDIENTE')->comment('Facturas: PENDIENTE, PAGADO, PARCIAL, NC. NC: PENDIENTE, DESCONTADO, PARCIAL, ANULADO.');
            $t->text('FICE_OBSERVACION')->nullable();
            $this->setTraza($t, 'FICE');
            $t->unique(['FICE_TIPO', 'FICE_REFERENCIA']);
        });
        $this->setComment('FIN_CARTERA_ESTADOS', 'Estado de pago y observaciones de cada documento de cartera');

        $this->crearPermisos([
            'fin-cartera' => 'Cartera: subir cortes, registrar estados de pago y enviar estados de cuenta',
        ], ['owner' => ['fin-cartera'], 'admin' => ['fin-cartera'], 'tesoreria' => ['fin-cartera']]);
    }

    public function down(): void
    {
        foreach (['FIN_CARTERA_ESTADOS', 'FIN_CARTERA_DOCS', 'FIN_CARTERA_CORTES'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
