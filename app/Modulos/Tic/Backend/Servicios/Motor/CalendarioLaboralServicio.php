<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;
use DateTimeImmutable;

/**
 * Calendario laboral de la Plataforma TI (§3.0.1). Puro: recibe la configuración y la lista de festivos.
 * Jornada por defecto 7:30-12:30 y 13:30-17:30, lunes a viernes.
 * El SLA del original no descuenta festivos (D3): solo se descuentan si sla_festivos = SI.
 * Los mantenimientos sí usan festivos (diaHabil_ gs:3355).
 */
class CalendarioLaboralServicio
{
    /** @var array{0:int,1:int}[] bloques de la jornada en minutos desde medianoche */
    protected array $bloques;

    /** @var array<string,bool> */
    protected array $festivos = [];

    protected bool $slaConFestivos;

    /**
     * @param  array<string,mixed>  $cfg  configuración combinada (jor_*, sla_festivos)
     * @param  list<string>  $festivos  fechas 'Y-m-d'
     */
    public function __construct(array $cfg = [], array $festivos = [])
    {
        $c = $cfg + ConfiguracionPorDefecto::VALORES;
        $min = fn ($h) => (int) round((float) $h * 60);
        $this->bloques = [[$min($c['jor_m_ini']), $min($c['jor_m_fin'])], [$min($c['jor_t_ini']), $min($c['jor_t_fin'])]];
        foreach ($festivos as $f) {
            $this->festivos[substr((string) $f, 0, 10)] = true;
        }
        $this->slaConFestivos = strtoupper((string) ($c['sla_festivos'] ?? 'NO')) === 'SI';
    }

    public function esFestivo(DateTimeImmutable|string $d): bool
    {
        return isset($this->festivos[$d instanceof DateTimeImmutable ? $d->format('Y-m-d') : substr($d, 0, 10)]);
    }

    /** Lunes a viernes (esHabil_ gs:1602). */
    public function esHabil(DateTimeImmutable $d): bool
    {
        return (int) $d->format('N') <= 5;
    }

    /** Día que cuenta para el SLA: lunes a viernes y, solo si sla_festivos = SI, que no sea festivo. */
    protected function cuentaParaSla(DateTimeImmutable $d): bool
    {
        return $this->esHabil($d) && ! ($this->slaConFestivos && $this->esFestivo($d));
    }

    /** Día hábil y jor_m_ini ≤ hora < jor_t_fin; el almuerzo cuenta como horario (gs:2812). */
    public function enHorarioLaboral(DateTimeImmutable $d): bool
    {
        $m = (int) $d->format('G') * 60 + (int) $d->format('i');

        return $this->esHabil($d) && $m >= $this->bloques[0][0] && $m < $this->bloques[1][1];
    }

    /**
     * Horas dentro de la jornada entre dos fechas (horasLab_ gs:414-430). 0 si alguna falta o fin ≤ ini.
     * Cuenta por minutos (los segundos no cuentan), redondea a 2 decimales; tope de 800 días.
     */
    public function horasLaborales(?DateTimeImmutable $ini, ?DateTimeImmutable $fin): float
    {
        if (! $ini || ! $fin || $fin <= $ini) {
            return 0.0;
        }
        $solape = fn ($a, $b, $x, $y) => max(0, min($b, $y) - max($a, $x));
        $total = 0;
        $cur = $ini;
        $finDia = $fin->format('Y-m-d');
        for ($g = 0; $g < 800; $g++) {
            $mismo = $cur->format('Y-m-d') === $finDia;
            $a = (int) $cur->format('G') * 60 + (int) $cur->format('i');
            $b = $mismo ? (int) $fin->format('G') * 60 + (int) $fin->format('i') : 1440;
            if ($this->cuentaParaSla($cur)) {
                foreach ($this->bloques as [$x, $y]) {
                    $total += $solape($a, $b, $x, $y);
                }
            }
            if ($mismo) {
                break;
            }
            $cur = $cur->setTime(0, 0, 0)->modify('+1 day');
        }

        return round($total / 60, 2);
    }

    /**
     * Fecha en que se cumplen n horas laborales desde una fecha (sumaLab_ gs:433-451): salta noches, fines de
     * semana y almuerzo. Tope de 2000 días; si no alcanza, desde + n horas de reloj.
     */
    public function sumarHorasLaborales(DateTimeImmutable $desde, float $n): DateTimeImmutable
    {
        $falta = (int) round(max(0, $n) * 60);
        $dia = $desde->setTime(0, 0, 0);
        $min = (int) $desde->format('G') * 60 + (int) $desde->format('i');
        for ($g = 0; $g < 2000; $g++) {
            if ($this->cuentaParaSla($dia)) {
                foreach ($this->bloques as [$x, $y]) {
                    $ini = max($min, $x);
                    if ($y <= $ini) {
                        continue;
                    }
                    if ($falta <= $y - $ini) {
                        return $dia->modify('+'.($ini + $falta).' minutes');
                    }
                    $falta -= $y - $ini;
                }
            }
            $dia = $dia->modify('+1 day');
            $min = 0;
        }

        return $desde->modify('+'.(int) round($n * 3600).' seconds');
    }

    /** Suma n días hábiles (lunes a viernes) a 'Y-m-d' (sumaHabiles_ gs:2239). */
    public function sumaHabiles(string $desde, float $n): string
    {
        $d = Fecha::soloFecha($desde);
        if (! $d) {
            return '';
        }
        $faltan = max(0, (int) ceil($n));
        while (! $this->esHabil($d)) {
            $d = $d->modify('+1 day');
        }
        while ($faltan > 0) {
            $d = $d->modify('+1 day');
            if ($this->esHabil($d)) {
                $faltan--;
            }
        }

        return $d->format('Y-m-d');
    }

    /** El mismo día o el siguiente que no sea sábado, domingo ni festivo (diaHabil_ gs:3355). */
    public function diaHabilMantenimiento(string $fecha): string
    {
        $d = Fecha::soloFecha($fecha);
        if (! $d) {
            return $fecha;
        }
        while (! $this->esHabil($d) || $this->esFestivo($d)) {
            $d = $d->modify('+1 day');
        }

        return $d->format('Y-m-d');
    }

    /** Suma n meses conservando el día (o el último del mes) (sumaMeses_ gs:3360). */
    public static function sumaMeses(string $fecha, int $n): string
    {
        $d = Fecha::soloFecha($fecha);
        if (! $d) {
            return '';
        }
        $dia = (int) $d->format('j');
        $primero = $d->setDate((int) $d->format('Y'), (int) $d->format('n'), 1)->modify(($n >= 0 ? '+' : '').$n.' months');
        $ult = (int) $primero->format('t');

        return $primero->setDate((int) $primero->format('Y'), (int) $primero->format('n'), min($dia, $ult))->format('Y-m-d');
    }
}
