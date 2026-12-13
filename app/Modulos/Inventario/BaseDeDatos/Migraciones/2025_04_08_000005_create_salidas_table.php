<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateSalidasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'SALIDAS';

    private $prefix = 'SALI';

    private $commentTabla = 'SALIDAS: contiene la informacion correspondiente a las salidas de inventarios de la empresa';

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

            $table->unsignedInteger('BODE_ID')
                ->comment('Referencia a la bodega')
                ->constrained('BODEGAS', 'BODE_ID');

            $table->unsignedInteger('PROD_ID')
                ->comment('Referencia al producto')
                ->constrained('PRODUCTOS', 'PROD_ID');

            $table->unsignedInteger('TADO_ID')
                ->comment('Referencia a la talla')
                ->constrained('TALLASDOTACIONES', 'TADO_ID');

            $table->unsignedInteger('TERC_ID')
                ->comment('Referencia al tercero/contrato')
                ->constrained('TERCEROS', 'TERC_ID');

            $table->unsignedInteger($this->prefix.'_CANTIDAD')
                ->comment('Cantidad de elementos que salen del inventario');

            $table->unsignedInteger($this->prefix.'_STOCKANTERIOR')->nullable()
                ->comment('Cantidad de elementos en inventario antes de la salida');

            $table->unsignedInteger($this->prefix.'_STOCKNUEVO')->nullable()
                ->comment('Cantidad de elementos en inventario despues de la salida');

            $table->date($this->prefix.'_FECHAPROCESO')
                ->comment('Fecha de transacción al inventario');

            $table->string($this->prefix.'_OBSERVACIONES', 300)
                ->comment('Observaciones de la entrada')->nullable();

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
