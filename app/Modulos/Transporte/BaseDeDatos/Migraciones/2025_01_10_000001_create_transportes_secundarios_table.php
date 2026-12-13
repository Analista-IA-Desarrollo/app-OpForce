<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TRANSPORTES_SECUNDARIOS';

    private $commentTabla = 'Registro de transportes por ruta programados.';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TRSE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('TRSE_RUTA')
                ->comment('Ruta programada.');

            $table->string('TRSE_ANDEN')
                ->comment('Andén en el cual está programada la ruta. Generalmente tiene los valores ANDEN1, ANDEN2, ANDEN3 y SUPER.');

            $table->date('TRSE_FECHA_CARGUE')->index()
                ->comment('Fecha de inicio de cargue.');

            $table->unique(['TRSE_FECHA_CARGUE', 'TRSE_RUTA']);

            $table->timestamp('TRSE_FECHA_INICIO')->nullable()
                ->comment('Fecha de inicio de cargue.');

            $table->timestamp('TRSE_FECHA_FIN')->nullable()
                ->comment('Fecha de finalziación de cargue.');

            $table->double('TRSE_TIEMPO')->nullable()
                ->comment('Diferencia entre TRSE_FECHA_FIN y TRSE_FECHA_INICIO, necesaria para cálculos estadísticos.');

            $this->setTraza($table, 'TRSE');
        });
        $this->setComment($this->nomTabla, $this->commentTabla);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists($this->nomTabla);
    }
};
