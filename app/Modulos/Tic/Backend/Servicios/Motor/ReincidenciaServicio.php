<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

/**
 * Reaperturas y reincidencia de casos (§1.3, KPI 4 y 8, §4.3).
 *  - Reaperturas = max(columna Reaperturas, comentarios «Reabierto: …») (kpi10_ gs:4037).
 *  - Reincidente = marcado «Sí», o ligado a un caso resuelto 0..kpi_reinc_dias días antes de crearse (kpi4_ gs:3977).
 *  - Evento de una nota por su texto (TISN_EVENTO): reapertura, solucion, cierre-auto, asignacion-auto.
 */
class ReincidenciaServicio
{
    public function __construct(protected int $diasVentana = 30) {}

    public static function reaperturas(int $columna, int $comentariosReabierto): int
    {
        return max($columna, $comentariosReabierto);
    }

    /**
     * Motivo por el que un caso es reincidente ('' si no lo es).
     *
     * @param  array  $c  caso (Reincidente, CasoRelacionado, Creado)
     * @param  ?array  $relacionado  el caso de CasoRelacionado (Resuelto, ID) o null
     */
    public function motivo(array $c, ?array $relacionado): string
    {
        if (self::marcado($c['Reincidente'] ?? null)) {
            return 'Marcado como reincidente';
        }
        if ($relacionado && ! empty($relacionado['Resuelto'])) {
            $cr = Fecha::leer($c['Creado'] ?? null);
            $rs = Fecha::leer($relacionado['Resuelto']);
            if ($cr && $rs) {
                $dd = ($cr->getTimestamp() - $rs->getTimestamp()) / 86400;
                if ($dd >= 0 && $dd <= $this->diasVentana) {
                    return 'Ligado al caso '.$relacionado['ID'].' (resuelto '.round($dd).' días antes)';
                }
            }
        }

        return '';
    }

    public static function marcado(mixed $v): bool
    {
        return $v === true || $v === 'Sí' || $v === 1 || $v === '1';
    }

    /** Evento por el prefijo del texto de una nota (§1.3). */
    public static function eventoDeTexto(string $texto, string $autor = ''): ?string
    {
        $t = ltrim($texto);

        return match (true) {
            str_starts_with($t, 'Reabierto:') => 'reapertura',
            str_starts_with($t, 'Solución:') => 'solucion',
            str_starts_with($t, 'Cierre automático:') => 'cierre-auto',
            str_starts_with($t, 'Asignación automática a') => 'asignacion-auto',
            default => null,
        };
    }

    /**
     * Grupos de reincidencia de los últimos 30 días (alertaReincidencia_ gs:2889-2910): por correo del solicitante y
     * por Empresa|Tipo. Devuelve los que llegan al umbral, con su clave (sha256) para TIC_AVISOS.
     *
     * @return list<array{clave:string,etiqueta:string,n:int}>
     */
    public static function gruposRepetidos(array $casos, \DateTimeImmutable $ahora, int $umbral = 3): array
    {
        $desde = $ahora->getTimestamp() - 30 * 86400;
        $g = [];
        foreach ($casos as $c) {
            $cr = Fecha::leer($c['Creado'] ?? null);
            if (! $cr || $cr->getTimestamp() < $desde) {
                continue;
            }
            if (! empty($c['EmailSolicitante'])) {
                $k = 'u:'.mb_strtolower($c['EmailSolicitante']);
                $g[$k] ??= ['etiqueta' => 'Solicitante '.($c['Solicitante'] ?: $c['EmailSolicitante']), 'n' => 0];
                $g[$k]['n']++;
            }
            if (! empty($c['Tipo'])) {
                $k = 't:'.($c['Empresa'] ?? '').'|'.$c['Tipo'];
                $g[$k] ??= ['etiqueta' => 'Tipo «'.$c['Tipo'].'» en '.($c['Empresa'] ?? ''), 'n' => 0];
                $g[$k]['n']++;
            }
        }
        $out = [];
        if ($umbral <= 0) {
            return $out;
        }
        foreach ($g as $k => $v) {
            if ($v['n'] >= $umbral) {
                $out[] = ['clave' => substr(hash('sha256', $k), 0, 24), 'etiqueta' => $v['etiqueta'], 'n' => $v['n']];
            }
        }

        return $out;
    }
}
