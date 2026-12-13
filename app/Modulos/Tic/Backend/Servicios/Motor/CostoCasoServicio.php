<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;

/**
 * Costos de la Plataforma TI (§3.0.3, §3.0.4, §3.7.1).
 *  - Costo de un caso (aplicaCosto_ gs:462-470): horas laborales de Inicio||Asignado||Creado a Resuelto × costo hora
 *    del responsable. Queda congelado en el caso: si cambia el costo hora, los casos viejos no cambian.
 *  - Costo de un mantenimiento (mantCosto_ gs:3565).
 *  - Costo hora desde el presupuesto (actualizarCostoHora_ gs:1078-1095), emparejando por nombre.
 */
class CostoCasoServicio
{
    protected array $cfg;

    public function __construct(protected CalendarioLaboralServicio $cal, array $cfg = [])
    {
        $this->cfg = $cfg + ConfiguracionPorDefecto::VALORES;
    }

    /**
     * Devuelve ['Horas', 'CostoHora', 'Costo'] para guardar en el caso, o null si no hay que tocarlos
     * (resuelto pero sin responsable: el original deja los valores como estaban).
     */
    public function costo(array $c, float $costoHoraResponsable): ?array
    {
        $resuelto = Fecha::leer($c['Resuelto'] ?? null);
        if (! $resuelto) {
            return ['Horas' => 0.0, 'CostoHora' => 0.0, 'Costo' => 0.0];
        }
        if (empty($c['Responsable'])) {
            return null;
        }
        $ini = Fecha::leer($c['Inicio'] ?? null) ?? Fecha::leer($c['Asignado'] ?? null) ?? Fecha::leer($c['Creado'] ?? null);
        $h = $this->cal->horasLaborales($ini, $resuelto);

        return ['Horas' => $h, 'CostoHora' => $costoHoraResponsable, 'Costo' => round($h * $costoHoraResponsable, 2)];
    }

    /** Minutos del mantenimiento (por defecto mant_min_equipo, entre 5 y 600) y su costo. */
    public function costoMantenimiento(mixed $minutos, float $costoHora): array
    {
        $min = (int) round((float) $minutos);
        if ($min <= 0) {
            $min = (int) ((float) $this->cfg['mant_min_equipo'] ?: 45);
        }
        $min = max(5, min(600, $min));

        return ['Minutos' => $min, 'CostoHora' => $costoHora, 'Costo' => round($min / 60 * $costoHora, 2)];
    }

    /** Tokens de un nombre: minúsculas, sin tildes, solo letras, de más de 1 carácter (nombreClave_ gs:1063). */
    public static function tokensNombre(string $s): array
    {
        $s = Texto::sinTildes(mb_strtolower($s));
        $s = preg_replace('/[^a-z\s]/', ' ', $s);

        return array_values(array_filter(preg_split('/\s+/', $s), fn ($t) => strlen($t) > 1));
    }

    /** La lista corta debe tener ≥ 2 tokens y todos en la larga (mismoNombre_ gs:1067-1075). */
    public static function mismoNombre(string $a, string $b): bool
    {
        $x = self::tokensNombre($a);
        $y = self::tokensNombre($b);
        if (! $x || ! $y) {
            return false;
        }
        [$corta, $larga] = count($x) <= count($y) ? [$x, $y] : [$y, $x];

        return count($corta) >= 2 && ! array_diff($corta, $larga);
    }

    /**
     * Costo hora de cada usuario Admin/Equipo = Σ costo mensual de los colaboradores del presupuesto con el mismo
     * nombre (de todas las compañías) / horas_mes, a 2 decimales.
     *
     * @param  list<array{nombre:string,rol:string}>  $usuarios
     * @param  list<array{nombre:string,costoMensual:float}>  $colaboradores
     * @return array{actualizados:list<array{nombre:string,costoHora:float}>,sinCoincidencia:list<string>,horasMes:float}
     */
    public function costoHoraDesdePresupuesto(array $usuarios, array $colaboradores): array
    {
        $hm = (float) $this->cfg['horas_mes'] ?: 182.0;
        $res = ['actualizados' => [], 'sinCoincidencia' => [], 'horasMes' => $hm];
        foreach ($usuarios as $u) {
            if (! in_array($u['rol'] ?? '', ['Admin', 'Equipo'], true)) {
                continue;
            }
            $total = 0.0;
            $n = 0;
            foreach ($colaboradores as $c) {
                if (self::mismoNombre((string) $u['nombre'], (string) $c['nombre'])) {
                    $total += (float) $c['costoMensual'];
                    $n++;
                }
            }
            if (! $n) {
                $res['sinCoincidencia'][] = $u['nombre'];

                continue;
            }
            $res['actualizados'][] = ['nombre' => $u['nombre'], 'costoHora' => round($total / $hm, 2)] + (isset($u['id']) ? ['id' => $u['id']] : []);
        }

        return $res;
    }
}
