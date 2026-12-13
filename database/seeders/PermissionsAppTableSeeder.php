<?php

namespace Database\Seeders;

use App\Models\Permission;

class PermissionsAppTableSeeder extends PermissionsSeederBase
{
    /*
     * Permisos del negocio. Agregue aquí los permisos necesarios para el aplicativo.
     *
    */
    public function run()
    {
        parent::run();

        $reportes = Permission::where('name', 'reportes')->first();
        $this->rolAdmin->givePermissionTo($reportes);
        $this->rolGestHum->givePermissionTo($reportes);
        $this->rolSuperLogistico->givePermissionTo($reportes);
        $this->rolCoorLogistico->givePermissionTo($reportes);

        $this->createPermissions(Grupo::class, 'grupos', null, true);
        $this->createPermissions(Turno::class, 'turnos', null, true);
        $this->createPermissions(Gerencia::class, 'gerencias', null, true);
        $this->createPermissions(Periodo::class, 'periodos', null, true);
        $this->createPermissions(PeriodoNomina::class, 'periodosnominas', null, true);

        $this->createPermissions(AsistenciaEmpleado::class, 'registro de asistencias', null, true, [
            'cooroper' => ['create'],
            'superoper' => ['create'],
        ]);

        $this->createPermissions(Tercero::class, 'terceros');
        $appDashboardOper = Permission::create([
            'name' => 'app-dashboard-logistico',
            'display_name' => 'Dashboard Operaciones Logísticas',
            'description' => 'Muestra panel con KPIs y reportes gráficos.',
        ]);
        $this->rolSuperLogistico->givePermissionTo([$appDashboardOper]);
        $this->rolCoorLogistico->givePermissionTo([$appDashboardOper]);

        $appDashboardEmpleado = Permission::create([
            'name' => 'app-dashboard-employee',
            'display_name' => 'Dashboard Empleados',
            'description' => 'Muestra menú de opciones para autogestión del empleado.',
        ]);
        $this->rolEmpleado->givePermissionTo([$appDashboardEmpleado]);
    }
}
