<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcChecklistTemperaturasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_CHECKLIST_TEMPERATURAS';

    private $commentTabla = 'CC_CHECKLIST_TEMPERATURAS: Perfil de temperatura por lote capturado en el checklist';

    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('CKTE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla CC_CHECKLIST_TEMPERATURAS.');

            $table->foreignId('CHEK_ID')
                ->constrained('CC_CHECKLISTS', 'CHEK_ID')
                ->comment('Checklist asociado.');

            $table->foreignId('LOTE_ID')
                ->constrained('CC_LOTES', 'LOTE_ID')
                ->comment('Lote asociado (de aquí se toman Lote y Producto).');

            $table->string('CKTE_TAMANO_LOTE', 50)
                ->nullable()
                ->comment('Tamaño del lote.');

            $table->integer('CKTE_N_MUESTRAS')
                ->nullable()
                ->comment('Número de muestras parciales.');

            $table->decimal('CKTE_T_AMBIENTE', 5, 2)
                ->nullable()
                ->comment('Temperatura ambiente (°C).');

            $table->decimal('CKTE_T1', 5, 2)->nullable()->comment('Temperatura T1 (°C).');
            $table->decimal('CKTE_T2', 5, 2)->nullable()->comment('Temperatura T2 (°C).');
            $table->decimal('CKTE_T3', 5, 2)->nullable()->comment('Temperatura T3 (°C).');
            $table->decimal('CKTE_T4', 5, 2)->nullable()->comment('Temperatura T4 (°C).');
            $table->decimal('CKTE_T5', 5, 2)->nullable()->comment('Temperatura T5 (°C).');
            $table->decimal('CKTE_T6', 5, 2)->nullable()->comment('Temperatura T6 (°C).');
            $table->decimal('CKTE_T7', 5, 2)->nullable()->comment('Temperatura T7 (°C).');
            $table->decimal('CKTE_T8', 5, 2)->nullable()->comment('Temperatura T8 (°C).');
            $table->decimal('CKTE_T9', 5, 2)->nullable()->comment('Temperatura T9 (°C).');
            $table->decimal('CKTE_T10', 5, 2)->nullable()->comment('Temperatura T10 (°C).');

            $table->string('CKTE_RESPONSABLE_NOMBRE', 150)
                ->nullable()
                ->comment('Nombre del responsable de la toma de temperatura.');

            $table->string('CKTE_RESPONSABLE_FIRMA', 255)
                ->nullable()
                ->comment('Ruta del archivo de firma del responsable de la toma de temperatura.');

            $this->setTraza($table, 'CKTE');
        });
        $this->setComment($this->nomTabla, $this->commentTabla);
    }

    public function down()
    {
        Schema::dropIfExists($this->nomTabla);
    }
}
