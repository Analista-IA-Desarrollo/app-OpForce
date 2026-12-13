<?php

namespace Database\Factories;

use App\Nucleo\Backend\Modelos\Cliente;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClienteContratoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $cliente = Cliente::inRandomOrder()->first()->getKey();
        $cod = $this->faker->unique()->swiftBicNumber;

        $fecha = Carbon::instance($this->faker->dateTimeBetween('-6 months', '1 month'));
        $fechaIni = $fecha->clone();
        $addDays = $this->faker->numberBetween(90, 365);
        $fechaFin = $fechaIni->clone()->addDays($addDays);

        return [
            'CLIE_ID' => $cliente,
            'CLCO_CODIGO' => $cod,
            'CLCO_FECHACELEBRACION' => $fecha,
            'CLCO_FECHAINICIO' => $fechaIni,
            'CLCO_FECHAFIN' => $fechaFin,
            'CLCO_CREADOPOR' => 'FACTORY',
        ];
    }
}
