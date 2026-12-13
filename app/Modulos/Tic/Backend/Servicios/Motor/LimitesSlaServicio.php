<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;
use DateTimeImmutable;

/**
 * SLA de los casos (§3.0.2, §4.2). Los casos se manejan con los nombres de campo del original
 * (Creado, Prioridad, PrimeraRespuesta, LimiteRespuesta, Resuelto, LimiteResolucion, Estado…).
 */
class LimitesSlaServicio
{
    protected array $cfg;

    public function __construct(protected CalendarioLaboralServicio $cal, array $cfg = [])
    {
        $this->cfg = $cfg + ConfiguracionPorDefecto::VALORES;
    }

    /** Horas laborales de respuesta y de solución. Un solo tiempo para todas las prioridades (D3), salvo sla_por_prioridad = SI. */
    public function horas(string $prioridad = ''): array
    {
        $r = (float) $this->cfg['kpi_horas_respuesta'] > 0 ? (float) $this->cfg['kpi_horas_respuesta'] : 2.0;
        $s = (float) $this->cfg['kpi_horas_solucion'] > 0 ? (float) $this->cfg['kpi_horas_solucion'] : 2.0;
        if (strtoupper((string) ($this->cfg['sla_por_prioridad'] ?? 'NO')) === 'SI' && $prioridad !== '') {
            $k = strtr($prioridad, ['í' => 'i', 'Í' => 'I']);
            $r = (float) ($this->cfg['sla_'.$k.'_resp'] ?? $r) ?: $r;
            $s = (float) ($this->cfg['sla_'.$k.'_res'] ?? $s) ?: $s;
        }

        return ['respuesta' => $r, 'resolucion' => $s];
    }

    /** limites_ (gs:335-340): límite de respuesta y de solución desde una fecha. */
    public function limites(string $prioridad, DateTimeImmutable $desde): array
    {
        $h = $this->horas($prioridad);

        return [
            'respuesta' => $this->cal->sumarHorasLaborales($desde, $h['respuesta']),
            'resolucion' => $this->cal->sumarHorasLaborales($desde, $h['resolucion']),
        ];
    }

    /** Base de los límites al crear: Inicio si es anterior a ahora; si no, ahora (gs:624). */
    public static function baseAlCrear(?DateTimeImmutable $inicio, DateTimeImmutable $ahora): DateTimeImmutable
    {
        return $inicio && $inicio < $ahora ? $inicio : $ahora;
    }

    /** «A tiempo» de los KPI y del resumen ejecutivo (leq_ gs:3901): sin límite cuenta dentro. */
    public static function dentroSinLimiteCuenta(mixed $fecha, mixed $limite): bool
    {
        $x = Fecha::leer($fecha);
        $y = Fecha::leer($limite);

        return ! $y || ($x && $x <= $y);
    }

    /** «A tiempo» de api_indicadores/Resumen (sopMetrics_ gs:1157-1176): sin límite cuenta fuera. */
    public static function dentroSinLimiteFuera(mixed $fecha, mixed $limite): bool
    {
        $x = Fecha::leer($fecha);
        $y = Fecha::leer($limite);

        return $x && $y && $x <= $y;
    }

    /**
     * Alertas de SLA que tocan para un caso abierto (trigHorario gs:1559-1600). Cada alerta se envía una vez:
     * si la marca (AlertaResp, AlertaPrevResp, AlertaSLA, AlertaPrevSLA) ya tiene fecha no se repite.
     *
     * @return list<array{tipo:string,marca:string,faltanHoras:?float}>
     */
    public function alertasPendientes(array $c, DateTimeImmutable $ahora): array
    {
        if (in_array($c['Estado'] ?? '', ['Resuelto', 'Cerrado'], true)) { // casoAbierto_ (gs:1548)
            return [];
        }
        $pct = min(95, max(10, (float) $this->cfg['alerta_pct'])) / 100;
        $creado = Fecha::leer($c['Creado'] ?? null);
        $out = [];
        $revisar = function (string $tipo, ?DateTimeImmutable $limite, string $marcaVencida, string $marcaPrevia) use (&$out, $c, $ahora, $creado, $pct) {
            if (! $limite) {
                return;
            }
            if ($ahora > $limite) {
                if (empty($c[$marcaVencida])) {
                    $out[] = ['tipo' => $tipo.'-vencida', 'marca' => $marcaVencida, 'faltanHoras' => null];
                }

                return;
            }
            if (! empty($c[$marcaPrevia]) || ! empty($c[$marcaVencida]) || ! $creado || $limite <= $creado) {
                return;
            }
            $total = $this->cal->horasLaborales($creado, $limite);
            $usado = $this->cal->horasLaborales($creado, $ahora);
            if ($usado / max(0.01, $total) >= $pct) {
                $out[] = ['tipo' => $tipo.'-por-vencer', 'marca' => $marcaPrevia, 'faltanHoras' => max(0.1, round($this->cal->horasLaborales($ahora, $limite), 1))];
            }
        };
        if (empty($c['PrimeraRespuesta'])) {
            $revisar('respuesta', Fecha::leer($c['LimiteRespuesta'] ?? null), 'AlertaResp', 'AlertaPrevResp');
        }
        $revisar('solucion', Fecha::leer($c['LimiteResolucion'] ?? null), 'AlertaSLA', 'AlertaPrevSLA');

        return $out;
    }

    /**
     * Semáforo de la lista de casos (slaTxt html:2935-2944), en horas de reloj.
     *
     * @return array{texto:string,color:string}
     */
    public static function semaforo(array $c, DateTimeImmutable $ahora): array
    {
        if (in_array($c['Estado'] ?? '', ['Resuelto', 'Cerrado'], true)) {
            $l = Fecha::leer($c['LimiteResolucion'] ?? null);
            $r = Fecha::leer($c['Resuelto'] ?? null);

            return $l && $r && $r > $l ? ['texto' => 'Resuelto tarde', 'color' => 'warn'] : ['texto' => 'Resuelto a tiempo', 'color' => 'ok'];
        }
        $lim = Fecha::leer($c['LimiteResolucion'] ?? null);
        if (! $lim) {
            return ['texto' => '', 'color' => ''];
        }
        $dh = Fecha::horasEntre($ahora, $lim);
        if ($dh < 0) {
            return ['texto' => 'Vencido hace '.self::horasTexto(-$dh), 'color' => 'bad'];
        }

        return ['texto' => 'Faltan '.self::horasTexto($dh), 'color' => $dh < 4 ? 'warn' : 'mu'];
    }

    /** fmtH (html:2944): ≥ 48 h en días, ≥ 1 h en horas, si no en minutos. */
    public static function horasTexto(float $h): string
    {
        if ($h >= 48) {
            return round($h / 24).' d';
        }
        if ($h >= 1) {
            return round($h).' h';
        }

        return max(1, (int) round($h * 60)).' min';
    }
}
