<?php

namespace Database\Seeders;

use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteAutorizador;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class TramitesSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Permisos y menus
        $menuFather = $this->createMenu([
            'MENU_LABEL' => 'Workflows',
            'MENU_ICON' => 'fas fa-project-diagram',
            'MENU_POSITION' => 'TOP',
        ]);

        $order = 0;

        $perm = $this->createPermissions(Tramite::class, 'tramites', null, true, ['gesthum' => 'all'])['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Trámites',
            'MENU_URL' => 'workflows/tramites',
            'MENU_ICON' => 'fas fa-magic',
            'MENU_POSITION' => 'TOP',
            'MENU_ORDER' => $order++,
        ], $menuFather, $perm);

        $perm = $this->createPermissions(TramiteFase::class, 'tramitesfases', null, true, ['gesthum' => 'all'])['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Fases',
            'MENU_URL' => 'workflows/tramitesfases',
            'MENU_ICON' => 'fas fa-shoe-prints',
            'MENU_POSITION' => 'TOP',
            'MENU_ORDER' => $order++,
        ], $menuFather, $perm);

        $perm = $this->createPermissions(TramiteCampo::class, 'tramitescampos', null, true, ['gesthum' => 'all'])['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Campos',
            'MENU_URL' => 'workflows/tramitescampos',
            'MENU_ICON' => 'far fa-comment-dots',
            'MENU_POSITION' => 'TOP',
            'MENU_ORDER' => $order++,
        ], $menuFather, $perm);

        $perm = $this->createPermissions(TramiteAutorizador::class, 'tramitesautorizador', null, true)['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Autorizadores',
            'MENU_URL' => 'workflows/tramitesautorizadores',
            'MENU_ICON' => 'fas fa-person-booth',
            'MENU_POSITION' => 'TOP',
            'MENU_ORDER' => $order++,
        ], $menuFather, $perm);

        $perm = $this->createPermissions(TramiteDato::class, 'tramitesdatos', null, true, ['gesthum' => ['index']])['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Datos',
            'MENU_URL' => 'workflows/tramitesdatos',
            'MENU_ICON' => 'fas fa-database',
            'MENU_POSITION' => 'TOP',
            'MENU_ORDER' => $order++,
        ], $menuFather, $perm);

        $perm = $this->createPermissions(TramiteRadicado::class, 'tramitesradicados', null, true, ['gesthum' => 'all', 'empleado' => ['index', 'create', 'edit']], [
            'empleado' => ['index', 'create', 'edit'],
        ])['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Radicados',
            'MENU_URL' => 'workflows/tramitesradicados',
            'MENU_ICON' => 'fas fa-fist-raised',
            'MENU_POSITION' => 'TOP',
            'MENU_ORDER' => $order++,
        ], $menuFather, $perm);

        // Datos
        if (config('app.env') != 'production') {
            $this->call(TramitesIncapacidadesSeeder::class);
            $this->call(TramitesInspeccionMontacargasSeeder::class);
        }

    }
}
