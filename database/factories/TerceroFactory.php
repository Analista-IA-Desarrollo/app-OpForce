<?php

namespace Database\Factories;

use App\Modulos\Personal\Backend\Modelos\Cargo;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\UnidadNegocio;
use Illuminate\Database\Eloquent\Factories\Factory;

class TerceroFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'TERC_IDENTIFICACION' => $this->faker->unique()->numberBetween(31000000, 1130000000),
            'TERC_NOMBRE' => $this->faker->unique()->name(),
            'TERC_CODIGOEXTERNO' => $this->faker->optional()->bothify('EXT-#####'),
            'CARG_ID' => Cargo::inRandomOrder()->first()->getKey(),
            'JEFE_ID' => $this->faker->optional(70)->passthrough(
                Tercero::take(10)->inRandomOrder()->value('TERC_ID')
            ),
            'TERC_ACTIVO' => $this->faker->boolean(80), // 80% de probabilidad de true
            'UNNE_ID' => $this->faker->optional(60)->passthrough(
                UnidadNegocio::inRandomOrder()->value('UNNE_ID')
            ),
            'TERC_CREADOPOR' => 'FACTORY',
        ];
    }
}
