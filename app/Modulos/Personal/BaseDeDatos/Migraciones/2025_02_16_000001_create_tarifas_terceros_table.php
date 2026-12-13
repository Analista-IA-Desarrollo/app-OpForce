<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('TARIFASTERCEROS_GRUPOS', function (Blueprint $table) {
            $table->increments('TATG_ID')
                ->comment('Valor autonumérico, llave primaria.');
            $table->string('TATG_CODIGO', 20)->unique()->index()
                ->comment('Código del grupo.');
            $table->boolean('TATG_ACTIVO')->default(true)
                ->comment('Estado del grupo de tarifas. true: ACTIVO, false: INACTIVO.');
            $table->string('TATG_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones generales.');
            $this->setTraza($table, 'TATG');
        });
        $this->setComment('TARIFASTERCEROS_GRUPOS', 'Grupos de tarifas para los terceros.');

        Schema::create('TARIFASTERCEROS', function (Blueprint $table) {
            $table->increments('TATE_ID')
                ->comment('Valor autonumérico, llave primaria.');
            $table->foreignId('TATG_ID')
                ->comment('Grupo al que pertenece la tarifa.')
                ->constrained('TARIFASTERCEROS_GRUPOS', 'TATG_ID');
            $table->string('TATE_TIPOJORNADA', 2)
                ->comment('Tipo de jornada. O: Ordinal, D: Dominical, F: Festivo, DF: Dominical Festivo, DC: Dominical Compensado.');
            $table->integer('TATE_UNIDADES')
                ->comment('Cantidad de horas.');
            $table->double('TATE_VALORTOTAL', 10, 2)->nullable()
                ->comment('Valor total de la tarifa.');
            $table->string('TATE_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones generales.');
            $this->setTraza($table, 'TATE');
        });
        $this->setComment('TARIFASTERCEROS', 'Tarifas definidas para los terceros.');

        Schema::create('TARIFASTERCEROS_CLIENTES', function (Blueprint $table) {
            $table->increments('TATC_ID')
                ->comment('Valor autonumérico, llave primaria.');
            $table->foreignId('TATG_ID')
                ->comment('Grupo de tarifas.')
                ->constrained('TARIFASTERCEROS_GRUPOS', 'TATG_ID');
            $table->foreignId('CLIE_ID')
                ->comment('Cliente al que pertenece la tarifa. Si es null, es global.')
                ->constrained('CLIENTES', 'CLIE_ID');
            $table->foreignId('CLCO_ID')->nullable()
                ->comment('Contrato al que pertenece la tarifa. Si es null, es global para el cliente.')
                ->constrained('CLIENTESCONTRATOS', 'CLCO_ID');
            $table->boolean('TATC_ACTIVO')->default(true)
                ->comment('Estado de la tarifa. true: ACTIVA, false: INACTIVA.');
            $table->string('TATC_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones generales.');
            $this->setTraza($table, 'TATC');
        });
        $this->setComment('TARIFASTERCEROS_CLIENTES', 'Contratos de servicio establecidos con un Cliente.');
        // Crear el índice único manualmente
        DB::statement('CREATE UNIQUE INDEX unique_tarifas ON "TARIFASTERCEROS_CLIENTES" ("TATG_ID", "CLIE_ID", COALESCE("CLCO_ID", 0));');

        Schema::table('APUNTAMIENTOS', function (Blueprint $table) {
            $table->foreignId('TATE_ID')->nullable()
                ->comment('Tarifa de tercero (empleado) seleccionado por el usuario al crear el apuntamiento.')
                ->constrained('TARIFASTERCEROS', 'TATE_ID');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('APUNTAMIENTOS', function (Blueprint $table) {
            $table->dropColumn('TATE_ID');
        });

        Schema::dropIfExists('TARIFASTERCEROS_CLIENTES');
        Schema::dropIfExists('TARIFASTERCEROS');
        Schema::dropIfExists('TARIFASTERCEROS_GRUPOS');
    }
};
