<?php

namespace Database\Seeders;

use App\Models\Selector;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class SelectoresSeeder extends Seeder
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
        $perm = $this->createPermissions(
            Selector::class,
            'Selectores',
            'Permite crear selectores y sus respectivas opciones. Esta opción no permitá crear nuevos selectores pero si editar los existentes y agregar nuevas opciones.',
            true
        )['index'];

        // Menus
        $menuFather = $this->findMenu('Admin');

        $this->createMenu([
            'MENU_LABEL' => 'Selectores',
            'MENU_URL' => 'app/selectores',
            'MENU_ICON' => 'fas fa-list-ol',
            'MENU_ORDER' => 9,
        ], $menuFather, $perm);
    }
}
