<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CLIENTESCONTRATOS';

    private $commentTabla = 'Contratos de servicio establecidos con un Cliente.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('CLCO_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla TARIFAS.');

            $table->string('CLCO_CODIGO', 50)
                ->comment('Código interno del contrato con el cliente.');

            $table->foreignId('CLIE_ID')
                ->comment('Cliente con el que se celebra el contrato.')
                ->constrained('CLIENTES', 'CLIE_ID');

            $table->date('CLCO_FECHACELEBRACION')
                ->comment('Fecha de celebración del contrato.');

            $table->date('CLCO_FECHAINICIO')
                ->comment('Fecha de inicio de contrato.');

            $table->date('CLCO_FECHAFIN')->nullable()
                ->comment('Fecha final de contrato (opcional y nos da la conclusión si el contrato ya está cerrado o activo).');

            $table->string('CLCO_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'CLCO');
        });
        $this->setComment($this->nomTabla, $this->commentTabla);

        Schema::table('TARIFAS', function (Blueprint $table) {
            $table->foreignId('CLCO_ID')->nullable()
                ->comment('Contrato del cliente asignado (Se debe controlar desde la app que no se pueda seleccionar un contrato de otro cliente).')
                ->constrained('CLIENTESCONTRATOS', 'CLCO_ID');
        });

        Schema::table('ORDENESSERVICIOS', function (Blueprint $table) {
            $table->foreignId('CLCO_ID')->nullable()
                ->comment('Contrato del cliente asignado (Se debe controlar desde la app que no se pueda seleccionar un contrato de otro cliente).')
                ->constrained('CLIENTESCONTRATOS', 'CLCO_ID');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('TARIFAS', function (Blueprint $table) {
            $table->dropColumn('CLCO_ID');
        });

        Schema::table('ORDENESSERVICIOS', function (Blueprint $table) {
            $table->dropColumn('CLCO_ID');
        });
        Schema::dropIfExists($this->nomTabla);
    }
};
