<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TRAMITESCAMPOS';

    private $commentTabla = 'Definición de campos para cada una de las fases por cada trámite existente en la compañía.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TRCA_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla tramites campos.');

            $table->foreignId('TRFA_ID')
                ->comment('Referencia al trámite fase.')
                ->constrained('TRAMITESFASES', 'TRFA_ID');

            $table->string('TRCA_NAME', 50)
                ->comment('Nombre del campo');

            $table->string('TRCA_LABEL', 100)
                ->comment('Label del campo');

            $table->string('TRCA_DESCRIPTION', 500)->nullable()
                ->comment('Descripción del campo');

            $table->string('TRCA_TYPE', 50)
                ->comment('Nombre del campo');

            $table->string('TRCA_REQUIRED', 10)
                ->comment('Indica si el campo es obligatorio');

            $table->string('TRCA_SIZE', 100)
                ->comment('Indica el tamaño de columna que ocupará el campo en el formulario, definido por el sistema de grilla de Boostrap 3.');

            $table->unsignedInteger('TRCA_LENGTH')
                ->comment('Indica el tamaño de longitud que ocupará el campo');

            $table->unsignedInteger('TRCA_ORDER')
                ->comment('Indica el orden de columna que ocupará en el formulario');

            $table->string('TRCA_ISDECISIVE', 2)->nullable()
                ->comment('Indica sí el campo tipo select es decisivo para aprobar la fase');

            $table->string('TRCA_DECISIVEVALUE', 10)->nullable()
                ->comment('Indica el valor decisivo que debe tomar el campo para aprobar la fase');

            $table->string('TRCA_ISDATASTATIC', 2)->nullable()
                ->comment('Indica sí el campo tipo select tiene datos estáticos');

            $table->string('TRCA_DATASTATIC', 100)->nullable()
                ->comment('Indica los valores estáticos de los select');

            $table->string('TRCA_MODELDATA', 50)->nullable()
                ->comment('Nombre del modelo de arreglo de datos');

            $table->string('TRCA_ARRAYDATA', 50)->nullable()
                ->comment('Nombre de la variable tipo arreglo que llena el campo tipo select');

            $table->string('TRCA_ISDEPENDENT', 2)->nullable()
                ->comment('Indica sí el campo tipo select es dependiente');

            $table->string('TRCA_URLDEPENDENT', 50)->nullable()
                ->comment('URL del select tipo dependiente');

            $table->string('TRCA_FIELDDEPENDENT', 50)->nullable()
                ->comment('Nombre del campo padre del select tipo dependiente');

            $table->string('TRCA_SEARCHNAME', 50)->nullable()
                ->comment('Nombre de la busqueda del select tipo dependiente (columna que va mostrar)');

            $this->setTraza($table, 'TRCA');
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
