<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_TERCEROS_PLANTAS';

    private $commentTabla =
        'Relación SANIMAX entre terceros/auxiliares y las plantas de operación.';

    public function up(): void
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('CTP_ID')
                ->comment('Valor autonumérico, llave primaria.');

            $table->foreignId('TERC_ID')
                ->constrained('TERCEROS', 'TERC_ID')
                ->comment('Tercero/auxiliar asociado.');

            $table->foreignId('PLNT_ID')
                ->constrained('CC_PLANTAS', 'PLNT_ID')
                ->comment('Planta SANIMAX a la que pertenece el tercero.');

            $table->string('CTP_ESTADO', 20)
                ->default('ACTIVO')
                ->comment('Estado de la relación.');

            $table->string('CTP_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones de la relación.');

            /*
             * Un tercero solo puede pertenecer
             * a una planta SANIMAX.
             */
            $table->unique(
                'TERC_ID',
                'CC_TERCEROS_PLANTAS_TERC_UNIQUE'
            );

            $this->setTraza($table, 'CTP');
        });

        $this->setComment(
            $this->nomTabla,
            $this->commentTabla
        );
    }

    public function down(): void
    {
        Schema::dropIfExists($this->nomTabla);
    }
};
