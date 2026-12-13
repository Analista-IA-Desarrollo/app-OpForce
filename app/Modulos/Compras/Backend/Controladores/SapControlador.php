<?php

namespace App\Modulos\Compras\Backend\Controladores;

use App\Integraciones\Sap\Sap;
use App\Integraciones\Sap\SapException;
use App\Modulos\Compras\Backend\Modelos\EnvioSap;
use App\Modulos\Compras\Backend\Modelos\Orden;
use App\Modulos\Compras\Backend\Servicios\ComprasServicio;
use App\Modulos\Compras\Backend\Servicios\EnviosSapServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Compras · Envío de órdenes de compra a SAP Business One:
 * bandeja de envíos, vista previa del documento, envío, reintentos y prueba de conexión.
 */
class SapControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        ComprasServicio::autorizar('gestionar');
        $empl = ComprasServicio::empresa();
        $filtro = $request->query('estado', 'todos');
        $envios = EnvioSap::query()->with('orden')->where('EMPL_ID', $empl)
            ->when($filtro !== 'todos', fn ($q) => $q->where('SAPE_ESTADO', $filtro))
            ->orderByRaw("CASE \"SAPE_ESTADO\" WHEN 'error' THEN 0 WHEN 'enviando' THEN 1 WHEN 'pendiente' THEN 2 ELSE 3 END")
            ->orderByDesc('SAPE_FECHAMODIFICADO')->limit(300)->get();
        $porEnviar = Orden::query()->where('EMPL_ID', $empl)->whereDoesntHave('envioSap')->withCount('items')
            ->orderByDesc('OCOM_NUMERO')->limit(100)->get();
        $conteo = EnvioSap::query()->where('EMPL_ID', $empl)->selectRaw('"SAPE_ESTADO" e, count(*) n')->groupBy('SAPE_ESTADO')->pluck('n', 'e');

        return view('compras::sap.index', [
            'envios' => $envios, 'porEnviar' => $porEnviar, 'conteo' => $conteo, 'filtro' => $filtro,
            'estados' => EnvioSap::ESTADOS, 'empresas' => ComprasServicio::empresas(), 'empl' => $empl,
            'conector' => $this->nombreConector(), 'simulado' => Sap::simulado(), 'cola' => config('sap.cola'),
        ]);
    }

    /** Campos de cada línea que se pueden corregir antes de enviar: nombre en pantalla => columna del ítem. */
    public const CAMPOS_LINEA = [
        'cuenta' => 'SITE_CUENTAMAYOR', 'cuenta_nombre' => 'SITE_NOMBRECUENTAMAYOR', 'impuesto' => 'SITE_INDICADORIMPUESTOS',
        'cliente' => 'SITE_CLIENTE', 'contrato' => 'SITE_CONTRATO', 'sucursal' => 'SITE_SUCURSAL', 'ciudad' => 'SITE_CIUDAD',
        'unidad' => 'SITE_UNIDADNEGOCIO', 'proyecto' => 'SITE_PROYECTO', 'detalle' => 'SITE_DETALLE',
    ];

    /** Vista previa del documento que se enviaría (JSON), advertencias y los datos de cada línea para «Corregir datos». */
    public function documento(Orden $orden)
    {
        ComprasServicio::autorizar('gestionar');
        [$doc, $avisos] = EnviosSapServicio::documento($orden);

        return response()->json(['documento' => $doc, 'avisos' => $avisos, 'editable' => ! $this->yaEnviada($orden),
            'items' => $orden->items()->get()->map(fn ($i) => ['id' => $i->SITE_ID, 'desc' => $i->SITE_DESCRIPCION]
                + collect(self::CAMPOS_LINEA)->map(fn ($col) => (string) $i->{$col})->all())->values()]);
    }

    /**
     * «Corregir datos»: guarda en los ítems de la orden la cuenta, impuesto, cliente, contrato, sucursal, ciudad, unidad de
     * negocio, proyecto y detalle de cada línea, y devuelve la vista previa recalculada. Si ciudad o impuesto quedan vacíos se
     * usan los de «Nueva solicitud» (05001 / IVAD05). No se puede si la orden ya está en SAP.
     */
    public function datos(Request $request, Orden $orden)
    {
        ComprasServicio::autorizar('gestionar');
        abort_if($this->yaEnviada($orden), 422, 'Esta orden ya está en SAP: corrígela allá.');
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.cuenta' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/'],
            'items.*.cuenta_nombre' => ['nullable', 'string', 'max:150'],
            'items.*.impuesto' => ['nullable', 'string', 'max:20'],
            'items.*.ciudad' => ['nullable', 'string', 'max:20'],
            'items.*.cliente' => ['nullable', 'string', 'max:100'],
            'items.*.contrato' => ['nullable', 'string', 'max:100'],
            'items.*.sucursal' => ['nullable', 'string', 'max:100'],
            'items.*.unidad' => ['nullable', 'string', 'max:100'],
            'items.*.proyecto' => ['nullable', 'string', 'max:100'],
            'items.*.detalle' => ['nullable', 'string', 'max:200'],
        ], ['items.*.cuenta.regex' => 'La cuenta de mayor lleva solo números.']);

        $items = $orden->items()->whereIn('SITE_ID', collect($data['items'])->pluck('id'))->get()->keyBy('SITE_ID');
        DB::transaction(function () use ($data, $items) {
            foreach ($data['items'] as $fila) {
                if (! $it = $items[$fila['id']] ?? null) {
                    continue; // solo ítems de esta orden
                }
                foreach (self::CAMPOS_LINEA as $campo => $col) {
                    if (array_key_exists($campo, $fila)) {
                        $it->{$col} = trim((string) $fila[$campo]) === '' ? null : trim((string) $fila[$campo]);
                    }
                }
                $it->SITE_CIUDAD ??= '05001';
                $it->SITE_INDICADORIMPUESTOS ??= 'IVAD05';
                $it->save();
            }
        });

        return $this->documento($orden->fresh());
    }

    protected function yaEnviada(Orden $orden): bool
    {
        return EnvioSap::where('OCOM_ID', $orden->OCOM_ID)->where('SAPE_ESTADO', 'enviado')->exists();
    }

    public function enviar(Request $request, Orden $orden)
    {
        ComprasServicio::autorizar('gestionar');
        try {
            $e = EnviosSapServicio::solicitar($orden);
            [$msg, $tipo] = match ($e->SAPE_ESTADO) {
                'enviado' => ['Orden '.$orden->codigo.' creada en SAP con el número '.$e->SAPE_DOCNUM.'.', 'success'],
                'error' => ['SAP no recibió la orden: '.$e->SAPE_ERROR, 'danger'],
                default => ['Orden '.$orden->codigo.' en cola para SAP.', 'info'],
            };
        } catch (SapException $ex) {
            [$msg, $tipo] = [$ex->getMessage(), 'warning'];
        }
        if ($request->wantsJson()) {
            return response()->json(['ok' => ! in_array($tipo, ['danger', 'warning'], true), 'mensaje' => $msg, 'estado' => $e->SAPE_ESTADO ?? null, 'docnum' => $e->SAPE_DOCNUM ?? null]);
        }
        flash_alert($msg, $tipo);

        return back();
    }

    public function reintentar(EnvioSap $envio)
    {
        ComprasServicio::autorizar('gestionar');

        return $this->enviar(request(), $envio->orden);
    }

    public function probar()
    {
        ComprasServicio::autorizar('admin');
        try {
            $msg = Sap::conector()->probar(Sap::baseDatos(ComprasServicio::empresa()));
            flash_alert($msg, 'success');
        } catch (\Throwable $e) {
            flash_alert('Sin conexión: '.$e->getMessage(), 'danger');
        }

        return back();
    }

    protected function nombreConector(): string
    {
        try {
            return Sap::conector()->nombre();
        } catch (SapException $e) {
            return 'Sin configurar · '.$e->getMessage();
        }
    }
}
