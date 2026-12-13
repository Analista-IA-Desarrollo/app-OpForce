<?php

use App\Modulos\Transporte\Backend\Servicios\CargueT2\CargueT2Servicio;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cargue T2 (como en Indega, Documentos/CARGUE-T2.md): configuración base, día e historial.
 * Las rutas del día siguen en TRANSPORTES_SECUNDARIOS (Dashboard T2 e indicadores no cambian); se les agrega
 * el andén del día (id estable), el # dentro del andén y quién marcó ingreso/salida.
 * Los días que ya existían se pasan tal cual: andenes en orden alfabético (como Tools) y # por orden de carga.
 * La configuración base inicial es el tablero del día más reciente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('T2_CONFIGURACION', function (Blueprint $t) {
            $t->increments('T2CO_ID');
            $t->json('T2CO_ANDENES')->nullable();
            $t->json('T2CO_RUTAS')->nullable();
            $t->integer('T2CO_VERSION')->default(0);
            $t->string('T2CO_ORIGEN', 10)->nullable()->comment('excel | editor | dia');
            $t->json('T2CO_OPCIONES')->nullable();
            $t->string('T2CO_ACTUALIZADOPOR', 100)->nullable();
            $t->timestamp('T2CO_FECHAACTUALIZADO')->nullable();
        });
        Schema::create('T2_DIAS', function (Blueprint $t) {
            $t->increments('T2DI_ID');
            $t->date('T2DI_FECHA')->unique();
            $t->json('T2DI_ANDENES')->nullable()->comment('[{id, nombre, orden}]');
            $t->integer('T2DI_VERSION')->default(1);
            $t->integer('T2DI_BASADOENVERSION')->nullable();
            $t->string('T2DI_CREADOPOR', 100)->nullable();
            $t->timestamp('T2DI_FECHACREADO')->nullable();
            $t->string('T2DI_ACTUALIZADOPOR', 100)->nullable();
            $t->timestamp('T2DI_FECHAACTUALIZADO')->nullable();
        });
        Schema::create('T2_HISTORIAL', function (Blueprint $t) {
            $t->increments('T2HI_ID');
            $t->date('T2HI_FECHA')->index();
            $t->timestamp('T2HI_AT');
            $t->unsignedBigInteger('USER_ID')->nullable();
            $t->string('T2HI_NOMBRE', 100)->nullable();
            $t->string('T2HI_ACCION', 20);
            $t->text('T2HI_DETALLE')->nullable();
            $t->string('T2HI_RUTA', 20)->nullable();
        });
        Schema::table('TRANSPORTES_SECUNDARIOS', function (Blueprint $t) {
            $t->string('TRSE_ANDENID', 20)->nullable()->comment('Andén del día (id estable del Cargue T2)');
            $t->integer('TRSE_ORDEN')->nullable()->comment('# de la ruta dentro del andén (orden de salida)');
            $t->string('TRSE_INICIOPOR', 100)->nullable();
            $t->string('TRSE_FINPOR', 100)->nullable();
        });

        // Días existentes → formato nuevo
        $fechas = DB::table('TRANSPORTES_SECUNDARIOS')->select('TRSE_FECHA_CARGUE')->distinct()->orderBy('TRSE_FECHA_CARGUE')->pluck('TRSE_FECHA_CARGUE');
        $ultimo = null;
        foreach ($fechas as $fecha) {
            $fecha = substr((string) $fecha, 0, 10);
            $filas = DB::table('TRANSPORTES_SECUNDARIOS')->where('TRSE_FECHA_CARGUE', $fecha)->orderBy('TRSE_ID')->get();
            // uniqueStrict: con unique() «01» y «1» contaban como el mismo andén y uno quedaba sin id.
            $nombres = $filas->map(fn ($f) => (string) (mb_substr(T2::limpio($f->TRSE_ANDEN), 0, 10) ?: 'ANDEN'))->uniqueStrict()->sort()->values();
            $andenes = [];
            foreach ($nombres as $n) {
                $andenes[] = ['id' => CargueT2Servicio::idNuevoAnden($n, array_column($andenes, 'id')), 'nombre' => $n, 'orden' => count($andenes) + 1];
            }
            $idDe = array_column($andenes, 'id', 'nombre');
            $orden = [];
            $rutas = array_fill_keys(array_column($andenes, 'id'), []);
            foreach ($filas as $f) {
                $id = $idDe[mb_substr(T2::limpio($f->TRSE_ANDEN), 0, 10) ?: 'ANDEN'];
                $orden[$id] = ($orden[$id] ?? 0) + 1;
                DB::table('TRANSPORTES_SECUNDARIOS')->where('TRSE_ID', $f->TRSE_ID)->update(['TRSE_ANDENID' => $id, 'TRSE_ORDEN' => $orden[$id]]);
                if (! $f->TRSE_FECHAELIMINADO) {
                    $rutas[$id][] = $f->TRSE_RUTA;
                }
            }
            DB::table('T2_DIAS')->insert([
                'T2DI_FECHA' => $fecha, 'T2DI_ANDENES' => json_encode($andenes, JSON_UNESCAPED_UNICODE), 'T2DI_VERSION' => 1,
                'T2DI_CREADOPOR' => 'SYSTEM', 'T2DI_FECHACREADO' => now(), 'T2DI_ACTUALIZADOPOR' => 'SYSTEM', 'T2DI_FECHAACTUALIZADO' => now(),
            ]);
            $ultimo = ['andenes' => $andenes, 'rutas' => $rutas];
        }
        DB::table('T2_CONFIGURACION')->insert([
            'T2CO_ANDENES' => json_encode($ultimo['andenes'] ?? [], JSON_UNESCAPED_UNICODE),
            'T2CO_RUTAS' => json_encode((object) ($ultimo['rutas'] ?? []), JSON_UNESCAPED_UNICODE),
            'T2CO_VERSION' => $ultimo ? 1 : 0, 'T2CO_ORIGEN' => 'dia',
            'T2CO_OPCIONES' => json_encode(CargueT2Servicio::OPCIONES_DEFECTO),
            'T2CO_ACTUALIZADOPOR' => 'SYSTEM', 'T2CO_FECHAACTUALIZADO' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('TRANSPORTES_SECUNDARIOS', function (Blueprint $t) {
            $t->dropColumn(['TRSE_ANDENID', 'TRSE_ORDEN', 'TRSE_INICIOPOR', 'TRSE_FINPOR']);
        });
        Schema::dropIfExists('T2_HISTORIAL');
        Schema::dropIfExists('T2_DIAS');
        Schema::dropIfExists('T2_CONFIGURACION');
    }
};
