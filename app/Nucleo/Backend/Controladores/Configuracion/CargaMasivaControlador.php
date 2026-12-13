<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Nucleo\Backend\Modelos\CargaMasiva;
use App\Nucleo\Backend\Servicios\CargaMasiva\CargaMasivaServicio as Cargas;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * Sistema › Cargas masivas: plantilla, revisión y guardado de un Excel para cualquier carga anotada en
 * config/cargas_masivas.php. La pantalla de cada módulo usa las mismas rutas desde su botón
 * (@include('nucleo::carga-masiva.boton', ['tipo' => …])).
 */
class CargaMasivaControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function importador(string $tipo)
    {
        $i = Cargas::importador($tipo);
        abort_unless($i->puede(auth()->user()), 403, 'No tiene permiso para esta carga masiva.');

        return $i;
    }

    public function index()
    {
        $disp = Cargas::disponibles();
        $esAdmin = auth()->user()?->hasAnyRole(['owner', 'admin']) ?? false;
        $historial = CargaMasiva::query()->whereIn('CAMA_TIPO', array_keys($disp) ?: ['-'])
            ->when(! $esAdmin, fn ($q) => $q->where('CAMA_CREADOPOR', auth()->user()->username))
            ->orderByDesc('CAMA_ID')->limit(60)->get();

        return view('nucleo::carga-masiva.index', ['cargas' => $disp, 'historial' => $historial]);
    }

    protected function descargar(Spreadsheet $libro, string $nombre)
    {
        return response()->streamDownload(fn () => (new Xlsx($libro))->save('php://output'), $nombre,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'no-store']);
    }

    public function plantilla(Request $request, string $tipo)
    {
        $i = $this->importador($tipo);
        $conDatos = $request->boolean('con_datos') && $i->filasActuales() !== null;

        return $this->descargar(Cargas::plantilla($i, $conDatos), 'Carga masiva - '.Str::slug($i->titulo(), ' ').($conDatos ? ' (datos actuales)' : '').'.xlsx');
    }

    /** Lee el archivo y muestra qué pasaría (no guarda nada). */
    public function revisar(Request $request, string $tipo)
    {
        $i = $this->importador($tipo);
        $request->validate(['archivo' => ['required', 'file', 'max:20480', 'mimes:xlsx,xls,csv,txt']], ['archivo.required' => 'Elija el archivo de Excel.', 'archivo.mimes' => 'Suba un archivo de Excel (.xlsx, .xls) o CSV.']);
        $archivo = $request->file('archivo');
        try {
            $leido = Cargas::leer($i, $archivo->getRealPath());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        if ($leido['faltan']) {
            return response()->json(['message' => 'Faltan columnas obligatorias: '.implode(', ', $leido['faltan']).'. Use la plantilla de esta carga.', 'leido' => array_diff_key($leido, ['filas' => 1])], 422);
        }
        if (! $leido['filas']) {
            return response()->json(['message' => 'El archivo no tiene filas con datos debajo de los títulos.'], 422);
        }
        @set_time_limit(600);
        $r = Cargas::revisar($i, $leido);
        $token = Str::random(32);
        Cache::put($this->clave($tipo, $token), ['leido' => $leido, 'archivo' => $archivo->getClientOriginalName()], now()->addMinutes(60));

        return response()->json($r + ['token' => $token, 'archivo' => $archivo->getClientOriginalName(), 'columnas' => array_values($leido['columnas']),
            'ignoradas' => $leido['ignoradas'], 'regla' => $i->reglaActualizar()]);
    }

    public function confirmar(Request $request, string $tipo)
    {
        $i = $this->importador($tipo);
        $request->validate(['token' => ['required', 'string', 'size:32']]);
        $datos = Cache::pull($this->clave($tipo, $request->input('token')));
        if (! $datos) {
            return response()->json(['message' => 'La revisión expiró (pasó más de una hora). Vuelva a subir el archivo.'], 422);
        }
        $r = Cargas::confirmar($i, $tipo, $datos['leido'], $datos['archivo']);
        $partes = array_filter([
            $r['creados'] ? $r['creados'].' creado'.($r['creados'] === 1 ? '' : 's') : null,
            $r['actualizados'] ? $r['actualizados'].' actualizado'.($r['actualizados'] === 1 ? '' : 's') : null,
            $r['omitidos'] ? $r['omitidos'].' sin cambios' : null,
            $r['errores'] ? $r['errores'].' con error' : null,
        ]);

        return response()->json($r + ['mensaje' => 'Carga guardada: '.(implode(', ', $partes) ?: 'nada que guardar').'.', 'volver' => $i->urlVolver(),
            'urlErrores' => $r['errores'] ? route('nucleo.cargas.errores', $r['carga']) : null]);
    }

    /** Excel con las filas de una carga que tuvieron error. */
    public function errores(int $carga)
    {
        $c = CargaMasiva::findOrFail($carga);
        $i = $this->importador($c->CAMA_TIPO);
        $esAdmin = auth()->user()?->hasAnyRole(['owner', 'admin']) ?? false;
        abort_unless($esAdmin || $c->CAMA_CREADOPOR === auth()->user()->username, 403);

        return $this->descargar(Cargas::archivoErrores($i, $c->CAMA_COLUMNAS ?? [], $c->CAMA_DETALLE ?? []), 'Errores carga '.$c->CAMA_ID.' - '.Str::slug($c->CAMA_TITULO, ' ').'.xlsx');
    }

    protected function clave(string $tipo, string $token): string
    {
        return 'carga-masiva.'.auth()->id().'.'.$tipo.'.'.$token;
    }
}
