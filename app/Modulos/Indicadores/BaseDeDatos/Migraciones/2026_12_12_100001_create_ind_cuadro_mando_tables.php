<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Analítica · Cuadro de mando (docs/analitica/metodologia-indicadores.md).
 *
 *   IND_METAS       metas propias de la empresa por indicador (prefijo META). Sin fila = meta de referencia del catálogo.
 *   IND_DECISIONES  bitácora de decisiones tomadas desde el Cuadro de mando (prefijo DEKP): acción, responsable, plazo,
 *                   y el valor del indicador al decidir y al cerrar (ciclo PDCA: así se ve si la acción sirvió).
 *
 * Permiso nuevo: indicadores-metas (ajustar metas y registrar o cerrar decisiones). Menú: «Cuadro de mando» en el área
 * Centro de Indicadores (NAVEGACION; el mismo ítem está en config/areas.php para instalaciones nuevas).
 */
return new class extends Migration
{
    use MigrationTrait;

    private const URL = 'indicadores/cuadro';

    public function up(): void
    {
        if (! Schema::hasTable('IND_METAS')) {
            Schema::create('IND_METAS', function (Blueprint $t) {
                $t->increments('META_ID');
                $t->string('META_KPI', 40)->unique()->comment('Indicador (CatalogoKpi::CATALOGO)');
                $t->json('META_VERDE')->comment('Meta: número o [desde, hasta]');
                $t->json('META_AMARILLO')->comment('Alerta: número o [desde, hasta]');
                $this->setTraza($t, 'META');
            });
            $this->setComment('IND_METAS', 'IND_METAS: metas propias de la empresa para los indicadores del Cuadro de mando');
        }

        if (! Schema::hasTable('IND_DECISIONES')) {
            Schema::create('IND_DECISIONES', function (Blueprint $t) {
                $t->increments('DEKP_ID');
                $t->string('DEKP_KPI', 40)->comment('Indicador (CatalogoKpi::CATALOGO) o «otro»');
                $t->string('DEKP_AREA', 40)->nullable()->comment('Área de config/areas.php');
                $t->string('DEKP_PERSPECTIVA', 15)->comment('cliente|procesos|financiera|aprendizaje');
                $t->string('DEKP_NIVEL', 8)->default('semana')->comment('dia|semana|mes');
                $t->string('DEKP_INDICADOR', 150)->comment('Nombre del indicador al decidir');
                $t->decimal('DEKP_VALOR', 16, 2)->nullable()->comment('Valor del indicador al decidir');
                $t->string('DEKP_META', 40)->nullable()->comment('Meta al decidir (texto)');
                $t->string('DEKP_PERIODO', 60)->nullable()->comment('Periodo del tablero al decidir');
                $t->string('DEKP_ACCION', 500);
                $t->string('DEKP_RESPONSABLE', 120);
                $t->date('DEKP_PLAZO')->nullable();
                $t->string('DEKP_ESTADO', 10)->default('abierta')->comment('abierta|cumplida|descartada');
                $t->string('DEKP_RESULTADO', 500)->nullable()->comment('Qué pasó al cerrarla');
                $t->decimal('DEKP_VALORCIERRE', 16, 2)->nullable()->comment('Valor del indicador al cerrar');
                $t->string('DEKP_DECIDIDOPOR', 150)->nullable();
                $t->string('DEKP_CERRADOPOR', 150)->nullable();
                $t->timestamp('DEKP_CERRADOAT')->nullable();
                $this->setTraza($t, 'DEKP');
                $t->index(['DEKP_ESTADO']);
                $t->index(['DEKP_KPI']);
            });
            $this->setComment('IND_DECISIONES', 'IND_DECISIONES: bitácora de decisiones tomadas desde el Cuadro de mando');
        }

        $this->crearPermisos(
            ['indicadores-metas' => 'Analítica: ajustar las metas del Cuadro de mando y registrar o cerrar decisiones'],
            ['admin' => ['indicadores-metas'], 'ejecutivo' => ['indicadores-metas']]
        );

        $this->menu();
    }

    /** «Cuadro de mando» en el área Centro de Indicadores, después de «Tablero ejecutivo». */
    private function menu(): void
    {
        if (! Schema::hasTable('NAVEGACION')) {
            return;
        }
        $padre = DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', 'indicadores')->value('NAVE_ID');
        if (! $padre || DB::table('NAVEGACION')->where('NAVE_PADRE', $padre)->where('NAVE_URL', self::URL)->exists()) {
            return;
        }
        DB::transaction(function () use ($padre) {
            $lista = DB::table('NAVEGACION')->where('NAVE_PADRE', $padre)->orderBy('NAVE_ORDEN')->orderBy('NAVE_ID')->pluck('NAVE_URL', 'NAVE_ID')->all();
            $id = (int) DB::table('NAVEGACION')->insertGetId([
                'NAVE_TIPO' => 'opcion', 'NAVE_PADRE' => $padre, 'NAVE_ORDEN' => 0, 'NAVE_URL' => self::URL, 'NAVE_NOMBRE' => 'Cuadro de mando',
                'NAVE_ICONO' => 'fas fa-scale-balanced', 'NAVE_SECCION' => 'panel',
                'NAVE_DESCRIPCION' => 'Indicadores de todas las áreas contra su meta, qué decidir, bitácora y Excel.',
                'NAVE_DATOS' => json_encode(['extra' => true, 'can' => ['app-dashboard', 'indicadores-ver']]),
                'NAVE_ACTIVO' => true, 'NAVE_CREADOPOR' => 'SYSTEM', 'NAVE_FECHACREADO' => now(),
            ], 'NAVE_ID');
            $ids = array_keys($lista);
            $ancla = array_search('indicadores', array_map(fn ($u) => trim((string) $u, '/'), array_values($lista)), true);
            array_splice($ids, $ancla === false ? count($ids) : $ancla + 1, 0, [$id]);
            foreach ($ids as $i => $nid) {
                DB::table('NAVEGACION')->where('NAVE_ID', $nid)->update(['NAVE_ORDEN' => $i]);
            }
        });
        Cache::forget('navegacion.estructura.v1');
    }

    public function down(): void
    {
        if (Schema::hasTable('NAVEGACION')) {
            DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', self::URL)->delete();
            Cache::forget('navegacion.estructura.v1');
        }
        Schema::dropIfExists('IND_DECISIONES');
        Schema::dropIfExists('IND_METAS');
    }
};
