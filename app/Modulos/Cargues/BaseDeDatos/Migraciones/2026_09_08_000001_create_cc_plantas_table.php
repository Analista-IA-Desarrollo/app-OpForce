<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_PLANTAS';

    private $commentTabla =
        'Plantas de operación del módulo SANIMAX Control Cargues.';

    public function up(): void
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->bigIncrements('PLNT_ID')
                ->comment('Valor autonumérico, llave primaria de la planta.');

            $table->string('PLNT_CODIGO', 20)
                ->unique()
                ->comment('Código de la planta.');

            $table->string('PLNT_NOMBRE', 100)
                ->unique()
                ->comment('Nombre de la planta.');

            $table->string('PLNT_ESTADO', 20)
                ->default('ACTIVO')
                ->comment('Estado de la planta.');

            $table->string('PLNT_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones de la planta.');

            $this->setTraza($table, 'PLNT');
        });

        $this->setComment(
            $this->nomTabla,
            $this->commentTabla
        );

        // Llave de las asistencias hacia la planta: se crea aquí porque CC_ASISTENCIAS_JORNADAS_CARGUES
        // (2026_06_22) es anterior a esta tabla. En las bases que ya la tienen no hace nada.
        if (Schema::hasTable('CC_ASISTENCIAS_JORNADAS_CARGUES')
            && ! collect(Schema::getForeignKeys('CC_ASISTENCIAS_JORNADAS_CARGUES'))->contains('name', 'cc_asistencias_jornadas_cargues_plnt_id_foreign')) {
            Schema::table('CC_ASISTENCIAS_JORNADAS_CARGUES', function (Blueprint $table) {
                $table->foreign('PLNT_ID')->references('PLNT_ID')->on('CC_PLANTAS');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('CC_ASISTENCIAS_JORNADAS_CARGUES')
            && collect(Schema::getForeignKeys('CC_ASISTENCIAS_JORNADAS_CARGUES'))->contains('name', 'cc_asistencias_jornadas_cargues_plnt_id_foreign')) {
            Schema::table('CC_ASISTENCIAS_JORNADAS_CARGUES', fn (Blueprint $table) => $table->dropForeign('cc_asistencias_jornadas_cargues_plnt_id_foreign'));
        }
        Schema::dropIfExists($this->nomTabla);
    }
};
