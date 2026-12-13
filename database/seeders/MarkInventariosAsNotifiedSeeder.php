<?php

namespace Database\Seeders;

use App\Modulos\Inventario\Backend\Modelos\Inventario;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class MarkInventariosAsNotifiedSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $count = Inventario::whereNull('INVE_FECHANOTIFICACION')
            ->update(['INVE_FECHANOTIFICACION' => now()]);

        if ($count > 0) {
            $this->command->info("✅ {$count} registros de inventario marcados como notificados");
        } else {
            $this->command->info('ℹ️  No hay registros por actualizar');
        }
    }
}
