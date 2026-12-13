<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateSelectoresTable extends Migration
{
    use MigrationTrait;

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('SELECTORES', function (Blueprint $table) {
            $table->increments('SELE_ID')
                ->comment('PK Valor autonumérico.');

            $table->string('SELE_NAME', 50)->unique()
                ->comment('Código o llave del selector. En selectores corresponde al name y id. NO DEBE CONTENER ESPACIOS NI CARACTERES ESPECIALES.');

            $table->string('SELE_LABEL', 50)->unique()
                ->comment('Nombre del selector. En selectores corresponde al texto desplegado en label.');

            $table->string('SELE_TEXTHELP', 300)
                ->nullable()
                ->comment('Texto de ayuda.');

            $this->setTraza($table, 'SELE');
        });
        $this->setComment('SELECTORES', 'Selectores utilizados en el front.');

        Schema::create('SELECTORES_OPCIONES', function (Blueprint $table) {
            $table->increments('SEOP_ID')
                ->comment('PK Valor autonumérico.');

            $table->string('SEOP_VALUE', 20)->unique()
                ->comment('Valor de la opción.');

            $table->string('SEOP_TEXT', 100)->unique()
                ->comment('Texto de la opción.');

            $table->foreignId('SELE_ID')
                ->comment('FK Selector al que pertenece la opción.')
                ->constrained('SELECTORES', 'SELE_ID');

            $table->boolean('SEOP_ENABLED')->default(1)
                ->comment('Define si la opción se encuentra habilitada y se debe mostrar en el select.');

            $this->setTraza($table, 'SEOP');
        });
        $this->setComment('SELECTORES_OPCIONES', 'Opciones para los selectores.');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('SELECTORES_OPCIONES');
        Schema::dropIfExists('SELECTORES');
    }
}
