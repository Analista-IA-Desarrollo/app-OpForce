<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use MigrationTrait;

    /**
     * Convierte CC_PERFILES_TEMPERATURAS de "un registro plano por cada
     * Fecha/Producto/Lote" a un esquema encabezado + detalle:
     *
     * - CC_PERFILES_TEMPERATURAS (encabezado): ahora solo guarda lo que
     *   aplica a todo el perfil (Planta, Bodega, Descripción).
     * - CC_PERFILES_TEMPERATURAS_DETALLES (nueva): una fila por cada
     *   Fecha/Hora/Producto/Lote/Muestras/Responsable, asociada a un
     *   mismo encabezado.
     * - CC_MUESTRAS_TEMPERATURAS: sus muestras T1...T10 pasan a
     *   pertenecer a la línea de detalle (PTDE_ID) en vez de al
     *   encabezado (PETE_ID).
     *
     * Los 14 registros que ya existen se migran automáticamente: cada
     * uno se convierte en un encabezado con exactamente 1 línea de
     * detalle, sin perder información.
     */
    public function up()
    {
        // --------------------------------------------------------
        // 1) Nueva tabla de detalle.
        // --------------------------------------------------------
        Schema::create('CC_PERFILES_TEMPERATURAS_DETALLES', function (Blueprint $table) {

            $table->increments('PTDE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla DETALLES de PERFILES DE TEMPERATURAS.');

            $table->foreignId('PETE_ID')
                ->constrained('CC_PERFILES_TEMPERATURAS', 'PETE_ID')
                ->comment('Perfil de temperatura (encabezado) al que pertenece esta línea.');

            $table->foreignId('LOTE_ID')
                ->nullable()
                ->constrained('CC_LOTES', 'LOTE_ID')
                ->comment('Lote asociado del catálogo de Lotes de Cargues, si aplica (registros antiguos).');

            $table->string('PTDE_LOTE', 150)
                ->nullable()
                ->comment('Lote/código digitado libremente por el usuario.');

            $table->foreignId('PROD_ID')
                ->nullable()
                ->constrained('CC_PRODUCTOS', 'PROD_ID')
                ->comment('Producto de esta línea.');

            $table->date('PTDE_FECHA')
                ->nullable()
                ->comment('Fecha del registro de temperatura de esta línea.');

            $table->string('PTDE_HORA', 10)
                ->nullable()
                ->comment('Hora militar en que se tomaron las muestras de esta línea.');

            $table->integer('PTDE_CANTIDAD_MUESTRAS')
                ->nullable()
                ->comment('Cantidad de muestras definidas para esta línea.');

            $table->decimal('PTDE_TEMP_OBJETIVO', 5, 2)
                ->nullable()
                ->comment('Temperatura objetivo de esta línea (calculada a partir del Producto elegido).');

            $table->decimal('PTDE_TEMP_AMBIENTE', 5, 2)
                ->nullable()
                ->comment('Temperatura ambiente registrada para esta línea.');

            $table->decimal('PTDE_PROMEDIO', 5, 2)
                ->nullable()
                ->comment('Promedio de las 10 muestras de temperatura (T1-T10) de esta línea, calculado por el servidor.');

            $table->string('PTDE_RESPONSABLE', 150)
                ->nullable()
                ->comment('Responsable de la toma de temperaturas de esta línea.');

            $this->setTraza($table, 'PTDE');
        });
        $this->setComment(
            'CC_PERFILES_TEMPERATURAS_DETALLES',
            'CC_PERFILES_TEMPERATURAS_DETALLES: Contiene cada línea (Fecha/Producto/Lote/Muestras) de un Perfil de Temperatura.'
        );

        // --------------------------------------------------------
        // 2) Migrar los registros existentes: cada fila actual de
        //    CC_PERFILES_TEMPERATURAS se convierte en 1 línea de
        //    detalle de ese mismo PETE_ID (que pasa a ser el
        //    encabezado). Se usa DB::table (no Eloquent) para incluir
        //    también los registros ya eliminados lógicamente.
        // --------------------------------------------------------
        $perfilesExistentes = DB::table('CC_PERFILES_TEMPERATURAS')->get();
        $mapaPeteAPtde = [];

        foreach ($perfilesExistentes as $perfil) {
            $ptdeId = DB::table('CC_PERFILES_TEMPERATURAS_DETALLES')->insertGetId([
                'PETE_ID' => $perfil->PETE_ID,
                'LOTE_ID' => $perfil->LOTE_ID,
                'PTDE_LOTE' => $perfil->PETE_LOTE,
                'PROD_ID' => $perfil->PROD_ID,
                'PTDE_FECHA' => $perfil->PETE_FECHA,
                'PTDE_HORA' => $perfil->PETE_HORA,
                'PTDE_CANTIDAD_MUESTRAS' => $perfil->PETE_CANTIDAD_MUESTRAS,
                'PTDE_TEMP_OBJETIVO' => $perfil->PETE_TEMP_OBJETIVO,
                'PTDE_TEMP_AMBIENTE' => $perfil->PETE_TEMP_AMBIENTE,
                'PTDE_PROMEDIO' => $perfil->PETE_PROMEDIO,
                'PTDE_RESPONSABLE' => $perfil->PETE_RESPONSABLE,
                'PTDE_CREADOPOR' => $perfil->PETE_CREADOPOR,
                'PTDE_FECHACREADO' => $perfil->PETE_FECHACREADO,
                'PTDE_MODIFICADOPOR' => $perfil->PETE_MODIFICADOPOR,
                'PTDE_FECHAMODIFICADO' => $perfil->PETE_FECHAMODIFICADO,
                'PTDE_ELIMINADOPOR' => $perfil->PETE_ELIMINADOPOR,
                'PTDE_FECHAELIMINADO' => $perfil->PETE_FECHAELIMINADO,
            ], 'PTDE_ID');

            $mapaPeteAPtde[$perfil->PETE_ID] = $ptdeId;
        }

        // --------------------------------------------------------
        // 3) Reubicar las muestras de temperatura (T1...T10): ahora
        //    pertenecen a la línea de detalle (PTDE_ID), no
        //    directamente al encabezado.
        // --------------------------------------------------------
        Schema::table('CC_MUESTRAS_TEMPERATURAS', function (Blueprint $table) {
            $table->foreignId('PTDE_ID')
                ->nullable()
                ->after('PETE_ID')
                ->constrained('CC_PERFILES_TEMPERATURAS_DETALLES', 'PTDE_ID')
                ->comment('Línea de detalle del Perfil de Temperatura asociada.');
        });

        foreach ($mapaPeteAPtde as $peteIdViejo => $ptdeIdNuevo) {
            DB::table('CC_MUESTRAS_TEMPERATURAS')
                ->where('PETE_ID', $peteIdViejo)
                ->update(['PTDE_ID' => $ptdeIdNuevo]);
        }

        DB::statement('ALTER TABLE "CC_MUESTRAS_TEMPERATURAS" ALTER COLUMN "PTDE_ID" SET NOT NULL');

        Schema::table('CC_MUESTRAS_TEMPERATURAS', function (Blueprint $table) {
            $table->dropConstrainedForeignId('PETE_ID');
        });

        // --------------------------------------------------------
        // 4) El encabezado ya no guarda los datos de una sola línea:
        //    solo lo que aplica a todo el perfil. Lo demás ya quedó
        //    copiado en CC_PERFILES_TEMPERATURAS_DETALLES arriba.
        // --------------------------------------------------------
        Schema::table('CC_PERFILES_TEMPERATURAS', function (Blueprint $table) {
            $table->dropConstrainedForeignId('LOTE_ID');
            $table->dropConstrainedForeignId('PROD_ID');
            $table->dropColumn([
                'PETE_LOTE',
                'PETE_FECHA',
                'PETE_HORA',
                'PETE_CANTIDAD_MUESTRAS',
                'PETE_TEMP_OBJETIVO',
                'PETE_TEMP_AMBIENTE',
                'PETE_PROMEDIO',
                'PETE_RESPONSABLE',
            ]);
        });
    }

    /**
     * No se provee un "down" automático: reunir de nuevo varias líneas
     * de un mismo Perfil en un solo registro plano perdería información
     * (solo cabría 1 línea por Perfil). Restaurar desde backup si hace
     * falta revertir.
     */
    public function down()
    {
        throw new RuntimeException(
            'Esta migración no se puede revertir automáticamente (perdería información de perfiles con varias líneas). Restaurar desde backup si es necesario.'
        );
    }
};
