<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateReportsTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'reports';

    private $prefix = 'REPO';

    private $commentTabla = 'Contiene los reportes configurados en el sistema.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments($this->prefix.'_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string($this->prefix.'_NAME', 100)->unique()
                ->comment('Nombre clave del reporte. Es utilizado en las rutas y archivo blade con los campos para filtro. No debe permitir modificaciones.');

            $table->string($this->prefix.'_TITLE', 200)// ->unique()
                ->comment('Texto desplegado en los formularios y selectores.');

            $table->string($this->prefix.'_TAG', 15)->nullable()
                ->comment('Etiqueta para agrupar los reportes.');

            $table->string($this->prefix.'_CONTROLLER', 100)
                ->comment('Controlador y function utilizada para obtener los datos del reporte.');

            $table->string($this->prefix.'_CHART_COLUMN', 50)->nullable()
                ->comment('Columna utilizada en los gráficos de "Chart.js". Si no se define, se utilizará la primer columna.');

            $table->string($this->prefix.'_CHART_TYPE', 5)->nullable()
                ->comment('Tipo de gráfico "Chart.js" por defecto. Valores: bar (default) y pie.');

            $table->boolean($this->prefix.'_FILTERREQUIRED')->default(false)
                ->comment('Cuando es true, los campos de filtro son desplegados automáticamente.');

            $table->boolean($this->prefix.'_ENABLE')->default(true)
                ->comment('Habilita el reporte para ser usado.');

            $table->string($this->prefix.'_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones del reporte');

            $this->setTraza($table, $this->prefix);
        });
        $this->setComment($this->nomTabla, $this->commentTabla);

        // Tabla para asignar un rol al reporte (Many-to-Many)
        Schema::create('report_role', function (Blueprint $table) {
            $table->unsignedInteger('report_id');
            $table->foreign('report_id')->references('REPO_ID')->on('reports');

            $table->unsignedInteger('role_id');
            $table->foreign('role_id')->references('id')->on('roles');

            $table->primary(['report_id', 'role_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('report_role');
        Schema::dropIfExists($this->nomTabla);
    }
}
