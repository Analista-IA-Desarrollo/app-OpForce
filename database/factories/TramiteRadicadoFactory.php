<?php

namespace Database\Factories;

use App\Modulos\Personal\Backend\Modelos\Tercero;
use Illuminate\Database\Eloquent\Factories\Factory;

class TramiteRadicadoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $tercero = Tercero::inRandomOrder()->first();

        return [
            'TERC_ID' => $tercero->getKey(),
            'TRRA_CREADOPOR' => $tercero->TERC_IDENTIFICACION,
            'TRRA_FECHACREADO' => $this->faker->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
