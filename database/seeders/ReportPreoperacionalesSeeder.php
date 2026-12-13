<?php

namespace Database\Seeders;

use App\Nucleo\Backend\Modelos\Report;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class ReportPreoperacionalesSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roles = $this->getRolesId(['admin', 'sst']);

        $rows = [
            ['REPO_CONTROLLER' => 'RptTramitesController@detailTramites', 'roles' => $roles, 'REPO_TAG' => 'SST', 'REPO_NAME' => 'detailTramites', 'REPO_TITLE' => '400 - LISTADO DETALLADO DE TRÁMITES', 'REPO_CHART_COLUMN' => 'EVENT', 'REPO_FILTERREQUIRED' => true],
        ];

        foreach ($rows as $row) {
            $model = Report::firstOrCreate(Arr::except($row, ['roles']));
            $model->roles()->sync($row['roles'], true);
        }
    }
}
