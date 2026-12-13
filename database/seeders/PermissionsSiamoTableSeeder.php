<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermissionsSiamoTableSeeder extends PermissionsSeederBase
{
    protected $rolClienteLogistico;

    protected $rolSuperFluvial;

    protected $rolCoorFluvial;

    protected $rolClienteFluvial;

    protected $rolSuperAgricola;

    protected $rolCoorAgricola;

    protected $rolClienteAgricola;

    /*
     * Permisos del negocio. Agregue aquí los permisos necesarios para el aplicativo.
     *
    */
    public function run()
    {
        parent::run();

        // Cambiando roles oper a logistico
        if (! isset($this->rolSuperLogistico)) {
            // Si no existe con el nombre anterior, se debe buscar con el nuevo
            $this->rolSuperLogistico = Role::where('name', 'superlogistico')->first();
            $this->rolCoorLogistico = Role::where('name', 'coordlogistico')->first();
        }

        $this->rolSuperLogistico->name = 'superlogistico';
        $this->rolSuperLogistico->display_name = 'Supervisor Operaciones Logisticas';
        $this->rolSuperLogistico->save();

        $this->rolCoorLogistico->name = 'coordlogistico';
        $this->rolCoorLogistico->display_name = 'Coordinador Operaciones Logisticas';
        $this->rolCoorLogistico->save();

        // reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Nuevos roles
        $this->rolClienteLogistico = Role::firstOrCreate([
            'name' => 'cliente-logistico',
            'display_name' => 'Cliente Operación Logística',
            'description' => 'Rol definido para poder ver la operación logística desde un contexto del cliente.',
        ]);

        $this->rolSuperFluvial = Role::firstOrCreate([
            'name' => 'superfluvial',
            'display_name' => 'Supervisor Fluvial',
            'description' => 'Rol para supervisores de operaciones fluviales.',
        ]);
        $this->rolCoorFluvial = Role::firstOrCreate([
            'name' => 'coordfluvial',
            'display_name' => 'Coordinador Fluvial',
            'description' => 'Rol para coordinadores de operaciones fluviales.',
        ]);
        if ($this->rolClienteFluvial = Role::where('name', 'fluvial-cliente')->first()) {
            $this->rolClienteFluvial->name = 'cliente-fluvial';
            $this->rolClienteFluvial->save();
        } else {
            $this->rolClienteFluvial = Role::firstOrCreate([
                'name' => 'cliente-fluvial',
                'display_name' => 'Cliente Operación Fluvial',
                'description' => 'Rol definido para poder ver la operación fluvial desde un contexto del cliente',
            ]);
        }

        $this->rolSuperAgricola = Role::firstOrCreate([
            'name' => 'superagricola',
            'display_name' => 'Supervisor Agrícola',
            'description' => 'Rol para supervisores de operaciones agrícolas.',
        ]);
        $this->rolCoorAgricola = Role::firstOrCreate([
            'name' => 'coordagricola',
            'display_name' => 'Coordinador Agrícola',
            'description' => 'Rol para coordinadores de operaciones agrícolas.',
        ]);
        $this->rolClienteAgricola = Role::firstOrCreate([
            'name' => 'cliente-agricola',
            'display_name' => 'Cliente Operación Agrícola',
            'description' => 'Rol definido para poder ver la operación agrícola desde un contexto del cliente.',
        ]);

        // Eliminar permisos
        Permission::whereIn('name', [
            'asistenciaempleado-edit',
            'asistenciaempleado-index',
            'asistenciaempleado-delete',
            'asistenciaempleado-create',
        ])->forceDelete();

        // Crear Permisos
        Permission::create([
            'name' => 'app-dashboard-agricola',
            'display_name' => 'Dashboard Operaciones Agrícolas',
            'description' => 'Muestra panel con KPIs y reportes gráficos.',
        ]);

        // Asignar permisos a roles
        $permissions = [
            'activoficha-create' => ['rolAdmin'],
            'activoficha-delete' => ['rolAdmin'],
            'activoficha-edit' => ['rolAdmin'],
            'activoficha-index' => ['rolAdmin'],
            'activogrupo-create' => ['rolAdmin'],
            'activogrupo-delete' => ['rolAdmin'],
            'activogrupo-edit' => ['rolAdmin'],
            'activogrupo-index' => ['rolAdmin'],
            'activolocacion-create' => ['rolAdmin'],
            'activolocacion-delete' => ['rolAdmin'],
            'activolocacion-edit' => ['rolAdmin'],
            'activolocacion-index' => ['rolAdmin'],
            'activotraslado-create' => ['rolAdmin'],
            'activotraslado-delete' => ['rolAdmin'],
            'activotraslado-edit' => ['rolAdmin'],
            'activotraslado-index' => ['rolAdmin'],
            'app-dashboard' => ['rolAdmin'],
            'app-dashboard-employee' => ['rolEmpleado'],
            'app-dashboard-fluvial' => ['rolSuperFluvial', 'rolCoorFluvial', 'rolClienteFluvial'],
            'app-dashboard-logistico' => ['rolSuperLogistico', 'rolCoorLogistico', 'rolClienteLogistico'],
            'app-dashboard-agricola' => ['rolSuperAgricola', 'rolCoorAgricola', 'rolClienteAgricola'],
            'app-employers' => ['rolAdmin'],
            'app-menu' => ['rolAdmin'],
            'app-model' => ['rolAdmin'],
            'app-parameters' => ['rolAdmin'],
            'app-parametrosgenerales' => ['rolAdmin'],
            'app-trash' => ['rolAdmin'],
            'app-upload' => ['rolAdmin'],
            'apuntamiento-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'apuntamiento-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'apuntamiento-edit' => ['rolAdmin', 'rolCoorAgricola'],
            'apuntamiento-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'cargo-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'cargo-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'cargo-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'cargo-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'ciudad-create' => ['rolAdmin'],
            'ciudad-delete' => ['rolAdmin'],
            'ciudad-edit' => ['rolAdmin'],
            'ciudad-index' => ['rolAdmin'],
            'clientecontrato-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'clientecontrato-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'clientecontrato-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'clientecontrato-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'cliente-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'cliente-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'cliente-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'cliente-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'departamento-create' => ['rolAdmin'],
            'departamento-delete' => ['rolAdmin'],
            'departamento-edit' => ['rolAdmin'],
            'departamento-index' => ['rolAdmin'],
            'documento-create' => ['rolAdmin'],
            'documento-delete' => ['rolAdmin'],
            'documento-edit' => ['rolAdmin'],
            'documento-index' => ['rolAdmin'],
            'empleador-create' => ['rolAdmin'],
            'empleador-delete' => ['rolAdmin'],
            'empleador-edit' => ['rolAdmin'],
            'empleador-index' => ['rolAdmin'],
            'gerencia-create' => ['rolAdmin'],
            'gerencia-delete' => ['rolAdmin'],
            'gerencia-edit' => ['rolAdmin'],
            'gerencia-index' => ['rolAdmin'],
            'grupo-create' => ['rolAdmin'],
            'grupo-delete' => ['rolAdmin'],
            'grupo-edit' => ['rolAdmin'],
            'grupo-index' => ['rolAdmin'],
            'mantenimientoinsumo-create' => ['rolAdmin'],
            'mantenimientoinsumo-delete' => ['rolAdmin'],
            'mantenimientoinsumo-edit' => ['rolAdmin'],
            'mantenimientoinsumo-index' => ['rolAdmin'],
            'ordenanotacion-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'ordenanotacion-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'ordenanotacion-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'ordenanotacion-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'ordencompra-create' => ['rolAdmin'],
            'ordencompra-delete' => ['rolAdmin'],
            'ordencompra-edit' => ['rolAdmin'],
            'ordencompra-index' => ['rolAdmin'],
            'ordenrecurso-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'ordenrecurso-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'ordenrecurso-edit' => ['rolAdmin', 'rolCoorAgricola'],
            'ordenrecurso-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'ordenservicio-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'ordenservicio-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'ordenservicio-edit' => ['rolAdmin', 'rolCoorAgricola'],
            'ordenservicio-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'ordentrabajo-create' => ['rolAdmin'],
            'ordentrabajo-delete' => ['rolAdmin'],
            'ordentrabajo-edit' => ['rolAdmin'],
            'ordentrabajo-index' => ['rolAdmin'],
            'pais-create' => ['rolAdmin'],
            'pais-delete' => ['rolAdmin'],
            'pais-edit' => ['rolAdmin'],
            'pais-index' => ['rolAdmin'],
            'periodo-create' => ['rolAdmin'],
            'periodo-delete' => ['rolAdmin'],
            'periodo-edit' => ['rolAdmin'],
            'periodo-index' => ['rolAdmin'],
            'periodonomina-create' => ['rolAdmin'],
            'periodonomina-delete' => ['rolAdmin'],
            'periodonomina-edit' => ['rolAdmin'],
            'periodonomina-index' => ['rolAdmin'],
            'permission-create' => ['rolAdmin'],
            'permission-delete' => ['rolAdmin'],
            'permission-edit' => ['rolAdmin'],
            'permission-index' => ['rolAdmin'],
            'prefactura-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'prefactura-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'prefactura-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'prefactura-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'proveedor-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'proveedor-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'proveedor-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'proveedor-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'recurso-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'recurso-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'recurso-edit' => ['rolAdmin', 'rolCoorAgricola'],
            'recurso-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'report-create' => ['rolAdmin'],
            'report-delete' => ['rolAdmin'],
            'report-edit' => ['rolAdmin'],
            'reportes' => ['rolAdmin', 'rolOwner', 'rolCoorFluvial', 'rolSuperFluvial', 'rolCoorLogistico', 'rolSuperLogistico', 'rolCoorAgricola', 'rolSuperAgricola', 'rolClienteLogistico', 'rolClienteFluvial', 'rolClienteAgricola'],
            'report-index' => ['rolAdmin'],
            'role-create' => ['rolAdmin'],
            'role-delete' => ['rolAdmin'],
            'role-edit' => ['rolAdmin'],
            'role-index' => ['rolAdmin'],
            'selector-create' => ['rolAdmin'],
            'selector-delete' => ['rolAdmin'],
            'selector-edit' => ['rolAdmin'],
            'selector-index' => ['rolAdmin'],
            'servicio-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'servicio-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'servicio-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'servicio-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'tarifa-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'tarifa-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'tarifa-edit' => ['rolAdmin', 'rolCoorAgricola'],
            'tarifa-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'tarifatercero-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'tarifatercero-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'tarifatercero-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'tarifatercero-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'tercero-create' => ['rolAdmin'],
            'tercero-delete' => ['rolAdmin'],
            'tercero-edit' => ['rolAdmin'],
            'tercero-index' => ['rolAdmin'],
            'tiempofluvial-create' => ['rolAdmin', 'rolCoorFluvial', 'rolSuperFluvial'],
            'tiempofluvial-delete' => ['rolAdmin', 'rolCoorFluvial'],
            'tiempofluvial-edit' => ['rolAdmin', 'rolCoorFluvial', 'rolSuperFluvial'],
            'tiempofluvial-index' => ['rolAdmin', 'rolCoorFluvial', 'rolSuperFluvial'],
            'tiemposervicio-create' => ['rolAdmin', 'rolCoorLogistico', 'rolSuperLogistico'],
            'tiemposervicio-delete' => ['rolAdmin', 'rolCoorLogistico'],
            'tiemposervicio-edit' => ['rolAdmin', 'rolCoorLogistico', 'rolSuperLogistico'],
            'tiemposervicio-index' => ['rolAdmin', 'rolCoorLogistico', 'rolSuperLogistico'],
            'transportesecundario-create' => ['rolAdmin', 'rolCoorFluvial', 'rolSuperFluvial'],
            'transportesecundario-delete' => ['rolAdmin', 'rolCoorFluvial'],
            'transportesecundario-edit' => ['rolAdmin', 'rolCoorFluvial', 'rolSuperFluvial'],
            'transportesecundario-index' => ['rolAdmin', 'rolCoorFluvial', 'rolSuperFluvial'],
            'turno-create' => ['rolAdmin'],
            'turno-delete' => ['rolAdmin'],
            'turno-edit' => ['rolAdmin'],
            'turno-index' => ['rolAdmin'],
            'unidadmedida-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'unidadmedida-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'unidadmedida-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'unidadmedida-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'unidadnegocio-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'unidadnegocio-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'unidadnegocio-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'unidadnegocio-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'user-create' => ['rolAdmin'],
            'user-delete' => ['rolAdmin'],
            'user-edit' => ['rolAdmin'],
            'user-index' => ['rolAdmin'],
            'user-passReset' => ['rolOwner', 'rolAdmin'],
            'zona-create' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'zona-delete' => ['rolAdmin', 'rolCoorAgricola'],
            'zona-edit' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
            'zona-index' => ['rolAdmin', 'rolCoorAgricola', 'rolSuperAgricola'],
        ];

        foreach ($permissions as $permission => $roles) {
            // Buscar permiso existente
            $permissionModel = Permission::where('name', $permission)->first();

            if ($permissionModel) {
                // Asignar permiso a roles
                foreach ($roles as $roleVar) {
                    $role = $this->{$roleVar} ?? null;
                    if ($role && ! $role->hasPermissionTo($permissionModel)) {
                        $role->givePermissionTo($permissionModel);
                    }
                }
            }
        }

        // reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
