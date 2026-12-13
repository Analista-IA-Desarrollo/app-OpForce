<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * INDEGA · WMS fase 1: ubicaciones, productos, stock y kardex (Documentos/WMS-FASE1.md de la app original,
 * aprobado el 10 dic 2026). Lo que ya existía se reutiliza:
 *
 *   IDG_MAESTRO_PRODUCTOS (+ columnas)  el mismo maestro del plan por capas es el maestro del WMS: unidades por
 *                                       caja y estiba dan las conversiones; se agregan EAN, lote, vencimiento y activo
 *   IDG_UBICACIONES                     posiciones de la bodega (AREA-PASILLO-NIVEL-POSICION) con QR «UBI:<código>»;
 *                                       una ubicación puede apuntar a la familia de trabajo que surte
 *   IDG_STOCK                           saldo por ubicación + SKU + lote, siempre en unidades; en 0 se borra
 *   IDG_KARDEX                          movimientos de inventario: solo se agregan (la base no deja editarlos ni borrarlos)
 *
 * El stock solo cambia por un movimiento, en la misma transacción. El módulo «Inventario» de OpForce es otro
 * (dotación y consumibles internos) y no se toca.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::table('IDG_MAESTRO_PRODUCTOS', function (Blueprint $t) {
            $t->jsonb('MAPM_EAN')->nullable()->comment('Códigos de barras (EAN-13/DUN-14) del producto o su caja.');
            $t->boolean('MAPM_MANEJALOTE')->default(false);
            $t->boolean('MAPM_MANEJAVENCE')->default(false);
            $t->boolean('MAPM_ACTIVO')->default(true)->comment('Un producto con stock no se puede desactivar.');
        });

        Schema::create('IDG_UBICACIONES', function (Blueprint $t) {
            $t->increments('UBIC_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('UBIC_CODIGO', 43)->comment('AREA-PASILLO-NIVEL-POSICION, ej. T1-A-N2-03. QR de la etiqueta: UBI:<código>.');
            $t->string('UBIC_AREA', 10);
            $t->string('UBIC_PASILLO', 10)->nullable();
            $t->string('UBIC_NIVEL', 10)->nullable();
            $t->string('UBIC_POSICION', 10)->nullable();
            $t->string('UBIC_TIPO', 12)->default('reserva')->comment('picking|reserva|piso|recepcion|despacho|averias');
            $t->string('UBIC_ESTADO', 10)->default('activa')->comment('activa|bloqueada|inactiva (inactiva solo sin stock).');
            $t->unsignedSmallInteger('UBIC_CAPACIDAD')->nullable()->comment('Pallets que caben (informativo).');
            $t->string('UBIC_SKUFIJO', 30)->nullable()->comment('Picking con producto fijo.');
            $t->unsignedInteger('FAMI_ID')->nullable()->comment('Familia de trabajo que surte esta ubicación.');
            $this->setTraza($t, 'UBIC');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('FAMI_ID')->references('FAMI_ID')->on('IDG_FAMILIAS')->nullOnDelete();
            $t->index(['BODE_ID', 'UBIC_AREA', 'UBIC_CODIGO']);
        });
        DB::statement('CREATE UNIQUE INDEX idg_ubicaciones_codigo_unico ON "IDG_UBICACIONES" ("BODE_ID", "UBIC_CODIGO") WHERE "UBIC_FECHAELIMINADO" IS NULL');
        $this->setComment('IDG_UBICACIONES', 'IDG_UBICACIONES: posiciones físicas de la bodega (WMS) con su tipo, estado y QR');

        Schema::create('IDG_KARDEX', function (Blueprint $t) {
            $t->bigIncrements('KARD_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('KARD_TIPO', 16)->comment('carga_inicial|ajuste_entrada|ajuste_salida|traslado|bloqueo|desbloqueo');
            $t->string('KARD_SKU', 30);
            $t->string('KARD_LOTE', 60)->nullable();
            $t->date('KARD_VENCE')->nullable();
            $t->unsignedBigInteger('KARD_CANTIDAD')->comment('Unidades, siempre > 0: el signo lo dan desde/hacia. En bloqueo/desbloqueo desde = hacia.');
            $t->string('KARD_DESDE', 43)->nullable()->comment('Código de la ubicación de origen (null en entradas).');
            $t->string('KARD_HACIA', 43)->nullable()->comment('Código de la ubicación de destino (null en salidas).');
            $t->unsignedBigInteger('KARD_SALDODESDE')->nullable();
            $t->unsignedBigInteger('KARD_SALDOHACIA')->nullable();
            $t->string('KARD_MOTIVO', 200)->nullable()->comment('Obligatorio en ajustes, bloqueos y desbloqueos.');
            $t->string('KARD_DOCREF', 80)->nullable()->comment('Documento que lo originó (carga inicial…).');
            $t->string('KARD_CLAVE', 120)->comment('Clave de idempotencia: el mismo valor dos veces es el mismo movimiento.');
            $t->unsignedInteger('USER_ID')->nullable();
            $t->string('KARD_ACTOR', 150);
            $t->timestamp('KARD_FECHA', 3);
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->unique(['BODE_ID', 'KARD_CLAVE']);
            $t->index(['BODE_ID', 'KARD_FECHA']);
            $t->index(['BODE_ID', 'KARD_SKU', 'KARD_FECHA']);
            $t->index(['BODE_ID', 'KARD_DESDE', 'KARD_FECHA']);
            $t->index(['BODE_ID', 'KARD_HACIA', 'KARD_FECHA']);
        });
        $this->setComment('IDG_KARDEX', 'IDG_KARDEX: movimientos de inventario del WMS; solo se agregan, nunca se editan ni se borran');
        // Solo se agrega: ni el administrador puede editar o borrar un movimiento.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION idg_kardex_solo_agregar() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'IDG_KARDEX es de solo agregar: los movimientos no se editan ni se borran';
            END;
            $$ LANGUAGE plpgsql;
            CREATE TRIGGER idg_kardex_solo_agregar BEFORE UPDATE OR DELETE ON "IDG_KARDEX"
                FOR EACH ROW EXECUTE FUNCTION idg_kardex_solo_agregar();
            SQL);

        Schema::create('IDG_STOCK', function (Blueprint $t) {
            $t->bigIncrements('STOC_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('UBIC_ID');
            $t->string('STOC_SKU', 30);
            $t->string('STOC_LOTE', 60)->default('')->comment('Vacío = sin lote.');
            $t->date('STOC_VENCE')->nullable();
            $t->unsignedBigInteger('STOC_CANTIDAD')->comment('Unidades (> 0; un saldo en 0 se borra).');
            $t->string('STOC_ESTADO', 12)->default('disponible')->comment('disponible|bloqueado');
            $t->unsignedBigInteger('KARD_ID')->comment('Último movimiento que tocó este saldo.');
            $t->timestamp('STOC_FECHAMODIFICADO', 3);
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('UBIC_ID')->references('UBIC_ID')->on('IDG_UBICACIONES');
            $t->foreign('KARD_ID')->references('KARD_ID')->on('IDG_KARDEX');
            $t->unique(['UBIC_ID', 'STOC_SKU', 'STOC_LOTE']);
            $t->index(['BODE_ID', 'STOC_SKU']);
        });
        $this->setComment('IDG_STOCK', 'IDG_STOCK: saldo por ubicación, SKU y lote (unidades); solo cambia con un movimiento de IDG_KARDEX');

        $this->crearPermisos([
            'indega-inventario' => 'INDEGA: inventario WMS — maestros de ubicaciones y productos, carga inicial y ajustes',
        ], [
            'owner' => ['indega-inventario'],
            'admin' => ['indega-inventario'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('IDG_STOCK');
        DB::unprepared('DROP TRIGGER IF EXISTS idg_kardex_solo_agregar ON "IDG_KARDEX"; DROP FUNCTION IF EXISTS idg_kardex_solo_agregar();');
        Schema::dropIfExists('IDG_KARDEX');
        Schema::dropIfExists('IDG_UBICACIONES');
        Schema::table('IDG_MAESTRO_PRODUCTOS', fn (Blueprint $t) => $t->dropColumn(['MAPM_EAN', 'MAPM_MANEJALOTE', 'MAPM_MANEJAVENCE', 'MAPM_ACTIVO']));

        $ids = DB::table('permissions')->where('name', 'indega-inventario')->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
