<?php

namespace App\Modulos\Tic\Backend\Controladores\Indicadores;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Indicadores\CacheIndicadores;
use App\Modulos\Tic\Backend\Servicios\Indicadores\FuenteIndicadores;
use App\Modulos\Tic\Backend\Servicios\Indicadores\KpiServicio;
use App\Modulos\Tic\Backend\Servicios\Indicadores\ResumenServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Plataforma TI · Resumen del área (§3.1): qué atender hoy, soporte, indicadores del mes, proyectos y tareas, y
 * resultados por integrante. Ven: Admin, Equipo y Gerencia; el equipo solo ve su propia fila en «Mis resultados».
 */
class ResumenControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function permisos(): PlataformaTiPermisos
    {
        $p = new PlataformaTiPermisos;
        abort_unless($p->esEquipo() || $p->verCostos(), 403, 'No tienes acceso al resumen de TI.');

        return $p;
    }

    protected function anio(Request $r): int
    {
        $a = (int) $r->query('anio');
        $hoy = (int) Fecha::ahora()->format('Y');

        return $a >= 2024 && $a <= $hoy + 1 ? $a : $hoy;
    }

    public function index(Request $r)
    {
        $p = $this->permisos();
        $anio = $this->anio($r);
        $emp = KpiServicio::alcanceValido($r->query('empresa'));
        $hoy = (int) Fecha::ahora()->format('Y');
        $ym = Fecha::ahora()->format('Y-m');
        $solo = $p->verCostos() ? null : mb_strtolower((string) ($r->user()->email ?? ''));
        $res = CacheIndicadores::recordar('resumen:'.$anio.':'.($solo ?? 'todos'), function () use ($anio, $solo) {
            $kpi = FuenteIndicadores::kpi();
            $nombres = FuenteIndicadores::nombres(FuenteIndicadores::correosResponsables($kpi->datos()));
            $laborales = Texto::siNo($kpi->cfg()['resumen_horas_laborales'] ?? 'SI'); // D2 unificada: horas laborales (NO = regla del original, solo para conciliar)

            return (new ResumenServicio($kpi->calendario(), $kpi->datos(), $nombres, $laborales))->calcular($anio, $solo);
        });
        $kp = CacheIndicadores::recordar('todos:'.$ym.':'.(int) $p->verKpiRestringido().(int) $p->verCostos(), fn () => FuenteIndicadores::kpi()->todos($ym, $p->verKpiRestringido(), $p->verCostos()));

        return view('tic::resumen.index', [
            'anio' => $anio, 'anios' => range($hoy + 1, 2024), 'empresa' => $emp, 'empresas' => PlataformaTiCatalogo::EMPRESAS,
            's' => $res['scopes'][$emp], 'horasLaborales' => $res['horasLaborales'], 'hoy' => $res['hoy'],
            'kpis' => $kp['porEmpresa'][$emp]['items'], 'kpiResumen' => $kp['porEmpresa'][$emp]['resumen'], 'kpiPeriodo' => $kp['periodo'], 'ym' => $ym,
            'equipoCompleto' => $p->verCostos(),
        ]);
    }
}
