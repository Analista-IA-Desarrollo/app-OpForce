<?php

namespace App\Modulos\Tesoreria\Backend\Controladores;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Servicios\AjustesTableroServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ExportarTableroServicio;
use App\Modulos\Tesoreria\Backend\Servicios\MovimientosServicio;
use App\Modulos\Tesoreria\Backend\Servicios\TableroServicio;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Tablero ejecutivo de Tesorería (port del dashboard de Apps Script) con filtros, comparación y exportes. */
class TableroControlador extends Controller
{
    public function __construct(protected MovimientosServicio $movimientos, protected TableroServicio $tablero) {}

    /** Carga que se muestra: ?carga=ID (del historial) o la vigente del año/compañía elegidos. */
    protected function carga(Request $request): ?Carga
    {
        if ($request->filled('carga')) {
            return Carga::whereIn('FICA_ESTADO', [Carga::ACTIVA, Carga::REEMPLAZADA])->find((int) $request->input('carga'));
        }
        $anio = $request->filled('anio') ? (int) $request->input('anio') : null;
        $compania = $request->input('compania') ?: null;

        return $this->movimientos->cargaActiva(anio: $anio, compania: $compania)
            ?? ($compania ? null : $this->movimientos->cargaActiva(anio: $anio));
    }

    protected function filtros(Request $request): array
    {
        return $this->tablero->limpiarFiltros($request->only(['desde', 'hasta']));
    }

    /** Datos del tablero + (opcional) la comparación con la carga anterior. */
    protected function paquete(Carga $carga, array $filtros, bool $comparar): array
    {
        $d = $this->tablero->datos($carga, $filtros);
        if ($comparar && ! isset($d['meta']['error'])) {
            $prev = $carga->anterior();
            if ($prev) {
                $p = $this->tablero->datos($prev, $filtros);
                if (! isset($p['meta']['error'])) {
                    $d['comparacion'] = ['carga' => $prev->FICA_ID, 'etiqueta' => $prev->etiqueta, 'archivo' => $prev->FICA_NOMBREORIGINAL,
                        'total' => $p['total'], 'mensual' => $p['mensual'], 'meses' => $p['meses']];
                }
            } else {
                $d['meta']['warnings'][] = 'No hay una carga anterior de este año y compañía para comparar.';
            }
        }

        return $d;
    }

    public function index(Request $request)
    {
        $carga = $this->carga($request);
        $filtros = $this->filtros($request);
        $comparar = $request->boolean('comparar');
        $datos = $carga ? $this->paquete($carga, $filtros, $comparar) : null;

        return view('tesoreria::tablero.index', [
            'carga' => $carga, 'datos' => $datos, 'filtros' => $filtros, 'comparar' => $comparar,
            'anios' => $this->movimientos->anios(), 'companias' => $this->movimientos->companias(),
            'ajustes' => AjustesTableroServicio::obtener(),
            'tieneAnterior' => $carga && $carga->anterior() !== null,
        ]);
    }

    public function datos(Request $request)
    {
        $carga = $this->carga($request);
        if (! $carga) {
            return response()->json(['meta' => ['error' => 'No hay ninguna carga activa. Suba el auxiliar contable en Tesorería → Cargar información.']], 404);
        }

        return response()->json($this->paquete($carga, $this->filtros($request), $request->boolean('comparar')));
    }

    public function excel(Request $request, ExportarTableroServicio $exportar)
    {
        $carga = $this->carga($request);
        abort_unless($carga, 404, 'No hay ninguna carga activa.');
        $d = $this->tablero->datos($carga, $this->filtros($request));
        abort_if(isset($d['meta']['error']), 422, $d['meta']['error'] ?? '');
        $ruta = $exportar->excel($d, $carga);

        return response()->download($ruta, $this->nombreArchivo($carga, 'xlsx'))->deleteFileAfterSend();
    }

    /** PDF con membrete; las gráficas llegan como imágenes PNG (toBase64Image) desde la pantalla. Sin imágenes, solo tablas. */
    public function pdf(Request $request)
    {
        $carga = $this->carga($request);
        abort_unless($carga, 404, 'No hay ninguna carga activa.');
        $d = $this->tablero->datos($carga, $this->filtros($request));
        abort_if(isset($d['meta']['error']), 422, $d['meta']['error'] ?? '');
        $imagenes = [];
        foreach ((array) json_decode((string) $request->input('imagenes', '{}'), true) as $id => $png) {
            // Auditoría 2026-12: todo el valor debe ser base64 (va dentro de src="…" en el PDF; con una
            // comilla se inyectaba otra <img> remota que dompdf iba a buscar: SSRF)
            if (is_string($png) && strlen($png) < 3_000_000 && preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]+$#', $png) && preg_match('/^[A-Za-z0-9]+$/', (string) $id)) {
                $imagenes[$id] = $png;
            }
        }
        @set_time_limit(120);
        $pdf = Pdf::loadView('tesoreria::pdf.tablero', [
            'd' => $d, 'carga' => $carga, 'img' => $imagenes, 'aj' => AjustesTableroServicio::obtener(), 'usuario' => auth()->user(),
        ])->setPaper('letter', 'landscape');

        return $pdf->download($this->nombreArchivo($carga, 'pdf'));
    }

    protected function nombreArchivo(Carga $carga, string $ext): string
    {
        return 'Tablero_Tesoreria_'.($carga->FICA_COMPANIA ? $carga->FICA_COMPANIA.'_' : '').$carga->FICA_ANIO.'_carga'.$carga->FICA_ID.'.'.$ext;
    }

    public function ajustes()
    {
        return view('tesoreria::tablero.ajustes', ['a' => AjustesTableroServicio::obtener(), 'pred' => AjustesTableroServicio::predeterminados()]);
    }

    public function guardarAjustes(Request $request)
    {
        if ($request->boolean('restablecer')) {
            AjustesTableroServicio::guardar([]);

            return redirect()->route('fin.tablero.ajustes')->with('fin_ok', 'Se restablecieron los valores originales del tablero.');
        }
        $v = $request->validate([
            'proyectos' => 'required|string|max:500',
            'clienteDetalle' => 'required|string|max:200',
            'clienteDetalleCorto' => 'required|string|max:60',
            'unidad' => 'required|string|max:160',
            'unidadEtiqueta' => 'required|string|max:80',
            'margenMeta' => 'required|numeric|min:-100|max:100',
            'margenSemaforo' => 'required|numeric|min:-100|max:100',
            'umbrales' => 'required|array',
            'umbrales.*' => 'required|numeric|min:-100|max:100',
            'colores' => 'required|array',
            'colores.*' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'empresa' => 'required|string|max:120',
            'nit' => 'nullable|string|max:40',
        ]);
        // Proyectos: uno por línea, «NOMBRE EN BASE = Etiqueta» (la etiqueta es opcional).
        $proyectos = [];
        $etiquetas = [];
        foreach (preg_split('/\r?\n/', $v['proyectos']) as $l) {
            [$n, $e] = array_pad(array_map('trim', explode('=', $l, 2)), 2, null);
            if ($n !== '') {
                $proyectos[] = $n;
                $etiquetas[$n] = $e ?: 'Proyecto '.mb_convert_case(mb_strtolower($n), MB_CASE_TITLE);
            }
        }
        $pct = fn ($x) => round(((float) $x) / 100, 6);
        AjustesTableroServicio::guardar([
            'proyectos' => $proyectos, 'proyectosEtiquetas' => $etiquetas,
            'clienteDetalle' => trim($v['clienteDetalle']), 'clienteDetalleCorto' => trim($v['clienteDetalleCorto']),
            'unidad' => trim($v['unidad']), 'unidadEtiqueta' => trim($v['unidadEtiqueta']),
            'margenMeta' => $pct($v['margenMeta']), 'margenSemaforo' => $pct($v['margenSemaforo']),
            'umbrales' => array_map($pct, array_intersect_key($v['umbrales'], AjustesTableroServicio::predeterminados()['umbrales'])),
            'colores' => array_intersect_key($v['colores'], AjustesTableroServicio::predeterminados()['colores']),
            'empresa' => $v['empresa'], 'nit' => $v['nit'] ?? '',
        ]);

        return redirect()->route('fin.tablero.ajustes')->with('fin_ok', 'Ajustes guardados. El tablero ya usa los valores nuevos.');
    }
}
