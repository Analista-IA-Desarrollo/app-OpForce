<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INDEGA · escaneo del producto en el picking (función 1 del WMS). El armador escanea la caja (EAN, código de la
 * caja DUN-14 o SKU) antes de marcarla lista; en modo obligatorio (BODE_CONFIG.escaneoPicking) no puede marcar un
 * producto con EAN sin escanearlo.
 *
 *   MAPR_ESCANEADOAT   primera vez que el armador escaneó el producto correcto en esa línea
 *   MAPR_ESCANEADO     el último código correcto que leyó (EAN, DUN-14 o SKU)
 *   MAPR_ESCANEOSMAL   lecturas de otro producto en esa línea (para medir errores de picking evitados)
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::table('IDG_MARBETES_PRODUCTOS', function (Blueprint $t) {
            $t->timestamp('MAPR_ESCANEADOAT', 3)->nullable()->comment('Primera vez que se escaneó el producto correcto');
            $t->string('MAPR_ESCANEADO', 40)->nullable()->comment('Último código correcto leído (EAN, DUN-14 o SKU)');
            $t->smallInteger('MAPR_ESCANEOSMAL')->default(0)->comment('Lecturas de otro producto en esta línea');
        });
    }

    public function down(): void
    {
        Schema::table('IDG_MARBETES_PRODUCTOS', function (Blueprint $t) {
            $t->dropColumn(['MAPR_ESCANEADOAT', 'MAPR_ESCANEADO', 'MAPR_ESCANEOSMAL']);
        });
    }
};
