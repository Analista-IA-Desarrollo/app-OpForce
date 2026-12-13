<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TRAMITESRADICADOS_HISTORICOFASES';

    private $commentTabla = 'Histórico de las fases gestionadas para los trámites radicados.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TRHF_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->foreignId('TRRA_ID')
                ->comment('Referencia al trámite radicado.')
                ->constrained('TRAMITESRADICADOS', 'TRRA_ID');

            $table->foreignId('TRFA_ID')
                ->comment('Referencia al trámite fase.')
                ->constrained('TRAMITESFASES', 'TRFA_ID');

            $this->setTraza($table, 'TRHF');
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
