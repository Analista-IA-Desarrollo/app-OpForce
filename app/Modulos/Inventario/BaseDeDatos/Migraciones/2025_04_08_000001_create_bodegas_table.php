<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateBodegasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'BODEGAS';

    private $prefix = 'BODE';

    private $commentTabla = 'Espacios destinados para almacenamiento de inventarios.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments($this->prefix.'_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla Bodegas.');

            $table->string($this->prefix.'_NOMBRE', 50)->unique()
                ->comment('Nombre de la bodega');

            $table->unsignedInteger('EMPL_ID')
                ->comment('Referencia al empleador')
                ->constrained('EMPLEADORES', 'EMPL_ID');

            $table->string($this->prefix.'_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones de la bodega');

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
