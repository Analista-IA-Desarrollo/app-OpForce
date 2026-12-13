<?php

namespace App\Modulos\Tesoreria\Backend\Controladores;

use App\Modulos\Tesoreria\Backend\Modelos\Reporte;
use App\Modulos\Tesoreria\Backend\Servicios\ConstructorConsultaServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ConstructorPivotServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ReportesExportarServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Constructor de reportes · datos en JSON (vista previa, valores de los filtros, detalle de una celda)
 * y exportaciones (Excel, PDF y detalle a Excel).
 *
 * Quién puede consultar: quien tenga fin-ver o fin-reportes puede calcular cualquier configuración (ya ve
 * todo el tablero). Quien solo ve un reporte porque se lo compartieron por rol recibe la configuración
 * guardada del reporte y solo puede cambiar los valores de sus filtros, el año y la compañía.
 */
class ReportesDatosControlador extends Controller
{
    public function __construct(private ConstructorConsultaServicio $consulta, private ConstructorPivotServicio $pivot, private ReportesExportarServicio $exportar) {}

    /** Tabla dinámica en JSON para la vista previa del editor y el visor. */
    public function calcular(Request $request)
    {
        $config = $this->config($request);
        $carga = $this->consulta->carga($config);
        if (! $carga) {
            return response()->json(['ok' => false, 'sinDatos' => true, 'mensaje' => 'No hay información cargada para '.$this->textoCarga($config).'. Cargue el auxiliar contable en «Cargar información».']);
        }
        try {
            $res = $this->pivot->construir($carga, $config);
        } catch (InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'mensaje' => $e->getMessage()]);
        } catch (\Throwable $e) {
            Log::error('Reportes Tesorería: error al calcular', ['error' => $e->getMessage(), 'config' => $config]);

            return response()->json(['ok' => false, 'mensaje' => 'No se pudo calcular el reporte. Revise los filtros y vuelva a intentar; si sigue fallando, avise a TIC.'], 500);
        }
        $res['ok'] = true;
        $res['config'] = $config;
        $res['filtrosTexto'] = ReportesExportarServicio::textoFiltros($config, $this->consulta);

        return response()->json($res);
    }

    /** Valores posibles de un campo (para el selector de filtros), con búsqueda. */
    public function valores(Request $request)
    {
        $config = $this->config($request);
        $campo = (string) $request->input('campo');
        $campos = $this->consulta->campos($config['fuente']);
        abort_unless(isset($campos[$campo]), 422, 'Campo desconocido.');
        $carga = $this->consulta->carga($config);
        if (! $carga) {
            return response()->json(['ok' => true, 'valores' => []]);
        }

        return response()->json(['ok' => true, 'valores' => $this->consulta->valores($carga, $config, $campo, mb_substr((string) $request->input('q', ''), 0, 80))]);
    }

    /** Movimientos detrás de una celda (paginado de a 50). */
    public function detalle(Request $request)
    {
        $config = $this->config($request);
        $carga = $this->consulta->carga($config) ?? abort(404);
        [$ruta, $columna, $total] = $this->celda($request);
        $q = $this->consulta->detalle($carga, $config, $ruta, $columna, $total);
        $pagina = $q->paginate(50, ['*'], 'pagina', max(1, (int) $request->input('pagina', 1)));
        $sumas = $this->consulta->detalle($carga, $config, $ruta, $columna, $total);
        $sumas->columns = null;
        $sumas->orders = null;
        $t = $sumas->selectRaw('COUNT(*) AS n, SUM("FIMO_DEBITO") AS debito, SUM("FIMO_CREDITO") AS credito, SUM("FIMO_SALDO") AS saldo')->first();

        return response()->json([
            'ok' => true,
            'columnas' => $this->consulta->columnasDetalle($config['fuente']),
            'filas' => collect($pagina->items())->map(function ($m) use ($config) {
                $m = (array) $m;
                if (! empty($m['fecha'])) {
                    $m['fecha'] = $this->consulta->etiqueta('fecha', substr($m['fecha'], 0, 10), $config['fuente']);
                }
                if (isset($m['mes'])) {
                    $m['mes'] = $this->consulta->etiqueta('mes', (string) $m['mes'], $config['fuente']);
                }

                return $m;
            }),
            'pagina' => $pagina->currentPage(), 'paginas' => $pagina->lastPage(), 'total' => $pagina->total(),
            'sumas' => ['n' => (int) $t->n, 'debito' => (float) $t->debito, 'credito' => (float) $t->credito, 'saldo' => (float) $t->saldo],
        ]);
    }

    public function detalleExcel(Request $request)
    {
        $config = $this->config($request);
        $carga = $this->consulta->carga($config) ?? abort(404);
        [$ruta, $columna, $total] = $this->celda($request);
        $titulo = 'Movimientos · '.mb_substr((string) $request->input('titulo', 'detalle'), 0, 100);

        return $this->exportar->excelDetalle(
            $this->consulta->detalle($carga, $config, $ruta, $columna, $total),
            $this->consulta->columnasDetalle($config['fuente']),
            $titulo,
            $carga->etiqueta.' · '.ReportesExportarServicio::textoFiltros($config, $this->consulta)
        );
    }

    /** Excel o PDF del reporte tal como se ve (con los filtros del momento y las gráficas que mande el navegador). */
    public function exportar(Request $request, string $formato)
    {
        abort_unless(in_array($formato, ['excel', 'pdf'], true), 404);
        $config = $this->config($request);
        $carga = $this->consulta->carga($config);
        if (! $carga) {
            flash_alert('No hay información cargada para exportar.', 'danger');

            return back();
        }
        try {
            $res = $this->pivot->construir($carga, $config);
        } catch (InvalidArgumentException $e) {
            flash_alert($e->getMessage(), 'danger');

            return back();
        }
        $meta = [
            'nombre' => mb_substr(trim((string) $request->input('nombre')) ?: 'Reporte de Tesorería', 0, 120),
            'descripcion' => mb_substr((string) $request->input('descripcion'), 0, 500),
            'filtros' => ReportesExportarServicio::textoFiltros($config, $this->consulta),
            'usuario' => $request->user()->name ?? $request->user()->username,
        ];
        $imagenes = [];
        foreach (array_slice((array) json_decode((string) $request->input('imagenes', '[]'), true), 0, 4) as $img) {
            if (is_array($img) && is_string($img['datos'] ?? null)) {
                $imagenes[] = ['titulo' => mb_substr((string) ($img['titulo'] ?? ''), 0, 80), 'datos' => $img['datos']];
            }
        }

        return $formato === 'excel'
            ? $this->exportar->excel($res, $config, $meta, $imagenes)
            : $this->exportar->pdf($res, $config, $meta, $imagenes);
    }

    /* ───────────── Ayudas ───────────── */

    /**
     * Configuración con la que se calcula. Llega como JSON (campo «config»); si el usuario no tiene fin-ver ni
     * fin-reportes, se toma la del reporte guardado y solo se aceptan cambios de filtros, año y compañía.
     */
    protected function config(Request $request): array
    {
        $u = $request->user();
        $enviada = $request->input('config');
        if (is_string($enviada)) {
            $enviada = json_decode($enviada, true);
        }
        $enviada = is_array($enviada) ? $enviada : [];
        if ($u->can('fin-ver') || $u->can('fin-reportes')) {
            return $this->consulta->normalizar($enviada);
        }
        $reporte = Reporte::find((int) $request->input('reporte'));
        abort_unless($reporte && $reporte->puedeVer($u), 403, 'No tiene permiso para consultar estos datos.');
        $guardada = $this->consulta->normalizar($reporte->FIRE_CONFIG ?: []);
        $permitidos = array_column($guardada['filtros'], 'campo');
        $guardada['filtros'] = array_values(array_filter($this->consulta->normalizar(['filtros' => $enviada['filtros'] ?? []] + ['fuente' => $guardada['fuente']])['filtros'], fn ($f) => in_array($f['campo'], $permitidos, true)))
            ?: $guardada['filtros'];
        $guardada['carga'] = $this->consulta->normalizar(['carga' => $enviada['carga'] ?? []])['carga'];

        return $guardada;
    }

    /** Celda pedida: ruta de filas, valor de la columna y si es la columna de totales. */
    protected function celda(Request $request): array
    {
        $ruta = $request->input('ruta', []);
        if (is_string($ruta)) {
            $ruta = json_decode($ruta, true) ?: [];
        }
        $ruta = array_map(fn ($v) => mb_substr((string) $v, 0, 200), array_slice(array_filter((array) $ruta, 'is_scalar'), 0, ConstructorConsultaServicio::MAX_FILAS_NIVEL));
        $columna = $request->filled('columna') ? mb_substr((string) $request->input('columna'), 0, 200) : null;

        return [$ruta, $columna, $columna === null];
    }

    protected function textoCarga(array $config): string
    {
        $t = trim(($config['carga']['compania'] ?? '').' '.($config['carga']['anio'] ?? ''));

        return $t !== '' ? $t : 'ningún año';
    }
}
