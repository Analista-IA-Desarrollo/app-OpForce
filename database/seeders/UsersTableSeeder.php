<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class UsersTableSeeder extends Seeder
{
    private $rolOwner;

    private $rolAdmin;

    private $rolGestHum;

    private $rolGestHumAdmin;

    private $rolEmpleado;

    public function run()
    {
        $pass = 'Siamo2024*';

        // *********************************************************************

        // owner y admin pueden existir ya: los crean las migraciones de los módulos al darles permisos.
        $this->rolOwner = Role::updateOrCreate(['name' => 'owner', 'guard_name' => 'web'], [
            'display_name' => 'Project Owner',
            'description' => 'User is the owner of a given project',
        ]);
        $this->rolAdmin = Role::updateOrCreate(['name' => 'admin', 'guard_name' => 'web'], [
            'display_name' => 'Administrador',
            'description' => 'Administradores del sistema',
        ]);
        $this->rolGestHum = Role::create([
            'name' => 'gesthum',
            'display_name' => 'Gestión Humana',
            'description' => 'Rol para el personal de Gestión Humana',
        ]);
        $this->rolGestHumAdmin = Role::create([
            'name' => 'gesthum-admin',
            'display_name' => 'Administrador de Gestión Humana',
            'description' => 'Rol para el administrador de Gestión Humana',
        ]);
        $this->rolEmpleado = Role::create([
            'name' => 'empleado',
            'display_name' => 'Empleado',
            'description' => 'Rol definido para los servicios que se ofertan a los empleados',
        ]);
        $rolSuperOper = Role::create([
            'name' => 'superoper',
            'display_name' => 'Supervisor Operaciones',
            'description' => 'Rol para supervisores de operaciones',
        ]);
        $rolCoorOper = Role::create([
            'name' => 'cooroper',
            'display_name' => 'Coordinador Operaciones',
            'description' => 'Rol para coordinadores de operaciones',
        ]);
        $rolEjecutivo = Role::create([
            'name' => 'ejecutivo',
            'display_name' => 'Ejecutivo de Cuenta',
            'description' => 'Rol para los ejecutivos de cuenta inhouse en la compañía',
        ]);
        $rolSeleccion = Role::create([
            'name' => 'seleccion',
            'display_name' => 'Selección y Desarrollo',
            'description' => 'Rol para el personal de selección y desarrollo',
        ]);
        $rolSst = Role::create([
            'name' => 'sst',
            'display_name' => 'Seguridad y Salud en el Trabajo',
            'description' => 'Rol para los usuarios de seguridad y salud en el trabajo de la compañía',
        ]);

        // *********************************************************************

        // Admin
        $admin = User::firstOrcreate([
            'name' => 'Administrador',
            'cedula' => 1133524689,
            'username' => 'admin',
            'email' => 'diego.cortes@dihekesoftware.com',
            'password' => \Hash::make($pass),
            'email_verified_at' => Carbon::now(),
            'password_changed_at' => Carbon::now(),
        ]);
        $admin->assignRole($this->rolAdmin);

        // Owner
        $owner = User::create([
            'name' => 'Owner',
            'cedula' => 2,
            'username' => 'owner',
            'email' => 'owner@mail.com',
            'password' => \Hash::make($pass),
        ]);
        $owner->assignRole($this->rolOwner);

        // usuario de pruebas
        $empleado = User::create([
            'name' => 'prueba',
            'cedula' => '3333',
            'username' => 'prueba',
            'email' => 'pruebas@proservis.com.co',
            'password' => \Hash::make($pass),

        ]);
        $empleado->assignRole($this->rolEmpleado);
    }
}
