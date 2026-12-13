<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TRAMITESRADICADOS';

    private $commentTabla = 'Trámites radicados por un tercero.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TRRA_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla tramites radicados.');

            $table->foreignId('TRAM_ID')
                ->comment('Referencia al trámite.')
                ->constrained('TRAMITES', 'TRAM_ID');

            $table->foreignId('TERC_ID')->nullable()
                ->comment('Tercero que crea la solicitud.')
                ->constrained('TERCEROS', 'TERC_ID');

            $table->boolean('TRRA_FINALIZADO')->default(false)
                ->comment('Determina sí el TramiteRadicado se encuentra FINALIZADO. true:  Todas las fases ya se encuentra diligenciadas y aprobadas. false: Aún se encuentran algunas TramiteFase pendientes por realizar en el trámite.');

            $table->string('TRRA_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones del registro');

            $this->setTraza($table, 'TRRA');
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
