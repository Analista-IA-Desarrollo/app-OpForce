<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('APUNTAMIENTOS', function (Blueprint $table) {
            $table->foreignId('PRFA_ID')->nullable()
                ->comment('Prefactura a la que pertenece el apuntamiento.')
                ->constrained('PREFACTURAS', 'PRFA_ID');

            // Eliminar relación a PREFACTURAS_LOTES
            $table->dropForeign(['PFLO_ID']);
            $table->unsignedBigInteger('PFLO_ID')->nullable()
                ->comment('Lote de prefacturación. Deprecado ya que se manejará directo con la prefactura.')
                ->change();
        });

        DB::statement('
            WITH apuntamientos_para_actualizar AS (
                SELECT DISTINCT ap."APUN_ID", pfa."PRFA_ID"
                FROM "APUNTAMIENTOS" ap
                INNER JOIN "ORDENESRECURSOS" orre ON orre."ORRE_ID" = ap."ORRE_ID"
                INNER JOIN "ORDENESSERVICIOS" orse ON orse."ORSE_ID" = orre."ORSE_ID"
                INNER JOIN "TARIFAS" tar ON tar."TARI_ID" = orre."TARI_ID"
                INNER JOIN "CLIENTES" cli ON cli."CLIE_ID" = tar."CLIE_ID"
                LEFT JOIN "CLIENTESCONTRATOS" clc ON clc."CLCO_ID" = orse."CLCO_ID"
                INNER JOIN "PREFACTURAS_LOTES" pfl ON pfl."PFLO_ID" = ap."PFLO_ID"
                INNER JOIN "PREFACTURAS" pfa ON pfa."PFLO_ID" = pfl."PFLO_ID"
                    AND pfa."CLIE_ID" = orse."CLIE_ID"
                    AND (pfa."CLCO_ID" = orse."CLCO_ID" OR (pfa."CLCO_ID" IS NULL AND orse."CLCO_ID" IS NULL))
                WHERE pfl."PFLO_ID" IS NOT NULL
                    AND ap."PFLO_ID" IS NOT NULL
                    AND ap."APUN_ID" IN (
                        SELECT ap_inner."APUN_ID"
                        FROM "APUNTAMIENTOS" ap_inner
                        INNER JOIN "ORDENESRECURSOS" orre_inner ON orre_inner."ORRE_ID" = ap_inner."ORRE_ID"
                        INNER JOIN "ORDENESSERVICIOS" orse_inner ON orse_inner."ORSE_ID" = orre_inner."ORSE_ID"
                        INNER JOIN "PREFACTURAS_LOTES" pfl_inner ON pfl_inner."PFLO_ID" = ap_inner."PFLO_ID"
                        INNER JOIN "PREFACTURAS" pfa_inner ON pfa_inner."PFLO_ID" = pfl_inner."PFLO_ID"
                            AND pfa_inner."CLIE_ID" = orse_inner."CLIE_ID"
                            AND (pfa_inner."CLCO_ID" = orse_inner."CLCO_ID" OR (pfa_inner."CLCO_ID" IS NULL AND orse_inner."CLCO_ID" IS NULL))
                        WHERE ap_inner."PFLO_ID" IS NOT NULL
                            AND pfl_inner."PFLO_FECHAELIMINADO" IS NULL
                            AND pfa_inner."PRFA_FECHAELIMINADO" IS NULL
                        GROUP BY ap_inner."APUN_ID"
                        HAVING COUNT(DISTINCT pfa_inner."PRFA_ID") = 1
                    )
            )
            UPDATE "APUNTAMIENTOS" 
            SET "PRFA_ID" = apa."PRFA_ID"
            FROM apuntamientos_para_actualizar apa
            WHERE "APUNTAMIENTOS"."APUN_ID" = apa."APUN_ID"
                AND "APUNTAMIENTOS"."PRFA_ID" IS NULL
        ');

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('APUNTAMIENTOS', function (Blueprint $table) {
            $table->dropForeign(['PRFA_ID']);
            $table->dropColumn('PRFA_ID');

            // Restaurar FK original
            $table->unsignedBigInteger('PFLO_ID')->nullable()
                ->comment('Lote de prefacturación.')
                ->change();
            $table->foreign('PFLO_ID')
                ->references('PFLO_ID')
                ->on('PREFACTURAS_LOTES');
        });
    }
};
