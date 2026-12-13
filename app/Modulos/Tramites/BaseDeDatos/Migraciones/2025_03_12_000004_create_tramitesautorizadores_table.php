<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TRAMITESAUTORIZADORES';

    private $commentTabla = 'Relación entre las fases de un trámite y las personas que se encuentran autorizadas para realizarlo.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TRAU_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla tramites fases autorizaciones.');

            $table->foreignId('TRFA_ID')
                ->comment('Referencia al trámite fase.')
                ->constrained('TRAMITESFASES', 'TRFA_ID');

            $table->foreignId('TERC_ID')
                ->comment('Referencia al tercero que se encuentra autorizado para aprobar la fase.')
                ->constrained('TERCEROS', 'TERC_ID');

            $table->string('TRAU_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones del registro');

            $this->setTraza($table, 'TRAU');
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
