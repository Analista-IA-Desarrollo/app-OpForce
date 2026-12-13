<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateRecursosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'RECURSOS';

    private $commentTabla = 'Recursos que requieren las diferentes ordenes de servicios (mano de obra, maquinaria, etc.).';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('RECU_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla RECUNTES.');

            $table->string('RECU_CODIGO', 50)->unique()
                ->comment('Código o serial del recurso');

            $table->string('RECU_DESCRIPCION', 100)
                ->comment('Descripción del recurso.');

            $table->boolean('RECU_TRANSACCIONAL')->default(true)
                ->comment('Define si el recurso es transaccional o informativo.');

            $table->enum('RECU_TIPO', ['MANO DE OBRA', 'MAQUINARIA'])
                ->comment('Tipo de recurso (MANO DE OBRA o MAQUINARIA)');

            $table->double('RECU_RENDIMIENTO', 4, 3)
                ->comment('Rendimiento estandar definido para el recurso.');

            $table->string('RECU_TIPOPROPIETARIO', 50)
                ->comment('Tipo de propietario');

            $table->foreignId('PROV_ID')->nullable()
                ->comment('Referencia al proveedor.')
                ->constrained('PROVEEDORES', 'PROV_ID');

            $table->string('RECU_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'RECU');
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
