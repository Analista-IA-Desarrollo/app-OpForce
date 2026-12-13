<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcLotesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_LOTES';

    private $commentTabla = 'CC_LOTES: Contiene la información de los lotes asociados a los cargues';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('LOTE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla LOTES.');

            $table->foreignId('CPRO_ID')
                ->constrained('CC_CARGUES_PRODUCTOS', 'CPRO_ID')
                ->comment('Producto del cargue asociado');

            $table->string('LOTE_NUMERO', 100)
                ->comment('Número del lote.');

            $table->integer('LOTE_CANTIDAD')
                ->comment('Cantidad de producto asociada al lote.');

            $table->string('LOTE_DESCRIPCION', 300)
                ->comment('Descripción del lote.');

            $this->setTraza($table, 'LOTE');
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
