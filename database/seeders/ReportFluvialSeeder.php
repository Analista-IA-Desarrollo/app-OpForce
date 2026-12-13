<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Nucleo\Backend\Modelos\Report;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class ReportFluvialSeeder extends Seeder
{
    private $rolOwner;

    private $rolAdmin;

    private $rolSuperLogistico;

    private $rolCoorLogistico;

    private $rolFluvialCliente;

    protected function getRoles()
    {
        $this->rolOwner = Role::where('name', 'owner')->first()->id;
        $this->rolAdmin = Role::where('name', 'admin')->first()->id;
        $this->rolSuperLogistico = Role::where('name', 'superlogistico')->first()->id;
        $this->rolCoorLogistico = Role::where('name', 'coordlogistico')->first()->id;
    }

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->getRoles();

        $rows = [
            ['REPO_CONTROLLER' => 'RptFluvialController@detailTiemposFluviales', 'roles' => [$this->rolAdmin, $this->rolOwner, $this->rolSuperLogistico, $this->rolCoorLogistico], 'REPO_TAG' => 'FLUVIAL', 'REPO_NAME' => 'detailTiemposFluviales', 'REPO_TITLE' => '300 - LISTADO DE TIEMPOS FLUVIALES', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
            ['REPO_CONTROLLER' => 'RptFluvialController@detailIndisponibilidadesFluviales', 'roles' => [$this->rolAdmin, $this->rolOwner, $this->rolSuperLogistico, $this->rolCoorLogistico], 'REPO_TAG' => 'FLUVIAL', 'REPO_NAME' => 'detailIndisponibilidadesFluviales', 'REPO_TITLE' => '301 - LISTADO DE INDISPONIBILIDADES', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
            ['REPO_CONTROLLER' => 'RptFluvialController@summaryTiemposFluviales', 'roles' => [$this->rolAdmin, $this->rolOwner, $this->rolSuperLogistico, $this->rolCoorLogistico], 'REPO_TAG' => 'FLUVIAL', 'REPO_NAME' => 'summaryTiemposFluviales', 'REPO_TITLE' => '302 - RESUMEN DE TIEMPOS FLUVIALES', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
        ];

        foreach ($rows as $row) {
            $model = Report::create(Arr::except($row, ['roles']));
            $model->roles()->sync($row['roles'], true);
        }

        $appDashboardFluvial = Permission::firstOrCreate([
            'name' => 'app-dashboard-fluvial',
            'display_name' => 'Dashboard Fluvial',
            'description' => 'Muestra panel con KPIs para el Transporte Fluvial.',
        ]);

        $this->rolFluvialCliente = Role::firstOrCreate([
            'name' => 'cliente-fluvial',
            'display_name' => 'Cliente Operación Fluvial',
            'description' => 'Rol definido para poder ver la operación fluvial desde un contexto del cliente',
        ]);

        $this->rolFluvialCliente->givePermissionTo([$appDashboardFluvial]);
    }
}
