<?php

namespace App\Modulos\Mantenimiento\Backend\Controladores;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Mantenimiento\Backend\Controladores\Concerns\Consultas;
use App\Modulos\Mantenimiento\Backend\Modelos\Programacion;
use App\Modulos\Mantenimiento\Backend\Servicios\BibliotecaServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\RequerimientosServicio;
use App\Modulos\Mantenimiento\Backend\Validaciones\GuardarEquipoValidacion;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Mantenimiento · Equipos: lista con semáforo, registro en 3 pasos (tipo → datos →
 * último mantenimiento), varias unidades de una vez, edición, hoja de vida y su PDF.
 * Los equipos son ACTIVOS_FICHAS; el registro lo hace Services\Equipos::crear().
 */
class EquiposControlador extends Controller
{
    use Consultas;

    public function index(Request $request)
    {
        if (! $this->listo()) {
            return view('mantenimiento::equipos.index', ['listo' => false] + $this->comunes());
        }
        $f = $request->only(['grupo', 'area', 'ubicacion', 'tipo', 'estado', 'q', 'operativo']);
        $q = $this->filtrar($this->equipos(), $f);
        if (! empty($f['operativo'])) {
            $q->where('f.ACFI_ESTADOOPERATIVO', $f['operativo']);
        }
        $equipos = $q->orderBy('f.ACFI_CODIGO')->limit(3000)->get();
        // Cada motor (u otro equipo hijo) va justo después de su embarcación si ambos están en la lista.
        $porPadre = $equipos->whereNotNull('ACFI_PADRE_ID')->groupBy('ACFI_PADRE_ID');
        $presentes = $equipos->pluck('ACFI_ID')->flip();
        $equipos = $equipos->reject(fn ($e) => $e->ACFI_PADRE_ID && isset($presentes[$e->ACFI_PADRE_ID]))
            ->flatMap(fn ($e) => collect([$e])->merge($porPadre[$e->ACFI_ID] ?? []))->values();
        $sem = $this->semaforoPorEquipo($equipos->pluck('ACFI_ID'));
        $hijos = $equipos->whereNotNull('ACFI_PADRE_ID')->groupBy('ACFI_PADRE_ID');
        $equipos = $equipos->map(function ($e) use ($sem, $hijos) {
            $s = $sem[$e->ACFI_ID] ?? null;
            $e->estado = $s->estado ?? ($e->MTTI_ID ? 'SIN DATOS' : null);
            $e->sem = $s;
            $e->hijos = $hijos[$e->ACFI_ID] ?? collect();

            return $e;
        });
        // Conteos para los filtros rápidos (sobre la lista sin filtro de estado)
        $porEstado = $equipos->countBy(fn ($e) => $e->estado ?? 'SIN PLAN');
        if (! empty($f['estado'])) {
            $estados = explode(',', $f['estado']);
            $equipos = $equipos->filter(fn ($e) => in_array($e->estado, $estados, true))->values();
        }

        return view('mantenimiento::equipos.index', [
            'listo' => true, 'equipos' => $equipos, 'f' => $f, 'porEstado' => $porEstado,
            'grupos' => $this->grupos(), 'ubicaciones' => $this->ubicaciones(), 'tipos' => $this->tipos(),
        ] + $this->comunes());
    }

    /** Autocompletar de equipos (código, nombre, placa, serial). ?medidor=1 solo los que llevan horómetro/odómetro. */
    public function buscar(Request $request)
    {
        if (! $this->listo()) {
            return response()->json(['items' => []]);
        }
        $q = $this->filtrar($this->equipos(), ['q' => $request->input('q'), 'grupo' => $request->input('grupo')]);
        if ($request->boolean('medidor')) {
            $q->whereRaw($this->sqlMedidor()." <> 'NINGUNO'");
        }
        if ($request->filled('excluir')) {
            $q->where('f.ACFI_ID', '<>', (int) $request->input('excluir'));
        }
        $items = $q->orderBy('f.ACFI_CODIGO')->limit(15)->get()->map(fn ($e) => $this->item($e));

        return response()->json(['items' => $items]);
    }

    /** Asistente de registro en 3 pasos. ?tipo= preselecciona; ?padre= deja el equipo padre listo (motor de una embarcación). */
    public function create(Request $request)
    {
        if (! $this->listo()) {
            return view('mantenimiento::equipos.create', ['listo' => false] + $this->comunes());
        }
        $padre = $request->filled('padre') ? $this->equipos()->where('f.ACFI_ID', (int) $request->input('padre'))->first() : null;

        return view('mantenimiento::equipos.create', [
            'listo' => true, 'tipos' => $this->tiposConPlantillas(), 'grupos' => $this->grupos(), 'ubicaciones' => $this->ubicaciones(),
            'personas' => $this->personas(), 'alias' => $this->opcionesAlias(), 'tipoSel' => $request->input('tipo'),
            'padre' => $padre ? $this->item($padre) : null,
        ] + $this->comunes());
    }

    public function store(GuardarEquipoValidacion $request)
    {
        $d = $request->validated();
        $ultimos = [];
        foreach ($d['ultimos'] ?? [] as $plantillaId => $u) {
            if (! empty($u['nose'])) {
                continue;
            }
            $fecha = $u['fecha'] ?? null;
            $lect = LecturasServicio::numero($u['lectura'] ?? null);
            if ($fecha || $lect !== null) {
                $ultimos[(int) $plantillaId] = array_filter(['fecha' => $fecha, 'lectura' => $lect], fn ($v) => $v !== null && $v !== '');
            }
        }
        $datos = $this->datosEquipo($d) + ['ultimos' => $ultimos];
        try {
            $f = EquiposServicio::crear($datos);
        } catch (QueryException $e) {
            report($e);

            return back()->withInput()->withErrors(['codigo' => 'No se pudo guardar: revise que el código '.$datos['codigo'].' no esté repetido.']);
        }
        $aviso = LecturasServicio::$ultimoAviso;
        flash_alert('Equipo '.$f->ACFI_CODIGO.' registrado con su plan de mantenimiento.'.($aviso ? ' Lectura: '.$aviso : ''), 'success');

        if ($request->input('despues') === 'otro') {
            return redirect()->route('mtto.equipos.create', ['tipo' => $f->MTTI_ID]);
        }
        if ($request->input('despues') === 'hijo') {
            return redirect()->route('mtto.equipos.create', ['padre' => $f->ACFI_ID]);
        }

        return redirect()->route('mtto.equipos.show', $f->ACFI_ID);
    }

    /** Crear varias unidades iguales (GUA-01…GUA-10). */
    public function varias(Request $request)
    {
        if (! $this->listo()) {
            return view('mantenimiento::equipos.varias', ['listo' => false] + $this->comunes());
        }
        $tipos = $this->tiposConPlantillas();

        return view('mantenimiento::equipos.varias', [
            'listo' => true, 'tipos' => $tipos, 'ubicaciones' => $this->ubicaciones(), 'personas' => $this->personas(),
            'tipoSel' => $request->input('tipo') ?: optional($tipos->firstWhere('MTTI_CLAVE', 'guadana-2t'))->MTTI_ID,
        ] + $this->comunes());
    }

    public function guardarVarias(Request $request)
    {
        $d = $request->validate([
            'MTTI_ID' => ['required', 'integer', 'exists:MTTO_TIPOS,MTTI_ID'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:200'],
            'nombre' => ['nullable', 'string', 'max:80'],
            'marca' => ['nullable', 'string', 'max:50'],
            'modelo' => ['nullable', 'string', 'max:50'],
            'ACLO_ID' => ['nullable', 'integer'],
            'TERC_ID' => ['nullable', 'integer'],
            'fecha_compra' => ['nullable', 'date'],
            'lectura' => ['nullable', 'numeric', 'min:0'],
            'ultimo' => ['nullable', 'date', 'before_or_equal:today'],
        ], [], ['MTTI_ID' => 'tipo de equipo']);
        $base = ['mtti_id' => (int) $d['MTTI_ID'], 'nombre' => $d['nombre'] ?? null, 'marca' => $d['marca'] ?? null, 'modelo' => $d['modelo'] ?? null,
            'aclo_id' => $d['ACLO_ID'] ?? null, 'terc_id' => $d['TERC_ID'] ?? null, 'fecha_compra' => $d['fecha_compra'] ?? null, 'lectura' => $d['lectura'] ?? null];
        if (! empty($d['ultimo'])) {
            $plantillas = DB::table('MTTO_PLANES')->where('MTTI_ID', $d['MTTI_ID'])->whereNull('ACFI_ID')->whereNull('MTPL_FECHAELIMINADO')->pluck('MTPL_ID');
            $base['ultimos'] = $plantillas->mapWithKeys(fn ($id) => [$id => ['fecha' => $d['ultimo'], 'lectura' => $d['lectura'] ?? null]])->all();
        }
        $creados = EquiposServicio::crearVarios($base, (int) $d['cantidad']);
        flash_alert($creados->count().' equipos creados: '.$creados->first()->ACFI_CODIGO.' a '.$creados->last()->ACFI_CODIGO.'.', 'success');

        return redirect()->route('mtto.equipos.index', ['tipo' => $d['MTTI_ID']]);
    }

    public function edit(int $equipo)
    {
        $e = $this->equipos(true)->where('f.ACFI_ID', $equipo)->first();
        abort_unless($e, 404);
        $esp = DB::table('MTTO_ESPECIFICACIONES')->where('ACFI_ID', $equipo)->first();
        $f = ActivoFicha::query()->findOrFail($equipo);

        return view('mantenimiento::equipos.edit', [
            'e' => $e, 'f' => $f, 'esp' => $esp, 'datosEsp' => json_decode($esp->MTES_DATOS ?? '[]', true) ?: [],
            'tipos' => $this->tipos(), 'grupos' => $this->grupos(), 'ubicaciones' => $this->ubicaciones(), 'personas' => $this->personas(),
            'padre' => $e->ACFI_PADRE_ID ? $this->item($this->equipos(true)->where('f.ACFI_ID', $e->ACFI_PADRE_ID)->first()) : null,
            'alias' => $this->opcionesAlias(), 'aliasActual' => DB::table('MTTO_ALIAS')->where('ACFI_ID', $equipo)->get(),
        ] + $this->comunes());
    }

    public function update(GuardarEquipoValidacion $request, int $equipo)
    {
        $f = ActivoFicha::query()->findOrFail($equipo);
        $d = $this->datosEquipo($request->validated());
        abort_if(($d['padre_id'] ?? null) == $equipo, 422, 'Un equipo no puede pertenecer a sí mismo.');
        $tipoAntes = $f->MTTI_ID;
        DB::transaction(function () use ($f, $d, $request) {
            $f->forceFill(array_merge([
                'ACFI_CODIGO' => mb_strtoupper($d['codigo'] ?: $f->ACFI_CODIGO), 'ACFI_DESCRIPCION' => mb_strtoupper($d['nombre'] ?: $f->ACFI_DESCRIPCION),
                'ACFI_MARCA' => $this->mayus($d['marca'] ?? null), 'ACFI_MODELO' => $this->mayus($d['modelo'] ?? null), 'ACFI_SERIAL' => $this->mayus($d['serial'] ?? null),
                'ACFI_FECHACOMPRA' => $d['fecha_compra'] ?? null, 'ACFI_PRECIOCOMPRA' => $d['precio_compra'] ?? null,
                'ACLO_ID' => $d['aclo_id'] ?? null, 'TERC_ID' => $d['terc_id'] ?? null, 'ACFI_PADRE_ID' => $d['padre_id'] ?? null,
                'MTTI_ID' => $d['mtti_id'] ?? $f->MTTI_ID, 'ACFI_MEDIDOR' => $d['medidor'] ?? null,
            ], ! empty($d['acgr_id']) ? ['ACGR_ID' => $d['acgr_id']] : []))->save();
            EquiposServicio::guardarEspecificaciones($f, $d['especificaciones'] ?? []);
            // El enlace con la operación solo se toca si el formulario lo trae.
            if ($request->has('alias')) {
                DB::table('MTTO_ALIAS')->where('ACFI_ID', $f->ACFI_ID)->delete();
                foreach ($d['alias'] ?? [] as [$o, $v]) {
                    EquiposServicio::enlazar($o, $v, $f->ACFI_ID);
                }
            }
        });
        // Si recibió tipo por primera vez y no tiene plan, se le carga el de la biblioteca.
        if ($f->MTTI_ID && $f->MTTI_ID != $tipoAntes && ! DB::table('MTTO_PLANES')->where('ACFI_ID', $f->ACFI_ID)->whereNull('MTPL_FECHAELIMINADO')->exists()) {
            BibliotecaServicio::aplicar($f->refresh(), $f->MTTI_ID);
        }
        ProgramadorServicio::recalcular($f->ACFI_ID);
        flash_alert('Equipo '.$f->ACFI_CODIGO.' actualizado.', 'success');

        return redirect()->route('mtto.equipos.show', $f->ACFI_ID);
    }

    public function estado(Request $request, int $equipo)
    {
        $d = $request->validate(['estado' => ['required', 'in:'.implode(',', EquiposServicio::ESTADOS_OPERATIVOS)]]);
        EquiposServicio::cambiarEstado($equipo, $d['estado']);
        flash_alert('Estado cambiado a «'.static::$OPERATIVOS[$d['estado']]['label'].'».', 'success');

        return back();
    }

    /** Hoja de vida del equipo. */
    public function show(int $equipo)
    {
        abort_unless($this->listo(), 503, 'Falta ejecutar las migraciones de Mantenimiento.');

        $u = auth()->user();
        $extra = ['configura' => $u && RequerimientosServicio::puedeConfigurar($u, $equipo), 'responsables' => [], 'solicitudes' => [], 'conCompras' => false];
        if (RequerimientosServicio::listo()) {
            $extra['responsables'] = RequerimientosServicio::responsablesDe([$equipo])[$equipo] ?? [];
            $extra['solicitudes'] = RequerimientosServicio::solicitudes(Programacion::query()->where('ACFI_ID', $equipo)->get());
            $extra['conCompras'] = RequerimientosServicio::enlazaCompras() && Route::has('compras.solicitudes.create');
        }

        return view('mantenimiento::equipos.show', $this->hojaDeVida($equipo) + $this->comunes() + $extra);
    }

    public function pdf(int $equipo)
    {
        $d = $this->hojaDeVida($equipo);
        $pdf = Pdf::loadView('mantenimiento::equipos.pdf', $d + $this->comunes())->setPaper('letter', 'portrait');

        return $pdf->stream('HojaDeVida_'.$d['e']->ACFI_CODIGO.'.pdf');
    }

    /* ------------------------------------------------------------------ */

    protected function hojaDeVida(int $equipo): array
    {
        $e = $this->equipos(true)->where('f.ACFI_ID', $equipo)->first();
        abort_unless($e, 404);
        $esp = DB::table('MTTO_ESPECIFICACIONES')->where('ACFI_ID', $equipo)->whereNull('MTES_FECHAELIMINADO')->first();
        $tipo = $e->MTTI_ID ? $this->tipos(false)->firstWhere('MTTI_ID', $e->MTTI_ID) : null;
        $specs = $this->especificacionesLegibles($esp, $tipo);

        $hijos = $this->equipos()->where('f.ACFI_PADRE_ID', $equipo)->orderBy('f.ACFI_CODIGO')->get();
        $semHijos = $this->semaforoPorEquipo($hijos->pluck('ACFI_ID'));

        $planes = DB::table('MTTO_PLANES as pl')->leftJoin('MTTO_PROGRAMACION as pr', fn ($j) => $j->on('pr.MTPL_ID', '=', 'pl.MTPL_ID')->on('pr.ACFI_ID', '=', 'pl.ACFI_ID'))
            ->where('pl.ACFI_ID', $equipo)->whereNull('pl.MTPL_FECHAELIMINADO')
            ->select(['pl.*', 'pr.MTPR_ID', 'pr.MTPR_ESTADO', 'pr.MTPR_PORCENTAJE', 'pr.MTPR_ULTIMAFECHA', 'pr.MTPR_ULTIMALECTURA', 'pr.MTPR_PROXIMAFECHA',
                'pr.MTPR_PROXIMALECTURA', 'pr.MTPR_FALTALECTURA', 'pr.MTPR_FALTADIAS', 'pr.MTPR_ESTIMADA', 'pr.ORTR_ID'])
            ->orderByDesc('pl.MTPL_ACTIVO')->orderBy('pl.MTPL_ORDEN')->orderBy('pl.MTPL_NOMBRE')->get()
            ->map(function ($p) use ($e) {
                $p->MEDIDOR = $e->MEDIDOR;
                $p->ACFI_LECTURAACTUAL = $e->ACFI_LECTURAACTUAL;
                $p->falta_txt = $p->MTPR_ESTADO ? $this->falta($p) : '';
                $p->intervalo = static::intervalo($p);
                $p->tareas = json_decode($p->MTPL_TAREAS ?? '[]', true) ?: [];
                $p->repuestos = static::repuestos($p->MTPL_REPUESTOS);

                return $p;
            });

        $ots = $this->ots()->where('o.ACFI_ID', $equipo)->orderByDesc(DB::raw('COALESCE("o"."ORTR_FECHACIERRE", "o"."ORTR_FECHACREADO")'))->limit(200)->get();
        $costos = $this->costosPorOt($ots->pluck('ORTR_ID'));
        $ots = $ots->map(function ($o) use ($costos) {
            $o->costo = $costos[$o->ORTR_ID] ?? 0;
            $o->etapa = static::etapaOt($o);

            return $o;
        });
        $repuestos = DB::table('MANTENIMIENTOS_INSUMOS as i')->join('ORDENES_TRABAJOS as o', 'o.ORTR_ID', '=', 'i.ORTR_ID')
            ->where('o.ACFI_ID', $equipo)->whereNull('i.MAIN_FECHAELIMINADO')->whereNull('o.ORTR_FECHAELIMINADO')
            ->groupBy('i.MAIN_DESCRIPCION', 'i.MAIN_UNIDADMEDIDA')
            ->selectRaw('"i"."MAIN_DESCRIPCION", "i"."MAIN_UNIDADMEDIDA", SUM(COALESCE("i"."MAIN_CANTIDAD",0)) as cantidad, SUM(COALESCE("i"."MAIN_VALORTOTAL", COALESCE("i"."MAIN_VALORUNITARIO",0)*COALESCE("i"."MAIN_CANTIDAD",0))) as valor, MAX("o"."ORTR_FECHACIERRE") as ultima, COUNT(DISTINCT "o"."ORTR_ID") as veces')
            ->orderByDesc('valor')->limit(30)->get();
        $documentos = DB::table('ACTIVOSFICHAS_DOCUMENTOS as d')->leftJoin('DOCUMENTOS as t', 't.DOCU_ID', '=', 'd.DOCU_ID')
            ->where('d.ACFI_ID', $equipo)->whereNull('d.ACFD_FECHAELIMINADO')->orderBy('d.ACFD_FECHAVENCIMIENTO')
            ->get(['d.*', 't.DOCU_TIPO']);
        $lecturas = DB::table('MTTO_LECTURAS')->where('ACFI_ID', $equipo)->where('MTLE_ESTADO', 'VALIDA')->orderBy('MTLE_FECHA')->get(['MTLE_FECHA', 'MTLE_VALOR', 'MTLE_ORIGEN']);
        $ultLecturas = DB::table('MTTO_LECTURAS')->where('ACFI_ID', $equipo)->orderByDesc('MTLE_FECHA')->limit(8)->get();

        // Indicadores
        $cerradas = $ots->where('etapa', 'cerrada')->whereNotNull('ORTR_FECHACIERRE');
        $costoTotal = $ots->sum('costo');
        $uso = $lecturas->count() > 1 ? (float) $lecturas->last()->MTLE_VALOR - (float) $lecturas->first()->MTLE_VALOR : null;
        $desde = $e->ACFI_FECHACOMPRA ? Carbon::parse($e->ACFI_FECHACOMPRA) : ($lecturas->first() ? Carbon::parse($lecturas->first()->MTLE_FECHA) : null);
        $diasPeriodo = max(1, now()->subYear()->diffInDays(now()));
        $parada = (float) $ots->filter(fn ($o) => $o->ORTR_FECHACIERRE && $o->ORTR_FECHACIERRE >= now()->subYear()->toDateTimeString())->sum('ORTR_HORASPARADA');
        $disponibilidad = max(0, 100 - $parada / ($diasPeriodo * 24) * 100);
        $vidaAnios = $tipo?->MTTI_VIDAUTIL ?: ($e->ACFI_VIDAUTIL ?? null);
        $vida = null;
        if ($tipo?->MTTI_VIDAUTILHORAS && $e->ACFI_LECTURAACTUAL) {
            $vida = ['pct' => (float) $e->ACFI_LECTURAACTUAL / $tipo->MTTI_VIDAUTILHORAS * 100, 'txt' => static::num($e->ACFI_LECTURAACTUAL).' de '.static::num($tipo->MTTI_VIDAUTILHORAS).' '.static::unidad($e->MEDIDOR)];
        } elseif ($vidaAnios && $desde) {
            $anios = $desde->diffInDays(now()) / 365;
            $vida = ['pct' => $anios / $vidaAnios * 100, 'txt' => static::num($anios, 1).' de '.$vidaAnios.' años'];
        }
        $correctivas = $cerradas->where('ORTR_TIPO', 'CORRECTIVO');
        $indicadores = [
            'costo' => $costoTotal,
            'costoUso' => $uso && $uso > 0 ? $costoTotal / $uso : null,
            'disponibilidad' => $disponibilidad,
            'mttr' => $correctivas->count() ? $correctivas->avg(fn ($o) => (float) $o->ORTR_HORASPARADA) : null,
            'fallas' => $ots->where('ORTR_TIPO', 'CORRECTIVO')->count(),
            'vida' => $vida,
            'cumplimiento' => $planes->where('MTPL_ACTIVO', true)->count() ? $planes->where('MTPL_ACTIVO', true)->whereIn('MTPR_ESTADO', ['AL DIA', 'PROXIMO'])->count() / max(1, $planes->where('MTPL_ACTIVO', true)->whereNotIn('MTPR_ESTADO', ['SIN DATOS', null])->count()) * 100 : null,
        ];

        return [
            'e' => $e, 'esp' => $esp, 'tipo' => $tipo, 'specs' => $specs, 'hijos' => $hijos, 'semHijos' => $semHijos, 'planes' => $planes,
            'ots' => $ots, 'repuestos' => $repuestos, 'documentos' => $documentos, 'lecturas' => $lecturas, 'ultLecturas' => $ultLecturas,
            'indicadores' => $indicadores, 'alias' => DB::table('MTTO_ALIAS')->where('ACFI_ID', $equipo)->get(),
            'semaforo' => $this->semaforoPorEquipo(collect([$equipo]))[$equipo] ?? null,
        ];
    }

    /** Especificaciones con su etiqueta, en el orden del tipo; lo demás al final. */
    protected function especificacionesLegibles(?object $esp, ?object $tipo): array
    {
        if (! $esp) {
            return [];
        }
        $cols = ['placa' => 'MTES_PLACA', 'matricula' => 'MTES_MATRICULA', 'motor_marca' => 'MTES_MOTORMARCA', 'motor_modelo' => 'MTES_MOTORMODELO',
            'motor_serial' => 'MTES_MOTORSERIAL', 'potencia' => 'MTES_POTENCIA', 'combustible' => 'MTES_COMBUSTIBLE', 'anio' => 'MTES_ANIO'];
        $etq = ['placa' => 'Placa', 'matricula' => 'Matrícula', 'motor_marca' => 'Marca del motor', 'motor_modelo' => 'Modelo del motor', 'motor_serial' => 'Serial del motor', 'potencia' => 'Potencia', 'combustible' => 'Combustible', 'anio' => 'Año'];
        $datos = json_decode($esp->MTES_DATOS ?? '[]', true) ?: [];
        $out = [];
        foreach ($tipo->campos ?? [] as $c) {
            $v = isset($cols[$c['clave']]) ? $esp->{$cols[$c['clave']]} : ($datos[$c['clave']] ?? null);
            if ($v !== null && $v !== '') {
                $out[$c['clave']] = ['etiqueta' => $c['etiqueta'], 'valor' => $v.(! empty($c['unidad']) ? ' '.$c['unidad'] : '')];
            }
        }
        foreach ($cols as $k => $col) {
            if (! isset($out[$k]) && $esp->{$col} !== null && $esp->{$col} !== '') {
                $out[$k] = ['etiqueta' => $etq[$k], 'valor' => $esp->{$col}];
            }
        }
        foreach ($datos as $k => $v) {
            if (! isset($out[$k]) && $v !== null && $v !== '' && is_scalar($v)) {
                $out[$k] = ['etiqueta' => ucfirst(str_replace('_', ' ', $k)), 'valor' => $v];
            }
        }

        return $out;
    }

    /** Tipos con sus plantillas y el próximo código libre (para el asistente). */
    protected function tiposConPlantillas(): Collection
    {
        $plantillas = DB::table('MTTO_PLANES')->whereNull('ACFI_ID')->whereNotNull('MTTI_ID')->whereNull('MTPL_FECHAELIMINADO')->where('MTPL_ACTIVO', true)
            ->orderBy('MTPL_ORDEN')->orderBy('MTPL_ID')->get()->groupBy('MTTI_ID');

        return $this->tipos()->map(function ($t) use ($plantillas) {
            $t->plantillas = ($plantillas[$t->MTTI_ID] ?? collect())->map(fn ($p) => [
                'id' => $p->MTPL_ID, 'nombre' => $p->MTPL_NOMBRE, 'tipo' => $p->MTPL_TIPO, 'horas' => $p->MTPL_CADAHORAS !== null ? (float) $p->MTPL_CADAHORAS : null,
                'km' => $p->MTPL_CADAKM !== null ? (float) $p->MTPL_CADAKM : null, 'dias' => $p->MTPL_CADADIAS !== null ? (int) $p->MTPL_CADADIAS : null,
                'intervalo' => static::intervalo($p), 'tareas' => count(json_decode($p->MTPL_TAREAS ?? '[]', true) ?: []),
            ])->values()->all();
            $t->siguiente = EquiposServicio::siguienteCodigo($t->MTTI_PREFIJO ?: 'EQ');

            return $t;
        });
    }

    /** Códigos de la operación que se pueden enlazar con un equipo (para que el uso entre solo). */
    protected function opcionesAlias(): array
    {
        $usados = DB::table('MTTO_ALIAS as a')->join('ACTIVOS_FICHAS as f', 'f.ACFI_ID', '=', 'a.ACFI_ID')->get(['a.MTAL_ORIGEN', 'a.MTAL_VALOR', 'f.ACFI_CODIGO'])
            ->mapWithKeys(fn ($a) => [$a->MTAL_ORIGEN.'|'.$a->MTAL_VALOR => $a->ACFI_CODIGO]);
        $op = [];
        try {
            $op['EMBARCACION'] = ['label' => 'Embarcación (viajes fluviales)', 'items' => DB::table('SELECTORES_OPCIONES as o')->join('SELECTORES as s', 's.SELE_ID', '=', 'o.SELE_ID')
                ->where('s.SELE_NAME', 'TIFL_EMBARCACION')->orderBy('o.SEOP_VALUE')->get(['o.SEOP_VALUE as v', 'o.SEOP_DESCRIPTION as d'])->all()];
        } catch (\Throwable $e) {
        }
        try {
            $op['VEHICULO'] = ['label' => 'Vehículo (tanqueos y rutas)', 'items' => DB::table('VEHICULOS')->whereNull('VEHI_FECHAELIMINADO')->orderBy('VEHI_PLACA')
                ->get(['VEHI_ID as v', DB::raw('"VEHI_PLACA" || \' · \' || COALESCE("VEHI_DESCRIPCION", \'\') as d')])->all()];
        } catch (\Throwable $e) {
        }
        try {
            $static = DB::table('TRAMITESCAMPOS')->where('TRCA_NOMBRE', 'MONTACARGA')->value('TRCA_DATASTATIC');
            $op['MONTACARGA'] = ['label' => 'Montacargas (checklist preoperacional)', 'items' => collect(explode(',', (string) $static))->map(fn ($p) => trim($p))->filter()
                ->map(fn ($p) => (object) ['v' => $p, 'd' => $p])->values()->all()];
        } catch (\Throwable $e) {
        }
        foreach ($op as $k => &$g) {
            $g['items'] = collect($g['items'])->map(fn ($i) => ['v' => (string) $i->v, 'd' => (string) $i->d, 'usado' => $usados[$k.'|'.mb_strtoupper((string) $i->v)] ?? null])->all();
            if (! $g['items']) {
                unset($op[$k]);
            }
        }

        return $op;
    }

    protected function personas(): Collection
    {
        return DB::table('TERCEROS')->whereNull('TERC_FECHAELIMINADO')->where(fn ($q) => $q->whereNull('TERC_ACTIVO')->orWhere('TERC_ACTIVO', true))
            ->orderBy('TERC_NOMBRE')->limit(3000)->pluck('TERC_NOMBRE', 'TERC_ID');
    }

    /** Del formulario validado a los datos de Services\Equipos::crear(). */
    protected function datosEquipo(array $d): array
    {
        $alias = [];
        if (! empty($d['alias'])) {
            [$o, $v] = array_pad(explode('|', $d['alias'], 2), 2, null);
            if ($o && $v !== null && $v !== '') {
                $alias[] = [$o, $v];
            }
        }

        return [
            'mtti_id' => $d['MTTI_ID'] ?? null, 'codigo' => $d['codigo'] ?? null, 'nombre' => $d['nombre'] ?? null, 'acgr_id' => $d['ACGR_ID'] ?? null,
            'padre_id' => $d['ACFI_PADRE_ID'] ?? null, 'terc_id' => $d['TERC_ID'] ?? null, 'aclo_id' => $d['ACLO_ID'] ?? null,
            'marca' => $d['marca'] ?? null, 'modelo' => $d['modelo'] ?? null, 'serial' => $d['serial'] ?? null,
            'fecha_compra' => $d['fecha_compra'] ?? null, 'precio_compra' => $d['precio_compra'] ?? null, 'medidor' => $d['medidor'] ?? null,
            'lectura' => $d['lectura'] ?? null, 'fecha_lectura' => $d['fecha_lectura'] ?? null,
            'especificaciones' => $d['esp'] ?? [], 'alias' => $alias,
        ];
    }

    /** Fila del autocompletar. */
    protected function item(object $e): array
    {
        $u = static::unidad($e->MEDIDOR);

        return [
            'id' => $e->ACFI_ID, 'codigo' => $e->ACFI_CODIGO, 'nombre' => $e->ACFI_DESCRIPCION, 'icono' => $e->MTTI_ICONO ?: 'fas fa-gear',
            'sub' => trim(($e->MTTI_NOMBRE ?: Str::title(Str::lower((string) $e->ACGR_DESCRIPCION))).($e->PADRE_CODIGO ? ' · de '.$e->PADRE_CODIGO : '').($e->MTES_PLACA ? ' · '.$e->MTES_PLACA : '')),
            'medidor' => $e->MEDIDOR, 'unidad' => $u, 'lecturaValor' => $e->ACFI_LECTURAACTUAL !== null ? (float) $e->ACFI_LECTURAACTUAL : null,
            'lectura' => $e->ACFI_LECTURAACTUAL !== null && $u ? static::num($e->ACFI_LECTURAACTUAL).' '.$u : '',
        ];
    }

    protected function mayus($v): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : mb_strtoupper($v);
    }

    /** «Cada 100 h o 12 meses» a partir de una fila de MTTO_PLANES. */
    public static function intervalo(object $p): string
    {
        $x = [];
        if ($p->MTPL_CADAHORAS) {
            $x[] = static::num($p->MTPL_CADAHORAS).' h';
        }
        if ($p->MTPL_CADAKM) {
            $x[] = static::num($p->MTPL_CADAKM).' km';
        }
        if ($p->MTPL_CADADIAS) {
            $d = (int) $p->MTPL_CADADIAS;
            $x[] = match (true) {
                $d % 365 === 0 => ($d / 365).($d === 365 ? ' año' : ' años'),
                $d % 30 === 0 && $d >= 60 => ($d / 30).' meses',
                $d === 30 => '1 mes',
                $d % 7 === 0 => ($d / 7 === 1 ? '1 semana' : ($d / 7).' semanas'),
                default => $d.($d === 1 ? ' día' : ' días'),
            };
        }

        return $x ? 'Cada '.implode(' o ', $x) : 'Sin intervalo';
    }

    /** Repuestos del plan en forma [{descripcion, cantidad, unidad}] (acepta también [desc, cant, und]). */
    public static function repuestos($json): array
    {
        $r = is_string($json) ? (json_decode($json, true) ?: []) : (array) $json;

        return collect($r)->map(function ($x) {
            if (is_array($x) && array_is_list($x)) {
                return ['descripcion' => $x[0] ?? '', 'cantidad' => $x[1] ?? 1, 'unidad' => $x[2] ?? 'UND'];
            }

            return ['descripcion' => $x['descripcion'] ?? '', 'cantidad' => $x['cantidad'] ?? 1, 'unidad' => $x['unidad'] ?? 'UND'];
        })->filter(fn ($x) => $x['descripcion'] !== '')->values()->all();
    }
}
