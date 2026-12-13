<?php

namespace App\Modulos\Cartera\Backend\Controladores;

use App\Modulos\Cartera\Backend\Correos\EstadoCuentaCorreo;
use App\Modulos\Cartera\Backend\Modelos\Corte;
use App\Modulos\Cartera\Backend\Modelos\Estado;
use App\Modulos\Cartera\Backend\Servicios\DatosServicio;
use App\Modulos\Cartera\Backend\Servicios\EstadoCuentaServicio;
use App\Modulos\Cartera\Backend\Servicios\ImportadorServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Gestión Financiera · Cartera: dashboard (Index.html + Scripts.html), cortes (la hoja «Cartera»),
 * estados de pago (StateService.gs) y estados de cuenta en Excel/PDF/correo (expXLS, genPDF).
 */
class CarteraControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function verOGestionar(): void
    {
        abort_unless(auth()->user()->canAny(['fin-ver', 'fin-cartera']), 403);
    }

    /** Empresa pedida (?empresa=) o la del corte pedido; si no, la de defecto. */
    protected function empresa(Request $r): string
    {
        if ($r->filled('corte') && ($c = Corte::find($r->integer('corte')))) {
            return $c->FICC_EMPRESA;
        }

        return DatosServicio::empresa($r->input('empresa'))['clave'];
    }

    protected function corte(Request $r): ?Corte
    {
        return $r->filled('corte') ? Corte::find($r->integer('corte')) : Corte::activo($this->empresa($r));
    }

    public function index(Request $r)
    {
        $this->verOGestionar();
        $empresa = $this->empresa($r);
        $corte = $this->corte($r);
        $cortes = Corte::where('FICC_EMPRESA', $empresa)->orderByDesc('FICC_FECHACORTE')->orderByDesc('FICC_ID')->limit(30)->get();
        $vigentes = Corte::where('FICC_ACTIVO', true)->pluck('FICC_FECHACORTE', 'FICC_EMPRESA');

        return view('cartera::index', [
            'corte' => $corte, 'cortes' => $cortes, 'empresa' => DatosServicio::empresa($empresa), 'empresas' => DatosServicio::empresas(), 'vigentes' => $vigentes,
            'datos' => $corte ? DatosServicio::construir($corte) : null,
            'estados' => DatosServicio::estados($empresa),
            'puedeGestionar' => auth()->user()->can('fin-cartera'),
        ]);
    }

    public function cortes()
    {
        abort_unless(auth()->user()->can('fin-cartera'), 403);

        return view('cartera::cortes', [
            'cortes' => Corte::orderByDesc('FICC_FECHACORTE')->orderByDesc('FICC_ID')->paginate(25),
            'empresas' => DatosServicio::empresas(), 'empresa' => DatosServicio::empresa(request('empresa'))['clave'],
        ]);
    }

    public function subir(Request $r)
    {
        abort_unless(auth()->user()->can('fin-cartera'), 403);
        $r->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:'.(config('cartera.max_mb', 20) * 1024)],
            'fecha_corte' => ['nullable', 'date'],
            'empresa' => ['required', 'in:'.implode(',', array_keys(DatosServicio::empresas()))],
        ], [], ['archivo' => 'archivo de cartera', 'fecha_corte' => 'fecha de corte', 'empresa' => 'empresa']);
        try {
            $c = ImportadorServicio::importar($r->file('archivo'), $r->input('fecha_corte'), $r->input('empresa'));
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'No pudimos leer el archivo: '.$e->getMessage());
        }

        return redirect()->route('cartera.index', ['empresa' => $c->FICC_EMPRESA])->with('success', $c->empresa()['nombre'].' · corte del '.$c->FICC_FECHACORTE->format('d/m/Y').' cargado: '.number_format($c->FICC_FILAS, 0, ',', '.').' documentos.');
    }

    public function activar(Corte $corte)
    {
        abort_unless(auth()->user()->can('fin-cartera'), 403);
        Corte::where('FICC_ACTIVO', true)->where('FICC_EMPRESA', $corte->FICC_EMPRESA)->update(['FICC_ACTIVO' => false]);
        $corte->update(['FICC_ACTIVO' => true]);

        return redirect()->route('cartera.index', ['empresa' => $corte->FICC_EMPRESA])->with('success', 'Ahora el dashboard muestra el corte del '.$corte->FICC_FECHACORTE->format('d/m/Y').'.');
    }

    public function descargarOriginal(Corte $corte)
    {
        abort_unless(auth()->user()->can('fin-cartera'), 403);
        abort_unless($corte->FICC_ARCHIVO && disco_archivos()->exists($corte->FICC_ARCHIVO), 404);

        return disco_archivos()->download($corte->FICC_ARCHIVO, $corte->FICC_NOMBREORIGINAL);
    }

    public function eliminar(Corte $corte)
    {
        abort_unless(auth()->user()->can('fin-cartera'), 403);
        $eraActivo = $corte->FICC_ACTIVO;
        $corte->update(['FICC_ACTIVO' => false]);
        $corte->delete();
        if ($eraActivo && ($otro = Corte::where('FICC_EMPRESA', $corte->FICC_EMPRESA)->orderByDesc('FICC_FECHACORTE')->orderByDesc('FICC_ID')->first())) {
            $otro->update(['FICC_ACTIVO' => true]);
        }

        return back()->with('success', 'Corte eliminado.');
    }

    /** Guarda el estado de pago / observación de un documento (guardarEstadoFactura / guardarEstadoNc). */
    public function guardarEstado(Request $r)
    {
        abort_unless(auth()->user()->can('fin-cartera'), 403);
        $tipo = $r->input('tipo') === 'NC' ? 'NC' : 'F';
        $validos = array_keys($tipo === 'NC' ? Estado::NOTAS : Estado::FACTURAS);
        $v = $r->validate([
            'referencia' => ['required', 'string', 'max:120'],
            'codigo' => ['nullable', 'string', 'max:40'],
            'estado' => ['required', 'in:'.implode(',', $validos)],
            'observacion' => ['nullable', 'string', 'max:2000'],
        ]);
        $empresa = DatosServicio::empresa($r->input('empresa'))['clave'];
        $e = Estado::withTrashed()->firstOrNew(['FICE_EMPRESA' => $empresa, 'FICE_TIPO' => $tipo, 'FICE_REFERENCIA' => $v['referencia']]);
        if ($e->exists && $e->trashed()) {
            $e->restore();
        }
        $e->fill(['FICE_CODIGO' => $v['codigo'] ?? null, 'FICE_ESTADO' => $v['estado'], 'FICE_OBSERVACION' => $v['observacion'] ?? null])->save();

        return response()->json(['ok' => true, 'por' => $e->FICE_MODIFICADOPOR ?: $e->FICE_CREADOPOR, 'fecha' => now()->format('Y-m-d H:i')]);
    }

    protected function estadoCuenta(Request $r, string $codigo): array
    {
        $this->verOGestionar();
        $corte = $this->corte($r);
        abort_unless($corte, 404, 'No hay cortes de cartera cargados.');
        $e = EstadoCuentaServicio::datos(DatosServicio::construir($corte), DatosServicio::estados($corte->FICC_EMPRESA), $codigo);
        abort_unless($e, 404, 'Ese cliente no tiene documentos en el corte.');

        return $e;
    }

    public function excelCliente(Request $r, string $codigo)
    {
        $e = $this->estadoCuenta($r, $codigo);

        return response(EstadoCuentaServicio::excel($e), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.EstadoCuentaServicio::nombreArchivo($e, 'xlsx').'"',
        ]);
    }

    public function pdfCliente(Request $r, string $codigo)
    {
        $e = $this->estadoCuenta($r, $codigo);

        return response(EstadoCuentaServicio::pdf($e), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($r->boolean('ver') ? 'inline' : 'attachment').'; filename="'.EstadoCuentaServicio::nombreArchivo($e, 'pdf').'"',
        ]);
    }

    public function enviarCliente(Request $r, string $codigo)
    {
        abort_unless(auth()->user()->can('fin-cartera'), 403);
        $v = $r->validate([
            'para' => ['required', 'string', 'max:500'],
            'mensaje' => ['nullable', 'string', 'max:3000'],
            'con_excel' => ['nullable', 'boolean'],
        ], [], ['para' => 'correo del cliente']);
        $para = collect(preg_split('/[\s,;]+/', $v['para']))->filter()->unique()->values();
        $malos = $para->reject(fn ($c) => filter_var($c, FILTER_VALIDATE_EMAIL));
        if ($para->isEmpty() || $malos->isNotEmpty()) {
            return response()->json(['ok' => false, 'mensaje' => 'Revisa el correo: '.($malos->implode(', ') ?: 'escribe al menos uno').'.'], 422);
        }
        // Auditoría 2026-12: el corte (Excel de SAP) no trae el correo del cliente, así que no se puede exigir que
        // sea «el suyo». Para que no sirva de relé de correo con el membrete de la empresa: pocos destinatarios,
        // límite por minuto en la ruta, registro de cada envío y, si CARTERA_CORREO_DOMINIOS tiene valores, solo
        // esos dominios (más los de los correos de las empresas en config/cartera.php).
        $max = (int) config('cartera.correo_max_destinatarios', 5);
        if ($para->count() > $max) {
            return response()->json(['ok' => false, 'mensaje' => 'Máximo '.$max.' destinatarios por envío.'], 422);
        }
        $dominios = collect(config('cartera.correo_dominios', []))->map(fn ($d) => strtolower(ltrim(trim($d), '@')))->filter();
        if ($dominios->isNotEmpty()) {
            $dominios = $dominios->merge(collect(config('cartera.empresas', []))->pluck('email')->filter()->map(fn ($m) => strtolower(substr(strrchr($m, '@'), 1))));
            $fuera = $para->reject(fn ($c) => $dominios->contains(strtolower(substr(strrchr($c, '@'), 1))));
            if ($fuera->isNotEmpty()) {
                return response()->json(['ok' => false, 'mensaje' => 'Dominio no autorizado para estados de cuenta: '.$fuera->implode(', ').'.'], 422);
            }
        }
        $e = $this->estadoCuenta($r, $codigo);
        $texto = trim($v['mensaje'] ?? '') ?: "Estimado cliente,\n\nAdjuntamos su estado de cuenta con corte al ".$e['kpis']['fechaCorteLabel'].'. Si ya realizó alguno de estos pagos, por favor haga caso omiso y con gusto lo conciliaremos.';
        try {
            Mail::to($para->all())->send(new EstadoCuentaCorreo($e, $texto, EstadoCuentaServicio::pdf($e), $r->boolean('con_excel') ? EstadoCuentaServicio::excel($e) : null, auth()->user()->email ?: $e['empresa']['email']));
        } catch (\Throwable $ex) {
            report($ex);

            // Auditoría 2026-12: sin el detalle técnico (servidor SMTP, credenciales, rutas); queda en el log.
            return response()->json(['ok' => false, 'mensaje' => 'No se pudo enviar el correo. Inténtalo de nuevo o avisa a sistemas.'], 500);
        }
        Log::channel('seguridad')->info('Cartera: estado de cuenta enviado', [
            'usuario' => auth()->user()->username ?? auth()->id(), 'cliente' => $codigo, 'para' => $para->all(), 'ip' => $r->ip(),
        ]);

        return response()->json(['ok' => true, 'mensaje' => 'Estado de cuenta enviado a '.$para->implode(', ').'.']);
    }

    public function excelGeneral(Request $r)
    {
        $this->verOGestionar();
        $corte = $this->corte($r);
        abort_unless($corte, 404, 'No hay cortes de cartera cargados.');
        $D = DatosServicio::construir($corte);

        return response(EstadoCuentaServicio::excelGeneral($D, DatosServicio::estados($corte->FICC_EMPRESA)), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Cartera_'.$corte->FICC_EMPRESA.'_'.$corte->FICC_FECHACORTE->format('Y-m-d').'.xlsx"',
        ]);
    }

    /**
     * Todos los estados de cuenta en PDF (clientes con cartera vencida a hoy), en un ZIP.
     * Reemplaza «Descargar todos los PDF» (ecDescargarTodos), que los bajaba uno tras otro.
     * Filtros como la pestaña: ?mora=30|60|90|91 y ?q=texto.
     */
    public function zipEstados(Request $r)
    {
        $this->verOGestionar();
        $corte = $this->corte($r);
        abort_unless($corte, 404, 'No hay cortes de cartera cargados.');
        @set_time_limit(600);
        $D = DatosServicio::construir($corte);
        $estados = DatosServicio::estados($corte->FICC_EMPRESA);
        $lista = EstadoCuentaServicio::clientesVencidos($D, (string) $r->query('mora', ''), (string) $r->query('q', ''));
        abort_if(! $lista, 404, 'No hay clientes con cartera vencida para ese filtro.');

        $tmp = tempnam(sys_get_temp_dir(), 'ec').'.zip';
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        foreach ($lista as $c) {
            $e = EstadoCuentaServicio::datos($D, $estados, $c['cod']);
            if ($e) {
                $zip->addFromString(EstadoCuentaServicio::nombreArchivo($e, 'pdf'), EstadoCuentaServicio::pdf($e));
            }
        }
        $zip->close();

        return response()->download($tmp, 'EstadosCuenta_'.$corte->FICC_EMPRESA.'_'.$corte->FICC_FECHACORTE->format('Y-m-d').'.zip')->deleteFileAfterSend();
    }
}
