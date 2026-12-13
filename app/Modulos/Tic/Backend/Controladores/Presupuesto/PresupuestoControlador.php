<?php

namespace App\Modulos\Tic\Backend\Controladores\Presupuesto;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use App\Modulos\Tic\Backend\Servicios\Presupuesto\CargaPresupuestoServicio;
use App\Modulos\Tic\Backend\Servicios\Presupuesto\PresupuestoPantallaServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Plataforma TI · Presupuesto (§3.10). Ver: Admin y Gerencia. Cargar el .xlsx anual: Admin (D18). */
class PresupuestoControlador extends Controller
{
    public function __construct(protected PresupuestoPantallaServicio $pantalla, protected CargaPresupuestoServicio $carga) {}

    protected function exigirVer(): PlataformaTiPermisos
    {
        $p = new PlataformaTiPermisos;
        abort_unless($p->verCostos(), 403, 'El presupuesto es para administradores y gerencia de TI.');

        return $p;
    }

    protected function exigirAdmin(): void
    {
        abort_unless((new PlataformaTiPermisos)->esAdmin(), 403, 'Solo un administrador de TI carga el presupuesto.');
    }

    public function index(Request $request)
    {
        $p = $this->exigirVer();
        $anios = $this->pantalla->anios();
        $anio = (int) ($request->query('anio') ?: $this->pantalla->anioPorDefecto());
        $empresa = in_array($request->query('empresa'), PlataformaTiCatalogo::EMPRESAS, true) ? $request->query('empresa') : '';

        return view('tic::presupuesto.index', $this->pantalla->pantalla($anio, $empresa) + [
            'anio' => $anio, 'anios' => $anios ?: [$anio], 'empresa' => $empresa, 'empresas' => PlataformaTiCatalogo::EMPRESAS, 'puedeCargar' => $p->esAdmin(),
        ]);
    }

    public function cargar()
    {
        $this->exigirAdmin();

        return view('tic::presupuesto.cargar', ['previa' => null, 'anio' => (int) date('Y') + (date('n') >= 10 ? 1 : 0), 'empresas' => PlataformaTiCatalogo::EMPRESAS]);
    }

    /** Sube el .xlsx, lo lee y muestra la vista previa con los errores del parser. */
    public function previa(Request $request)
    {
        $this->exigirAdmin();
        $request->validate(['archivo' => 'required|file|max:20480', 'anio' => 'required|integer|min:2020|max:2100'], ['archivo.required' => 'Elige el archivo .xlsx del presupuesto.']);
        $f = $request->file('archivo');
        if (! in_array(mb_strtolower($f->getClientOriginalExtension()), ['xlsx', 'xls'], true)) {
            throw ValidationException::withMessages(['archivo' => 'El archivo debe ser .xlsx (Archivo → Descargar → Microsoft Excel).']);
        }
        $token = Str::random(32);
        $ruta = $f->storeAs('tic/presupuesto/cargas', $token.'.xlsx', config('filesystems.archivos'));
        try {
            $previa = $this->carga->leer(archivo_local($ruta));
        } catch (Throwable $e) {
            disco_archivos()->delete($ruta);
            throw ValidationException::withMessages(['archivo' => 'No pude leer el archivo: '.$e->getMessage()]);
        }
        foreach ($previa['empresas'] as &$e) {
            unset($e['datos']);
        }
        unset($e);

        return view('tic::presupuesto.cargar', ['previa' => $previa, 'token' => $token, 'nombreArchivo' => $f->getClientOriginalName(), 'anio' => (int) $request->input('anio'), 'empresas' => PlataformaTiCatalogo::EMPRESAS]);
    }

    public function confirmar(Request $request)
    {
        $this->exigirAdmin();
        $request->validate(['token' => 'required|alpha_num|size:32', 'anio' => 'required|integer|min:2020|max:2100']);
        $ruta = 'tic/presupuesto/cargas/'.$request->input('token').'.xlsx';
        abort_unless(disco_archivos()->exists($ruta), 404, 'La carga ya no está disponible: sube el archivo otra vez.');
        try {
            $r = $this->carga->guardar(archivo_local($ruta), (int) $request->input('anio'), (string) ($request->user()->username ?? 'SYSTEM'));
        } catch (Throwable $e) {
            flash_alert($e->getMessage(), 'danger');

            return redirect()->route('tic.pti.presupuesto.cargar');
        }
        // El archivo queda como respaldo de la carga del año.
        disco_archivos()->move($ruta, 'tic/presupuesto/'.$request->input('anio').'/presupuesto-'.now()->format('Ymd-His').'.xlsx');
        flash_alert('Presupuesto '.$request->input('anio').' cargado: '.$r['colaboradores'].' colaboradores y '.$r['gastos'].' gastos'
            .($r['facturasNuevas'] || $r['facturasRepetidas'] ? ' · facturas: '.$r['facturasNuevas'].' nuevas, '.$r['facturasRepetidas'].' ya estaban' : '').'.', 'success');

        return redirect()->route('tic.pti.presupuesto.index', ['anio' => $request->input('anio')]);
    }
}
