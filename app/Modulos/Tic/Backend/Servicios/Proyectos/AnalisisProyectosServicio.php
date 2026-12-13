<?php

namespace App\Modulos\Tic\Backend\Servicios\Proyectos;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\DatosPlataformaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\HorasAutomaticasServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\RoiServicio;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Datos calculados de proyectos: horas reales automáticas (§3.0.5), ROI de un proyecto y del portafolio (§3.5).
 * Lee las tablas con DatosPlataformaServicio (nombres de campo de la Plataforma TI) y usa el motor puro.
 * Las horas automáticas se guardan 7 minutos en caché (CACHE_SEG = 420 del original) con una firma de las tablas
 * de tareas, casos y perfiles: cualquier cambio en ellas cambia la firma y se recalculan.
 */
class AnalisisProyectosServicio
{
    protected ?array $cfg = null;

    protected ?array $proyectos = null;

    protected ?array $tareas = null;

    protected ?array $casos = null;

    protected ?array $usuarios = null;

    protected ?array $horas = null;

    protected ?RoiServicio $roi = null;

    public function __construct(protected ?string $hoy = null)
    {
        $this->hoy ??= Fecha::ahora()->format('Y-m-d');
    }

    public function hoy(): string
    {
        return $this->hoy;
    }

    public function cfg(): array
    {
        return $this->cfg ??= ConfiguracionTiServicio::todo();
    }

    public function proyectos(): array
    {
        return $this->proyectos ??= DatosPlataformaServicio::proyectos();
    }

    public function tareas(): array
    {
        return $this->tareas ??= DatosPlataformaServicio::tareas();
    }

    public function casos(): array
    {
        return $this->casos ??= DatosPlataformaServicio::casos();
    }

    /** Usuarios activos del equipo (perfil TI activo): correo => Nombre, Rol, CostoHora, Linea, id. */
    public function usuarios(): array
    {
        return $this->usuarios ??= DatosPlataformaServicio::usuarios();
    }

    /** correo => costo hora. */
    public function tarifas(): array
    {
        return array_map(fn ($u) => (float) ($u['CostoHora'] ?? 0), $this->usuarios());
    }

    /** Firma de los datos de los que dependen las horas automáticas. */
    protected function firma(): string
    {
        $q = fn (string $t, string $p) => "(select count(*)::text || '|' || coalesce(max(\"{$p}_FECHAMODIFICADO\")::text, '') || '|' || coalesce(max(\"{$p}_FECHACREADO\")::text, '') || '|' || coalesce(max(\"{$p}_FECHAELIMINADO\")::text, '') from \"{$t}\")";
        $r = DB::selectOne('select '.$q('TIC_PROYECTOS_TAREAS', 'TIPT').' as t, '.$q('TIC_SOLICITUDES', 'TISO').' as s, '.$q('TIC_PERFILES', 'TIPF').' as p, '.$q('TIC_PROYECTOS', 'TIPR').' as r');

        return md5(json_encode([(array) $r, $this->hoy, $this->cfg()['horas_mes'] ?? null, $this->cfg()['pct_actividades'] ?? null]));
    }

    /** Horas automáticas: filas {TareaID, ProyectoID, Email, Fecha, Horas, CostoHora, Costo}. */
    public function horas(): array
    {
        if ($this->horas !== null) {
            return $this->horas;
        }
        $calc = fn () => (new HorasAutomaticasServicio($this->cfg()))->calcular($this->casos(), $this->tareas(), $this->tarifas(), $this->hoy);
        try {
            return $this->horas = Cache::remember('tic:pti:horas:'.$this->firma(), 420, $calc);
        } catch (\Throwable) {
            return $this->horas = $calc();
        }
    }

    public function roiServicio(): RoiServicio
    {
        return $this->roi ??= new RoiServicio($this->cfg(), $this->tarifas());
    }

    /** Fila del proyecto (formato Plataforma TI) por TIPR_ID. */
    public function proyecto(int $id): ?array
    {
        foreach ($this->proyectos() as $p) {
            if ((int) $p['_id'] === $id) {
                return $p;
            }
        }

        return null;
    }

    /**
     * ROI de un proyecto (api_roiProyecto gs:5320). $borrador trae los valores del formulario sin guardar:
     * BeneficioMensual, MinutosTarea, VecesMes, CostoDirecto, CostoMensual, HorizonteMeses, Obligatorio, Estado.
     */
    public function roiProyecto(?int $id, array $borrador = []): ?array
    {
        $base = $id ? $this->proyecto($id) : null;
        if ($id && ! $base) {
            return null;
        }
        $p = $base ?? ['ID' => '', 'Estado' => 'Planeado', 'Responsable' => ''];
        foreach (['BeneficioMensual', 'MinutosTarea', 'VecesMes', 'CostoDirecto', 'CostoMensual', 'HorizonteMeses'] as $k) {
            if (array_key_exists($k, $borrador)) {
                $p[$k] = $borrador[$k] === '' || $borrador[$k] === null ? 0 : (float) str_replace(',', '.', (string) $borrador[$k]);
            }
        }
        if (array_key_exists('Obligatorio', $borrador)) {
            $p['Obligatorio'] = in_array($borrador['Obligatorio'], ['Sí', 'Si', '1', 1, true, 'on'], true) ? 'Sí' : 'No';
        }
        if (isset($borrador['Estado']) && in_array($borrador['Estado'], PlataformaTiCatalogo::ESTADOS_PROYECTO, true)) {
            $p['Estado'] = $borrador['Estado'];
        }

        return $this->roiServicio()->roiProyecto($p, $this->horas(), $this->tareas());
    }

    /** Cuadro de portafolio (api_roiPortafolio gs:5308): una fila por proyecto no cancelado, ordenadas por decisión y ROI. */
    public function portafolio(string $empresa = ''): array
    {
        $emp = in_array($empresa, PlataformaTiCatalogo::EMPRESAS, true) ? $empresa : '';
        $roi = $this->roiServicio();
        $filas = [];
        foreach ($this->proyectos() as $p) {
            if ($p['Estado'] !== 'Cancelado' && (! $emp || $p['Empresa'] === $emp)) {
                $filas[] = $roi->roiProyecto($p, $this->horas(), $this->tareas()) + ['_id' => $p['_id']];
            }
        }
        $orden = ['Se implementa' => 0, 'Se evalúa' => 1, 'No se implementa' => 2];
        usort($filas, function ($a, $b) use ($orden) {
            $oa = $a['medible'] ? ($orden[$a['decision']] ?? 3) : 3;
            $ob = $b['medible'] ? ($orden[$b['decision']] ?? 3) : 3;

            return $oa <=> $ob ?: ($b['roiPct'] ?? -1e9) <=> ($a['roiPct'] ?? -1e9);
        });
        $cfg = $this->cfg();

        return ['filas' => $filas, 'resumen' => RoiServicio::resumen($filas), 'metaMeses' => (float) $cfg['kpi_meta_14'] ?: 12, 'metaMesesMax' => (float) $cfg['kpi_meta_14_max'] ?: 24];
    }

    /** Horas reales por TIPT_ID (para la ficha y el tablero). */
    public function horasPorTarea(): array
    {
        $codigoAId = [];
        foreach ($this->tareas() as $t) {
            $codigoAId[$t['ID']] = (int) $t['_id'];
        }
        $out = [];
        foreach (HorasAutomaticasServicio::totalPor($this->horas(), 'TareaID') as $cod => $h) {
            if (isset($codigoAId[$cod])) {
                $out[$codigoAId[$cod]] = round($h, 2);
            }
        }

        return $out;
    }
}
