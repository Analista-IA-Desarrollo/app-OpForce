<?php

namespace Database\Factories;

use App\Nucleo\Backend\Modelos\Ciudad;
use App\Nucleo\Backend\Modelos\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

class ZonaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $activo = $this->faker->numberBetween(1, 5);
        $cliente = Cliente::inRandomOrder()->first();
        $tipo = $this->faker->randomElement(['PARQUE', 'SUERTE', 'LOTE', 'FINCA']);
        $ubicacion = $this->faker->randomElement(['ACB', 'ZXY', '123']);
        $cod = $this->faker->unique()->regexify('[1-9]{4}-[1-9]{6}');

        return [
            'ZONA_DESCRIPCION' => $cliente->CLIE_NOMBRECLAVE.' '.$ubicacion.' '.$cod,
            'CIUD_ID' => Ciudad::inRandomOrder()->first()->getKey(),
            'CLIE_ID' => $cliente->getKey(),
            'ZONA_TIPO' => $tipo,
            'ZONA_COLOR' => $this->faker->optional()->hexcolor,
            'ZONA_OBSERVACIONES' => $this->faker->optional()->paragraph(1),
            'ZONA_UBICACION' => $ubicacion,
            'ZONA_LUGARTRABAJO' => $ubicacion,
            'ZONA_LUGARESPECIFICO' => $cod,
            'ZONA_AREA' => '1200 m2',
            'ZONA_CREADOPOR' => 'FACTORY',
        ];
    }
}
