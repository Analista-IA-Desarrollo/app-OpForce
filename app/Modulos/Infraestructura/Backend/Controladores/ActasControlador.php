<?php

namespace App\Modulos\Infraestructura\Backend\Controladores;

use App\Modulos\Infraestructura\Backend\Modelos\Acta;
use App\Modulos\Infraestructura\Backend\Modelos\Especificacion;
use App\Modulos\Infraestructura\Backend\Servicios\InfraestructuraServicio as Infra;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasInventario;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Empleador;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use PDF;

/**
 * Infraestructura · Actas de entrega, devolución, traslado y baja de equipos, con firma en pantalla y PDF.
 * Son el registro formal de entrega. Al firmar (InfraestructuraServicio::aplicar) el equipo cambia de responsable en
 * el inventario de TI: TERC_ID, usuario y correo, y una fila en la hoja de vida.
 */
class ActasControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        Infra::autorizar('ver');
        $actas = Acta::query()->with(['items', 'responsable'])->orderByDesc('INAC_FECHA')->orderByDesc('INAC_ID')->limit(500)->get();

        return view('infraestructura::actas.index', ['actas' => $actas, 'tipos' => Infra::TIPOS_ACTA, 'gestiona' => Infra::puede('gestionar')]);
    }

    public function create(Request $request)
    {
        Infra::autorizar('gestionar');
        $equipos = Infra::equipos()->where(fn ($q) => $q->whereNull('ACFI_ESTADO')->orWhere('ACFI_ESTADO', '!=', 'BAJA'))->orderBy('ACFI_CODIGO')->get();
        $specs = Especificacion::query()->whereIn('ACFI_ID', $equipos->pluck('ACFI_ID'))->get()->keyBy('ACFI_ID');
        $personas = Tercero::query()->whereIn('TERC_ID', $equipos->pluck('TERC_ID')->filter())->pluck('TERC_NOMBRE', 'TERC_ID');

        return view('infraestructura::actas.create', [
            'tipos' => Infra::TIPOS_ACTA, 'tiposEquipo' => ReglasInventario::tiposConIcono(),
            'equipos' => $equipos->map(fn ($e) => [
                'id' => $e->ACFI_ID, 'codigo' => Infra::codigoVisible($specs[$e->ACFI_ID] ?? null, $e), 'descripcion' => $e->ACFI_DESCRIPCION, 'serial' => $e->ACFI_SERIAL,
                'marca' => trim($e->ACFI_MARCA.' '.$e->ACFI_MODELO), 'tipo' => $specs[$e->ACFI_ID]->INES_TIPO ?? 'otro',
                'tercero' => $e->TERC_ID, 'responsable' => $personas[$e->TERC_ID] ?? ($specs[$e->ACFI_ID]->INES_USUARIONOMBRE ?? null),
            ])->values(),
            'preseleccion' => array_map('intval', (array) $request->query('equipo', [])),
            'empresas' => Empleador::query()->orderBy('EMPL_NOMBRECOMERCIAL')->get(['EMPL_ID', 'EMPL_NOMBRECOMERCIAL']),
        ]);
    }

    /** Busca empleados para el acta (nombre o cédula). */
    public function personas(Request $request)
    {
        Infra::autorizar('gestionar');
        $q = trim((string) $request->query('q'));
        $lista = Tercero::query()->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('TERC_NOMBRE', 'ilike', "%$q%")->orWhere('TERC_IDENTIFICACION', 'like', "%$q%")))
            ->orderBy('TERC_NOMBRE')->limit(15)->get(['TERC_ID', 'TERC_NOMBRE', 'TERC_IDENTIFICACION']);

        return response()->json($lista->map(fn ($t) => ['id' => $t->TERC_ID, 'nombre' => $t->TERC_NOMBRE, 'documento' => $t->TERC_IDENTIFICACION]));
    }

    public function store(Request $request)
    {
        Infra::autorizar('gestionar');
        $data = $request->validate([
            'INAC_TIPO' => ['required', 'in:'.implode(',', array_keys(Infra::TIPOS_ACTA))],
            'INAC_FECHA' => ['required', 'date'],
            'EMPL_ID' => ['nullable', 'integer'],
            'TERC_ID' => ['nullable', 'integer'],
            'INAC_PERSONANOMBRE' => ['required', 'string', 'max:150'],
            'INAC_PERSONADOCUMENTO' => ['nullable', 'string', 'max:30'],
            'INAC_PERSONACARGO' => ['nullable', 'string', 'max:100'],
            'INAC_OBSERVACIONES' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ACFI_ID' => ['required', 'integer'],
            'items.*.INAI_ESTADOFISICO' => ['required', 'in:nuevo,bueno,regular,malo'],
            'items.*.INAI_ACCESORIOS' => ['nullable', 'string', 'max:300'],
            'items.*.INAI_OBSERVACION' => ['nullable', 'string', 'max:300'],
        ], ['items.required' => 'Elige al menos un equipo.']);
        $validos = Infra::equipos()->whereIn('ACFI_ID', collect($data['items'])->pluck('ACFI_ID'))->pluck('ACFI_ID')->all();

        $acta = DB::transaction(function () use ($data, $validos) {
            $acta = Acta::create(collect($data)->except('items')->all() + ['INAC_RESPONSABLE' => auth()->id(), 'INAC_ESTADO' => 'pendiente']);
            foreach ($data['items'] as $it) {
                if (in_array((int) $it['ACFI_ID'], $validos, true)) {
                    $acta->items()->create($it);
                }
            }

            return $acta;
        });
        flash_alert('Acta '.$acta->codigo.' creada. Falta la firma.', 'success');

        return redirect()->route('infra.actas.show', $acta->INAC_ID);
    }

    public function show(Acta $acta)
    {
        Infra::autorizar('ver');
        $acta->load(['items.equipo', 'responsable', 'empresa']);
        $specs = Especificacion::query()->whereIn('ACFI_ID', $acta->items->pluck('ACFI_ID'))->get()->keyBy('ACFI_ID');

        return view('infraestructura::actas.show', [
            'acta' => $acta, 'specs' => $specs, 'tipos' => Infra::TIPOS_ACTA, 'tiposEquipo' => ReglasInventario::tiposConIcono(), 'gestiona' => Infra::puede('gestionar'),
        ]);
    }

    /** Guarda las dos firmas y aplica el acta (cambia el responsable de los equipos). */
    public function firmar(Request $request, Acta $acta)
    {
        Infra::autorizar('gestionar');
        abort_unless($acta->INAC_ESTADO === 'pendiente', 422, 'El acta ya no está pendiente.');
        $data = $request->validate([
            'firma_persona' => ['required', 'string', 'starts_with:data:image/png;base64,', 'max:400000'],
            'firma_responsable' => ['required', 'string', 'starts_with:data:image/png;base64,', 'max:400000'],
        ], ['firma_persona.required' => 'Falta la firma de quien recibe o devuelve.', 'firma_responsable.required' => 'Falta la firma de TIC.']);
        DB::transaction(function () use ($acta, $data) {
            $acta->update(['INAC_FIRMAPERSONA' => $data['firma_persona'], 'INAC_FIRMARESPONSABLE' => $data['firma_responsable'], 'INAC_ESTADO' => 'firmada', 'INAC_FECHAFIRMA' => now()]);
            Infra::aplicar($acta->load('items'));
        });
        flash_alert('Acta '.$acta->codigo.' firmada. Los equipos quedaron actualizados.', 'success');

        return redirect()->route('infra.actas.show', $acta->INAC_ID);
    }

    public function anular(Acta $acta)
    {
        Infra::autorizar('gestionar');
        abort_unless($acta->INAC_ESTADO === 'pendiente', 422, 'Solo se anulan actas sin firmar.');
        $acta->update(['INAC_ESTADO' => 'anulada']);
        flash_alert('Acta anulada.', 'success');

        return back();
    }

    public function pdf(Acta $acta)
    {
        Infra::autorizar('ver');
        $acta->load(['items.equipo', 'responsable', 'empresa']);
        $specs = Especificacion::query()->whereIn('ACFI_ID', $acta->items->pluck('ACFI_ID'))->get()->keyBy('ACFI_ID');
        $pdf = PDF::loadView('infraestructura::actas.pdf', [
            'acta' => $acta, 'specs' => $specs, 'tipos' => Infra::TIPOS_ACTA, 'tiposEquipo' => ReglasInventario::tiposConIcono(),
        ])->setPaper('letter', 'portrait');

        return $pdf->stream('Acta_'.$acta->codigo.'.pdf');
    }
}
