<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcChecklistsTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_CHECKLISTS';

    private $commentTabla = 'CC_CHECKLISTS: Contiene el checklist de despacho e inspección de vehículos asociado a cada cargue';

    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('CHEK_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla CC_CHECKLISTS.');

            $table->foreignId('CARG_ID')
                ->unique()
                ->constrained('CC_CARGUES', 'CARG_ID')
                ->comment('Cargue asociado al checklist.');

            $table->string('CHEK_DIA', 50)
                ->nullable()
                ->comment('Día del cargue.');

            $table->string('CHEK_CONDUCTOR', 150)
                ->nullable()
                ->comment('Nombre del conductor del vehículo.');

            $table->string('CHEK_CELULAR', 30)
                ->nullable()
                ->comment('Celular del conductor.');

            $table->string('CHEK_PROCESO', 150)
                ->nullable()
                ->comment('Proceso relacionado con el cargue.');

            $table->decimal('CHEK_PESO_BASCULA_FINAL', 10, 2)
                ->nullable()
                ->comment('Peso final de báscula (KG).');

            $table->decimal('CHEK_PESO_BASCULA_INICIAL', 10, 2)
                ->nullable()
                ->comment('Peso inicial de báscula (KG).');

            $table->decimal('CHEK_PESO_NETO', 10, 2)
                ->nullable()
                ->comment('Peso neto (KG) = Peso báscula final - Peso báscula inicial.');

            $table->string('CHEK_INSPECCION_VEHICULO', 2)
                ->nullable()
                ->comment('Indica si el vehículo cumple todas las especificaciones de limpieza y desinfección (SI/NO).');

            $table->string('CHEK_ESP_11', 2)->nullable()->comment('1.1 Presenta buen estado de carrocería, llantas y repuesto (SI/NO).');
            $table->string('CHEK_ESP_12', 2)->nullable()->comment('1.2 Hay presencia de alguna fuga de combustible, agua o aceites (SI/NO).');
            $table->string('CHEK_ESP_13', 2)->nullable()->comment('1.3 Carga de acuerdo a la capacidad (SI/NO).');
            $table->string('CHEK_ESP_14', 2)->nullable()->comment('1.4 Piso en buen estado, sin poros o tablas rotas (SI/NO).');
            $table->string('CHEK_ESP_15', 2)->nullable()->comment('1.5 Paredes y barandas en buen estado (SI/NO).');
            $table->string('CHEK_ESP_16', 2)->nullable()->comment('1.6 Hermeticidad en techo o carpa y puertas (SI/NO).');

            $table->string('CHEK_ESP_21', 2)->nullable()->comment('2.1 Libre de objetos extraños dentro de la carrocería (SI/NO).');
            $table->string('CHEK_ESP_22', 2)->nullable()->comment('2.2 Presencia de insectos vivos o muertos (SI/NO).');
            $table->string('CHEK_ESP_23', 2)->nullable()->comment('2.3 Hay olores fuertes, pestilentes o amoniacales (SI/NO).');
            $table->string('CHEK_ESP_24', 2)->nullable()->comment('2.4 Presenta humedad o grasa (SI/NO).');
            $table->string('CHEK_ESP_25', 2)->nullable()->comment('2.5 Presenta suciedad en el piso (uniones), carpa y paredes internas (SI/NO).');
            $table->string('CHEK_ESP_26', 2)->nullable()->comment('2.6 El vehículo se encuentra limpio externamente (SI/NO).');
            $table->string('CHEK_ESP_27', 2)->nullable()->comment('2.7 Lleva carga compartida (SI/NO).');
            $table->string('CHEK_ESP_27_CUAL', 150)->nullable()->comment('2.7 ¿Cuál? (detalle de la carga compartida).');

            $table->string('CHEK_ESP_31', 2)->nullable()->comment('3.1 Desencarpe fácilmente (SI/NO).');
            $table->string('CHEK_ESP_32', 2)->nullable()->comment('3.2 Limpieza interna, barrido del piso (SI/NO).');
            $table->string('CHEK_ESP_33', 2)->nullable()->comment('3.3 Desinfección (SI/NO).');
            $table->string('CHEK_ESP_34', 2)->nullable()->comment('3.4 El desinfectante tuvo un tiempo de contacto mínimo de 5 minutos antes de iniciar el cargue (SI/NO).');

            $table->string('CHEK_ESP_41', 2)->nullable()->comment('4.1 Se autoriza el cargue del vehículo (SI/NO).');

            $table->string('CHEK_COMENTARIOS', 500)
                ->nullable()
                ->comment('Comentarios generales del checklist.');

            $table->text('CHEK_OBSERVACIONES')
                ->nullable()
                ->comment('Observaciones de las especificaciones del cargue.');

            $table->string('CHEK_RESP_CARGUE_NOMBRE', 150)
                ->nullable()
                ->comment('Nombre del responsable del cargue.');

            $table->string('CHEK_RESP_CARGUE_FIRMA', 255)
                ->nullable()
                ->comment('Ruta del archivo de firma del responsable del cargue.');

            $table->string('CHEK_ESTADO', 50)
                ->default('ACTIVO')
                ->comment('Estado del checklist.');

            $this->setTraza($table, 'CHEK');
        });
        $this->setComment($this->nomTabla, $this->commentTabla);
    }

    public function down()
    {
        Schema::dropIfExists($this->nomTabla);
    }
}
