<?php

namespace App\Modulos\Indicadores\Backend\Servicios;

use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * Periodo de análisis y su periodo anterior de igual duración (para comparar).
 *
 * Ids: hoy, 7d, 30d, 90d, mes (mes en curso), 12m.
 */
class PeriodoServicio
{
    public const OPCIONES = [
        '7d' => 'Últimos 7 días',
        '30d' => 'Últimos 30 días',
        'mes' => 'Este mes',
        '90d' => 'Últimos 90 días',
        '12m' => 'Últimos 12 meses',
    ];

    public function __construct(
        public string $id,
        public Carbon $desde,
        public Carbon $hasta,
        public Carbon $prevDesde,
        public Carbon $prevHasta,
        public string $bucket, // day | week | month
    ) {}

    public static function make(?string $id = null): self
    {
        $id = array_key_exists((string) $id, self::OPCIONES) ? $id : '30d';
        $now = Carbon::now();
        $hasta = $now->copy()->endOfDay();

        switch ($id) {
            case '7d':
                $desde = $now->copy()->subDays(6)->startOfDay();
                $bucket = 'day';
                break;
            case 'mes':
                $desde = $now->copy()->startOfMonth();
                $bucket = 'day';
                break;
            case '90d':
                $desde = $now->copy()->subDays(89)->startOfDay();
                $bucket = 'week';
                break;
            case '12m':
                $desde = $now->copy()->subMonths(11)->startOfMonth();
                $bucket = 'month';
                break;
            default:
                $desde = $now->copy()->subDays(29)->startOfDay();
                $bucket = 'day';
        }

        $dias = $desde->diffInDays($hasta) + 1;
        $prevHasta = $desde->copy()->subSecond();
        $prevDesde = $id === '12m' ? $desde->copy()->subMonths(12) : $prevHasta->copy()->subDays($dias - 1)->startOfDay();

        return new self($id, $desde, $hasta, $prevDesde, $prevHasta, $bucket);
    }

    public function label(): string
    {
        return self::OPCIONES[$this->id] ?? $this->id;
    }

    /** Llaves de los "baldes" de la serie (día, semana o mes) en orden. */
    public function buckets(): array
    {
        $out = [];
        $step = ['day' => '1 day', 'week' => '1 week', 'month' => '1 month'][$this->bucket];
        $start = $this->bucketStart($this->desde);
        foreach (CarbonPeriod::create($start, $step, $this->hasta) as $d) {
            $out[$this->key($d)] = $this->labelFor($d);
        }

        return $out;
    }

    public function key($date): string
    {
        $d = $date instanceof Carbon ? $date : Carbon::parse($date);

        return $this->bucketStart($d)->format('Y-m-d');
    }

    protected function bucketStart(Carbon $d): Carbon
    {
        return match ($this->bucket) {
            'week' => $d->copy()->startOfWeek(),
            'month' => $d->copy()->startOfMonth(),
            default => $d->copy()->startOfDay(),
        };
    }

    protected function labelFor(Carbon $d): string
    {
        $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

        return match ($this->bucket) {
            'month' => $meses[$d->month - 1].' '.$d->format('y'),
            'week' => $d->format('j').' '.$meses[$d->month - 1],
            default => $d->format('j').' '.$meses[$d->month - 1],
        };
    }
}
