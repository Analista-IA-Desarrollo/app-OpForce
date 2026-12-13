<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_PLANTAS';

    private $commentTabla =
        'Plantas de operación del módulo SANIMAX Control Cargues.';

    public function up(): void
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->bigIncrements('PLNT_ID')
                ->comment('Valor autonumérico, llave primaria de la planta.');

            $table->string('PLNT_CODIGO', 20)
                ->unique()
                ->comment('Código de la planta.');

            $table->string('PLNT_NOMBRE', 100)
                ->unique()
                ->comment('Nombre de la planta.');

            $table->string('PLNT_ESTADO', 20)
                ->default('ACTIVO')
                ->comment('Estado de la planta.');

            $table->string('PLNT_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones de la planta.');

            $this->setTraza($table, 'PLNT');
        });

        $this->setComment(
            $this->nomTabla,
            $this->commentTabla
        );
    }

    public function down(): void
    {
        Schema::dropIfExists($this->nomTabla);
    }
};
