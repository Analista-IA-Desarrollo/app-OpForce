<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateMenuTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'MENUS';

    private $commentTabla = 'Tabla con las entradas que se mostrarán en el menú.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('MENU_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla '.$this->nomTabla.'.');
            $table->string('MENU_LABEL', 300)->comment('');
            $table->string('MENU_URL', 300)->nullable()->comment('');
            $table->string('MENU_ICON', 300)->nullable()->comment('');
            $table->unsignedInteger('MENU_PARENT')->default(0)->comment('');
            $table->smallInteger('MENU_ORDER')->default(0)->comment('');
            $table->string('MENU_POSITION', 10)->default('LEFT')
                ->comment('Item puede estar ubicado en la barra superior (TOP) o en la barra lateral (LEFT)');
            $table->boolean('MENU_ENABLED')->default(true)->comment('');

            $table->unsignedInteger('PERM_ID')->nullable()
                ->comment('Llave foranea con permissions. Determina si el menú es visible para el usuario.');

            // Relación con tabla permissions
            $table->foreign('PERM_ID')
                ->references('id')
                ->on('permissions');

            $this->setTraza($table, 'MENU');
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
