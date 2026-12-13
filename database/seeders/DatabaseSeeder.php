<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            UsersTableSeeder::class,
            PermissionsSystemTableSeeder::class,
            PermissionsAppTableSeeder::class,
            PermissionsSiamoTableSeeder::class,
            MenuTableSeeder::class,
            ParametrosGeneralesTableSeeder::class,
            SelectoresSeeder::class,
        ]);

        $this->call([
            ReportesTableSeeder::class,
            ReportFluvialSeeder::class,
            ReportRendimientosSeeder::class,
            ReportOperativosSeeder::class,
        ]);

        $this->call([
            PaisesTableSeeder::class,
            DepartamentosTableSeeder::class,
            CiudadesTableSeeder::class,
            PeriodosTableSeeder::class,
            ClientesTableSeeder::class,
            ProveedoresTableSeeder::class,
            TarifasClientesSeeder::class,
        ]);

        if (config('app.env') != 'production') {
            $this->call(EmpleadoresTableSeeder::class);
            $this->call(GerenciasTableSeeder::class);
            $this->call(GruposTableSeeder::class);
            $this->call(TurnosTableSeeder::class);
            $this->call(UsersTestTableSeeder::class);
        }

        $this->call([
            AgroSeeder::class,
            PrefacturasSeeder::class,
            TiemposServicioTableSeeder::class,
            TiemposFluvialTableSeeder::class,
            TransporteSecundarioSeeder::class,
        ]);

        $this->call([
            ActivosFijosTableSeeder::class,
            ActivosFichasDatosAdicionalesTableSeeder::class,
        ]);

        $this->call([
            TramitesSeeder::class,
            // DotacionesTableSeeder::class,
            VehiculosSeeder::class,
            TanqueosSeeder::class,
            IncidentesSeeder::class,
            PreoperacionalesSeeder::class,
        ]);

        $this->call([
            CcProductosSeeder::class,
            CcPlantasSeeder::class,
            CcClientesSeeder::class,
            CcVehiculosSeeder::class,
            CcMuellesSeeder::class,
            CcCarguesSeeder::class,
            CcCarguesProductosSeeder::class,
            CcCarguesAuxiliaresSeeder::class,
            CcNovedadesSeeder::class,
            CcLotesSeeder::class,
            CcPerfilesTemperaturasSeeder::class,
            CcMuestrasTemperaturasSeeder::class,
            CcPausasCarguesSeeder::class,
            CcAsistenciasJornadasCarguesSeeder::class,
        ]);

    }
}
