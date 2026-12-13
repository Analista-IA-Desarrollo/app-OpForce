<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateProductosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'PRODUCTOS';

    private $prefix = 'PROD';

    private $commentTabla = 'PRODUCTOS: contiene los productos existentes en la sede';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments($this->prefix.'_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla productos.');

            $table->string($this->prefix.'_DESCRIPCION', 300)->unique()
                ->comment('Descripción del producto.');

            $table->string($this->prefix.'_ESTADO', 20)->default('ACTIVO')
                ->comment('Estado del producto.');

            $table->unsignedInteger($this->prefix.'_PRECIO')
                ->comment('Valor unitario del producto');

            $table->string($this->prefix.'_IMAGEN', 100)->nullable()
                ->comment('Imagen del producto.');

            $table->unsignedInteger('PRCA_ID')
                ->comment('Referencia a la categoria del producto')
                ->constrained('PRODUCTOS_CATEGORIAS', 'PRCA_ID');

            $table->string($this->prefix.'_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones del producto');

            $this->setTraza($table, $this->prefix);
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
