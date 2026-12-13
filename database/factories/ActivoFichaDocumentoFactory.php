<?php

namespace Database\Factories;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Personal\Backend\Modelos\Documento;
use Illuminate\Database\Eloquent\Factories\Factory;

class ActivoFichaDocumentoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $activo = ActivoFicha::inRandomOrder()->first()->getKey();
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
