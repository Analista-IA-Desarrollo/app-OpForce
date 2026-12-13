<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Se retira la «Facturación logística» de INDEGA: los servicios de la bodega se cobran en la prefactura de OpForce
 * (Administrativa › Facturación › Lotes de prefactura, tabla PREFACTURAS_LINEAS). En INDEGA quedan las tarifas.
 *
 *  - Menú (NAVEGACION): clientes/indega/m/facturacion → clientes/indega/m/tarifas, «Tarifas de bodega».
 *  - Permiso indega-facturar: nueva descripción (tarifas de bodega).
 *  - IDG_PREFACTURAS se borra solo si no tiene prefacturas aprobadas ni exportadas (en las instalaciones a la fecha
 *    solo hay borradores de prueba). Si las tiene, la tabla se deja intacta para consulta.
 */
return new class extends Migration
{
    use MigrationTrait;

    private const VIEJA = 'clientes/indega/m/facturacion';

    private const NUEVA = 'clientes/indega/m/tarifas';

    public function up(): void
    {
        if (Schema::hasTable('NAVEGACION')) {
            DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->whereIn('NAVE_URL', [self::VIEJA, '/'.self::VIEJA])->update([
                'NAVE_URL' => self::NUEVA, 'NAVE_NOMBRE' => 'Tarifas de bodega',
                'NAVE_DESCRIPCION' => 'Valor de cada servicio por cliente; se cobra en la prefactura de Facturación.',
            ]);
            Cache::forget('navegacion.estructura.v1');
        }
        if (Schema::hasTable('permissions')) {
            $texto = 'INDEGA: tarifas de bodega (se cobran en la prefactura de Facturación)';
            DB::table('permissions')->where('name', 'indega-facturar')->update(['display_name' => $texto, 'description' => $texto]);
        }
        if (Schema::hasTable('IDG_PREFACTURAS') && ! DB::table('IDG_PREFACTURAS')->whereIn('IDPF_ESTADO', ['aprobada', 'exportada'])->exists()) {
            Schema::drop('IDG_PREFACTURAS');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('NAVEGACION')) {
            DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', self::NUEVA)
                ->update(['NAVE_URL' => self::VIEJA, 'NAVE_NOMBRE' => 'Facturación logística', 'NAVE_DESCRIPCION' => 'Tarifas y prefacturas por cliente.']);
            Cache::forget('navegacion.estructura.v1');
        }
        if (! Schema::hasTable('IDG_PREFACTURAS')) {
            Schema::create('IDG_PREFACTURAS', function (Blueprint $t) {
                $t->increments('IDPF_ID');
                $t->unsignedInteger('BODE_ID');
                $t->unsignedInteger('IDPF_NUMERO');
                $t->unsignedInteger('CLIE_ID')->nullable();
                $t->string('IDPF_CLIENTE', 150);
                $t->date('IDPF_DESDE');
                $t->date('IDPF_HASTA');
                $t->jsonb('IDPF_DETALLE');
                $t->jsonb('IDPF_AJUSTES')->nullable();
                $t->decimal('IDPF_SUBTOTAL', 16, 2)->default(0);
                $t->decimal('IDPF_TOTAL', 16, 2)->default(0);
                $t->decimal('IDPF_COSTO', 16, 2)->nullable();
                $t->string('IDPF_ESTADO', 10)->default('borrador');
                $t->string('IDPF_APROBADAPOR', 150)->nullable();
                $t->timestamp('IDPF_APROBADAAT', 3)->nullable();
                $this->setTraza($t, 'IDPF');
                $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
                $t->foreign('CLIE_ID')->references('CLIE_ID')->on('CLIENTES')->nullOnDelete();
                $t->unique(['BODE_ID', 'IDPF_NUMERO']);
            });
        }
    }
};
