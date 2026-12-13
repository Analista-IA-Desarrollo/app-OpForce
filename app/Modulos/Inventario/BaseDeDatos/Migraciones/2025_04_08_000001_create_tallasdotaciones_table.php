<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateTallasdotacionesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TALLASDOTACIONES';

    private $prefix = 'TADO';

    private $commentTabla = 'Tallas que pueden existir a nivel de dotación a empleados';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments($this->prefix.'_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla tallas dotaciones.');

            $table->string($this->prefix.'_NOMBRE', 10)->unique()
                ->comment('Nombre de la talla (XL, XXL, 15, 38, Etc.)');

            $table->string($this->prefix.'_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones de la talla de dotación');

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
