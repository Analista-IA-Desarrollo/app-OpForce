<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreatePeriodosNominasTable extends Migration
{
    private $nomTabla = 'PERIODOSNOMINAS';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $commentTabla = 'PERIODOS: contien los periodos de nomina disponibles para efectos de ausentismos y/o novedades';

        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('PENO_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla periodos nominas.');

            $table->unsignedInteger('PERI_ID')
                ->comment('referencia al mes del periodo');

            $table->string('PENO_DESCRIPCION', 300)
                ->comment('descripción del periodo.');

            $table->integer('PENO_ANO')
                ->comment('referencia al mes del periodo');

            $table->date('PENO_FECHADESDE')
                ->comment('fecha desde del periodo');

            $table->date('PENO_FECHAHASTA')
                ->comment('fecha hasta del periodo');

            $table->string('PENO_ESTADO', 20)
                ->comment('estado del periodo.');

            $table->datetime('PENO_FECHALIMITE')
                ->comment('fecha limite del periodo para el reporte de novedades');

            $table->string('PENO_OBSERVACIONES', 300)
                ->comment('observaciones del periodo')->nullable();

            // Traza
            $table->string('PENO_CREADOPOR')
                ->comment('Usuario que creó el registro en la tabla');
            $table->timestamp('PENO_FECHACREADO')
                ->comment('Fecha en que se creó el registro en la tabla.');
            $table->string('PENO_MODIFICADOPOR')->nullable()
                ->comment('Usuario que realizó la última modificación del registro en la tabla.');
            $table->timestamp('PENO_FECHAMODIFICADO')->nullable()
                ->comment('Fecha de la última modificación del registro en la tabla.');
            $table->string('PENO_ELIMINADOPOR')->nullable()
                ->comment('Usuario que eliminó el registro en la tabla.');
            $table->timestamp('PENO_FECHAELIMINADO')->nullable()
                ->comment('Fecha en que se eliminó el registro en la tabla.');

            // Relaciones
            $table->foreign('PERI_ID')
                ->references('PERI_ID')
                ->on('PERIODOS')
                ->onDelete('cascade')
                ->onUpdate('cascade');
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
