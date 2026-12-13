<?php

namespace Database\Factories;

use App\Modulos\Transporte\Backend\Modelos\TransporteSecundario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransporteSecundario>
 */
class TransporteSecundarioFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $andenes = ['ANDEN1', 'ANDEN2', 'ANDEN3', 'SUPER'];

        return [
            'TRSE_ANDEN' => $this->faker->randomElement($andenes),
            'TRSE_CREADOPOR' => 'FACTORY',
        ];
    }
}
