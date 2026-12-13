<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcCarguesProductosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_CARGUES_PRODUCTOS';

    private $commentTabla = 'CC_CARGUES_PRODUCTOS:Contiene la información de los cargues de los productos';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('CPRO_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla cargues del producto.');

            $table->foreignId('CARG_ID')
                ->constrained('CC_CARGUES', 'CARG_ID')
                ->comment('Cargue asociado.');

            $table->foreignId('PROD_ID')
                ->constrained('CC_PRODUCTOS', 'PROD_ID')
                ->comment('Producto asociado al cargue');

            $table->integer('CPRO_CANTIDAD')
                ->comment('Cantidad del producto asociada al cargue.');

            $table->string('CPRO_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones del cargue');

            $table->unique(['CARG_ID', 'PROD_ID']);

            $this->setTraza($table, 'CPRO');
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
