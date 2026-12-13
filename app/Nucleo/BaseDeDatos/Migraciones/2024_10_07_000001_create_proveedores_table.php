<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateProveedoresTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'PROVEEDORES';

    private $commentTabla = 'Proveedores que prestan servicios a la compañía.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('PROV_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla PROVEEDORES.');

            $table->unsignedBigInteger('PROV_NIT')
                ->unique()
                ->comment('Numero de identificación tributaria del cliente.');

            $table->string('PROV_RAZONSOCIAL', 300)
                ->comment('Razón social del cliente');

            $table->string('PROV_NOMBRECOMERCIAL', 300)
                ->comment('Nombre comercial del cliente');

            $table->string('PROV_NOMBRECLAVE', 50)
                ->nullable()
                ->comment('Nombre clave para integraciones o codificar el cliente de cara a algo externo sin que sea explícito.');

            $table->string('PROV_COLOR', 50)
                ->nullable()
                ->comment('Color utilizado para gráficos.');

            $table->foreignId('CIUD_DOMICILIO')
                ->comment('Ciudad de domicilio del cliente.')
                ->constrained('CIUDADES', 'CIUD_ID');

            $table->string('PROV_DIRECCION', 300)
                ->comment('Dirección del cliente');

            $table->string('PROV_TELEFONO', 20)
                ->nullable()
                ->comment('Telefono del cliente');

            $table->string('PROV_FAX', 20)
                ->nullable()
                ->comment('FAX del cliente');

            $table->string('PROV_CORREOFACTURA', 320)
                ->comment('Correo electrónico para envío de facturas');

            $table->string('PROV_CORREONOTIFICACIONES', 320)
                ->comment('Correo electrónico para notificaciones');

            $table->string('PROV_CORREOCOPIA', 320)
                ->nullable()
                ->comment('Correo electrónico de copias adicionales');

            $table->string('PROV_PAGINA', 50)
                ->nullable()
                ->comment('Dirección del sitio web del cliente');

            $table->string('PROV_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'PROV');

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
