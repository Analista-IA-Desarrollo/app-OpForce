<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class PermissionsSeederBase extends Seeder
{
    use SeederTrait;

    protected $rolOwner;

    protected $rolAdmin;

    protected $rolGestHum;

    protected $rolEjecutivo;

    protected $rolSuperLogistico;

    protected $rolCoorLogistico;

    protected $rolEmpleado;

    public function run()
    {
        $this->getRoles();
    }

    protected function getRoles()
    {
        $this->rolOwner = Role::where('name', 'owner')->first();
        $this->rolAdmin = Role::where('name', 'admin')->first();
        $this->rolGestHum = Role::where('name', 'gesthum')->first();
        $this->rolEjecutivo = Role::where('name', 'ejecutivo')->first();
        $this->rolSuperLogistico = Role::where('name', 'superoper')->first();
        $this->rolCoorLogistico = Role::where('name', 'cooroper')->first();
        $this->rolEmpleado = Role::where('name', 'empleado')->first();
    }
}
