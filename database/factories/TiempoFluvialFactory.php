<?php

namespace Database\Factories;

use App\Models\SelectorOpcion;
use App\Nucleo\Backend\Modelos\Empleador;
use Illuminate\Database\Eloquent\Factories\Factory;

class TiempoFluvialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $fechaMed = $this->faker->dateTimeBetween('-6 months', 'now');

        $arrEmbarcaciones = SelectorOpcion::whereHas('selector', function ($query) {
            $query->where('SELE_NAME', 'TIFL_EMBARCACION');
        })->inRandomOrder()->first()->SEOP_VALUE;

        $arrRutas = SelectorOpcion::whereHas('selector', function ($query) {
            $query->where('SELE_NAME', 'TIFL_RUTA');
        })->inRandomOrder()->first()->SEOP_VALUE;

        return [
            'TIFL_FECHA_INICIO' => $fechaMed,
            'TIFL_EMBARCACION' => $arrEmbarcaciones,
            'EMPL_ID' => Empleador::inRandomOrder()->first()->getKey(),
            'TIFL_RUTA' => $arrRutas,
            'TIFL_PERSONAS' => $this->faker->numberBetween(0, 10),
            'TIFL_SEMOVIENTES' => $this->faker->numberBetween(0, 3),
            'TIFL_MOTOS' => $this->faker->numberBetween(0, 4),
            'TIFL_REMESAS' => $this->faker->numberBetween(0, 5),
            'TIFL_AGRICOLAS' => $this->faker->numberBetween(0, 10),
            'TIFL_CONSTRUCCION' => $this->faker->numberBetween(0, 10),
            'TIFL_METRICA_ACTUAL' => $this->faker->numberBetween(10, 1000),
            'TIFL_CREADOPOR' => 'FACTORY',
        ];
    }
}
