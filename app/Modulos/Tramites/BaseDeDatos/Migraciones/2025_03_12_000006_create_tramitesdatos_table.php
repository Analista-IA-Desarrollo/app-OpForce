<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TRAMITESDATOS';

    private $commentTabla = 'Valores de datos guardados por el usuario en cada fase por cada trámite.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TRDA_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla tramites datos.');

            $table->foreignId('TRAM_ID')
                ->comment('Referencia al trámite.')
                ->constrained('TRAMITES', 'TRAM_ID');

            $table->foreignId('TRRA_ID')
                ->comment('Referencia al trámite radicado.')
                ->constrained('TRAMITESRADICADOS', 'TRRA_ID');

            $table->foreignId('TRFA_ID')
                ->comment('Referencia al trámite fase.')
                ->constrained('TRAMITESFASES', 'TRFA_ID');

            $table->foreignId('TRCA_ID')
                ->comment('Referencia al trámite campo.')
                ->constrained('TRAMITESCAMPOS', 'TRCA_ID');

            $table->string('TRDA_VALOR', 1000)->nullable()
                ->comment('Valor del campo');

            $this->setTraza($table, 'TRDA');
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
};
