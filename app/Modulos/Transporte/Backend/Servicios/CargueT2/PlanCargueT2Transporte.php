<?php

namespace App\Modulos\Transporte\Backend\Servicios\CargueT2;

use App\Nucleo\Backend\Contratos\PlanCargueT2;

/** El tablero del día de Transporte como plan para la cola de marbetes (se calcula una vez por petición). */
class PlanCargueT2Transporte implements PlanCargueT2
{
    protected array $cache = [];

    public function contexto(?string $fecha = null, bool $crearDia = false): ?array
    {
        try {
            $cfg = CargueT2Servicio::config();
            $op = CargueT2Servicio::opciones($cfg['opciones'] ?? []);
            $fecha ??= CargueT2Servicio::fechaOperativa(null, $op);
            if ($crearDia && $fecha === CargueT2Servicio::fechaOperativa(null, $op)) {
                CargueT2Servicio::asegurarDia($fecha);
                unset($this->cache[$fecha]);
            }

            return $this->cache[$fecha] ??= [
                'plan' => CargueT2Servicio::planEfectivo($fecha),
                'opciones' => ['ordenarCola' => $op['ordenarCola'], 'despachadas' => $op['despachadas']],
            ];
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    public function marcarRuta(string $codigo, ?int $ingresoMs, ?int $salidaMs, ?string $fecha = null): ?string
    {
        try {
            $op = CargueT2Servicio::opciones(CargueT2Servicio::config()['opciones'] ?? []);
            $fecha ??= CargueT2Servicio::fechaOperativa(null, $op);
            CargueT2Servicio::asegurarDia($fecha);
            if ($ingresoMs) {
                CargueT2Servicio::marcarHoras($fecha, $codigo, $ingresoMs, null);
            }
            if ($salidaMs) {
                CargueT2Servicio::marcarHoras($fecha, $codigo, $ingresoMs ?: $salidaMs, $salidaMs);
            }
            $this->cache = [];

            return null;
        } catch (ErrorT2 $e) {
            return $e->getMessage();
        } catch (\Throwable $e) {
            report($e);

            return 'No se pudo marcar la ruta en el Cargue T2.';
        }
    }
}
