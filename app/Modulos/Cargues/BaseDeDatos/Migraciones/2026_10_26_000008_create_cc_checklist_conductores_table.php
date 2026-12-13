<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcChecklistConductoresTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_CHECKLIST_CONDUCTORES';

    private $commentTabla = 'CC_CHECKLIST_CONDUCTORES: Catálogo de nombres de conductores digitados en el Check List de Control Despacho / Inspección de Vehículos. Se va llenando solo: la primera vez que se escribe un nombre nuevo en el campo "Nombre Conductor" del Check List, queda guardado aquí para que aparezca sugerido la próxima vez.';

    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('CDCT_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla CC_CHECKLIST_CONDUCTORES.');

            $table->string('CDCT_NOMBRE', 150)
                ->unique()
                ->comment('Nombre del conductor (en mayúsculas), tal como se escribió la primera vez en el Check List.');

            $this->setTraza($table, 'CDCT');
        });
        $this->setComment($this->nomTabla, $this->commentTabla);
    }

    public function down()
    {
        Schema::dropIfExists($this->nomTabla);
    }
}
