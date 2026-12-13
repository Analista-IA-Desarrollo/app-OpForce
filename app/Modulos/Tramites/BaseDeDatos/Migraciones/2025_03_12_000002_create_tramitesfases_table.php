<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TRAMITESFASES';

    private $commentTabla = 'Definición de las fases por cada trámite existente en la compañía.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TRFA_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla tramites fases.');

            $table->string('TRFA_NOMBRE', 100)
                ->comment('Nombre de la fase');

            $table->string('TRFA_DESCRIPCION', 300)
                ->comment('Descripción de la fase');

            $table->string('TRFA_REQPREREQUISITO', 2)
                ->comment('Indica sí requiere prerequisito');

            $table->string('TRFA_REQAUTORIZACION', 2)
                ->comment('Indica sí requiere autorización');

            $table->unsignedInteger('TRFA_ORDEN')
                ->comment('Indica el orden de la fase en el trámite');

            $table->unsignedInteger('TRFA_ANSDIAS')
                ->default(5)
                ->comment('Cantidad de dias hábiles definidos como fecha máxima para la resolución de la fase.');

            $table->foreignId('TRAM_ID')
                ->comment('Referencia al trámite.')
                ->constrained('TRAMITES', 'TRAM_ID');

            $table->foreignId('FAPR_ID')->nullable()
                ->comment('Referencia a la fase trámite prerrequisito.')
                ->constrained('TRAMITESFASES', 'TRFA_ID');

            $table->foreignId('ROLE_ID')->nullable()
                ->comment('Llave foranea con roles. Define el rol que debe gestionar la fase. Si no se define, cualquiera puede gestionarlo.')
                ->constrained('roles', 'id');

            $table->string('TRFA_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones de la fase');

            $this->setTraza($table, 'TRFA');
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
