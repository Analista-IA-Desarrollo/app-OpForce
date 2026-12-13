<?php

namespace App\Modulos\Mantenimiento\Pruebas;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Mantenimiento\Backend\Modelos\Plan;
use App\Modulos\Mantenimiento\Backend\Modelos\Programacion;
use App\Modulos\Mantenimiento\Backend\Servicios\BibliotecaServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Base de las pruebas de Mantenimiento: base local (PostgreSQL) dentro de una transacción
 * que se deshace al terminar; los equipos se crean con datos ficticios.
 */
abstract class MantenimientoTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        LecturasServicio::$recalcular = true;
        BibliotecaServicio::sembrar();
    }

    /** Equipo de prueba con una sola rutina propia (sin biblioteca). */
    protected function equipoConPlan(array $plan, string $medidor = 'HORAS', ?float $lectura = null, array $prog = []): array
    {
        $f = EquiposServicio::crear(['nombre' => 'Equipo prueba', 'codigo' => 'TST-'.uniqid(), 'medidor' => $medidor, 'aplicar_biblioteca' => false,
            'acgr_id' => \DB::table('ACTIVOS_GRUPOS')->where('ACGR_DESCRIPCION', 'MOTORES')->value('ACGR_ID')]);
        $p = Plan::create($plan + ['ACFI_ID' => $f->ACFI_ID, 'MTPL_NOMBRE' => 'Rutina prueba', 'MTPL_TIPO' => 'PREVENTIVO', 'MTPL_ACTIVO' => true,
            'MTPL_TAREAS' => ['Tarea A', 'Tarea B'], 'MTPL_REPUESTOS' => [['descripcion' => 'Filtro', 'cantidad' => 1, 'unidad' => 'UND'], ['descripcion' => 'Aceite', 'cantidad' => 1.5, 'unidad' => 'GALON']]]);
        Programacion::create($prog + ['ACFI_ID' => $f->ACFI_ID, 'MTPL_ID' => $p->MTPL_ID, 'MTPR_ULTIMAFECHA' => now()->toDateString(), 'MTPR_ESTADO' => 'SIN DATOS']);
        if ($lectura !== null) {
            LecturasServicio::registrar($f->ACFI_ID, $lectura, now()->subDays(10), 'MANUAL');
        }

        return [$f->refresh(), $p];
    }

    protected function prog(ActivoFicha $f, Plan $p): Programacion
    {
        return Programacion::query()->where(['ACFI_ID' => $f->ACFI_ID, 'MTPL_ID' => $p->MTPL_ID])->firstOrFail();
    }
}
