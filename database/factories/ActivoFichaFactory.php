<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ActivoFichaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $activo = $this->faker->numberBetween(1, 5);
        $doc = Documento::inRandomOrder()->where('DOCU_MODELO', 'ActivoFicha')->first()->getKey();

        return [
            'ACFI_ID' => $activo,
            'DOCU_ID' => $doc,
            'ACFD_FECHAEXPEDICION' => $this->faker->dateTimeBetween('-10 years', '-2 years'),
            'ACFD_FECHAVENCIMIENTO' => $this->faker->optional()->dateTimeBetween('-1 month', '1 month'),
            'ACFD_FILENAME' => 'ActivoFicha_'.$activo.'_Doc_'.$doc.'.jpg',
            'ACFD_CREADOPOR' => 'FACTORY',
        ];
    }
}
