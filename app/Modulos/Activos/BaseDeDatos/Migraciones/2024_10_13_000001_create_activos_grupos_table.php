<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateActivosGruposTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ACTIVOS_GRUPOS';

    private $commentTabla = 'Contiene los grupos de activos existentes.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ACGR_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('ACGR_CODIGO', 10)->unique()
                ->comment('Código único del grupo de activos.');

            $table->string('ACGR_DESCRIPCION', 100)->unique()
                ->comment('Descripción del grupo.');

            $table->string('ACGR_OBSERVACIONES', 300)
                ->comment('Observaciones del registro')->nullable();

            $this->setTraza($table, 'ACGR');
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
