<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Nucleo\Backend\Modelos\Report;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class ReportesTableSeeder extends Seeder
{
    private $rolOwner;

    private $rolAdmin;

    private $rolGestHum;

    private $rolEjecutivo;

    private $rolSuperLogistico;

    private $rolCoorLogistico;

    private $rolEmpleado;

    protected function getRoles()
    {
        $this->rolOwner = Role::where('name', 'owner')->first()->id;
        $this->rolAdmin = Role::where('name', 'admin')->first()->id;
        $this->rolGestHum = Role::where('name', 'gesthum')->first()->id;
        $this->rolEjecutivo = Role::where('name', 'ejecutivo')->first()->id;
        $this->rolSuperLogistico = Role::where('name', 'superlogistico')->first()->id;
        $this->rolCoorLogistico = Role::where('name', 'coordlogistico')->first()->id;
        $this->rolSelecc = Role::where('name', 'seleccion')->first()->id;
        $this->rolSST = Role::where('name', 'sst')->first()->id;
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
            ['REPO_CONTROLLER' => 'RptAuditoriasController@logsAuditorias', 'roles' => [$this->rolAdmin, $this->rolOwner], 'REPO_TAG' => 'LOGS', 'REPO_NAME' => 'LogsAuditorias', 'REPO_TITLE' => '900 - LOGS DE AUDITORÍA', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
            ['REPO_CONTROLLER' => 'RptTiemposServiciosController@tiemposServicios', 'roles' => [$this->rolAdmin, $this->rolOwner], 'REPO_TAG' => 'LOGS', 'REPO_NAME' => 'TiemposServicios', 'REPO_TITLE' => '100 - LISTADO DE TIEMPOS DE SERVICIO O.L', 'REPO_CHART_COLUMN' => 'TISE_TURNO', 'REPO_FILTERREQUIRED' => true],
        ];

        foreach ($rows as $row) {
            $model = Report::create(Arr::except($row, ['roles']));
            $model->roles()->sync($row['roles'], true);
        }
    }
}
