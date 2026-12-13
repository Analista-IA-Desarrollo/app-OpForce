<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcChecklistLotesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_CHECKLIST_LOTES';

    private $commentTabla = 'CC_CHECKLIST_LOTES: Datos adicionales del checklist capturados por lote (ubicación, saldo, temperatura)';

    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('CKLO_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla CC_CHECKLIST_LOTES.');

            $table->foreignId('CHEK_ID')
                ->constrained('CC_CHECKLISTS', 'CHEK_ID')
                ->comment('Checklist asociado.');

            $table->foreignId('LOTE_ID')
                ->constrained('CC_LOTES', 'LOTE_ID')
                ->comment('Lote asociado.');

            $table->string('CKLO_UBICACION', 100)
                ->nullable()
                ->comment('Ubicación del lote dentro del vehículo.');

            $table->string('CKLO_SALDO', 50)
                ->nullable()
                ->comment('Saldo del lote.');

            $table->string('CKLO_TMAX_PROM', 50)
                ->nullable()
                ->comment('Temperatura máxima / promedio en °C del lote.');

            $this->setTraza($table, 'CKLO');
        });
        $this->setComment($this->nomTabla, $this->commentTabla);
    }

    public function down()
    {
        Schema::dropIfExists($this->nomTabla);
    }
}
