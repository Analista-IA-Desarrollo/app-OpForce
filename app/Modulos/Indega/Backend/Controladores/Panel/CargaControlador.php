<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Carga\ImportadorSapServicio;
use App\Modulos\Indega\Backend\Servicios\Carga\LectorExcelSapServicio;
use App\Modulos\Indega\Backend\Servicios\Carga\LectorPdfMbtServicio;
use App\Modulos\Indega\Backend\Servicios\Carga\LectorPdfSapServicio;
use App\Modulos\Indega\Backend\Servicios\Carga\ResumenCargaServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Carga SAP: 1) leer cada archivo (Excel aquí; del PDF el navegador manda los textos con su
 * posición, sin subir el PDF), 2) vista previa, 3) confirmar → se crean familias y marbetes.
 */
class CargaControlador extends Controller
{
    public function leer(Request $request)
    {
        if ($request->hasFile('archivo')) {
            $request->validate(['archivo' => ['file', 'max:20480', 'mimes:xlsx,xls,csv,txt']]);
            $f = $request->file('archivo');
            try {
                $r = LectorExcelSapServicio::leer($f->getRealPath(), $f->getClientOriginalName());
            } catch (\Throwable $e) {
                // Auditoría 2026-12: el lector no lanza mensajes propios → genérico al usuario, detalle al log.
                report($e);

                return response()->json(['message' => 'No se pudo leer el Excel. Verifique que sea el archivo exportado de SAP.'], 422);
            }

            return response()->json($r + ['tipo' => 'excel']);
        }

        $d = $request->validate(['nombre' => ['required', 'string', 'max:200'], 'items' => ['required', 'array', 'max:300000'], 'pies' => ['nullable', 'array']]);
        // Textos del PDF con su posición (se limpian a mano: validar regla por regla 100.000 ítems es lento).
        $items = [];
        foreach ($d['items'] as $i) {
            if (is_array($i) && array_is_list($i) && count($i) === 4) {
                $i = ['s' => $i[0], 'x' => $i[1], 'y' => $i[2], 'page' => $i[3]]; // forma compacta [texto, x, y, página]
            }
            if (is_array($i) && isset($i['s'], $i['x'], $i['y'], $i['page']) && is_numeric($i['x']) && is_numeric($i['y'])) {
                $s = trim(preg_replace('/\s+/u', ' ', (string) $i['s']));
                if ($s !== '') {
                    $items[] = ['s' => mb_substr($s, 0, 300), 'x' => (float) $i['x'], 'y' => (float) $i['y'], 'page' => (int) $i['page']];
                }
            }
        }
        $pies = array_map(fn ($t) => mb_substr((string) $t, 0, 500), array_filter($d['pies'] ?? [], 'is_scalar'));
        $r = ! LectorPdfSapServicio::esFormatoSap($items) && LectorPdfMbtServicio::esFormatoMbt($items)
            ? LectorPdfMbtServicio::parsear($items, $pies)
            : LectorPdfSapServicio::parsear($items);
        foreach ($r['rows'] as &$row) {
            $row['archivo'] = $d['nombre'];
        }

        return response()->json($r + ['tipo' => 'pdf', 'skipped' => 0, 'paginasPie' => LectorPdfMbtServicio::paginasConPie($items)]);
    }

    public function confirmar(Request $request, ImportadorSapServicio $importador)
    {
        [$rows, $archivos] = $this->filas($request);
        $r = $importador->importar(Contexto::bodega(), $rows, $archivos);

        return response()->json(['ok' => true] + $r);
    }

    /** Vista previa antes de confirmar: familia de cada marbete, camiones, repetidos y productos sin maestro. No guarda nada. */
    public function previa(Request $request, ResumenCargaServicio $resumen)
    {
        [$rows, $archivos] = $this->filas($request);

        return response()->json($resumen->previa(Contexto::bodega(), $rows, $archivos));
    }

    /** Filas de la carga validadas y limpias (las mismas para la vista previa y para confirmar). */
    protected function filas(Request $request): array
    {
        $d = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:50000'],
            'rows.*.zona' => ['required'],
            'rows.*.codigo' => ['required'],
            'rows.*.descripcion' => ['nullable', 'string', 'max:300'],
            'rows.*.cantidad' => ['required', 'numeric', 'min:0'],
            'archivos' => ['nullable', 'array'],
            'archivos.*' => ['nullable', 'string', 'max:200'],
        ]);
        // validate() solo devuelve las claves con regla: las filas se toman completas y se limpian aquí.
        $campos = ['zona', 'codigo', 'descripcion', 'cantidad', 'pallet', 'palletTotal', 'ruta', 'rutaNombre', 'placa', 'familia', 'familiaFija',
            'camion', 'sector', 'fechaEntrega', 'sueltas', 'camas', 'sobra', 'grupo', 'etiqueta', 'archivo'];
        $rows = array_map(function ($r) use ($campos) {
            $r = array_intersect_key((array) $r, array_flip($campos));
            foreach ($r as $k => $v) {
                $r[$k] = match ($k) {
                    'cantidad' => (float) $v,
                    'sueltas', 'camas', 'sobra', 'grupo' => $v === null ? null : (int) $v,
                    'familiaFija' => (bool) $v,
                    default => $v === null ? null : mb_substr(trim((string) $v), 0, 200),
                };
            }

            return array_filter($r, fn ($v) => $v !== null && $v !== '');
        }, $request->input('rows'));

        return [$rows, array_values(array_filter($d['archivos'] ?? []))];
    }

    /** Estado del turno (marbetes pendientes por familia, rutas y Cargue T2) y últimas cargas con su avance. */
    public function historial(ResumenCargaServicio $resumen)
    {
        $b = Contexto::bodega();

        return response()->json(['turno' => $resumen->turno($b), 'cargas' => $resumen->historial($b)]);
    }

    public function plantilla()
    {
        $libro = LectorExcelSapServicio::plantilla();

        return response()->streamDownload(fn () => LectorExcelSapServicio::escritor($libro)->save('php://output'), 'plantilla_carga_sap_indega.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
