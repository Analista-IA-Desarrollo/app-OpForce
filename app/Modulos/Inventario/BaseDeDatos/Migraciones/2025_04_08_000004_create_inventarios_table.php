<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateInventariosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'INVENTARIOS';

    private $prefix = 'INVE';

    private $commentTabla = 'INVENTARIOS: contiene la informacion correspondiente a los inventarios de insumos del negocio';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments($this->prefix.'_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla proveedores.');

            $table->string($this->prefix.'_TIPOMOVIMIENTO', 50)
                ->comment('Tipo de movimiento del inventario (compra, salida, consignación, consignación saliente, etc.).');

            $table->unsignedInteger($this->prefix.'_CANTIDAD')
                ->comment('Cantidad de elementos que ingresan al inventario');

            $table->unsignedInteger($this->prefix.'_VALORTOTAL')
                ->comment('Valor total de la entrada');

            $table->date($this->prefix.'_FECHAPROCESO')
                ->comment('Fecha de transacción al inventario');

            $table->date($this->prefix.'_FECHACIERRE')->nullable()
                ->comment('Fecha de transacción para cierre al inventario');

            $table->string($this->prefix.'_ESTADO', 50)
                ->comment('Estado del registro de entrada al inventario (ACTIVO, CERRADO, ANULADO, CASTIGADO, Etc.)');

            $table->unsignedInteger('BODE_ID')
                ->comment('Referencia a la bodega')
                ->constrained('BODEGAS', 'BODE_ID');

            $table->unsignedInteger('PROV_ID')
                ->comment('Referencia al proveedor')
                ->constrained('PROVEEDORES', 'PROV_ID');

            $table->unsignedInteger('PROD_ID')
                ->comment('Referencia al producto')
                ->constrained('PRODUCTOS', 'PROD_ID');

            $table->unsignedInteger('TADO_ID')
                ->comment('Referencia a la talla')
                ->constrained('TALLASDOTACIONES', 'TADO_ID');

            $table->string($this->prefix.'_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones de la entrada');

            $this->setTraza($table, $this->prefix);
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
