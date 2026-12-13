<?php

namespace App\Modulos\Informes\Backend\Controladores;

use App\Modulos\Cartera\Backend\Servicios\DatosServicio as Empresas;
use App\Modulos\Informes\Backend\Modelos\Informe;
use App\Modulos\Informes\Backend\Servicios\InformesServicio;
use App\Modulos\Informes\Backend\Servicios\PlantillaServicio;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;

/**
 * Gestión Financiera · Informe gerencial: reescritura de los dashboards de Estados Financieros de Apps Script
 * («Dashboard Financiero Consolidado» de Proservis y «Estados Financieros Affine»). Un informe por empresa y corte.
 */
class InformesControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function ver(): void
    {
        abort_unless(auth()->user()->canAny(['fin-ver', 'fin-informes']), 403);
    }

    protected function gestionar(): void
    {
        abort_unless(auth()->user()->can('fin-informes'), 403);
    }

    public function index(Request $r)
    {
        $this->ver();
        $informe = $r->filled('informe') ? Informe::find($r->integer('informe')) : null;
        $empresa = Empresas::empresa($informe?->FIIN_EMPRESA ?? $r->input('empresa'));
        $lista = Informe::where('FIIN_EMPRESA', $empresa['clave'])->orderByDesc('FIIN_PERIODO')->orderByDesc('FIIN_ID')->get();
        $informe ??= $lista->first();
        $ultimos = Informe::selectRaw('"FIIN_EMPRESA", max("FIIN_PERIODO") as p')->groupBy('FIIN_EMPRESA')->pluck('p', 'FIIN_EMPRESA');

        return view('informes::index', [
            'empresa' => $empresa, 'empresas' => Empresas::empresas(), 'lista' => $lista, 'informe' => $informe, 'ultimos' => $ultimos,
            'calc' => $informe ? InformesServicio::calcular($informe->FIIN_DATOS) : null,
            'puede' => auth()->user()->can('fin-informes'),
        ]);
    }

    public function plantilla()
    {
        $this->gestionar();

        return response(PlantillaServicio::excel(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Plantilla_informe_gerencial.xlsx"',
        ]);
    }

    public function cargar(Request $r)
    {
        $this->gestionar();
        $r->validate([
            'empresa' => ['required', 'in:'.implode(',', array_keys(Empresas::empresas()))],
            'periodo' => ['required', 'date'],
            'archivo' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
            'actual' => ['nullable', 'string', 'max:40'],
            'anterior' => ['nullable', 'string', 'max:40'],
            'unidad' => ['required', 'in:millones,miles,pesos'],
        ], [], ['archivo' => 'archivo', 'periodo' => 'periodo', 'unidad' => 'unidad']);

        $f = $r->file('archivo');
        try {
            $datos = InformesServicio::leer($f->getRealPath(), strtolower($f->getClientOriginalExtension()));
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'No pudimos leer el archivo: '.$e->getMessage());
        }
        $periodo = Carbon::parse($r->input('periodo'))->endOfMonth();
        $mes = fn (Carbon $c) => ucfirst(str_replace('.', '', $c->locale('es')->isoFormat('MMM YYYY')));
        $i = Informe::create([
            'FIIN_EMPRESA' => $r->input('empresa'),
            'FIIN_PERIODO' => $periodo->toDateString(),
            'FIIN_ACTUAL' => $r->input('actual') ?: $mes($periodo),
            'FIIN_ANTERIOR' => $r->input('anterior') ?: $mes($periodo->copy()->subYear()),
            'FIIN_UNIDAD' => $r->input('unidad'),
            'FIIN_DATOS' => $datos,
            'FIIN_ARCHIVO' => $f->store('informes', config('filesystems.archivos')),
            'FIIN_NOMBREORIGINAL' => $f->getClientOriginalName(),
        ]);

        return redirect()->route('informes.index', ['informe' => $i->FIIN_ID])->with('success', 'Informe de '.$i->empresa()['nombre'].' · '.$i->FIIN_ACTUAL.' cargado.');
    }

    public function lectura(Request $r, Informe $informe)
    {
        $this->gestionar();
        $r->validate(['lectura' => ['nullable', 'string', 'max:20000']]);
        $informe->update(['FIIN_LECTURA' => $r->input('lectura')]);

        return redirect()->route('informes.index', ['informe' => $informe->FIIN_ID])->withFragment('cfo')->with('success', 'Lectura del CFO guardada.');
    }

    public function pdf(Informe $informe)
    {
        $this->ver();
        $calc = InformesServicio::calcular($informe->FIIN_DATOS);
        $nombre = 'Informe_'.$informe->empresa()['nombre'].'_'.$informe->FIIN_PERIODO->format('Y_m').'.pdf';

        return Pdf::loadView('informes::pdf', ['i' => $informe, 'd' => $informe->FIIN_DATOS, 'calc' => $calc, 'empresa' => $informe->empresa()])
            ->setPaper('letter')->setOption(['isFontSubsettingEnabled' => true])->download(str_replace(' ', '_', $nombre));
    }

    public function original(Informe $informe)
    {
        $this->gestionar();
        abort_unless($informe->FIIN_ARCHIVO && disco_archivos()->exists($informe->FIIN_ARCHIVO), 404);

        return disco_archivos()->download($informe->FIIN_ARCHIVO, $informe->FIIN_NOMBREORIGINAL);
    }

    public function eliminar(Informe $informe)
    {
        $this->gestionar();
        $emp = $informe->FIIN_EMPRESA;
        $informe->delete();

        return redirect()->route('informes.index', ['empresa' => $emp])->with('success', 'Informe eliminado.');
    }
}
