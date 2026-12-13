<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Nucleo\Backend\Modelos\Report;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class ReportOperativosSeeder extends Seeder
{
    private $rolOwner;

    private $rolAdmin;

    private $rolSuperLogistico;

    private $rolCoorLogistico;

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
            ['REPO_CONTROLLER' => 'RptTiemposOperativosController@tiemposRutas', 'roles' => [$this->rolAdmin, $this->rolOwner, $this->rolSuperLogistico, $this->rolCoorLogistico], 'REPO_TAG' => 'LOGS', 'REPO_NAME' => 'tiemposRutas', 'REPO_TITLE' => '101 - LISTADO DE RUTAS', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
            ['REPO_CONTROLLER' => 'RptTiemposOperativosController@tanqueos', 'roles' => [$this->rolAdmin, $this->rolOwner, $this->rolSuperLogistico, $this->rolCoorLogistico], 'REPO_TAG' => 'LOGS', 'REPO_NAME' => 'tanqueos', 'REPO_TITLE' => '102 - LISTADO DE TANQUEOS', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
        ];

        foreach ($rows as $row) {
            $model = Report::create(Arr::except($row, ['roles']));
            $model->roles()->sync($row['roles'], true);
        }

    }
}
