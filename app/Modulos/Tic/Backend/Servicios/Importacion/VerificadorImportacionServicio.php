<?php

namespace App\Modulos\Tic\Backend\Servicios\Importacion;

use App\Modulos\Tic\Backend\Catalogos\KpiCatalogo;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\DatosPlataformaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\KpiMotorServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PresupuestoServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;

/**
 * Prueba de aceptación de la fase 1 (§1.24 «Verificación posterior», --verificar).
 * Calcula los 14 KPI de los últimos 12 meses, por compañía y consolidado, dos veces con el mismo motor:
 *   A) sobre las filas del .xlsx tal como vienen del Sheet (el original);
 *   B) sobre lo que quedó en las tablas de OpForce (DatosPlataformaServicio).
 * Y compara además los conteos por estado y la suma de Costo. Tolerancia 0,1.
 */
class VerificadorImportacionServicio
{
    public const TOLERANCIA = 0.1;

    protected ConversionTi $cv;

    public function __construct(protected LectorLibro $libro, protected ?LectorLibro $presupuesto = null, protected ?LectorLibro $inventario = null)
    {
        $this->cv = new ConversionTi;
    }

    /** Filas de una pestaña con fechas en ISO y números como número (forma de la hoja para el motor). */
    protected function hoja(string $nombre): array
    {
        $dt = PlataformaTiCatalogo::FECHA_HORA[$nombre] ?? [];
        $d = PlataformaTiCatalogo::SOLO_FECHA[$nombre] ?? [];
        $out = [];
        foreach ($this->libro->tabla($nombre, PlataformaTiCatalogo::SCHEMA[$nombre] ?? [])['filas'] as $r) {
            foreach ($r as $k => $v) {
                if (in_array($k, $dt, true)) {
                    $r[$k] = $this->cv->iso($v);
                } elseif (in_array($k, $d, true)) {
                    $r[$k] = $this->cv->iso($v, true);
                } elseif (in_array($k, ['Responsable', 'EmailSolicitante', 'Email', 'Correo'], true)) {
                    $r[$k] = Texto::correo($v);
                } elseif (in_array($k, ['Horas', 'CostoHora', 'Costo', 'HorasEst', 'Calificacion', 'Reaperturas', 'BeneficioMensual', 'MinutosTarea', 'VecesMes', 'CostoDirecto', 'CostoMensual', 'Minutos'], true)) {
                    // antes que el caso fecha: el Sheet a veces tiene números con formato de fecha (Calificacion 5 → 05/01/1900)
                    $r[$k] = Texto::numero($v);
                } elseif ($v instanceof \DateTimeInterface) {
                    $r[$k] = $v->format('Y-m');
                } else {
                    $r[$k] = $v === null ? '' : trim((string) (is_float($v) && floor($v) == $v ? (int) $v : $v));
                }
            }
            if (isset($r['Empresa'])) {
                $r['Empresa'] = ConfiguracionTiServicio::empresaCanonica($r['Empresa']);
            }
            $out[] = $r;
        }

        return $out;
    }

    /** Los datos del motor armados directamente desde el .xlsx. */
    public function datosOriginales(\DateTimeImmutable $ahora, int $anio): array
    {
        $usuarios = [];
        foreach ($this->hoja('Usuarios') as $u) {
            if ($u['Email'] && ($u['Activo'] ?? '') !== 'No') {
                $usuarios[$u['Email']] = ['Nombre' => $u['Nombre'], 'Rol' => $u['Rol'], 'CostoHora' => Texto::numero($u['CostoHora'] ?? 0)];
            }
        }
        $reab = [];
        foreach ($this->hoja('Comentarios') as $c) {
            if (($c['Tipo'] ?? '') === 'Caso' && str_starts_with((string) ($c['Texto'] ?? ''), 'Reabierto:')) {
                $reab[$c['Ref']] = ($reab[$c['Ref']] ?? 0) + 1;
            }
        }
        if ($this->inventario || $this->libro->tiene('FOR-TI-004')) {
            $lib = $this->inventario ?? $this->libro;
            $inv = $this->cv->tablaForTi004($lib->filas($lib->tiene('FOR-TI-004') ? 'FOR-TI-004' : $lib->nombres()[0]));
            foreach ($inv as &$e) {
                $e['Empresa'] = ConfiguracionTiServicio::empresaCanonica($e['Empresa']);
            }
            unset($e);
        } else {
            $inv = $this->hoja('Inventario');
        }
        $pres = null;
        $lp = $this->presupuesto ?? ($this->libro->tiene(PlataformaTiCatalogo::EMPRESAS[0]) ? $this->libro : null);
        if ($lp) {
            $srv = new PresupuestoServicio;
            $emps = [];
            foreach (PlataformaTiCatalogo::EMPRESAS as $e) {
                if ($lp->tiene($e)) {
                    $emps[] = $srv->leerPestana($e, $lp->filas($e));
                }
            }
            $facs = $lp->tiene('FACTURAS') ? $srv->leerFacturas($lp->filas('FACTURAS')) : [];
            foreach ($facs as &$f) {
                $f['Compania'] = ConfiguracionTiServicio::empresaCanonica($f['Compania']);
            }
            unset($f);
            $pres = $emps ? ['anio' => $anio, 'empresas' => $emps, 'facturas' => $facs] : null;
        }
        $fotos = [];
        foreach ($this->hoja('IndHistorial') as $h) {
            $alc = $h['Empresa'] === '' || mb_strtolower($h['Empresa']) === 'consolidado' ? 'consolidado' : $h['Empresa'];
            $fotos[$h['Indicador'].'|'.$alc.'|'.substr((string) $h['Periodo'], 0, 7)] = ['Resultado' => Texto::numero($h['Resultado']), 'Numerador' => Texto::numero($h['Numerador']), 'Denominador' => Texto::numero($h['Denominador'])];
        }

        return [
            'casos' => $this->hoja('Casos'), 'proyectos' => $this->hoja('Proyectos'), 'tareas' => $this->hoja('Tareas'), 'mant' => $this->hoja('Mantenimientos'), 'inv' => $inv,
            'rondas' => $this->hoja('EncRondas'), 'respuestas' => $this->hoja('EncRespuestas'), 'usuarios' => $usuarios, 'reabiertos' => $reab,
            'presupuesto' => $pres, 'fotos' => $fotos, 'ahora' => $ahora, 'hoy' => $ahora->format('Y-m-d'),
        ];
    }

    /**
     * @return array{comparaciones:int,diferencias:list<string>,conteos:array}
     */
    public function verificar(?\DateTimeImmutable $ahora = null, int $meses = 12): array
    {
        $ahora ??= Fecha::ahora();
        $cfg = ConfiguracionTiServicio::todo();
        $anio = (int) $cfg['anio_presupuesto'];
        $y = (int) $ahora->format('Y');
        $cal = new CalendarioLaboralServicio($cfg, ConfiguracionTiServicio::festivos([$y - 1, $y, $y + 1], $cfg));
        $origen = $this->datosOriginales($ahora, $anio);
        $zafora = DatosPlataformaServicio::paraKpi($ahora);
        $A = new KpiMotorServicio($cal, $cfg, $origen);
        $B = new KpiMotorServicio($cal, $cfg, $zafora);
        $dif = [];
        $n = 0;
        $igual = fn ($a, $b) => ($a === null && $b === null) || ($a !== null && $b !== null && abs((float) $a - (float) $b) <= self::TOLERANCIA);
        foreach (array_merge(['consolidado'], PlataformaTiCatalogo::EMPRESAS) as $emp) {
            for ($k = $meses - 1; $k >= 0; $k--) {
                $ym = Fecha::sumarMesesYm($ahora->format('Y-m'), -$k);
                foreach (KpiCatalogo::ids() as $id) {
                    $a = $A->calcular($id, $ym, $emp);
                    $b = $B->calcular($id, $ym, $emp);
                    $n++;
                    foreach (['valor', 'num', 'den'] as $campo) {
                        if (! $igual($a[$campo], $b[$campo])) {
                            $dif[] = "$id $ym $emp: $campo original=".json_encode($a[$campo]).' zafora='.json_encode($b[$campo]);
                        }
                    }
                }
            }
        }
        // conteos por estado y suma de costos
        $conteo = fn (array $filas, string $campo) => array_count_values(array_map(fn ($r) => (string) ($r[$campo] ?? ''), $filas));
        $conteos = [];
        foreach (['casos' => 'Estado', 'proyectos' => 'Estado', 'tareas' => 'Estado'] as $t => $campo) {
            $o = $conteo($origen[$t], $campo);
            $z = $conteo($zafora[$t], $campo);
            ksort($o);
            ksort($z);
            $conteos[$t] = ['original' => $o, 'zafora' => $z];
            $n++;
            if ($o != $z) {
                $dif[] = "Conteo de $t por estado: original=".json_encode($o, JSON_UNESCAPED_UNICODE).' zafora='.json_encode($z, JSON_UNESCAPED_UNICODE);
            }
        }
        $so = array_sum(array_map(fn ($r) => (float) $r['Costo'], $origen['casos']));
        $sz = array_sum(array_map(fn ($r) => (float) $r['Costo'], $zafora['casos']));
        $conteos['costoCasos'] = ['original' => $so, 'zafora' => $sz];
        $n++;
        if (abs($so - $sz) > self::TOLERANCIA) {
            $dif[] = "Suma de Costo de los casos: original=$so zafora=$sz";
        }

        return ['comparaciones' => $n, 'diferencias' => $dif, 'conteos' => $conteos];
    }
}
