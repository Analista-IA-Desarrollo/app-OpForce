<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateClientesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CLIENTES';

    private $commentTabla = 'Clientes a los que se prestan servicios por parte de la compañía. ';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('CLIE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla CLIENTES.');

            $table->unsignedBigInteger('CLIE_NIT')
                ->unique()
                ->comment('Numero de identificación tributaria del cliente.');

            $table->string('CLIE_RAZONSOCIAL', 300)
                ->comment('Razón social del cliente');

            $table->string('CLIE_NOMBRECOMERCIAL', 300)
                ->comment('Nombre comercial del cliente');

            $table->string('CLIE_NOMBRECLAVE', 50)
                ->nullable()
                ->comment('Nombre clave para integraciones o codificar el cliente de cara a algo externo sin que sea explícito.');

            $table->string('CLIE_COLOR', 50)
                ->nullable()
                ->comment('Color utilizado para gráficos.');

            $table->foreignId('CIUD_DOMICILIO')
                ->comment('Ciudad de domicilio del cliente.')
                ->constrained('CIUDADES', 'CIUD_ID');

            $table->string('CLIE_DIRECCION', 300)
                ->comment('Dirección del cliente');

            $table->string('CLIE_TELEFONO', 20)
                ->nullable()
                ->comment('Telefono del cliente');

            $table->string('CLIE_FAX', 20)
                ->nullable()
                ->comment('FAX del cliente');

            $table->unsignedBigInteger('CLIE_CEDULAREPRESENTANTE')
                ->comment('Número de cedula del representante legal del cliente.');

            $table->foreignId('CIUD_CEDULAREPRESENTANTE')
                ->comment('Ciudad de expedición de cedula del representante.')
                ->constrained('CIUDADES', 'CIUD_ID');

            $table->string('CLIE_NOMBREREPRESENTANTE', 300)
                ->comment('Nombre del representante legal del cliente');

            $table->string('CLIE_CORREOFACTURA', 320)
                ->comment('Correo electrónico para envío de facturas');

            $table->string('CLIE_CORREONOTIFICACIONES', 320)
                ->comment('Correo electrónico para notificaciones');

            $table->string('CLIE_CORREOCOPIA', 320)
                ->nullable()
                ->comment('Correo electrónico de copias adicionales');

            $table->string('CLIE_PAGINA', 50)
                ->nullable()
                ->comment('Dirección del sitio web del cliente');

            $table->string('CLIE_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'CLIE');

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
