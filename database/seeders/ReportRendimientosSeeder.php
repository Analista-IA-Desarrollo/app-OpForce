<?php

namespace Database\Seeders;

use App\Nucleo\Backend\Modelos\Report;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class ReportRendimientosSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roles = $this->getRolesId(['admin', 'owner', 'coordagricola', 'superagricola']);

        $rows = [
            ['REPO_CONTROLLER' => 'RptRendimientosController@detailApuntamientos', 'roles' => $roles, 'REPO_TAG' => 'RENDIMIENTOS', 'REPO_NAME' => 'detailApuntamientos', 'REPO_TITLE' => '200 - LISTADO DE APUNTAMIENTOS', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
            ['REPO_CONTROLLER' => 'RptRendimientosController@avanceOrdenesServicio', 'roles' => $roles, 'REPO_TAG' => 'RENDIMIENTOS', 'REPO_NAME' => 'avanceOrdenesServicio', 'REPO_TITLE' => '201 - AVANCE EN ORDENES DE SERVICIO', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
            ['REPO_CONTROLLER' => 'RptRendimientosController@indicadorEficiencia', 'roles' => $roles, 'REPO_TAG' => 'RENDIMIENTOS', 'REPO_NAME' => 'indicadorEficiencia', 'REPO_TITLE' => '203 - INDICADOR DE EFICIENCIA', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
            ['REPO_CONTROLLER' => 'RptRendimientosController@indicadorEficienciaEmpleado', 'roles' => $roles, 'REPO_TAG' => 'RENDIMIENTOS', 'REPO_NAME' => 'indicadorEficienciaEmpleado', 'REPO_TITLE' => '204 - INDICADOR DE EFICIENCIA POR EMPLEADO / PROVEEDOR', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
        ];

        foreach ($rows as $row) {
            $model = Report::firstOrCreate(Arr::except($row, ['roles']));
            $model->roles()->sync($row['roles'], true);
        }
    }
}
