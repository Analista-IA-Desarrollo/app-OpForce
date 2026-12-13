<?php

namespace Database\Factories;

use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Personal\Backend\Modelos\Turno;
use App\Nucleo\Backend\Modelos\Empleador;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class TiempoServicioFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $fechaMed = $this->faker->dateTimeBetween('-1 months', 'now');
        $horaIni = Carbon::instance($fechaMed)->isToday()
            ? $this->faker->time('H:i:s', 'now')
            : $this->faker->time();

        $horaCarbon = Carbon::createFromFormat('H:i:s', $horaIni);
        $limiteTiempo = getGlobalParameter('META_MINUTOS_FEMSA', 72);
        $minAdd = $this->faker->numberBetween(5, $limiteTiempo + ($limiteTiempo / 2)); // Número aleatorio de minutos
        $horaFin = $horaCarbon->addMinutes($minAdd)->format('H:i:s');

        $origenes = getGlobalParameterToArray('ORIGENES_DESTINOS_FEMSA', null);

        return [
            'EMPL_ID' => Empleador::inRandomOrder()->first()->getKey(),
            'TERC_ID' => Tercero::inRandomOrder()->first()->getKey(),
            'TISE_TURNO' => Turno::inRandomOrder()->first()->TURN_CODIGO,
            'TISE_FECHAMEDICION' => $fechaMed,
            'TISE_INICIOJORNADA' => $horaIni,
            'TISE_ANDEN' => $this->faker->numberBetween(1, 9),
            'TISE_VEHICULO' => $this->faker->regexify('[A-C]{1}[1-4]{1}'),
            'TISE_PROCESO' => $this->faker->randomElement(['CARGUE', 'DESCARGUE']),
            'TISE_ORIGEN' => $this->faker->randomElement($origenes),
            'TISE_DESTINO' => $this->faker->randomElement($origenes),
            'TISE_FINJORNADA' => $horaFin,
            'TISE_METRICA' => $minAdd,
            'TISE_PROGRESO' => round($minAdd / $limiteTiempo * 100, 2),
            'TISE_CALIFICACION' => $minAdd <= $limiteTiempo ? 'OK' : 'NC',
            'TISE_CREADOPOR' => 'FACTORY',
        ];
    }
}
