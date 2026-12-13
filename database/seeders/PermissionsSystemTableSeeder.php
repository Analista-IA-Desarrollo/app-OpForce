<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;

class PermissionsSystemTableSeeder extends PermissionsSeederBase
{
    /*
     * Permisos del sistema. NO TOCAR.
     *
    */
    public function run()
    {
        parent::run();

        $this->createPermissions(User::class, 'usuarios');
        $userPassReset = Permission::create([
            'name' => 'user-passReset',
            'display_name' => 'Cambiar contraseña a usuarios',
            'description' => 'Permite realizar cambio de contraseña a otros usuarios.',
        ]);

        $this->createPermissions(Permission::class, 'permisos');
        $this->createPermissions(Role::class, 'roles');

        $app[] = Permission::create([
            'name' => 'app-menu',
            'display_name' => 'Administrar menú',
            'description' => 'Permite crear, eliminar y ordenar el menú del sistema.',
        ]);
        $app[] = Permission::create([
            'name' => 'app-employers',
            'display_name' => 'Configurar empleadores',
            'description' => 'Permite cambiar las imágenes de cada empleador, logos y demás recursos utilizados tanto en el sistema como en las cartas generadas.',
        ]);
        $app[] = Permission::create([
            'name' => 'app-upload',
            'display_name' => 'Cargas masivas',
            'description' => '¡CUIDADO! Permite realizar cargas masivas de datos en el sistema.',
        ]);
        $app[] = Permission::firstOrCreate([
            'name' => 'app-parameters',
            'display_name' => 'Administrar parámetros',
            'description' => 'Permite crear, eliminar y ordenar los parámetros del sistema.',
        ]);
        $app[] = Permission::firstOrCreate([
            'name' => 'app-parametrosgenerales',
            'display_name' => 'Administrar parámetros generales del Sistema',
            'description' => 'Permite crear, eliminar y ordenar los parámetros generales del sistema.',
        ]);
        $app[] = Permission::create([
            'name' => 'app-trash',
            'display_name' => 'Administrar papelera',
            'description' => 'Administrar registros borrados. Permite eliminar definitivamente del sistema (No se puede recuperar información) o restaurarla.',
        ]);
        $this->rolAdmin->givePermissionTo($app);

        $appModel = Permission::firstOrCreate([
            'name' => 'app-model',
            'display_name' => 'Carga masiva de modelos',
            'description' => '¡CUIDADO! Permite realizar cargas masivas de datos en el sistema.',
        ]);
        $appDashboard = Permission::create([
            'name' => 'app-dashboard',
            'display_name' => 'Dashboard',
            'description' => 'Muestra panel con KPIs y reportes gráficos.',
        ]);
        $this->rolAdmin->givePermissionTo([$appModel, $appDashboard]);

        $this->createPermissions(Report::class, 'reportes');
        $reports = Permission::firstOrCreate([
            'name' => 'reportes',
            'display_name' => 'Reportes',
            'description' => 'Permite ejecutar reportes y exportarlos.',
        ]);
        $this->rolAdmin->givePermissionTo($reports);

        $this->createPermissions(Pais::class, 'países');
        $this->createPermissions(Departamento::class, 'departamentos');
        $this->createPermissions(Ciudad::class, 'ciudades');
        $this->createPermissions(Empleador::class, 'empleadores');
    }
}
