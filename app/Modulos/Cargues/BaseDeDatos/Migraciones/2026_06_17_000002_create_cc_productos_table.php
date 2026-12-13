    <?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcProductosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_PRODUCTOS';

    private $commentTabla = 'CC_PRODUCTOS: Productos utilizados en Control de Cargues';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('PROD_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla productos.');

            $table->string('PROD_NOMBRE', 300)
                ->comment('Nombre del producto');

            $table->string('PROD_DESCRIPCION', 300)
                ->comment('Descripción detallada del producto.');

            $table->decimal('PROD_TEMPERATURA_OBJETIVO', 5, 2)
                ->nullable()
                ->comment('Temperatura objetivo del producto');

            $table->string('PROD_ESTADO', 20)
                ->default('ACTIVO')
                ->comment('Estado del producto.');

            $table->string('PROD_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones del producto');

            $this->setTraza($table, 'PROD');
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
