<?php

namespace Database\Factories;

use App\Modulos\Inventario\Backend\Modelos\Bodega;
use App\Modulos\Inventario\Backend\Modelos\Producto;
use App\Modulos\Inventario\Backend\Modelos\TallaDotacion;
use App\Nucleo\Backend\Modelos\Proveedor;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventarioFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'BODE_ID' => Bodega::inRandomOrder()->first()->getKey(),
            'PROV_ID' => Proveedor::inRandomOrder()->first()->getKey(),
            'PROD_ID' => Producto::inRandomOrder()->first()->getKey(),
            'TADO_ID' => TallaDotacion::inRandomOrder()->first()->getKey(),
            'INVE_CANTIDAD' => $this->faker->numberBetween(1, 100),
            'INVE_VALORTOTAL' => $this->faker->numberBetween(1, 100) * 1000,
            'INVE_FECHAPROCESO' => $this->faker->dateTimeBetween('-1 month', '1 month'),
            'INVE_FECHACIERRE' => $this->faker->optional()->dateTimeBetween('2 month', '4 month'),
            'INVE_TIPOMOVIMIENTO' => 'ENTRADA',
            'INVE_ESTADO' => $this->faker->randomElement(['ACTIVO', 'INACTIVO']),
            'INVE_OBSERVACIONES' => $this->faker->optional()->paragraph(2),
            'INVE_CREADOPOR' => 'FACTORY',
        ];
    }
}
