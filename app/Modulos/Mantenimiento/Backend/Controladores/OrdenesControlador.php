<?php

namespace App\Modulos\Mantenimiento\Backend\Controladores;

use App\Http\Middleware\ValidarArchivosSubidos;
use App\Modulos\Activos\Backend\Modelos\MantenimientoInsumo;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use App\Modulos\Mantenimiento\Backend\Controladores\Concerns\Consultas;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use App\Modulos\Mantenimiento\Backend\Validaciones\CerrarOrdenValidacion;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Mantenimiento · Órdenes de trabajo (las mismas ORDENES_TRABAJOS de Activos):
 * tablero pendiente / en ejecución / cerrada, nueva OT correctiva, y la pantalla para
 * ejecutar y cerrar desde el celular (checklist, lectura, repuestos con búsqueda en
 * inventario, mano de obra, horas de parada, falla y fotos) → Programador::cerrarOt().
 */
class OrdenesControlador extends Controller
{
    use Consultas;

    /** Fotos y actas de cada OT: storage/app/mantenimiento/ot/{id}/ (fuera de public). */
    public function index(Request $request)
    {
        if (! $this->listo()) {
            return view('mantenimiento::ordenes.index', ['listo' => false] + $this->comunes());
        }
        $f = $request->only(['tipo', 'q', 'area', 'grupo', 'equipo']);
        $q = $this->ots()->where(fn ($w) => $w->whereNull('o.ORTR_FECHACIERRE')->orWhere('o.ORTR_FECHACIERRE', '>=', now()->subDays(30)));
        if (! empty($f['tipo'])) {
            $q->where('o.ORTR_TIPO', $f['tipo']);
        }
        if (! empty($f['equipo'])) {
            $q->where('o.ACFI_ID', (int) $f['equipo']);
        }
        if (! empty($f['area']) || ! empty($f['grupo'])) {
            $q->whereIn('o.ACFI_ID', $this->filtrar($this->equipos(), $f)->select('f.ACFI_ID'));
        }
        if (! empty($f['q'])) {
            $t = '%'.mb_strtoupper($f['q']).'%';
            $q->where(fn ($w) => $w->whereRaw('UPPER("f"."ACFI_CODIGO") LIKE ?', [$t])->orWhereRaw('UPPER("f"."ACFI_DESCRIPCION") LIKE ?', [$t])
                ->orWhereRaw('UPPER("o"."ORTR_DESCRIPCION") LIKE ?', [$t])->orWhereRaw('CAST("o"."ORTR_ID" AS TEXT) LIKE ?', [ltrim($f['q'], '0').'%']));
        }
        $ots = $q->where('o.ORTR_ESTADO', '!=', 'RECHAZADA')->orderBy('o.ORTR_FECHAESTIMADA')->limit(600)->get();
        $costos = $this->costosPorOt($ots->where('ORTR_FECHACIERRE', '!=', null)->pluck('ORTR_ID'));
        $ots = $ots->map(function ($o) use ($costos) {
            $o->etapa = static::etapaOt($o);
            $o->costo = $costos[$o->ORTR_ID] ?? null;
            $o->checklist = json_decode($o->ORTR_CHECKLIST ?? '[]', true) ?: [];

            return $o;
        });
        $columnas = [
            'pendiente' => ['label' => 'Pendientes', 'icon' => 'fas fa-inbox', 'color' => 'var(--warning)', 'ots' => $ots->where('etapa', 'pendiente')->values()],
            'ejecucion' => ['label' => 'En ejecución', 'icon' => 'fas fa-person-digging', 'color' => 'var(--info)', 'ots' => $ots->where('etapa', 'ejecucion')->values()],
            'cerrada' => ['label' => 'Cerradas (30 días)', 'icon' => 'fas fa-circle-check', 'color' => 'var(--success)', 'ots' => $ots->where('etapa', 'cerrada')->sortByDesc('ORTR_FECHACIERRE')->values()],
        ];

        return view('mantenimiento::ordenes.index', ['listo' => true, 'columnas' => $columnas, 'f' => $f, 'grupos' => $this->grupos()] + $this->comunes());
    }

    /** Nueva OT (por defecto correctiva: reportar un daño). ?equipo= deja el equipo elegido. */
    public function create(Request $request)
    {
        $inicial = null;
        if ($request->filled('equipo')) {
            $e = $this->equipos()->where('f.ACFI_ID', (int) $request->input('equipo'))->first();
            $inicial = $e ? ['id' => $e->ACFI_ID, 'codigo' => $e->ACFI_CODIGO, 'nombre' => $e->ACFI_DESCRIPCION, 'icono' => $e->MTTI_ICONO ?: 'fas fa-gear', 'sub' => $e->MTTI_NOMBRE] : null;
        }
        $planes = $request->filled('equipo') ? DB::table('MTTO_PLANES')->where('ACFI_ID', (int) $request->input('equipo'))->where('MTPL_ACTIVO', true)->whereNull('MTPL_FECHAELIMINADO')->orderBy('MTPL_NOMBRE')->pluck('MTPL_NOMBRE', 'MTPL_ID') : collect();

        return view('mantenimiento::ordenes.create', ['inicial' => $inicial, 'planes' => $planes, 'tipo' => $request->input('tipo', 'CORRECTIVO')] + $this->comunes());
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'ACFI_ID' => ['required', 'integer', 'exists:ACTIVOS_FICHAS,ACFI_ID'],
            'ORTR_TIPO' => ['required', 'in:CORRECTIVO,PREVENTIVO,INSPECCION,LEGAL'],
            'ORTR_DESCRIPCION' => ['required', 'string', 'max:1000'],
            'ORTR_PRIORIDAD' => ['required', 'in:ALTA,MEDIA,BAJA'],
            'ORTR_FECHAESTIMADA' => ['nullable', 'date'],
            'MTPL_ID' => ['nullable', 'integer'],
            'ORTR_TECNICO' => ['nullable', 'string', 'max:120'],
            'estado_operativo' => ['nullable', 'in:OPERATIVO,EN MANTENIMIENTO,FUERA DE SERVICIO'],
        ], ['ACFI_ID.required' => 'Elija el equipo.'], ['ORTR_DESCRIPCION' => 'qué pasó / qué hay que hacer']);
        $checklist = null;
        if (! empty($d['MTPL_ID'])) {
            $checklist = json_decode(DB::table('MTTO_PLANES')->where('MTPL_ID', $d['MTPL_ID'])->value('MTPL_TAREAS') ?? '[]', true) ?: null;
        }
        $ot = ProgramadorServicio::crearOt([
            'acfi_id' => (int) $d['ACFI_ID'], 'tipo' => $d['ORTR_TIPO'], 'descripcion' => $d['ORTR_DESCRIPCION'], 'prioridad' => $d['ORTR_PRIORIDAD'],
            'fecha_estimada' => $d['ORTR_FECHAESTIMADA'] ?? null, 'mtpl_id' => $d['MTPL_ID'] ?? null, 'tecnico' => $d['ORTR_TECNICO'] ?? null,
            'falla' => $d['ORTR_TIPO'] === 'CORRECTIVO' ? $d['ORTR_DESCRIPCION'] : null, 'origen' => 'MANUAL', 'checklist' => $checklist,
            'estado_operativo' => ($d['estado_operativo'] ?? 'OPERATIVO') !== 'OPERATIVO' ? $d['estado_operativo'] : null,
        ]);
        flash_alert('Orden '.str_pad($ot->ORTR_ID, 6, '0', STR_PAD_LEFT).' creada.', 'success');

        return redirect()->route('mtto.ordenes.show', $ot->ORTR_ID);
    }

    /** Ejecutar / cerrar (celular primero). Cerrada: resumen de solo lectura. */
    public function show(int $orden)
    {
        $o = $this->ots()->where('o.ORTR_ID', $orden)->first();
        abort_unless($o, 404);
        $e = $this->equipos(true)->where('f.ACFI_ID', $o->ACFI_ID)->first();
        $insumos = DB::table('MANTENIMIENTOS_INSUMOS')->where('ORTR_ID', $orden)->whereNull('MAIN_FECHAELIMINADO')->orderBy('MAIN_ID')->get();
        $checklist = collect(json_decode($o->ORTR_CHECKLIST ?? '[]', true) ?: [])->map(fn ($c) => is_array($c) ? ['tarea' => $c['tarea'] ?? '', 'hecho' => ! empty($c['hecho'])] : ['tarea' => (string) $c, 'hecho' => false]);
        // Otras rutinas del mismo equipo que se pueden dar por hechas en la misma visita
        $otrasRutinas = DB::table('MTTO_PLANES as pl')->leftJoin('MTTO_PROGRAMACION as pr', fn ($j) => $j->on('pr.MTPL_ID', '=', 'pl.MTPL_ID')->on('pr.ACFI_ID', '=', 'pl.ACFI_ID'))
            ->where('pl.ACFI_ID', $o->ACFI_ID)->where('pl.MTPL_ACTIVO', true)->whereNull('pl.MTPL_FECHAELIMINADO')->when($o->MTPL_ID, fn ($q) => $q->where('pl.MTPL_ID', '<>', $o->MTPL_ID))
            ->orderByRaw("CASE \"pr\".\"MTPR_ESTADO\" WHEN 'VENCIDO' THEN 0 WHEN 'PROXIMO' THEN 1 ELSE 2 END")->orderBy('pl.MTPL_NOMBRE')
            ->get(['pl.MTPL_ID', 'pl.MTPL_NOMBRE', 'pr.MTPR_ESTADO']);
        $compras = DB::table('ORDENES_COMPRAS')->where('ORTR_ID', $orden)->whereNull('ORCO_FECHAELIMINADO')->sum('ORCO_VALOR');

        return view('mantenimiento::ordenes.show', [
            'o' => $o, 'e' => $e, 'insumos' => $insumos, 'checklist' => $checklist, 'fotos' => $this->fotos($orden), 'otrasRutinas' => $otrasRutinas,
            'etapa' => static::etapaOt($o), 'personas' => DB::table('TERCEROS')->whereNull('TERC_FECHAELIMINADO')->orderBy('TERC_NOMBRE')->pluck('TERC_NOMBRE', 'TERC_ID'),
            'costo' => $this->costosPorOt(collect([$orden]))[$orden] ?? 0, 'compras' => $compras,
            'tecnicos' => DB::table('ORDENES_TRABAJOS')->whereNotNull('ORTR_TECNICO')->distinct()->orderBy('ORTR_TECNICO')->limit(50)->pluck('ORTR_TECNICO'),
        ] + $this->comunes());
    }

    /** Empezar: queda «en ejecución» y, si se pide, el equipo pasa a «En mantenimiento». */
    public function iniciar(Request $request, int $orden)
    {
        $ot = OrdenTrabajo::query()->findOrFail($orden);
        abort_if($ot->ORTR_FECHACIERRE, 422, 'La orden ya está cerrada.');
        $ot->forceFill(['ORTR_FECHAEJECUCION' => $ot->ORTR_FECHAEJECUCION ?: now()->toDateString()])->save();
        if ($request->boolean('detener')) {
            EquiposServicio::cambiarEstado($ot->ACFI_ID, 'EN MANTENIMIENTO');
        }
        flash_alert('Orden en ejecución.', 'success');

        return redirect()->route('mtto.ordenes.show', $orden);
    }

    /** Guardar avance sin cerrar (checklist, repuestos, técnico, notas). */
    public function guardar(CerrarOrdenValidacion $request, int $orden)
    {
        $ot = OrdenTrabajo::query()->findOrFail($orden);
        abort_if($ot->ORTR_FECHACIERRE, 422, 'La orden ya está cerrada.');
        $d = $request->datos();
        DB::transaction(function () use ($ot, $d) {
            $ot->forceFill(array_filter([
                'ORTR_CHECKLIST' => $d['checklist'], 'ORTR_TECNICO' => $d['tecnico'], 'TERC_ID' => $d['terc_id'],
                'ORTR_COSTOMANOOBRA' => $d['costo_mano_obra'], 'ORTR_HORASPARADA' => $d['horas_parada'], 'ORTR_FALLA' => $d['falla'],
                'ORTR_OBSERVACIONES' => $d['observaciones'] !== null ? mb_substr($d['observaciones'], 0, 300) : null,
                'ORTR_FECHAEJECUCION' => $ot->ORTR_FECHAEJECUCION ?: now()->toDateString(),
            ], fn ($v) => $v !== null))->save();
            $this->sincronizarInsumos($ot, $d['insumos']);
        });
        $this->guardarFotos($request, $orden);
        flash_alert('Avance guardado.', 'success');

        return redirect()->route('mtto.ordenes.show', $orden);
    }

    public function cerrar(CerrarOrdenValidacion $request, int $orden)
    {
        $ot = OrdenTrabajo::query()->findOrFail($orden);
        abort_if($ot->ORTR_FECHACIERRE, 422, 'La orden ya está cerrada.');
        $d = $request->datos();
        $this->guardarFotos($request, $orden);
        ProgramadorServicio::cerrarOt($ot, [
            'fecha' => $d['fecha'], 'lectura' => $d['lectura'], 'checklist' => $d['checklist'], 'tecnico' => $d['tecnico'], 'terc_id' => $d['terc_id'],
            'costo_mano_obra' => $d['costo_mano_obra'], 'horas_parada' => $d['horas_parada'], 'falla' => $d['falla'], 'observaciones' => $d['observaciones'],
            'estado_operativo' => $d['estado_operativo'] ?: 'OPERATIVO', 'planes' => $d['planes'], 'insumos' => $d['insumos'],
        ]);
        $aviso = LecturasServicio::$ultimoEstado && LecturasServicio::$ultimoEstado !== 'VALIDA' ? LecturasServicio::$ultimoAviso : null;
        flash_alert('Orden '.str_pad($orden, 6, '0', STR_PAD_LEFT).' cerrada. El conteo de la rutina se reinició.'.($aviso ? ' Lectura: '.$aviso : ''), 'success');

        return redirect()->route('mtto.equipos.show', $ot->ACFI_ID);
    }

    /** Fotos y acta de la OT (solo usuarios con sesión y permiso de ver). */
    public function foto(int $orden, string $archivo)
    {
        abort_unless(preg_match('/^[A-Za-z0-9_.-]+$/', $archivo), 404);
        $ruta = 'mantenimiento/ot/'.$orden.'/'.$archivo;
        abort_unless(disco_archivos()->exists($ruta), 404);

        return disco_archivos()->response($ruta, null, ['Cache-Control' => 'private, max-age=86400'], 'inline');
    }

    /** Buscar repuestos: inventario (PRODUCTOS), catálogo de compras (CMP_PRODUCTOS) y lo ya usado antes. */
    public function repuestos(Request $request)
    {
        $q = trim((string) $request->input('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['items' => []]);
        }
        $t = '%'.mb_strtoupper($q).'%';
        $items = collect();
        $items = $items->merge(DB::table('PRODUCTOS')->whereNull('PROD_FECHAELIMINADO')->whereRaw('UPPER("PROD_DESCRIPCION") LIKE ?', [$t])->limit(8)
            ->get(['PROD_ID', 'PROD_DESCRIPCION', 'PROD_PRECIO', 'PROD_CODIGOSAP'])
            ->map(fn ($p) => ['descripcion' => $p->PROD_DESCRIPCION, 'unidad' => 'UND', 'valor' => (float) $p->PROD_PRECIO, 'prod_id' => $p->PROD_ID, 'fuente' => 'Inventario', 'codigo' => $p->PROD_CODIGOSAP]));
        $items = $items->merge(DB::table('CMP_PRODUCTOS')->whereNull('CPRO_FECHAELIMINADO')->where(fn ($w) => $w->whereNull('CPRO_ACTIVO')->orWhere('CPRO_ACTIVO', true))
            ->where(fn ($w) => $w->whereRaw('UPPER("CPRO_DESCRIPCION") LIKE ?', [$t])->orWhereRaw('UPPER("CPRO_CODIGO") LIKE ?', [$t]))->limit(8)
            ->get(['CPRO_ID', 'CPRO_DESCRIPCION', 'CPRO_UNIDAD', 'CPRO_PRECIO', 'CPRO_CODIGO'])
            ->map(fn ($p) => ['descripcion' => $p->CPRO_DESCRIPCION, 'unidad' => $p->CPRO_UNIDAD ?: 'UND', 'valor' => (float) $p->CPRO_PRECIO, 'cpro_id' => $p->CPRO_ID, 'fuente' => 'Catálogo de compras', 'codigo' => $p->CPRO_CODIGO]));
        $items = $items->merge(DB::table('MANTENIMIENTOS_INSUMOS')->whereNull('MAIN_FECHAELIMINADO')->whereRaw('UPPER("MAIN_DESCRIPCION") LIKE ?', [$t])
            ->groupBy('MAIN_DESCRIPCION', 'MAIN_UNIDADMEDIDA')->selectRaw('"MAIN_DESCRIPCION", "MAIN_UNIDADMEDIDA", MAX("MAIN_VALORUNITARIO") as v')->limit(8)->get()
            ->map(fn ($p) => ['descripcion' => $p->MAIN_DESCRIPCION, 'unidad' => $p->MAIN_UNIDADMEDIDA ?: 'UND', 'valor' => (float) $p->v, 'fuente' => 'Usado antes']));

        return response()->json(['items' => $items->unique(fn ($i) => mb_strtoupper($i['descripcion']).'|'.($i['fuente'] === 'Usado antes' ? 'u' : 'c'))->values()->take(15)]);
    }

    /** Corre el programador ahora: recalcula, crea las OT de lo vencido/próximo y avisa. */
    public function programar()
    {
        try {
            Artisan::call('mantenimiento:programar');
            $salida = trim(Artisan::output());
        } catch (\Throwable $e) {
            report($e);
            ProgramadorServicio::recalcular();
            $r = ProgramadorServicio::generarOts();
            $salida = count($r['creadas']).' órdenes creadas.';
        }
        flash_alert('Plan revisado. '.Str::limit(preg_replace('/\s+/', ' ', $salida), 220), 'success');

        return redirect()->route('mtto.ordenes.index');
    }

    /* ------------------------------------------------------------------ */

    protected function fotos(int $orden): array
    {
        $dir = 'mantenimiento/ot/'.$orden;

        return collect(disco_archivos()->files($dir))->map(fn ($f) => basename($f))->sort()->values()
            ->map(fn ($n) => ['nombre' => $n, 'url' => route('mtto.ordenes.foto', [$orden, $n]), 'pdf' => Str::endsWith(Str::lower($n), '.pdf')])->all();
    }

    protected function guardarFotos(Request $request, int $orden): void
    {
        foreach ((array) $request->file('fotos', []) as $i => $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            // Auditoría 2026-12: tipo/tamaño ya validados en CerrarOrdenValidacion; la extensión sale del contenido, no del cliente.
            $ext = ValidarArchivosSubidos::extensionSegura($file, ['jpg', 'png', 'webp', 'heic', 'heif', 'pdf']);
            $file->storeAs('mantenimiento/ot/'.$orden, now()->format('Ymd_His').'_'.$i.'_'.Str::random(4).'.'.$ext, config('filesystems.archivos'));
        }
    }

    /** Guarda los repuestos del avance (lo que no viene y no tiene compra en curso se quita). */
    protected function sincronizarInsumos(OrdenTrabajo $ot, array $filas): void
    {
        $vistos = [];
        foreach ($filas as $fila) {
            $i = ! empty($fila['id']) ? MantenimientoInsumo::query()->where('ORTR_ID', $ot->ORTR_ID)->find($fila['id']) : null;
            $i ??= new MantenimientoInsumo;
            $cant = max(1, (int) ceil((float) ($fila['cantidad'] ?? 1)));
            $vu = $fila['valor_unitario'];
            $i->forceFill([
                'ORTR_ID' => $ot->ORTR_ID, 'MAIN_DESCRIPCION' => mb_substr(mb_strtoupper($fila['descripcion']), 0, 300),
                'MAIN_MARCA' => $i->MAIN_MARCA ?: 'N/A', 'MAIN_CANTIDAD' => $cant, 'MAIN_UNIDADMEDIDA' => mb_substr(mb_strtoupper($fila['unidad'] ?: 'UND'), 0, 10),
                'MAIN_VALORUNITARIO' => $vu !== null ? (int) round($vu) : $i->MAIN_VALORUNITARIO, 'MAIN_VALORTOTAL' => $vu !== null ? (int) round($vu * $cant) : $i->MAIN_VALORTOTAL,
                'PROD_ID' => $fila['prod_id'] ?? $i->PROD_ID, 'CPRO_ID' => $fila['cpro_id'] ?? $i->CPRO_ID,
            ])->save();
            $vistos[] = $i->MAIN_ID;
        }
        MantenimientoInsumo::query()->where('ORTR_ID', $ot->ORTR_ID)->whereNotIn('MAIN_ID', $vistos ?: [0])->whereNull('PROV_ID')->get()->each->delete();
    }
}
