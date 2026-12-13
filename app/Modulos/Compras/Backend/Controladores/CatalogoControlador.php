<?php

namespace App\Modulos\Compras\Backend\Controladores;

use App\Models\User;
use App\Modulos\Compras\Backend\Modelos\Centro;
use App\Modulos\Compras\Backend\Modelos\Configuracion;
use App\Modulos\Compras\Backend\Modelos\Precio;
use App\Modulos\Compras\Backend\Modelos\Producto;
use App\Modulos\Compras\Backend\Servicios\ComprasServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Compras · Catálogo de productos (con precios por proveedor), centros de
 * trabajo de los solicitantes y ventana de solicitudes.
 */
class CatalogoControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /* ============================ Productos ============================ */

    public function buscar(Request $request)
    {
        ComprasServicio::autorizar('solicitar');
        $items = ComprasServicio::buscarProductos(ComprasServicio::empresa(), (string) $request->query('q', ''), 24);

        return response()->json($items->map(fn ($p) => [
            'id' => $p->CPRO_ID, 'codigo' => $p->CPRO_CODIGO, 'descripcion' => $p->CPRO_DESCRIPCION, 'grupo' => $p->CPRO_GRUPO,
            'unidad' => $p->CPRO_UNIDAD, 'cuenta' => $p->CPRO_CUENTAMAYOR, 'imagen' => $p->imagen_url,
        ]));
    }

    public function productos(Request $request)
    {
        ComprasServicio::autorizar('admin');
        $empl = ComprasServicio::empresa();
        $q = trim((string) $request->query('q'));
        $grupo = $request->query('grupo');
        $base = Producto::query()->where(fn ($w) => $w->where('EMPL_ID', $empl)->orWhereNull('EMPL_ID'));
        $productos = (clone $base)->with('precios')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('CPRO_DESCRIPCION', 'ilike', "%$q%")->orWhere('CPRO_CODIGO', 'ilike', "%$q%")))
            ->when($grupo, fn ($w) => $w->where('CPRO_GRUPO', $grupo))
            ->orderBy('CPRO_DESCRIPCION')->paginate(30)->withQueryString();

        return view('compras::catalogo.productos', [
            'empresas' => ComprasServicio::empresas(), 'empl' => $empl, 'productos' => $productos, 'q' => $q, 'grupo' => $grupo,
            'grupos' => (clone $base)->whereNotNull('CPRO_GRUPO')->select('CPRO_GRUPO')->distinct()->orderBy('CPRO_GRUPO')->pluck('CPRO_GRUPO'),
            'total' => (clone $base)->count(), 'activos' => (clone $base)->where('CPRO_ACTIVO', true)->count(),
            'sinPrecio' => (clone $base)->whereDoesntHave('precios')->where('CPRO_PRECIO', '<=', 0)->count(),
        ]);
    }

    public function guardarProducto(Request $request)
    {
        ComprasServicio::autorizar('admin');
        $empl = ComprasServicio::empresa();
        $d = $request->validate([
            'id' => ['nullable', 'integer'],
            'codigo' => ['required', 'string', 'max:50'],
            'descripcion' => ['required', 'string', 'max:300'],
            'grupo' => ['nullable', 'string', 'max:100'],
            'unidad' => ['nullable', 'string', 'max:30'],
            'precio' => ['nullable', 'numeric', 'min:0'],
            'cuenta' => ['nullable', 'string', 'max:30'],
            'nombre_cuenta' => ['nullable', 'string', 'max:150'],
            'impuestos' => ['nullable', 'string', 'max:20'],
            'activo' => ['nullable', 'boolean'],
            'imagen' => ['nullable', 'image', 'max:3072'],
            'precios' => ['nullable', 'array'],
            'precios.*.proveedor' => ['nullable', 'string', 'max:200'],
            'precios.*.precio' => ['nullable', 'numeric', 'min:0'],
        ]);
        DB::transaction(function () use ($d, $empl, $request) {
            $p = ! empty($d['id']) ? Producto::findOrFail($d['id']) : new Producto(['EMPL_ID' => $empl]);
            $p->fill([
                'CPRO_CODIGO' => trim($d['codigo']), 'CPRO_DESCRIPCION' => trim($d['descripcion']), 'CPRO_GRUPO' => $d['grupo'] ?? null, 'CPRO_UNIDAD' => $d['unidad'] ?? null,
                'CPRO_PRECIO' => $d['precio'] ?? 0, 'CPRO_CUENTAMAYOR' => $d['cuenta'] ?? null, 'CPRO_NOMBRECUENTAMAYOR' => $d['nombre_cuenta'] ?? null,
                'CPRO_INDICADORIMPUESTOS' => $d['impuestos'] ?: 'IVAD05', 'CPRO_ACTIVO' => (bool) ($d['activo'] ?? false),
            ]);
            if ($request->hasFile('imagen')) {
                $p->CPRO_IMAGEN = $request->file('imagen')->store('compras/productos', 'public');
            }
            $p->save();
            if ($request->has('precios')) {
                $keep = [];
                foreach ($d['precios'] ?? [] as $row) {
                    if (trim((string) ($row['proveedor'] ?? '')) === '' || ($row['precio'] ?? 0) <= 0) {
                        continue;
                    }
                    ComprasServicio::actualizarPrecio($p->CPRO_ID, $row['proveedor'], (float) $row['precio']);
                    $keep[] = Str::lower(trim($row['proveedor']));
                }
                Precio::where('CPRO_ID', $p->CPRO_ID)->get()->each(fn ($x) => in_array(Str::lower(trim($x->CPRE_PROVEEDOR)), $keep) ?: $x->forceDelete());
            }
        });
        flash_alert('Producto guardado.', 'success');

        return back();
    }

    public function eliminarProducto(Producto $producto)
    {
        ComprasServicio::autorizar('admin');
        $producto->update(['CPRO_ACTIVO' => false]);
        $producto->delete();
        flash_alert('Producto retirado del catálogo.', 'warning');

        return back();
    }

    public const COLUMNAS_PRODUCTOS = ['Codigo', 'Descripcion', 'Grupo', 'Unidad', 'Precio Unitario', 'Cuenta Mayor', 'Nombre Cuenta Mayor', 'Indicador Impuestos', 'Stock Minimo', 'Stock Maximo', 'Proveedor', 'Precio Proveedor'];

    public function plantilla(Request $request)
    {
        ComprasServicio::autorizar('admin');
        $tipo = $request->query('tipo', 'productos');
        $cols = $tipo === 'centros' ? ['Email', 'Cedula', 'Nombre', 'Centro Trabajo', 'Cliente', 'Contrato', 'Unidad Negocio', 'Proyecto', 'Sucursal'] : self::COLUMNAS_PRODUCTOS;
        $book = new Spreadsheet;
        $sh = $book->getActiveSheet();
        $sh->setTitle(Str::title($tipo));
        $sh->fromArray($cols, null, 'A1');
        $sh->getStyle('A1:'.$sh->getHighestColumn().'1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sh->getStyle('A1:'.$sh->getHighestColumn().'1')->getFill()->setFillType('solid')->getStartColor()->setRGB('5662B9');
        foreach (range('A', $sh->getHighestColumn()) as $c) {
            $sh->getColumnDimension($c)->setAutoSize(true);
        }
        $ins = $book->createSheet();
        $ins->setTitle('Instrucciones');
        $ins->fromArray([[
            $tipo === 'centros'
                ? 'Una fila por solicitante y centro de trabajo. Centro Trabajo, Cliente, Contrato, Unidad Negocio, Proyecto y Sucursal son obligatorios.'
                : 'Una fila por producto (o por producto y proveedor). Codigo y Descripcion son obligatorios. Si el código ya existe se actualiza. Proveedor + Precio Proveedor agregan el precio al catálogo.',
        ]], null, 'A1');
        $book->setActiveSheetIndex(0);

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), "plantilla-$tipo.xlsx");
    }

    protected function leerExcel($file): array
    {
        $rows = IOFactory::load($file->getRealPath())->getSheet(0)->toArray(null, true, true, false);
        $head = array_map(fn ($h) => Str::slug((string) $h, '_'), array_shift($rows) ?? []);

        return array_values(array_filter(array_map(fn ($r) => array_combine($head, array_pad(array_slice($r, 0, count($head)), count($head), null)), $rows), fn ($r) => array_filter($r, fn ($v) => $v !== null && $v !== '')));
    }

    public function importarProductos(Request $request)
    {
        ComprasServicio::autorizar('admin');
        $request->validate(['archivo' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240']]);
        $empl = ComprasServicio::empresa();
        $errores = [];
        $n = 0;
        DB::transaction(function () use ($request, $empl, &$errores, &$n) {
            foreach ($this->leerExcel($request->file('archivo')) as $i => $r) {
                if (empty($r['codigo']) || empty($r['descripcion'])) {
                    $errores[] = 'Fila '.($i + 2).': Código y Descripción son requeridos.';

                    continue;
                }
                $p = Producto::firstOrNew(['EMPL_ID' => $empl, 'CPRO_CODIGO' => trim((string) $r['codigo'])]);
                $p->fill(array_filter([
                    'CPRO_DESCRIPCION' => trim((string) $r['descripcion']), 'CPRO_GRUPO' => $r['grupo'] ?? null, 'CPRO_UNIDAD' => $r['unidad'] ?? null,
                    'CPRO_PRECIO' => (float) ($r['precio_unitario'] ?? 0), 'CPRO_CUENTAMAYOR' => $r['cuenta_mayor'] ?? null, 'CPRO_NOMBRECUENTAMAYOR' => $r['nombre_cuenta_mayor'] ?? null,
                    'CPRO_INDICADORIMPUESTOS' => $r['indicador_impuestos'] ?? 'IVAD05', 'CPRO_STOCKMIN' => $r['stock_minimo'] ?? null, 'CPRO_STOCKMAX' => $r['stock_maximo'] ?? null,
                ], fn ($v) => $v !== null) + ['CPRO_ACTIVO' => true])->save();
                if (! empty($r['proveedor']) && (float) ($r['precio_proveedor'] ?? 0) > 0) {
                    ComprasServicio::actualizarPrecio($p->CPRO_ID, (string) $r['proveedor'], (float) $r['precio_proveedor']);
                }
                $n++;
            }
        });
        flash_alert("$n productos importados.".($errores ? ' '.count($errores).' filas con error: '.implode(' · ', array_slice($errores, 0, 5)) : ''), $errores ? 'warning' : 'success');

        return back();
    }

    /* ============================= Centros ============================= */

    public function centros(Request $request)
    {
        ComprasServicio::autorizar('admin');
        $empl = ComprasServicio::empresa();
        $q = trim((string) $request->query('q'));
        $centros = Centro::query()->where(fn ($w) => $w->where('EMPL_ID', $empl)->orWhereNull('EMPL_ID'))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('CENT_CENTROTRABAJO', 'ilike', "%$q%")->orWhere('CENT_NOMBRE', 'ilike', "%$q%")->orWhere('CENT_EMAIL', 'ilike', "%$q%")))
            ->orderBy('CENT_CENTROTRABAJO')->paginate(40)->withQueryString();

        return view('compras::catalogo.centros', [
            'empresas' => ComprasServicio::empresas(), 'empl' => $empl, 'centros' => $centros, 'q' => $q,
            'usuarios' => User::query()->orderBy('name')->limit(1000)->get(['id', 'name', 'username', 'email', 'cedula']),
        ]);
    }

    public function guardarCentro(Request $request)
    {
        ComprasServicio::autorizar('admin');
        $d = $request->validate([
            'id' => ['nullable', 'integer'], 'user_id' => ['nullable', 'integer'], 'email' => ['nullable', 'email', 'max:255'], 'cedula' => ['nullable', 'string', 'max:30'],
            'nombre' => ['nullable', 'string', 'max:255'], 'centro' => ['required', 'string', 'max:150'], 'cliente' => ['nullable', 'string', 'max:100'],
            'contrato' => ['nullable', 'string', 'max:100'], 'unidad' => ['nullable', 'string', 'max:100'], 'proyecto' => ['nullable', 'string', 'max:100'], 'sucursal' => ['nullable', 'string', 'max:100'],
        ]);
        $u = ! empty($d['user_id']) ? User::find($d['user_id']) : null;
        $c = ! empty($d['id']) ? Centro::findOrFail($d['id']) : new Centro(['EMPL_ID' => ComprasServicio::empresa()]);
        $c->fill([
            'USER_ID' => $u?->id, 'CENT_EMAIL' => $u?->email ?? ($d['email'] ?? null), 'CENT_CEDULA' => $u?->cedula ?? ($d['cedula'] ?? null), 'CENT_NOMBRE' => $u?->name ?? ($d['nombre'] ?? null),
            'CENT_CENTROTRABAJO' => trim($d['centro']), 'CENT_CLIENTE' => $d['cliente'] ?? null, 'CENT_CONTRATO' => $d['contrato'] ?? null,
            'CENT_UNIDADNEGOCIO' => $d['unidad'] ?? null, 'CENT_PROYECTO' => $d['proyecto'] ?? null, 'CENT_SUCURSAL' => $d['sucursal'] ?? null,
        ])->save();
        flash_alert('Centro de trabajo guardado.', 'success');

        return back();
    }

    public function eliminarCentro(Centro $centro)
    {
        ComprasServicio::autorizar('admin');
        $centro->delete();
        flash_alert('Centro eliminado.', 'warning');

        return back();
    }

    public function importarCentros(Request $request)
    {
        ComprasServicio::autorizar('admin');
        $request->validate(['archivo' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240']]);
        $empl = ComprasServicio::empresa();
        $n = 0;
        $err = 0;
        foreach ($this->leerExcel($request->file('archivo')) as $r) {
            if (empty($r['centro_trabajo'])) {
                $err++;

                continue;
            }
            $u = ! empty($r['email']) ? User::whereRaw('lower(email) = ?', [Str::lower($r['email'])])->first() : null;
            $u ??= ! empty($r['cedula']) ? User::where('cedula', (string) $r['cedula'])->first() : null;
            Centro::create([
                'EMPL_ID' => $empl, 'USER_ID' => $u?->id, 'CENT_EMAIL' => $r['email'] ?? $u?->email, 'CENT_CEDULA' => isset($r['cedula']) ? (string) $r['cedula'] : $u?->cedula,
                'CENT_NOMBRE' => $r['nombre'] ?? $u?->name, 'CENT_CENTROTRABAJO' => trim((string) $r['centro_trabajo']), 'CENT_CLIENTE' => $r['cliente'] ?? null,
                'CENT_CONTRATO' => $r['contrato'] ?? null, 'CENT_UNIDADNEGOCIO' => $r['unidad_negocio'] ?? null, 'CENT_PROYECTO' => $r['proyecto'] ?? null, 'CENT_SUCURSAL' => $r['sucursal'] ?? null,
            ]);
            $n++;
        }
        flash_alert("$n centros importados.".($err ? " $err filas sin centro de trabajo." : ''), $err ? 'warning' : 'success');

        return back();
    }

    /* ========================== Configuración ========================== */

    public function configuracion()
    {
        ComprasServicio::autorizar('admin');
        $empl = ComprasServicio::empresa();

        return view('compras::catalogo.configuracion', ['empresas' => ComprasServicio::empresas(), 'empl' => $empl, 'conf' => Configuracion::para($empl), 'ventana' => ComprasServicio::ventana($empl)]);
    }

    public function guardarConfiguracion(Request $request)
    {
        ComprasServicio::autorizar('admin');
        $d = $request->validate([
            'activa' => ['nullable', 'boolean'], 'inicio' => ['required', 'integer', 'between:1,31'], 'fin' => ['required', 'integer', 'between:1,31'],
            'extra' => ['nullable', 'boolean'], 'mensaje' => ['nullable', 'string', 'max:200'], 'correos' => ['nullable', 'string', 'max:1000'],
        ]);
        $empl = ComprasServicio::empresa();
        Configuracion::updateOrCreate(['EMPL_ID' => $empl], [
            'CONF_VENTANA_ACTIVA' => (bool) ($d['activa'] ?? false), 'CONF_DIA_INICIO' => $d['inicio'], 'CONF_DIA_FIN' => $d['fin'],
            'CONF_ABIERTA_EXTRA' => (bool) ($d['extra'] ?? false), 'CONF_MENSAJE' => $d['mensaje'] ?? null, 'CONF_CORREOS' => $d['correos'] ?? null,
        ]);
        flash_alert('Configuración guardada.', 'success');

        return back();
    }
}
