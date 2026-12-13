<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateMantenimientosInsumosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'MANTENIMIENTOS_INSUMOS';

    private $commentTabla = 'Contiene los insumos necesarios para la realización de mantenimientos de un activo.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('MAIN_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('MAIN_DESCRIPCION', 300)
                ->comment('Descripción del insumo.');

            $table->string('MAIN_MARCA', 50)
                ->comment('Marca del insumo.');

            $table->unsignedInteger('MAIN_CANTIDAD')
                ->comment('Cantidad requerida del insumo.');

            $table->string('MAIN_UNIDADMEDIDA', 10)
                ->comment('Unidad de medida del insumo.');

            $table->foreignId('ORTR_ID')
                ->comment('Relación con tabla ORDENES_TRABAJO. Mantenimiento donde se encuentra el insumo necesario.')
                ->constrained('ORDENES_TRABAJOS', 'ORTR_ID');

            $table->foreignId('PROV_ID')->nullable()
                ->comment('Relación con tabla PROVEEDORES. Proveedor seleciconado para la compra del insumo.')
                ->constrained('PROVEEDORES', 'PROV_ID');

            $table->unsignedInteger('MAIN_VALORUNITARIO')->nullable()
                ->comment('Cantidad requerida del insumo.');

            $table->unsignedInteger('MAIN_CANTIDADCOMPRA')->nullable()
                ->comment('Cantidad comprada del insumo (se puede comprar más de lo requerido).');

            $table->unsignedInteger('MAIN_VALORIVA')->nullable()
                ->comment('Valor del IVA del insumo.');

            $table->unsignedInteger('MAIN_VALORTOTAL')->nullable()
                ->comment('Valor total del insumo.');

            $table->string('MAIN_OBSERVACIONES', 300)
                ->comment('Observaciones del registro')->nullable();

            $this->setTraza($table, 'MAIN');
        });
        $this->setComment($this->nomTabla, $this->commentTabla);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists($this->nomTabla);
    }
}
