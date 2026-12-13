<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UsersTestTableSeeder extends Seeder
{
    private $rolOwner;

    private $rolAdmin;

    private $rolGestHum;

    private $rolEjecutivo;

    private $rolSuperLogistico;

    private $rolCoorLogistico;

    private $rolEmpleado;

    public function run()
    {
        $this->getRoles();
        $pass = 'Siamo2024*';

        // *********************************************************************

        $admin = User::find(1);
        $admin->empleadores()->attach([1]);

        // Empleado
        $employee = User::create([
            'name' => 'USUARIO GENERICO PARA EL USO DE EMPLEADOS',
            'cedula' => 12345,
            'username' => 'employee',
            'email' => 'sinemail@sinemail.com',
            'password' => \Hash::make($pass),
            'USER_CREADOPOR' => 'PRUEBAS',
        ]);
        $employee->assignRole($this->rolEmpleado);

        // Gestión Humana
        $gesthum1 = User::create([
            'name' => 'Gestión humana 1 de prueba',
            'cedula' => 444444444,
            'username' => 'gesthum1',
            'email' => 'kfrodriguez@misena.edu.co',
            'password' => \Hash::make($pass),
            'USER_CREADOPOR' => 'PRUEBAS',
        ]);
        $gesthum1->assignRole($this->rolGestHum);
        $gesthum1->empleadores()->attach([1]);

        $super = User::create([
            'name' => 'Supervisor de prueba',
            'cedula' => 555555555,
            'username' => 'superlogistico',
            'email' => 'coordinadornomin@aseoregional.com',
            'password' => \Hash::make($pass),
            'USER_CREADOPOR' => 'PRUEBAS',
        ]);
        $super->assignRole($this->rolSuperLogistico);
        $super->empleadores()->attach([1]);

        $coordi = User::create([
            'name' => 'Coordinador de prueba',
            'cedula' => 6666666666,
            'username' => 'coordi',
            'email' => 'coordi@outlook.com',
            'password' => \Hash::make($pass),
            'USER_CREADOPOR' => 'PRUEBAS',
        ]);
        $coordi->assignRole($this->rolCoorLogistico);
        $coordi->empleadores()->attach([1]);

        $ejecutivo = User::create([
            'name' => 'Ejecutivo de prueba',
            'cedula' => 7777777777,
            'username' => 'ejecutivo',
            'email' => 'ejecutivo@gmail.com',
            'password' => \Hash::make($pass),
            'USER_CREADOPOR' => 'PRUEBAS',
        ]);
        $ejecutivo->assignRole($this->rolEjecutivo);

        $users = User::factory()->count(20)->create();
        $this->command->info(' ...20 usuarios creados');
    }

    private function getRoles()
    {
        $roles = Role::all();
        $this->rolOwner = $roles->where('name', 'owner')->first();
        $this->rolAdmin = $roles->where('name', 'admin')->first();
        $this->rolGestHum = $roles->where('name', 'gesthum')->first();
        $this->rolEjecutivo = $roles->where('name', 'ejecutivo')->first();
        $this->rolSuperLogistico = $roles->where('name', 'superlogistico')->first();
        $this->rolCoorLogistico = $roles->where('name', 'coordlogistico')->first();
        $this->rolEmpleado = $roles->where('name', 'empleado')->first();
    }
}
