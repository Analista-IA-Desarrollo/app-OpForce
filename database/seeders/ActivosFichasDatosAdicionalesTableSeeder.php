<?php

namespace Database\Seeders;

use App\Modulos\Activos\Backend\Modelos\ActivoFichaDocumento;
use App\Modulos\Personal\Backend\Modelos\Documento;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class ActivosFichasDatosAdicionalesTableSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Permisos
        $permIndex = $this->createPermissions(Documento::class, 'documentos', 'Clasificación de documentos que pueden ser cargados en un modelo.')['index'];

        // Menus
        $menuFather = $this->findMenu('Organizacionales');
        $this->createMenu([
            'MENU_LABEL' => 'Documentos',
            'MENU_URL' => 'cnfg-organizacionales/documentos',
            'MENU_ICON' => 'fas fa-file-signature',
            'MENU_ORDER' => 7,
        ], $menuFather, $permIndex);

        // Datos
        $documentos = [
            ['DOCU_TIPO' => 'FACTURA COMPRA',          'DOCU_MODELO' => 'ActivoFicha'],
            ['DOCU_TIPO' => 'DOCUMENTOS LEGALES',      'DOCU_MODELO' => 'ActivoFicha'],
            ['DOCU_TIPO' => 'MANUAL',                  'DOCU_MODELO' => 'ActivoFicha'],
            ['DOCU_TIPO' => 'CARACTERISTICAS TENICAS', 'DOCU_MODELO' => 'ActivoFicha'],
            ['DOCU_TIPO' => 'FUNCIONALIDADES',         'DOCU_MODELO' => 'ActivoFicha'],        ];
        foreach ($documentos as $doc) {
            try {
                Documento::create($doc + ['DOCU_CREADOPOR' => 'seeder']);
            } catch (\Exception $e) {
                $this->command->warn(' ...'.$e->getMessage());
            }
        }

        if (config('app.env') != 'production') {
            ActivoFichaDocumento::factory()->count(20)->create();
            $this->command->info(' ...20 ActivoFichaDocumento creados');
        }
    }
}
