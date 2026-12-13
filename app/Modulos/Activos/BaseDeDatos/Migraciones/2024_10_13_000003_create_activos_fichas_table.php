<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateActivosFichasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ACTIVOS_FICHAS';

    private $commentTabla = 'Contiene las fichas técnicas de activos fijos existentes.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ACFI_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('ACFI_CODIGO', 20)
                ->comment('Código único del activo.');

            $table->string('ACFI_SERIAL', 50)
                ->comment('Serial único del activo.');

            $table->string('ACFI_DESCRIPCION', 100)
                ->comment('Descripción del activo.');

            $table->string('ACFI_MARCA', 50)
                ->comment('Marca del activo.');

            $table->string('ACFI_MODELO', 50)
                ->comment('Modelo del activo.');

            $table->date('ACFI_FECHACOMPRA')
                ->comment('fecha de compra del activo');

            $table->date('ACFI_FECHAULTIMOMTTO')->nullable()
                ->comment('fecha del último mantenimiento realizado al activo');

            $table->date('ACFI_FECHASIGUIENTEMTTO')->nullable()
                ->comment('fecha del siguiente mantenimiento realizado al activo');

            $table->integer('ACFI_VIDAUTIL')
                ->comment('Vida util del activo.');

            $table->integer('ACFI_PESO')
                ->comment('Peso del activo.');

            $table->string('ACFI_ALTO', 10)->nullable()
                ->comment('Dimensiones del alto del activo.');

            $table->string('ACFI_ANCHO', 10)->nullable()
                ->comment('Dimensiones del ancho del activo.');

            $table->string('ACFI_LARGO', 10)->nullable()
                ->comment('Dimensiones del largo del activo.');

            $table->integer('ACFI_PRECIOCOMPRA')
                ->comment('Precio de compra del activo.');

            $table->date('ACFI_FECHAGARANTIA')
                ->comment('Fecha de garantía del activo.');

            $table->integer('ACFI_TIEMPOGARANTIA')->nullable()
                ->comment('Tiempo de garantía.');

            $table->string('ACFI_ESTADO', 30)->default('ACTIVO')
                ->comment('Indica si el activo fijo se encuentra ACTIVO o DE BAJA');

            $table->date('ACFI_FECHABAJA')->nullable()
                ->comment('fecha de baja del activo');

            $table->string('ACFI_FOTO', 100)->nullable()
                ->comment('Foto del activo.');

            $table->string('ACFI_OBSERVACIONES', 300)
                ->comment('Observaciones del registro')->nullable();

            $table->foreignId('EMPL_ID')
                ->comment('Llave foranea con Empladores.')
                ->constrained('EMPLEADORES', 'EMPL_ID');

            $table->foreignId('ACGR_ID')
                ->comment('Llave foranea con ActivosGrupos.')
                ->constrained('ACTIVOS_GRUPOS', 'ACGR_ID');

            $table->foreignId('PROV_ID')
                ->comment('Llave foranea con Proveedores.')
                ->constrained('PROVEEDORES', 'PROV_ID');

            $table->foreignId('ACLO_ID')
                ->comment('Llave foranea con Locaciones.')
                ->constrained('ACTIVOS_LOCACIONES', 'ACLO_ID');

            $table->foreignId('TERC_ID')
                ->comment('Llave foranea con Terceros (Responsable).')
                ->constrained('TERCEROS', 'TERC_ID');

            $this->setTraza($table, 'ACFI');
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
