<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateSubbodegasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'SUBBODEGAS';

    private $prefix = 'SUBB';

    private $commentTabla = 'SUBBODEGAS: contiene las subbodegas para efectos de clasificación';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments($this->prefix.'_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string($this->prefix.'_NOMBRE', 300)->unique()
                ->comment('Nombre de la subbodega.');

            $table->foreignId('BODE_ID')
                ->comment('Referencia a la bodega.')
                ->constrained('BODEGAS', 'BODE_ID');

            $table->string($this->prefix.'_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones de la subbodega');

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
