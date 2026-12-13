<?php

use App\Modulos\Indega\Backend\Servicios\Equipos\EquiposBodegaServicio;
use App\Nucleo\Backend\Contratos\EquiposMantenimiento;
use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Los equipos de Indega pasan a ser fichas de Mantenimiento (un solo maestro de equipos):
 *
 *  - Cada equipo de IDG_EQUIPOS sin enlace se busca en Mantenimiento por su placa o código; si no está, se registra
 *    allá (tipo según su nombre: patinador, batería o, si no dice, montacargas eléctrico; se cambia en Mantenimiento).
 *  - Se quita EQUI_NOMBRE: el nombre es el de la ficha de Mantenimiento.
 *  - Celulares y escáneres no se pasan: son del Inventario TI; se retiran de la bodega (quedan con su historia).
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        if (! Schema::hasTable('IDG_EQUIPOS')) {
            return;
        }
        $mtto = app()->bound(EquiposMantenimiento::class) && Schema::hasTable('ACTIVOS_FICHAS') ? app(EquiposMantenimiento::class) : null;
        $tipos = $mtto?->tiposBodega() ?? [];
        foreach (DB::table('IDG_EQUIPOS')->whereNull('EQUI_FECHAELIMINADO')->whereNull('ACFI_ID')->get() as $e) {
            if (in_array($e->EQUI_TIPO, ['celular', 'escaner'], true)) {
                DB::table('IDG_EQUIPOS')->where('EQUI_ID', $e->EQUI_ID)->update(['EQUI_ACTIVO' => false, 'EQUI_MODIFICADOPOR' => 'SISTEMA', 'EQUI_FECHAMODIFICADO' => now()]);

                continue;
            }
            if (! $mtto) {
                continue;
            }
            $texto = mb_strtoupper($e->EQUI_NOMBRE.' '.$e->EQUI_CODIGO);
            $tipo = match (true) {
                $e->EQUI_TIPO === 'bateria' || str_contains($texto, 'BATER') => 'bateria-traccion',
                str_contains($texto, 'PATIN') || str_contains($texto, 'ESTIB') || str_contains($texto, 'TRANSPAL') => 'patinador-electrico',
                default => 'montacargas-electrico',
            };
            if (! isset($tipos[$tipo])) {
                continue;
            }
            $m = $mtto->buscar($e->EQUI_CODIGO) ?? $mtto->registrar($tipo, $e->EQUI_CODIGO, $e->EQUI_NOMBRE ? $e->EQUI_NOMBRE.' '.$e->EQUI_CODIGO : null);
            DB::table('IDG_EQUIPOS')->where('EQUI_ID', $e->EQUI_ID)->update([
                'ACFI_ID' => $m['id'], 'EQUI_TIPO' => EquiposBodegaServicio::usoEnBodega($m['tipo'] ?? $tipo),
                'EQUI_MODIFICADOPOR' => 'SISTEMA', 'EQUI_FECHAMODIFICADO' => now(),
            ]);
        }
        if (Schema::hasColumn('IDG_EQUIPOS', 'EQUI_NOMBRE')) {
            Schema::table('IDG_EQUIPOS', fn (Blueprint $t) => $t->dropColumn('EQUI_NOMBRE'));
        }
        DB::statement('COMMENT ON COLUMN "IDG_EQUIPOS"."EQUI_TIPO" IS \'Uso en la bodega según su tipo en Mantenimiento: montacargas | patinador | bateria | otro\'');
        DB::statement('COMMENT ON COLUMN "IDG_EQUIPOS"."EQUI_CODIGO" IS \'Placa o número interno con que lo conoce el piso (alias MONTACARGA en Mantenimiento)\'');
        $this->setComment('IDG_EQUIPOS', 'IDG_EQUIPOS: equipos de Mantenimiento (ACTIVOS_FICHAS) que trabajan en la bodega');
    }

    public function down(): void
    {
        if (Schema::hasTable('IDG_EQUIPOS') && ! Schema::hasColumn('IDG_EQUIPOS', 'EQUI_NOMBRE')) {
            Schema::table('IDG_EQUIPOS', fn (Blueprint $t) => $t->string('EQUI_NOMBRE', 120)->nullable());
        }
        // Las fichas creadas en Mantenimiento se dejan: tienen su plan y su historia.
    }
};
