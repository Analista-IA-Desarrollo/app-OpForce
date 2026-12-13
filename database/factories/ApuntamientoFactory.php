<?php

namespace Database\Factories;

use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Proveedor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class ApuntamientoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $fecha = Carbon::instance($this->faker->dateTimeBetween('-6 months', '-10 days'));
        $fechaIni = $fecha->clone();
        $addDays = $this->faker->numberBetween(1, 10);
        $fechaFin = $fechaIni->clone()->addDays($addDays);
        $esProv = $this->faker->numberBetween(0, 1);
        $realizadoPor = (new ($esProv ? Proveedor::class : Tercero::class))->inRandomOrder()->first()->getKey();

        return [
            'ORRE_ID' => null,
            'APUN_ESPROVEEDOR' => $esProv,
            'TERC_ID' => $esProv ? null : $realizadoPor,
            'PROV_ID' => $esProv ? $realizadoPor : null,
            'APUN_FECHA' => $fecha,
            'APUN_CANTIDAD' => $this->faker->numberBetween(1, 5),
            'APUN_FECHADESDE' => $fechaIni,
            'APUN_FECHAHASTA' => $fechaFin,
            'APUN_METRICAACTUAL' => $this->faker->numberBetween(200, 1000),
        ];

    }
}
