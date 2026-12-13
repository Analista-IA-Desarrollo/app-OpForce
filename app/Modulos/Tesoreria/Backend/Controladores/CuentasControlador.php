<?php

namespace App\Modulos\Tesoreria\Backend\Controladores;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Modelos\Cuenta;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\LectorArchivo;
use App\Modulos\Tesoreria\Backend\Servicios\CargasServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ImportadorServicio;
use App\Modulos\Tesoreria\Backend\Servicios\MovimientosServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

/** Plan de cuentas (antes hoja PARAMETROS): CRUD, importación, exportación y clasificación rápida de pendientes. */
class CuentasControlador extends Controller
{
    public function __construct(protected ImportadorServicio $importador) {}

    public function index(Request $request)
    {
        $cuentas = Cuenta::orderBy('FICU_CUENTA')->get();
        $activas = Carga::with('fuente')->where('FICA_ACTIVA', true)->orderByDesc('FICA_ANIO')->get();
        $existentes = $cuentas->pluck('FICU_CUENTA')->flip();
        $pendientes = [];
        foreach ($activas as $c) {
            foreach (($c->FICA_RESUMEN['sinClasificar'] ?? []) as $p) {
                $p['carga'] = $c;
                $p['enPlan'] = $p['cuenta'] && isset($existentes[$p['cuenta']]);
                $pendientes[] = $p;
            }
        }
        $grupos = collect(array_values(ImportadorServicio::PYG))
            ->merge($cuentas->pluck('FICU_GRUPO1')->filter())->unique()->values();

        return view('tesoreria::cuentas.index', [
            'cuentas' => $cuentas, 'pendientes' => $pendientes, 'activas' => $activas, 'grupos' => $grupos,
            'sugerencias' => [
                'g2' => $cuentas->pluck('FICU_GRUPO2')->filter()->unique()->sort()->values(),
                'g3' => $cuentas->pluck('FICU_GRUPO3')->filter()->unique()->sort()->values(),
                'g4' => $cuentas->pluck('FICU_GRUPO4')->filter()->unique()->sort()->values(),
            ],
        ]);
    }

    protected function datos(Request $request, ?int $id = null): array
    {
        $v = $request->validate(Cuenta::rules($id));
        foreach ($v as $k => $x) {
            $v[$k] = MovimientosServicio::norm($x);
        }
        $v['FICU_ACTIVO'] = $request->boolean('FICU_ACTIVO', true);

        return $v;
    }

    public function store(Request $request)
    {
        $c = Cuenta::withTrashed()->where('FICU_CUENTA', MovimientosServicio::norm($request->input('FICU_CUENTA')))->first();
        if ($c && $c->trashed()) {
            $c->restore();
            $c->update($this->datos($request, $c->FICU_ID));
        } else {
            Cuenta::create($this->datos($request));
        }

        return back()->with('fin_ok', 'Cuenta guardada.');
    }

    public function update(Request $request, Cuenta $cuenta)
    {
        $cuenta->update($this->datos($request, $cuenta->FICU_ID));

        return back()->with('fin_ok', 'Cuenta '.$cuenta->FICU_CUENTA.' actualizada.');
    }

    public function destroy(Cuenta $cuenta)
    {
        $cuenta->delete();

        return back()->with('fin_ok', 'Cuenta '.$cuenta->FICU_CUENTA.' eliminada del plan.');
    }

    /** Importa una hoja con formato PARAMETROS (Cuenta contable · Nombre · GRUPO · GRUPO 2 · GRUPO 3 · GRUPO4). */
    public function importar(Request $request)
    {
        $request->validate(['archivo' => 'required|file|max:'.(CargasServicio::maxMbEfectivo() * 1024).'|mimes:xlsx,xls,csv,txt'], [
            'archivo.required' => 'Elija el archivo con el plan de cuentas.',
            'archivo.uploaded' => 'El servidor no recibió el archivo: pasa del límite que acepta PHP (upload_max_filesize). Guarde solo la hoja PARAMETROS en un archivo aparte o pida a TI subir el límite.',
        ]);
        $f = $request->file('archivo');
        $alias = [
            'cuenta' => ['cuenta contable', 'cuenta'], 'nombre' => ['nombre cuenta contable', 'nombre cuenta', 'nombre'],
            'g1' => ['grupo', 'grupo 1', 'grupo1'], 'g2' => ['grupo 2', 'grupo2'], 'g3' => ['grupo 3', 'grupo3'], 'g4' => ['grupo4', 'grupo 4'],
        ];
        try {
            $lector = new LectorArchivo($f->getRealPath(), $f->getClientOriginalExtension());
            $hojas = $lector->hojas();
            usort($hojas, fn ($a, $b) => (ImportadorServicio::normEncabezado($b) === 'parametros') <=> (ImportadorServicio::normEncabezado($a) === 'parametros'));
            $map = null;
            foreach ($hojas as $hoja) {
                foreach ($lector->filas($hoja, 1, 20) as $n => $vals) {
                    $m = [];
                    foreach ($vals as $i => $v) {
                        $k = ImportadorServicio::normEncabezado($v);
                        foreach ($alias as $campo => $acepta) {
                            if (! isset($m[$campo]) && in_array($k, $acepta, true)) {
                                $m[$campo] = $i;
                            }
                        }
                    }
                    if (isset($m['cuenta'], $m['g1'])) {
                        $map = [$hoja, $n, $m];
                        break 2;
                    }
                }
            }
            if (! $map) {
                return back()->with('fin_bad', 'No se encontró una hoja con las columnas «Cuenta contable» y «GRUPO» (formato de la hoja PARAMETROS).');
            }
            [$hoja, $filaEnc, $m] = $map;
            $nuevas = $actualizadas = 0;
            $usuario = auth()->user()->username ?? 'SYSTEM';
            DB::transaction(function () use ($lector, $hoja, $filaEnc, $m, $usuario, &$nuevas, &$actualizadas) {
                $existentes = Cuenta::withTrashed()->get()->keyBy('FICU_CUENTA');
                foreach ($lector->filas($hoja, $filaEnc + 1) as $vals) {
                    $cuenta = MovimientosServicio::norm($vals[$m['cuenta']] ?? null);
                    $g1 = MovimientosServicio::norm($vals[$m['g1']] ?? null);
                    if (! $cuenta || ! $g1 || str_starts_with($g1, '#')) {
                        continue;
                    }
                    $datos = ['FICU_NOMBRE' => isset($m['nombre']) ? mb_substr((string) MovimientosServicio::norm($vals[$m['nombre']] ?? null), 0, 200) ?: null : null, 'FICU_GRUPO1' => $g1];
                    foreach (['g2' => 'FICU_GRUPO2', 'g3' => 'FICU_GRUPO3', 'g4' => 'FICU_GRUPO4'] as $k => $col) {
                        $x = isset($m[$k]) ? MovimientosServicio::norm($vals[$m[$k]] ?? null) : null;
                        $datos[$col] = $x && ! str_starts_with($x, '#') ? mb_substr($x, 0, 120) : null;
                    }
                    $c = $existentes[$cuenta] ?? null;
                    if ($c) {
                        if ($c->trashed()) {
                            $c->restore();
                        }
                        $c->fill($datos + ['FICU_ACTIVO' => true]);
                        if ($c->isDirty()) {
                            $c->save();
                            $actualizadas++;
                        }
                    } else {
                        $existentes[$cuenta] = Cuenta::create($datos + ['FICU_CUENTA' => mb_substr($cuenta, 0, 20), 'FICU_ACTIVO' => true, 'FICU_CREADOPOR' => $usuario]);
                        $nuevas++;
                    }
                }
            });
        } catch (Throwable $e) {
            // Auditoría 2026-12: solo mensajes propios (RuntimeException exacta de LectorArchivo); el resto al log.
            if (get_class($e) === \RuntimeException::class) {
                return back()->with('fin_bad', 'No se pudo leer el archivo: '.$e->getMessage());
            }
            report($e);

            return back()->with('fin_bad', 'No se pudo leer el archivo. Verifique que sea un Excel o CSV válido; si sigue fallando, avise a TIC.');
        }

        return back()->with('fin_ok', "Plan de cuentas importado de la hoja «{$hoja}»: $nuevas cuenta(s) nueva(s) y $actualizadas actualizada(s). Use «Aplicar a la carga activa» para clasificar las filas pendientes.");
    }

    public function exportar()
    {
        $libro = new Spreadsheet;
        $ws = $libro->getActiveSheet()->setTitle('PARAMETROS');
        $ws->fromArray(['Cuenta contable', 'Nombre cuenta contable', 'GRUPO', 'GRUPO 2', 'GRUPO 3', 'GRUPO4'], null, 'A1');
        $ws->getStyle('A1:F1')->getFont()->setBold(true);
        $r = 1;
        foreach (Cuenta::where('FICU_ACTIVO', true)->orderBy('FICU_CUENTA')->get() as $c) {
            $r++;
            foreach ([$c->FICU_CUENTA, $c->FICU_NOMBRE, $c->FICU_GRUPO1, $c->FICU_GRUPO2, $c->FICU_GRUPO3, $c->FICU_GRUPO4] as $i => $v) {
                $ws->setCellValueExplicit([$i + 1, $r], (string) $v, DataType::TYPE_STRING);
            }
        }
        foreach (range('A', 'F') as $c) {
            $ws->getColumnDimension($c)->setAutoSize(true);
        }
        $ruta = tempnam(sys_get_temp_dir(), 'fincu').'.xlsx';
        (new Xlsx($libro))->save($ruta);

        return response()->download($ruta, 'plan_de_cuentas_tesoreria.xlsx')->deleteFileAfterSend();
    }

    /** Clasificación rápida de las cuentas pendientes de la carga activa; opcionalmente aplica de una vez. */
    public function clasificar(Request $request)
    {
        $request->validate([
            'cuentas' => 'array', 'cuentas.*.grupo1' => 'nullable|string|max:120', 'cuentas.*.grupo2' => 'nullable|string|max:120',
            'cuentas.*.grupo3' => 'nullable|string|max:120', 'cuentas.*.grupo4' => 'nullable|string|max:120', 'cuentas.*.nombre' => 'nullable|string|max:200',
        ]);
        $n = 0;
        foreach ((array) $request->input('cuentas', []) as $cuenta => $d) {
            $cuenta = MovimientosServicio::norm($cuenta);
            $g1 = MovimientosServicio::norm($d['grupo1'] ?? null);
            if (! $cuenta || ! $g1) {
                continue;
            }
            $c = Cuenta::withTrashed()->firstOrNew(['FICU_CUENTA' => mb_substr($cuenta, 0, 20)]);
            if ($c->trashed()) {
                $c->restore();
            }
            $c->fill(['FICU_NOMBRE' => $c->FICU_NOMBRE ?: MovimientosServicio::norm($d['nombre'] ?? null), 'FICU_GRUPO1' => $g1,
                'FICU_GRUPO2' => MovimientosServicio::norm($d['grupo2'] ?? null), 'FICU_GRUPO3' => MovimientosServicio::norm($d['grupo3'] ?? null),
                'FICU_GRUPO4' => MovimientosServicio::norm($d['grupo4'] ?? null), 'FICU_ACTIVO' => true])->save();
            $n++;
        }
        $msg = $n ? "Se clasificaron $n cuenta(s)." : 'No eligió ningún Grupo 1.';
        if ($request->boolean('aplicar')) {
            $filas = 0;
            foreach (Carga::where('FICA_ACTIVA', true)->get() as $carga) {
                $filas += $this->importador->reclasificar($carga);
            }
            $msg .= " Se aplicó a la carga activa: $filas fila(s) pasaron a sumar en el P&G.";
        }

        return back()->with('fin_ok', $msg);
    }
}
