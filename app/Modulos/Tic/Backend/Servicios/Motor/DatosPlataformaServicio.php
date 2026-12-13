<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use Illuminate\Support\Facades\DB;

/**
 * Lee las tablas de OpForce y las entrega al motor con los nombres de campo de la Plataforma TI
 * (Casos, Proyectos, Tareas, Mantenimientos, Inventario…). Es el puente entre la base y los servicios puros:
 * KpiMotorServicio, HorasAutomaticasServicio, RoiServicio y la verificación del importador.
 * Depende de las tablas de Infraestructura (equipos y mantenimientos) solo para leer (declarado en el LEEME).
 */
class DatosPlataformaServicio
{
    protected static function f(mixed $v): string
    {
        if ($v === null || $v === '') {
            return '';
        }

        return str_replace(' ', 'T', substr((string) $v, 0, 19));
    }

    protected static function d(mixed $v): string
    {
        return $v === null ? '' : substr((string) $v, 0, 10);
    }

    /** Correos de los usuarios por id. */
    protected static function correos(): array
    {
        return DB::table('users')->pluck('email', 'id')->map(fn ($e) => mb_strtolower((string) $e))->all();
    }

    protected static function nombreEmpleador(): array
    {
        $out = [];
        foreach (ConfiguracionTiServicio::equivalencias() as $nombre => $id) {
            if ($id && ! isset($out[$id])) {
                $out[(int) $id] = $nombre;
            }
        }

        return $out;
    }

    public static function casos(): array
    {
        $u = self::correos();
        $emp = self::nombreEmpleador();
        $estado = array_flip(PlataformaTiCatalogo::ESTADO_CASO_A_ZAFORA);
        $prio = array_flip(PlataformaTiCatalogo::PRIORIDAD_A_ZAFORA);
        $equipos = self::codigosEquipo();
        // Los casos de gestión de usuarios (ingresos y retiros de Gestión Humana) no cuentan en KPI, horas, costos ni tableros.
        $filas = DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')
            ->whereRaw('coalesce("TISO_LINEA", \'\') <> ?', [PlataformaTiCatalogo::LINEA_USUARIOS])->orderBy('TISO_ID')->get();
        $cod = [];
        foreach ($filas as $s) {
            $cod[$s->TISO_ID] = $s->TISO_CODIGOPTI ?: 'TIC-'.str_pad((string) $s->TISO_ID, 5, '0', STR_PAD_LEFT);
        }
        $out = [];
        foreach ($filas as $s) {
            $out[] = [
                'ID' => $cod[$s->TISO_ID], '_id' => $s->TISO_ID, 'Creado' => self::f($s->TISO_FECHACREADO), 'Origen' => $s->TISO_ORIGEN === 'formulario' ? 'Formulario' : ($s->TISO_ORIGEN ? 'Manual' : ''),
                'Empresa' => $s->TISO_EMPRESA ?: ($emp[(int) $s->EMPL_ID] ?? ''), 'Linea' => (string) $s->TISO_LINEA, 'Solicitante' => (string) $s->TISO_SOLICITANTENOMBRE,
                'EmailSolicitante' => mb_strtolower((string) ($s->TISO_SOLICITANTECORREO ?: ($u[$s->USER_ID] ?? ''))), 'Asunto' => (string) $s->TISO_TITULO,
                'Prioridad' => $prio[$s->TISO_PRIORIDAD] ?? 'Media', 'Estado' => $estado[$s->TISO_ESTADO] ?? 'Nuevo',
                'Responsable' => mb_strtolower((string) (($s->TISO_ASIGNADO ? ($u[$s->TISO_ASIGNADO] ?? '') : '') ?: $s->TISO_RESPONSABLECORREO)),
                'Asignado' => self::f($s->TISO_FECHAASIGNADO), 'PrimeraRespuesta' => self::f($s->TISO_FECHAPRIMERARESPUESTA), 'Resuelto' => self::f($s->TISO_FECHARESOLUCION),
                'Reincidente' => $s->TISO_REINCIDENTE ? 'Sí' : 'No', 'CasoRelacionado' => $s->TISO_RELACIONADO ? ($cod[$s->TISO_RELACIONADO] ?? '') : '',
                'LimiteRespuesta' => self::f($s->TISO_VENCERESPUESTA), 'LimiteResolucion' => self::f($s->TISO_VENCESOLUCION),
                'AlertaResp' => self::f($s->TISO_ALERTARESP), 'AlertaSLA' => self::f($s->TISO_ALERTASLA), 'AlertaPrevResp' => self::f($s->TISO_ALERTAPREVRESP), 'AlertaPrevSLA' => self::f($s->TISO_ALERTAPREVSLA),
                'Actualizado' => self::f($s->TISO_FECHAMODIFICADO), 'Cliente' => (string) $s->TISO_CLIENTE, 'Negocio' => (string) $s->TISO_NEGOCIO, 'Tipo' => (string) $s->TISO_TIPO,
                'Inicio' => self::f($s->TISO_FECHAINICIO), 'Horas' => (float) $s->TISO_HORAS, 'CostoHora' => (float) $s->TISO_COSTOHORA, 'Costo' => (float) $s->TISO_COSTO,
                'Cerrado' => self::f($s->TISO_FECHACIERRE), 'Calificacion' => (int) $s->TISO_CALIFICACION, 'Reaperturas' => (int) $s->TISO_REAPERTURAS,
                'CaidaDesde' => self::f($s->TISO_CAIDADESDE), 'CaidaHasta' => self::f($s->TISO_CAIDAHASTA), 'EquipoID' => $s->ACFI_ID ? ($equipos[$s->ACFI_ID] ?? '') : '',
            ];
        }

        return $out;
    }

    /** ACFI_ID → código visible del equipo (EQ-0001 si se importó; si no, el ACFI_CODIGO). */
    public static function codigosEquipo(): array
    {
        return DB::table('ACTIVOS_FICHAS as a')->join('INFRA_ESPECIFICACIONES as e', 'e.ACFI_ID', '=', 'a.ACFI_ID')
            ->selectRaw('a."ACFI_ID", coalesce(e."INES_CODIGOPTI", a."ACFI_CODIGO") as c')->pluck('c', 'ACFI_ID')->all();
    }

    public static function proyectos(): array
    {
        $u = self::correos();
        $emp = self::nombreEmpleador();
        $prio = array_flip(PlataformaTiCatalogo::PRIORIDAD_A_ZAFORA);

        return DB::table('TIC_PROYECTOS')->whereNull('TIPR_FECHAELIMINADO')->orderBy('TIPR_ID')->get()->map(fn ($p) => [
            'ID' => $p->TIPR_CODIGOPTI ?: 'PRY-'.str_pad((string) $p->TIPR_ID, 3, '0', STR_PAD_LEFT), '_id' => $p->TIPR_ID, 'Nombre' => $p->TIPR_NOMBRE,
            'Empresa' => $p->TIPR_EMPRESA ?: ($emp[(int) $p->EMPL_ID] ?? ''), 'Linea' => (string) $p->TIPR_LINEA,
            'Responsable' => mb_strtolower((string) (($p->TIPR_RESPONSABLE ? ($u[$p->TIPR_RESPONSABLE] ?? '') : '') ?: $p->TIPR_RESPONSABLECORREO)),
            'Estado' => $p->TIPR_ESTADO, 'Prioridad' => $prio[$p->TIPR_PRIORIDAD] ?? 'Media', 'Inicio' => self::d($p->TIPR_FECHAINICIO), 'Compromiso' => self::d($p->TIPR_FECHAFINPLAN),
            'Cierre' => self::d($p->TIPR_FECHAFINREAL), 'AvanceManual' => (int) $p->TIPR_AVANCEMANUAL, 'Creado' => self::f($p->TIPR_FECHACREADO), 'CompromisoOrig' => self::d($p->TIPR_FECHAFINPLANORIGINAL),
            'Reprogramaciones' => (int) $p->TIPR_REPROGRAMACIONES, 'BeneficioMensual' => (float) $p->TIPR_BENEFICIOMENSUAL, 'MinutosTarea' => (float) $p->TIPR_MINUTOSTAREA,
            'VecesMes' => (float) $p->TIPR_VECESMES, 'Obligatorio' => $p->TIPR_OBLIGATORIO ? 'Sí' : 'No', 'CostoDirecto' => (float) $p->TIPR_COSTODIRECTO,
            'CostoMensual' => (float) $p->TIPR_COSTOMENSUAL, 'HorizonteMeses' => (int) $p->TIPR_HORIZONTEMESES,
        ])->all();
    }

    public static function tareas(): array
    {
        $u = self::correos();
        $emp = self::nombreEmpleador();
        $prio = array_flip(PlataformaTiCatalogo::PRIORIDAD_A_ZAFORA);
        $proy = DB::table('TIC_PROYECTOS')->selectRaw('"TIPR_ID", coalesce("TIPR_CODIGOPTI", \'PRY-\' || lpad("TIPR_ID"::text, 3, \'0\')) as c')->pluck('c', 'TIPR_ID')->all();

        return DB::table('TIC_PROYECTOS_TAREAS')->whereNull('TIPT_FECHAELIMINADO')->orderBy('TIPT_ID')->get()->map(fn ($t) => [
            'ID' => $t->TIPT_CODIGOPTI ?: 'T-'.str_pad((string) $t->TIPT_ID, 4, '0', STR_PAD_LEFT), '_id' => $t->TIPT_ID, 'ProyectoID' => $t->TIPR_ID ? ($proy[$t->TIPR_ID] ?? '') : '',
            'Empresa' => $t->TIPT_EMPRESA ?: ($emp[(int) $t->EMPL_ID] ?? ''), 'Linea' => (string) $t->TIPT_LINEA, 'Titulo' => $t->TIPT_NOMBRE,
            'Responsable' => mb_strtolower((string) (($t->TIPT_RESPONSABLE ? ($u[$t->TIPT_RESPONSABLE] ?? '') : '') ?: $t->TIPT_RESPONSABLECORREO)),
            'Estado' => $t->TIPT_ESTADO, 'Prioridad' => $prio[$t->TIPT_PRIORIDAD] ?? 'Media', 'Sprint' => (string) $t->TIPT_SPRINT, 'Compromiso' => self::d($t->TIPT_FECHALIMITE),
            'Cierre' => self::d($t->TIPT_FECHAHECHA), 'Creada' => self::f($t->TIPT_FECHACREADO), 'HorasEst' => (float) $t->TIPT_HORASEST, 'Fase' => (string) $t->TIPT_FASE, 'Inicio' => self::d($t->TIPT_FECHAINICIO),
        ])->all();
    }

    public static function inventario(): array
    {
        $tipo = array_flip(PlataformaTiCatalogo::INV_TIPO_A_ZAFORA);

        return DB::table('ACTIVOS_FICHAS as a')->join('INFRA_ESPECIFICACIONES as e', 'e.ACFI_ID', '=', 'a.ACFI_ID')
            ->whereNull('a.ACFI_FECHAELIMINADO')->whereNull('e.INES_FECHAELIMINADO')->orderBy('a.ACFI_ID')->get()->map(fn ($x) => [
                'ID' => $x->INES_CODIGOPTI ?: $x->ACFI_CODIGO, '_id' => $x->ACFI_ID, 'Empresa' => (string) $x->INES_EMPRESATEXTO, 'Ciudad' => (string) $x->INES_CIUDAD,
                'Usuario' => (string) $x->INES_USUARIONOMBRE, 'Tipo' => $tipo[$x->INES_TIPO] ?? $x->INES_TIPO, 'Etiqueta' => (string) $x->INES_ETIQUETA,
                'Estado' => $x->INES_ESTADOPTI ?: ($x->ACFI_ESTADO === 'BAJA' ? 'De baja' : 'Activo'), 'SO' => (string) $x->INES_SISTEMAOPERATIVO,
                'Marca' => (string) $x->ACFI_MARCA, 'Modelo' => (string) $x->ACFI_MODELO, 'Serial' => (string) $x->ACFI_SERIAL, 'NombreEquipo' => (string) $x->INES_HOSTNAME,
                'RamGB' => (float) $x->INES_RAMGB, 'DiscoGB' => (float) $x->INES_DISCOGB, 'TipoDisco' => (string) $x->INES_TIPODISCO, 'ValorCompra' => (float) $x->ACFI_PRECIOCOMPRA,
                'FechaFactura' => self::d($x->ACFI_FECHACOMPRA), 'FechaIngreso' => self::d($x->INES_FECHAINGRESO), 'UltMantenimiento' => self::d($x->ACFI_FECHAULTIMOMTTO),
            ])->all();
    }

    public static function mantenimientos(): array
    {
        $u = self::correos();
        $eq = self::codigosEquipo();

        return DB::table('INFRA_MANTENIMIENTOS')->whereNull('INMA_FECHAELIMINADO')->orderBy('INMA_ID')->get()->map(fn ($m) => [
            'ID' => $m->INMA_CODIGOPTI ?: 'MT-'.str_pad((string) $m->INMA_ID, 4, '0', STR_PAD_LEFT), '_id' => $m->INMA_ID, 'EquipoID' => $eq[$m->ACFI_ID] ?? '',
            'Empresa' => (string) $m->INMA_EMPRESA, 'Programada' => self::d($m->INMA_PROGRAMADA), 'Hecha' => self::d($m->INMA_HECHA),
            'Responsable' => mb_strtolower((string) (($m->INMA_RESPONSABLE ? ($u[$m->INMA_RESPONSABLE] ?? '') : '') ?: $m->INMA_RESPONSABLECORREO)),
            'Minutos' => (int) $m->INMA_MINUTOS, 'CostoHora' => (float) $m->INMA_COSTOHORA, 'Costo' => (float) $m->INMA_COSTO,
        ])->all();
    }

    /** Usuarios activos del equipo con su rol de la Plataforma TI: correo => [Nombre, Rol, CostoHora, Linea]. */
    public static function usuarios(): array
    {
        $roles = array_flip(PlataformaTiCatalogo::ROL_A_SPATIE);
        $rolPorUsuario = DB::table('model_has_roles as m')->join('roles as r', 'r.id', '=', 'm.role_id')
            ->whereIn('r.name', ['ti-admin', 'ti-equipo', 'ti-gerencia'])->get(['m.model_id', 'r.name'])
            ->sortBy(fn ($x) => array_search($x->name, ['ti-admin', 'ti-equipo', 'ti-gerencia'], true))
            ->groupBy('model_id')->map(fn ($g) => $roles[$g->first()->name])->all();
        $out = [];
        foreach (DB::table('TIC_PERFILES as p')->join('users as u', 'u.id', '=', 'p.USER_ID')->whereNull('p.TIPF_FECHAELIMINADO')->where('p.TIPF_ACTIVO', true)->get(['u.id', 'u.email', 'u.name', 'p.TIPF_COSTOHORA', 'p.TIPF_LINEA']) as $x) {
            $out[mb_strtolower($x->email)] = ['Nombre' => $x->name, 'Rol' => $rolPorUsuario[$x->id] ?? 'Solicitante', 'CostoHora' => (float) $x->TIPF_COSTOHORA, 'Linea' => (string) $x->TIPF_LINEA, 'id' => $x->id];
        }

        return $out;
    }

    /** Casos (código) → número de notas de reapertura. */
    public static function reabiertos(): array
    {
        return DB::table('TIC_SOLICITUDES_NOTAS as n')->join('TIC_SOLICITUDES as s', 's.TISO_ID', '=', 'n.TISO_ID')
            ->where('n.TISN_EVENTO', 'reapertura')->whereNull('n.TISN_FECHAELIMINADO')
            ->selectRaw('coalesce(s."TISO_CODIGOPTI", \'TIC-\' || lpad(s."TISO_ID"::text, 5, \'0\')) as c, count(*) as n')->groupBy('c')->pluck('n', 'c')->map(fn ($n) => (int) $n)->all();
    }

    public static function encuestas(): array
    {
        $rondas = DB::table('TIC_ENCUESTAS')->whereNull('TIEN_FECHAELIMINADO')->get();
        $cod = $rondas->mapWithKeys(fn ($r) => [$r->TIEN_ID => $r->TIEN_CODIGOPTI ?: 'ER-'.$r->TIEN_ID])->all();

        return [
            'rondas' => $rondas->map(fn ($r) => ['ID' => $cod[$r->TIEN_ID], 'Periodo' => $r->TIEN_PERIODO, 'Ym' => $r->TIEN_YM, 'Tipo' => $r->TIEN_TIPO, 'Estado' => $r->TIEN_ESTADO, 'Sistemas' => json_decode((string) $r->TIEN_SISTEMAS, true) ?: []])->all(),
            'respuestas' => DB::table('TIC_ENCUESTAS_RESPUESTAS')->whereNull('TIER_FECHAELIMINADO')->get()->map(fn ($x) => [
                'ID' => $x->TIER_CODIGOPTI, 'Ronda' => $cod[$x->TIEN_ID] ?? '', 'Correo' => $x->TIER_CORREO, 'Empresa' => (string) $x->TIER_EMPRESA,
                'Respondio' => self::f($x->TIER_RESPONDIO), 'Calificaciones' => json_decode((string) $x->TIER_CALIFICACIONES, true) ?: [],
            ])->all(),
        ];
    }

    /** Presupuesto del año desde TIC_PRESUPUESTO_* y TIC_FACTURAS, con la forma de PresupuestoServicio. */
    public static function presupuesto(int $anio): ?array
    {
        $empresas = [];
        $mm = fn ($r, $p) => array_map(fn ($m) => (float) $r->{$p.'_M'.str_pad((string) $m, 2, '0', STR_PAD_LEFT)}, range(1, 12));
        foreach (DB::table('TIC_PRESUPUESTO_NOMINA')->where('TPNO_ANIO', $anio)->whereNull('TPNO_FECHAELIMINADO')->orderBy('TPNO_ORDEN')->get() as $r) {
            $e = &$empresas[$r->TPNO_EMPRESA];
            $e ??= ['empresa' => $r->TPNO_EMPRESA, 'nomina' => array_fill_keys(['salarios', 'auxilios', 'bonifPrest', 'bonifNoPrest', 'segSocial', 'prestaciones'], PresupuestoServicio::ceros()), 'colaboradores' => [], 'gastos' => []];
            $meses = $mm($r, 'TPNO');
            $seg = $r->TPNO_SALUD + $r->TPNO_PENSION + $r->TPNO_ARL + $r->TPNO_CAJA + $r->TPNO_ICBF + $r->TPNO_SENA;
            $pre = $r->TPNO_CESANTIAS + $r->TPNO_INTCESANTIAS + $r->TPNO_PRIMA + $r->TPNO_VACACIONES;
            foreach ($meses as $i => $cm) {
                if ($cm > 0) {
                    $e['nomina']['salarios'][$i] += (float) $r->TPNO_SALARIO;
                    $e['nomina']['auxilios'][$i] += (float) ($r->TPNO_AUXTRANSPORTE + $r->TPNO_OTROAUXILIO);
                    $e['nomina']['bonifNoPrest'][$i] += (float) $r->TPNO_BONIFNOPREST;
                    $e['nomina']['bonifPrest'][$i] += (float) $r->TPNO_BONIFPREST;
                    $e['nomina']['segSocial'][$i] += (float) $seg;
                    $e['nomina']['prestaciones'][$i] += (float) $pre;
                }
            }
            $e['colaboradores'][] = ['nombre' => $r->TPNO_NOMBRE, 'costoMensual' => (float) $r->TPNO_COSTOMENSUAL, 'costoAnual' => array_sum($meses), 'mesesActivos' => count(array_filter($meses, fn ($x) => $x > 0)), 'userId' => $r->USER_ID];
            unset($e);
        }
        foreach (DB::table('TIC_PRESUPUESTO_GASTOS')->where('TPGA_ANIO', $anio)->whereNull('TPGA_FECHAELIMINADO')->orderBy('TPGA_ORDEN')->get() as $g) {
            $empresas[$g->TPGA_EMPRESA] ??= ['empresa' => $g->TPGA_EMPRESA, 'nomina' => array_fill_keys(['salarios', 'auxilios', 'bonifPrest', 'bonifNoPrest', 'segSocial', 'prestaciones'], PresupuestoServicio::ceros()), 'colaboradores' => [], 'gastos' => []];
            $ms = $mm($g, 'TPGA');
            $empresas[$g->TPGA_EMPRESA]['gastos'][] = ['categoria' => $g->TPGA_CATEGORIA, 'concepto' => $g->TPGA_CONCEPTO, 'meses' => $ms, 'total' => array_sum($ms)];
        }
        if (! $empresas) {
            return null;
        }
        // orden de las compañías de la plataforma (la primera recibe las facturas sin compañía en el consolidado)
        $pos = fn ($e) => ($i = array_search($e, PlataformaTiCatalogo::EMPRESAS, true)) === false ? 99 : $i;
        uksort($empresas, fn ($a, $b) => $pos($a) <=> $pos($b));
        $facturas = DB::table('TIC_FACTURAS')->whereNull('TIFA_FECHAELIMINADO')->get()->map(fn ($f) => [
            'Fecha' => self::d($f->TIFA_FECHA), 'Compania' => (string) $f->TIFA_EMPRESA, 'NIT' => (string) $f->TIFA_NIT, 'Factura' => (string) $f->TIFA_NUMERO,
            'Categoria' => (string) $f->TIFA_CATEGORIA, 'Total' => (float) $f->TIFA_TOTAL, 'Estado' => $f->TIFA_ESTADO,
        ])->all();

        return ['anio' => $anio, 'empresas' => array_values($empresas), 'facturas' => $facturas];
    }

    public static function fotos(): array
    {
        $out = [];
        foreach (DB::table('TIC_KPI_HISTORIAL')->whereNull('TIKH_FECHAELIMINADO')->get() as $h) {
            $out[$h->TIKH_INDICADOR.'|'.$h->TIKH_ALCANCE.'|'.$h->TIKH_PERIODO] = ['Resultado' => $h->TIKH_RESULTADO, 'Numerador' => $h->TIKH_NUMERADOR, 'Denominador' => $h->TIKH_DENOMINADOR];
        }

        return $out;
    }

    /** Todos los datos que necesita KpiMotorServicio. */
    public static function paraKpi(?\DateTimeImmutable $ahora = null): array
    {
        $cfg = ConfiguracionTiServicio::todo();
        $enc = self::encuestas();

        return [
            'casos' => self::casos(), 'proyectos' => self::proyectos(), 'tareas' => self::tareas(), 'mant' => self::mantenimientos(), 'inv' => self::inventario(),
            'rondas' => $enc['rondas'], 'respuestas' => $enc['respuestas'], 'usuarios' => self::usuarios(), 'reabiertos' => self::reabiertos(),
            'presupuesto' => self::presupuesto((int) $cfg['anio_presupuesto']), 'fotos' => self::fotos(),
            'ahora' => $ahora ?? Fecha::ahora(), 'hoy' => ($ahora ?? Fecha::ahora())->format('Y-m-d'),
        ];
    }

    /** Motor de KPI listo para usar con los datos de la base. */
    public static function motorKpi(?\DateTimeImmutable $ahora = null): KpiMotorServicio
    {
        $cfg = ConfiguracionTiServicio::todo();
        $y = (int) date('Y');
        $cal = new CalendarioLaboralServicio($cfg, ConfiguracionTiServicio::festivos([$y - 1, $y, $y + 1], $cfg));

        return new KpiMotorServicio($cal, $cfg, self::paraKpi($ahora));
    }
}
