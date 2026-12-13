<?php

namespace App\Nucleo\Concerns;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Selector;
use App\Models\SelectorOpcion;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;

trait SeederTrait
{
    protected function getRole($name = 'admin')
    {
        return Role::where('name', $name)->first();
    }

    protected function getRolesId($nameRoles)
    {
        return Role::whereIn('name', $nameRoles)->pluck('id');
    }

    protected function createSelector($name, $label, $options = [], $help = null): void
    {
        try {
            $sel = Selector::create([
                'SELE_NAME' => $name,
                'SELE_LABEL' => $label,
                'SELE_TEXTHELP' => $help,
            ]);

            foreach ($options as $opt) {
                SelectorOpcion::create([
                    'SEOP_VALUE' => $opt[0],
                    'SEOP_TEXT' => $opt[1],
                ] + ['SELE_ID' => $sel->SELE_ID]);
            }
        } catch (UniqueConstraintViolationException $e) {
            $this->command->warn(" ...Ya existe el select {$name}");
        } catch (\Exception $e) {
            $errorCode = $e->getCode();
            $this->command->error(" ...Error $errorCode: {$e->getMessage()}");
        }
    }

    protected function createMenu(array $menu, $parent = 0, $perm = null)
    {
        $menuFind = $this->findMenu($menu['MENU_LABEL']);
        $permId = ($perm instanceof Permission) ? $perm->getKey() : $perm;

        if (isset($parent) && ! ($parent instanceof Menu)) {
            $parent = Menu::where('MENU_LABEL', $parent)->first();
        }

        $data = $menu + [
            'MENU_PARENT' => $parent->MENU_ID ?? 0,
            'MENU_POSITION' => $parent->MENU_POSITION ?? 'LEFT',
            'PERM_ID' => $permId,
        ];

        if (isset($menuFind)) {
            $menuFind->update($data);
            $this->command->warn(' ...Menú "'.$menu['MENU_LABEL'].'" actualizado.');

            return $menuFind;
        } else {
            return Menu::create($data);
        }
    }

    protected function findMenu($label)
    {
        return Menu::where('MENU_LABEL', $label)->first();
    }

    protected function createPermissions($name, $display_name, $description = null, $attachAdmin = true, $roles = [])
    {
        $name = strtolower(last(explode('\\', basename(get_model($name)))));

        $index = Permission::where('name', $name.'-index')->first();
        if (! isset($index)) {
            $index = Permission::create([
                'name' => $name.'-index',
                'display_name' => 'Listar '.$display_name,
                'description' => $description,
            ]);
        } else {
            $this->command->warn(' ...Permiso "'.$name.'-index" ya existe.');
        }

        $create = Permission::where('name', $name.'-create')->first();
        if (! isset($create)) {
            $create = Permission::create([
                'name' => $name.'-create',
                'display_name' => 'Crear '.$display_name,
                'description' => $description,
            ]);
        } else {
            $this->command->warn(' ...Permiso "'.$name.'-create" ya existe.');
        }

        $edit = Permission::where('name', $name.'-edit')->first();
        if (! isset($edit)) {
            $edit = Permission::create([
                'name' => $name.'-edit',
                'display_name' => 'Editar '.$display_name,
                'description' => $description,
            ]);
        } else {
            $this->command->warn(' ...Permiso "'.$name.'-edit" ya existe.');
        }

        $delete = Permission::where('name', $name.'-delete')->first();
        if (! isset($delete)) {
            $delete = Permission::create([
                'name' => $name.'-delete',
                'display_name' => 'Borrar '.$display_name,
                'description' => $description,
            ]);
        } else {
            $this->command->warn(' ...Permiso "'.$name.'-delete" ya existe.');
        }

        $perm = compact('create', 'edit', 'index', 'delete');

        if ($attachAdmin) {
            $this->getRole()->givePermissionTo([$index, $create, $edit, $delete]);
        }
        if (count($roles)) {
            foreach ($roles as $rol => $p) {
                if (! ($rol instanceof Role)) {
                    $rol = $this->getRole($rol);
                }
                $rol->givePermissionTo($p == 'all' ? $perm : Arr::only($perm, $p));
            }
        }

        return $perm;
    }
}
