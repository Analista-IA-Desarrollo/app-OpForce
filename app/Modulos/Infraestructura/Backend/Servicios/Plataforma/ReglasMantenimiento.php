<?php

namespace App\Modulos\Infraestructura\Backend\Servicios\Plataforma;

/**
 * Reglas puras de los mantenimientos preventivos (§3.7.1): equipos elegibles, estado, franjas horarias y costo.
 * Copia mantEquipos_ (gs:3367), mantEstado_ (gs:3371), mantSlots_ (gs:3697) y mantCosto_ (gs:3565).
 */
final class ReglasMantenimiento
{
    /** Tipos que reciben mantenimiento preventivo (MANT_TIPOS gs:3352). */
    public const TIPOS = ['Portátil', 'Equipo de mesa', 'Servidor', 'Router'];

    /** Tipos con acta FOR-TI-002 (ACTA_TIPOS gs:6100). */
    public const TIPOS_ACTA = ['Portátil', 'Equipo de mesa'];

    /** Lista de chequeo cuando el equipo no lleva acta (MANT_LISTA html:4011). */
    public const LISTA = [
        'Portátil' => ['Limpieza física (teclado, pantalla, ventiladores)', 'Actualizaciones del sistema operativo', 'Antivirus actualizado y análisis', 'Disco: espacio libre y estado', 'Batería y cargador', 'Programas innecesarios y archivos temporales', 'Respaldo de información verificado'],
        'Equipo de mesa' => ['Limpieza física (interior, ventiladores, puertos)', 'Actualizaciones del sistema operativo', 'Antivirus actualizado y análisis', 'Disco: espacio libre y estado', 'Cables y periféricos', 'Programas innecesarios y archivos temporales', 'Respaldo de información verificado'],
        'Servidor' => ['Revisión de registros (logs) y alertas', 'Espacio en disco y memoria', 'Actualizaciones y parches', 'Respaldos verificados (prueba de restauración)', 'Temperatura, ventilación y UPS', 'Antivirus y seguridad'],
        'Router' => ['Actualización de firmware', 'Respaldo de la configuración', 'Contraseñas y accesos', 'Estado de puertos y señal', 'Limpieza y ventilación'],
    ];

    public const LISTA_GENERAL = ['Limpieza física', 'Actualizaciones', 'Revisión general', 'Respaldo verificado'];

    /** Opciones de «Un equipo cada» (minutos; 0 = todos a la misma hora). */
    public const CADA = [0 => 'Todos a la misma hora', 20 => 'Uno cada 20 min', 30 => 'Uno cada 30 min', 45 => 'Uno cada 45 min', 60 => 'Uno cada 1 hora', 90 => 'Uno cada 1 h 30 min'];

    public static function elegible(string $tipo, string $estado): bool
    {
        return $estado === 'Activo' && in_array($tipo, self::TIPOS, true);
    }

    public static function llevaActa(string $tipo): bool
    {
        return in_array($tipo, self::TIPOS_ACTA, true);
    }

    /** Hecho | Vencido | Próximo (≤ hoy + 7) | Pendiente. */
    public static function estado(string $programada, ?string $hecha, string $hoy): string
    {
        if ($hecha) {
            return 'Hecho';
        }
        if ($programada < $hoy) {
            return 'Vencido';
        }

        return $programada <= date('Y-m-d', strtotime($hoy.' +7 days')) ? 'Próximo' : 'Pendiente';
    }

    /** Jornada en minutos desde medianoche: ini, mFin (fin mañana), tIni (inicio tarde), fin. */
    public static function jornada(array $cfg): array
    {
        $m = fn ($k, $d) => (int) round(((float) ($cfg[$k] ?? $d)) * 60);

        return ['ini' => $m('jor_m_ini', 7.5), 'mFin' => $m('jor_m_fin', 12.5), 'tIni' => $m('jor_t_ini', 13.5), 'fin' => $m('jor_t_fin', 17.5)];
    }

    /**
     * Horas para n equipos desde 'ini' (minutos), uno cada 'cada' minutos, sin cruzar el almuerzo (mantSlots_ gs:3697).
     * «fuera» cuenta los que terminan después del fin de la jornada (cada equipo dura 'cada' o, si es 0, 30 min).
     *
     * @return array{horas: list<int>, fuera: int}
     */
    public static function franjas(int $n, int $ini, int $cada, array $j): array
    {
        $out = [];
        $t = $ini;
        $fuera = 0;
        $cada = max(0, $cada);
        for ($i = 0; $i < $n; $i++) {
            if ($cada) {
                if ($t >= $j['mFin'] && $t < $j['tIni']) {
                    $t = $j['tIni'];
                } elseif ($t < $j['mFin'] && $t + $cada > $j['mFin']) {
                    $t = $j['tIni'];
                }
            }
            $out[] = $t;
            if ($t + ($cada ?: 30) > $j['fin']) {
                $fuera++;
            }
            $t += $cada;
        }

        return ['horas' => $out, 'fuera' => $fuera];
    }

    public static function hhmm(?int $min): string
    {
        if ($min === null) {
            return '';
        }

        return sprintf('%02d:%02d', intdiv($min, 60), $min % 60);
    }

    public static function minutosDe(?string $hhmm): ?int
    {
        return preg_match('/^(\d{1,2}):(\d{2})/', (string) $hhmm, $m) ? ((int) $m[1]) * 60 + (int) $m[2] : null;
    }

    /** Minutos del mantenimiento entre 5 y 600; vacío o 0 = el valor por defecto (mant_min_equipo, 45). */
    public static function minutos(mixed $min, mixed $defecto = 45): int
    {
        $m = (int) round((float) $min);
        if ($m <= 0) {
            $m = (int) $defecto ?: 45;
        }

        return max(5, min(600, $m));
    }

    /** Costo = minutos/60 × costo hora, a dos decimales. */
    public static function costo(int $minutos, float $costoHora): float
    {
        return round($minutos / 60 * $costoHora, 2);
    }
}
