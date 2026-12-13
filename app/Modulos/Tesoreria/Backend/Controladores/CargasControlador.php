<?php

namespace App\Modulos\Tesoreria\Backend\Controladores;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Modelos\Fuente;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;
use App\Modulos\Tesoreria\Backend\Servicios\CargasServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ImportadorServicio;
use App\Modulos\Tesoreria\Backend\Servicios\PlantillaEjemploServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Throwable;

/** Cargar información: subir el auxiliar, revisar columnas, importar y administrar el historial de cargas. */
class CargasControlador extends Controller
{
    public function __construct(protected CargasServicio $cargas, protected ImportadorServicio $importador) {}

    public function index(Request $request)
    {
        $fuentes = Fuente::where('FIFU_ACTIVO', true)->orderBy('FIFU_NOMBRE')->get();
        $historial = Carga::with('fuente')->orderByDesc('FICA_ID')->limit(200)->get();

        return view('tesoreria::cargas.index', [
            'fuentes' => $fuentes, 'historial' => $historial, 'maxMb' => CargasServicio::maxMbEfectivo(),
            'companias' => Carga::whereNotNull('FICA_COMPANIA')->distinct()->orderBy('FICA_COMPANIA')->pluck('FICA_COMPANIA'),
        ]);
    }

    public function store(Request $request)
    {
        $max = CargasServicio::maxMbEfectivo() * 1024;
        $v = $request->validate([
            'archivo' => "required|file|max:$max|mimes:xlsx,xls,csv,txt",
            'fuente' => 'required|exists:FIN_FUENTES,FIFU_ID',
            'anio' => 'required|integer|min:2000|max:2100',
            'compania' => 'nullable|string|max:60',
        ], [
            'archivo.required' => 'Elija el archivo del auxiliar contable.',
            'archivo.uploaded' => 'El servidor no recibió el archivo: probablemente pasa del límite de '.CargasServicio::maxMbEfectivo().' MB que acepta PHP (upload_max_filesize). Quite hojas que no se usan o pida a TI subir ese límite.',
            'archivo.max' => 'El archivo pasa de '.CargasServicio::maxMbEfectivo().' MB. Quite hojas que no se usan (p. ej. tablas dinámicas o años anteriores) y vuelva a intentar.',
            'archivo.mimes' => 'Solo se aceptan archivos de Excel (.xlsx, .xls) o CSV.',
        ]);
        $ext = strtolower($request->file('archivo')->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return back()->withErrors(['archivo' => 'Solo se aceptan archivos .xlsx, .xls o .csv.'])->withInput();
        }
        $carga = $this->cargas->subir($request->file('archivo'), Fuente::findOrFail($v['fuente']), (int) $v['anio'], $v['compania'] ?? null);

        return redirect()->route('fin.cargas.show', $carga->FICA_ID);
    }

    /** Revisión (borrador), avance (procesando) o detalle (activa/reemplazada/error) de una carga. */
    public function show(Carga $carga)
    {
        $analisis = null;
        $errorAnalisis = null;
        if ($carga->FICA_ESTADO === CargasServicio::BORRADOR || $carga->FICA_ESTADO === Carga::ERROR) {
            try {
                $analisis = $this->importador->analizar($carga, $carga->FICA_HOJA, $carga->FICA_FILAENCABEZADO);
                $analisis['mapeo'] = $carga->FICA_MAPEO ?: $analisis['mapeo'];
                [$analisis['faltanRequeridos'], $analisis['faltanOpcionales']] = $this->importador->faltantes($carga->fuente->FIFU_COLUMNAS, $analisis['mapeo']);
            } catch (Throwable $e) {
                $errorAnalisis = $this->mensajeError($e);
            }
        }
        $vigente = Carga::where('FIFU_ID', $carga->FIFU_ID)->where('FICA_ANIO', $carga->FICA_ANIO)->where('FICA_ACTIVA', true)
            ->where(fn ($q) => $carga->FICA_COMPANIA === null ? $q->whereNull('FICA_COMPANIA') : $q->where('FICA_COMPANIA', $carga->FICA_COMPANIA))
            ->where('FICA_ID', '<>', $carga->FICA_ID)->first();

        return view('tesoreria::cargas.show', [
            'carga' => $carga, 'analisis' => $analisis, 'errorAnalisis' => $errorAnalisis, 'vigente' => $vigente,
            'columnas' => $carga->fuente->FIFU_COLUMNAS,
        ]);
    }

    /** Cambia la hoja o la fila de encabezados y vuelve a detectar las columnas. */
    public function analizar(Request $request, Carga $carga)
    {
        abort_unless(in_array($carga->FICA_ESTADO, [CargasServicio::BORRADOR, Carga::ERROR], true), 422);
        $v = $request->validate(['hoja' => 'required|string|max:120', 'fila' => 'required|integer|min:1|max:1000']);
        try {
            $a = $this->importador->analizar($carga, $v['hoja'], (int) $v['fila']);
            $carga->forceFill(['FICA_HOJA' => $a['hoja'], 'FICA_FILAENCABEZADO' => $a['fila'], 'FICA_MAPEO' => $a['mapeo'], 'FICA_ESTADO' => CargasServicio::BORRADOR, 'FICA_ERROR' => null])->save();
        } catch (Throwable $e) {
            return back()->with('fin_bad', $this->mensajeError($e));
        }

        return redirect()->route('fin.cargas.show', $carga->FICA_ID);
    }

    /** Guarda el mapeo elegido e importa (o deja en cola). Responde JSON si se llama desde la pantalla. */
    public function importar(Request $request, Carga $carga)
    {
        abort_unless(in_array($carga->FICA_ESTADO, [CargasServicio::BORRADOR, Carga::ERROR], true), 422, 'Esta carga ya se importó.');
        $columnas = $carga->fuente->FIFU_COLUMNAS;
        $mapeo = [];
        foreach ((array) $request->input('mapeo', []) as $campo => $i) {
            if (isset($columnas[$campo]) && $i !== null && $i !== '' && is_numeric($i)) {
                $mapeo[$campo] = (int) $i;
            }
        }
        if (! $mapeo) {
            $mapeo = $carga->FICA_MAPEO ?: [];
        }
        [$faltan] = $this->importador->faltantes($columnas, $mapeo);
        if ($faltan) {
            $msg = 'Faltan columnas obligatorias: '.implode(', ', $faltan).'.';

            return $request->expectsJson() ? response()->json(['ok' => false, 'mensaje' => $msg], 422) : back()->with('fin_bad', $msg);
        }
        $carga->forceFill(['FICA_MAPEO' => $mapeo])->save();
        try {
            $enCola = $this->cargas->procesar($carga);
        } catch (Throwable $e) {
            $carga->refresh();
            $msg = $carga->FICA_ERROR ?: $this->mensajeError($e);

            return $request->expectsJson() ? response()->json(['ok' => false, 'mensaje' => $msg], 422) : back()->with('fin_bad', $msg);
        }

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'cola' => $enCola, 'estado' => $carga->refresh()->FICA_ESTADO, 'url' => route('fin.cargas.show', $carga->FICA_ID)])
            : redirect()->route('fin.cargas.show', $carga->FICA_ID)->with('fin_ok', $enCola ? 'El archivo se está importando en segundo plano.' : 'Archivo importado.');
    }

    public function progreso(Carga $carga)
    {
        return response()->json(['estado' => $carga->FICA_ESTADO, 'progreso' => $carga->FICA_PROGRESO, 'error' => $carga->FICA_ERROR, 'filas' => $carga->FICA_FILAS]);
    }

    /** Vuelve a leer el archivo original con el mismo mapeo (aplica el plan de cuentas actual). */
    public function reprocesar(Request $request, Carga $carga)
    {
        abort_unless(in_array($carga->FICA_ESTADO, [Carga::ACTIVA, Carga::REEMPLAZADA, Carga::ERROR], true), 422);
        abort_unless($carga->FICA_ARCHIVO && ImportadorServicio::disco()->exists($carga->FICA_ARCHIVO), 422, 'El archivo original ya no está guardado.');
        try {
            $enCola = $this->cargas->procesar($carga);
        } catch (Throwable $e) {
            return back()->with('fin_bad', $carga->refresh()->FICA_ERROR ?: $this->mensajeError($e));
        }

        return redirect()->route('fin.cargas.show', $carga->FICA_ID)->with('fin_ok', $enCola ? 'Reproceso en curso.' : 'Carga reprocesada con el plan de cuentas actual.');
    }

    /** Aplica el plan de cuentas a las filas sin clasificar, sin releer el archivo. */
    public function reclasificar(Carga $carga)
    {
        $n = $this->importador->reclasificar($carga);

        return back()->with('fin_ok', $n ? "Se clasificaron $n fila(s) con el plan de cuentas." : 'No había filas que el plan de cuentas pudiera clasificar.');
    }

    public function restaurar(Carga $carga)
    {
        try {
            $this->cargas->restaurar($carga);
        } catch (Throwable $e) {
            return back()->with('fin_bad', $this->mensajeError($e));
        }

        return redirect()->route('fin.cargas.index')->with('fin_ok', 'La carga #'.$carga->FICA_ID.' volvió a ser la vigente.');
    }

    public function destroy(Carga $carga)
    {
        $prev = $this->cargas->eliminar($carga);

        return redirect()->route('fin.cargas.index')->with('fin_ok', 'Se eliminó la carga #'.$carga->FICA_ID.'.'.($prev ? ' Quedó vigente la carga #'.$prev->FICA_ID.'.' : ''));
    }

    public function descargar(Carga $carga)
    {
        abort_unless($carga->FICA_ARCHIVO && ImportadorServicio::disco()->exists($carga->FICA_ARCHIVO), 404);

        return ImportadorServicio::disco()->download($carga->FICA_ARCHIVO, $carga->FICA_NOMBREORIGINAL);
    }

    /** Plantilla de ejemplo con datos ficticios (mismas 47 columnas que BASE + hoja PARAMETROS). */
    public function plantilla(PlantillaEjemploServicio $plantilla)
    {
        $fuente = Fuente::porClave(AuxiliarSap::CLAVE);

        return response()->download($plantilla->generar($fuente), 'plantilla_auxiliar_contable_ejemplo.xlsx')->deleteFileAfterSend();
    }

    /**
     * Auditoría 2026-12: solo se muestran los mensajes propios del módulo (lanzados como \RuntimeException o
     * \InvalidArgumentException exactos, con texto para el usuario); el resto (SQL, PhpSpreadsheet…) va al log.
     */
    private function mensajeError(Throwable $e): string
    {
        if (in_array(get_class($e), [\RuntimeException::class, \InvalidArgumentException::class], true)) {
            return $e->getMessage();
        }
        report($e);

        return 'No se pudo procesar el archivo. Verifique que sea un Excel o CSV válido; si sigue fallando, avise a TIC.';
    }
}
