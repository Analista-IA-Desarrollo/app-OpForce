<?php

namespace Database\Factories;

use App\Nucleo\Backend\Modelos\Empleador;
use Illuminate\Database\Eloquent\Factories\Factory;

class BodegaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'BODE_NOMBRE' => $this->faker->unique()->regexify('BOD-[A-Z]{2}[0-9]{2}'),
            'EMPL_ID' => Empleador::inRandomOrder()->first()->getKey(),
            'BODE_OBSERVACIONES' => $this->faker->optional()->paragraph(1),
            'BODE_CREADOPOR' => 'FACTORY',
        ];
    }
}
