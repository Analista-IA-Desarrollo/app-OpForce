<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreatePeriodosTable extends Migration
{
    private $nomTabla = 'PERIODOS';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $commentTabla = 'PERIODOS: contien los meses de nomina disponibles para efectos de ausentismos y/o novedades';

        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('PERI_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla periodos.');

            $table->string('PERI_DESCRIPCION', 300)
                ->comment('descripción del periodo.');

            $table->string('PERI_OBSERVACIONES', 300)
                ->comment('observaciones del periodo')->nullable();

            // Traza
            $table->string('PERI_CREADOPOR')
                ->comment('Usuario que creó el registro en la tabla');
            $table->timestamp('PERI_FECHACREADO')
                ->comment('Fecha en que se creó el registro en la tabla.');
            $table->string('PERI_MODIFICADOPOR')->nullable()
                ->comment('Usuario que realizó la última modificación del registro en la tabla.');
            $table->timestamp('PERI_FECHAMODIFICADO')->nullable()
                ->comment('Fecha de la última modificación del registro en la tabla.');
            $table->string('PERI_ELIMINADOPOR')->nullable()
                ->comment('Usuario que eliminó el registro en la tabla.');
            $table->timestamp('PERI_FECHAELIMINADO')->nullable()
                ->comment('Fecha en que se eliminó el registro en la tabla.');
        });

        if (env('DB_CONNECTION') == 'pgsql') {
            DB::statement('COMMENT ON TABLE '.env('DB_SCHEMA').'."'.$this->nomTabla."\" IS '".$commentTabla."'");
        } elseif (env('DB_CONNECTION') == 'mysql') {
            DB::statement('ALTER TABLE '.$this->nomTabla." COMMENT = '".$commentTabla."'");
        }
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
