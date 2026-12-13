<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateDocumentosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'DOCUMENTOS';

    private $commentTabla = 'Clasificación de documentos que pueden ser cargados.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('DOCU_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('DOCU_TIPO')->unique()
                ->comment('Nombre del documento.');

            $table->string('DOCU_MODELO')
                ->comment('Modelo al cual pertenece el documento.');

            $this->setTraza($table, 'DOCU');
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
