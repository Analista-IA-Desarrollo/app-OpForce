<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class MenuTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $orderMenuLeft = 0;
        $orderMenuTop = 0;

        $orderItem = 0;
        $parent = Menu::create([
            'MENU_LABEL' => 'Admin',
            'MENU_ICON' => 'fas fa-cogs',
            'MENU_ORDER' => $orderMenuLeft++,
        ]);
        $orderItem2 = 0;
        $parent2 = Menu::create([
            'MENU_LABEL' => 'Usuarios y roles',
            'MENU_ICON' => 'fas fa-user-circle',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
        ]);
        Menu::create([
            'MENU_LABEL' => 'Usuarios',
            'MENU_URL' => 'auth/usuarios',
            'MENU_ICON' => 'fas fa-user',
            'MENU_PARENT' => $parent2->MENU_ID,
            'MENU_ORDER' => $orderItem2++,
            'PERM_ID' => $this->getPermission('user-index'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Roles',
            'MENU_URL' => 'auth/roles',
            'MENU_ICON' => 'fas fa-male',
            'MENU_PARENT' => $parent2->MENU_ID,
            'MENU_ORDER' => $orderItem2++,
            'PERM_ID' => $this->getPermission('role-index'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Permisos',
            'MENU_URL' => 'auth/permisos',
            'MENU_ICON' => 'fas fa-address-card',
            'MENU_PARENT' => $parent2->MENU_ID,
            'MENU_ORDER' => $orderItem2++,
            'PERM_ID' => $this->getPermission('permission-index'),
        ]);

        $orderItem2 = 0;
        $parent2 = Menu::create([
            'MENU_LABEL' => 'Geográficos',
            'MENU_ICON' => 'fas fa-globe-americas',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
        ]);
        Menu::create([
            'MENU_LABEL' => 'Países',
            'MENU_URL' => 'cnfg-geograficos/paises',
            'MENU_ICON' => 'fas fa-map-marker-alt',
            'MENU_PARENT' => $parent2->MENU_ID,
            'MENU_ORDER' => $orderItem2++,
            'PERM_ID' => $this->getPermission('pais-index'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Departamentos',
            'MENU_URL' => 'cnfg-geograficos/departamentos',
            'MENU_ICON' => 'fas fa-map-marker-alt',
            'MENU_PARENT' => $parent2->MENU_ID,
            'MENU_ORDER' => $orderItem2++,
            'PERM_ID' => $this->getPermission('departamento-index'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Ciudades',
            'MENU_URL' => 'cnfg-geograficos/ciudades',
            'MENU_ICON' => 'fas fa-map-marker-alt',
            'MENU_PARENT' => $parent2->MENU_ID,
            'MENU_ORDER' => $orderItem2++,
            'PERM_ID' => $this->getPermission('ciudad-index'),
        ]);

        Menu::create([
            'MENU_LABEL' => 'Menú',
            'MENU_URL' => 'app/menu',
            'MENU_ICON' => 'fas fa-bars',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'MENU_ENABLED' => true,
            'PERM_ID' => $this->getPermission('app-menu'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Carga másiva',
            'MENU_URL' => 'app/upload',
            'MENU_ICON' => 'fas fa-cog',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('app-upload'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Parametros del Sistema',
            'MENU_URL' => 'app/parameters',
            'MENU_ICON' => 'fas fa-bolt',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('app-parameters'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Parametros generales',
            'MENU_URL' => 'app/parametrosgenerales',
            'MENU_ICON' => 'fas fa-cog',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('app-parametrosgenerales'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Empleadores',
            'MENU_URL' => 'app/employers',
            'MENU_ICON' => 'fas fa-images',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('app-employers'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Reportes',
            'MENU_URL' => 'reportes/admin',
            'MENU_ICON' => 'fas fa-file-export',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('report-index'),
        ]);

        $orderItem = 0;
        $parent = Menu::create([
            'MENU_LABEL' => 'Organizacionales',
            'MENU_ICON' => 'fas fa-sitemap',
            'MENU_ORDER' => $orderMenuLeft++,
        ]);
        Menu::create([
            'MENU_LABEL' => 'Empleadores',
            'MENU_URL' => 'cnfg-organizacionales/empleadores',
            'MENU_ICON' => 'fas fa-user-tie',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('empleador-index'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Gerencias',
            'MENU_URL' => 'cnfg-organizacionales/gerencias',
            'MENU_ICON' => 'fas fa-arrows-alt',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('gerencia-index'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Grupos',
            'MENU_URL' => 'cnfg-organizacionales/grupos',
            'MENU_ICON' => 'fas fa-people-carry',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('grupo-index'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Turnos',
            'MENU_URL' => 'cnfg-organizacionales/turnos',
            'MENU_ICON' => 'fas fa-clock',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('turno-index'),
        ]);
        Menu::create([
            'MENU_LABEL' => 'Meses',
            'MENU_URL' => 'cnfg-organizacionales/periodos',
            'MENU_ICON' => 'fas fa-calendar-check',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('periodo-index'),
            'MENU_ENABLED' => false,
        ]);
        Menu::create([
            'MENU_LABEL' => 'Periodos de Nómina',
            'MENU_URL' => 'cnfg-organizacionales/periodosnominas',
            'MENU_ICON' => 'fas fa-calendar-plus',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('periodonomina-index'),
            'MENU_ENABLED' => false,
        ]);
        Menu::create([
            'MENU_LABEL' => 'Terceros',
            'MENU_URL' => 'cnfg-organizacionales/terceros',
            'MENU_ICON' => 'fas fas fa-male',
            'MENU_PARENT' => $parent->MENU_ID,
            'MENU_ORDER' => $orderItem++,
            'PERM_ID' => $this->getPermission('tercero-index'),
        ]);

        $orderItem = 0;
        $parent = Menu::create([
            'MENU_LABEL' => 'Agrícola',
            'MENU_ICON' => 'fab fa-pagelines',
            'MENU_ORDER' => $orderMenuLeft++,
        ]);

        $parent = Menu::create([
            'MENU_LABEL' => 'Reportes',
            'MENU_ICON' => 'fas fa-filter',
            'MENU_URL' => 'reportes',
            'MENU_ORDER' => 999,
            'PERM_ID' => $this->getPermission('reportes'),
        ]);
    }

    /**
     * Busca un permiso por nombre y retorna el id.
     *
     * @param  string  $namePermission
     * @return int $id
     */
    private function getPermission($namePermission)
    {
        $perm = Permission::where('name', $namePermission)->get()->first();
        if (! isset($perm)) {
            $this->command->error('Permiso "'.$namePermission.'" no existe.');
        }

        return $perm->id;
        // return null;
    }
}
