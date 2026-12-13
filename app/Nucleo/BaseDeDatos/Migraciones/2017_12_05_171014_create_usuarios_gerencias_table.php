<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateUsuariosGerenciasTable extends Migration
{
    private $nomTabla = 'USUARIOS_GERENCIAS';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $commentTabla = 'Tabla de rompimiento (muchos-a-muchos) para asociar Usuarios con Gerencias.';

        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->unsignedInteger('USER_ID')
                ->comment('Campo foráneo de la tabla USUARIOS.');

            $table->unsignedInteger('GERE_ID')
                ->comment('Campo foráneo de la tabla GERENCIAS.');

            $table->primary(['GERE_ID', 'USER_ID']);

            // Relaciones
            $table->foreign('USER_ID')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('GERE_ID')
                ->references('GERE_ID')
                ->on('GERENCIAS')
                ->onDelete('cascade');
        });

        // Comentario de la tabla
        try {
            if (env('DB_CONNECTION') == 'pgsql') {
                DB::statement('COMMENT ON TABLE '.env('DB_SCHEMA').'."'.$this->nomTabla."\" IS '".$commentTabla."'");
            } elseif (env('DB_CONNECTION') == 'mysql') {
                DB::statement('ALTER TABLE '.$this->nomTabla." COMMENT = '".$commentTabla."'");
            }
        } catch (Exception $e) {
            echo '      No fue posible colocar el comentario de la tabla.'.PHP_EOL; // $e->getMessage()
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
