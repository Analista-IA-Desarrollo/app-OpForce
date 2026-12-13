<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateEmpleadoresTable extends Migration
{
    private $nomTabla = 'EMPLEADORES';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $commentTabla = 'EMPLEADORES: contiene los empleadores de la organización (empresas)';

        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('EMPL_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla empleadores.');

            $table->string('EMPL_RAZONSOCIAL', 300)
                ->comment('razon social del empleador');

            $table->unsignedBigInteger('EMPL_NIT')->unique()
                ->comment('numero de identificación tributaria del empleador.');

            $table->unsignedBigInteger('EMPL_CEDULAREPRESENTANTE')
                ->comment('numero de cedula del representante legal del empleador.');

            $table->string('EMPL_NOMBREREPRESENTANTE', 300)
                ->comment('nombre del representante legal del empleador');

            $table->unsignedInteger('CIUD_CEDULA')
                ->comment('ciudad de expedición de cedula del representante.');

            $table->string('EMPL_NOMBRECOMERCIAL', 300)
                ->comment('nombre comercial del empleador');

            $table->string('EMPL_DIRECCION', 300)
                ->comment('dirección de la empresa');

            $table->string('EMPL_TELEFONO', 20)->nullable()
                ->comment('telefono de la empresa');

            $table->string('EMPL_FAX', 20)->nullable()
                ->comment('fax de la empresa');

            $table->unsignedInteger('CIUD_DOMICILIO')
                ->comment('ciudad de domicilio del empleador.');

            $table->string('EMPL_TIPOVALIDACION', 50)
                ->comment('Indica el tipo de validación de planta (NO APLICA, ESTATICA, DINAMICA)');

            $table->string('EMPL_CORREO', 320)
                ->nullable()
                ->comment('correo electronico del encargado en el empleador');

            $table->string('EMPL_CORREOCOPIA', 320)
                ->nullable()
                ->comment('correo electronico de copia para supervision');

            $table->string('EMPL_CORREOADICIONAL', 320)
                ->nullable()
                ->comment('correo electronico de copias adicionales');

            $table->string('EMPL_CORREOSST', 320)
                ->nullable()
                ->comment('correo electronico de copia para el responsable del proceso SST de la empresa');

            $table->string('EMPL_CORREOCOPIASST', 320)
                ->nullable()
                ->comment('correo electronico de copia para el area de SST');

            $table->string('EMPL_REINGRESOS', 10)
                ->nullable()
                ->comment('Indica si valida el proceso de reingresos o no');

            $table->string('EMPL_PAGINA', 50)
                ->nullable()
                ->comment('Dirección del sitio web de la empresa');

            $table->string('EMPL_NOTAARL', 100)
                ->nullable()
                ->comment('Nota de contacto de la ARL, esta se ve reflejada en los documentos de identificación');

            $table->string('EMPL_OBSERVACIONES', 300)
                ->comment('observaciones del tipo de contrato')->nullable();

            $table->string('EMPL_CARTA_ENCABEZADO_HTML', 1000)
                ->comment('Html utilizado en el encabezado de las cartas pdf.')->nullable();

            $table->smallInteger('EMPL_TEMPLATE_CERTIFICADO')
                ->comment('Formato carta utilizado al generar certificados laborales.')->default(1);

            // Traza
            $table->string('EMPL_CREADOPOR')
                ->comment('Usuario que creó el registro en la tabla');
            $table->timestamp('EMPL_FECHACREADO')
                ->comment('Fecha en que se creó el registro en la tabla.');
            $table->string('EMPL_MODIFICADOPOR')->nullable()
                ->comment('Usuario que realizó la última modificación del registro en la tabla.');
            $table->timestamp('EMPL_FECHAMODIFICADO')->nullable()
                ->comment('Fecha de la última modificación del registro en la tabla.');
            $table->string('EMPL_ELIMINADOPOR')->nullable()
                ->comment('Usuario que eliminó el registro en la tabla.');
            $table->timestamp('EMPL_FECHAELIMINADO')->nullable()
                ->comment('Fecha en que se eliminó el registro en la tabla.');

            $table->foreign('CIUD_CEDULA')
                ->references('CIUD_ID')
                ->on('CIUDADES')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('CIUD_DOMICILIO')
                ->references('CIUD_ID')
                ->on('CIUDADES')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        if (env('DB_CONNECTION') == 'pgsql') {
            DB::statement('COMMENT ON TABLE '.env('DB_SCHEMA').'."'.$this->nomTabla."\" IS '".$commentTabla."'");
        } elseif (env('DB_CONNECTION') == 'mysql') {
            DB::statement('ALTER TABLE '.$this->nomTabla." COMMENT = '".$commentTabla."'");
        }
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
