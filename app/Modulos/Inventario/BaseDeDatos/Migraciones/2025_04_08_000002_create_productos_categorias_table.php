<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateProductosCategoriasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'PRODUCTOS_CATEGORIAS';

    private $prefix = 'PRCA';

    private $commentTabla = 'PRODUCTO_CATEGORIAS: contiene las categorias de productos';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments($this->prefix.'_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla categorias.');

            $table->string($this->prefix.'_ICON', 100)
                ->comment('Icono fontawesome.');

            $table->string($this->prefix.'_DESCRIPCION', 50)->unique()
                ->comment('Descripción de la categoria.');

            $table->boolean($this->prefix.'_SINSTOCK')->default(false)
                ->comment('Indica si el producto no maneja stock osea que no requiere de insumos para elaborarlo: 0:maneja stock, 1:no maneja stock');

            $table->string($this->prefix.'_COLOR')->nullable()
                ->comment('Color para identificar al empleador en los graficos de indicadores y/o graficos de reportes');

            $table->string($this->prefix.'_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones de la categoria');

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
