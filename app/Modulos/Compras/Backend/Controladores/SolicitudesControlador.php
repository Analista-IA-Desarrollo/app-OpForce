<?php

namespace App\Modulos\Compras\Backend\Controladores;

use App\Models\User;
use App\Modulos\Compras\Backend\Correos\CompraMail;
use App\Modulos\Compras\Backend\Modelos\Archivo;
use App\Modulos\Compras\Backend\Modelos\Centro;
use App\Modulos\Compras\Backend\Modelos\Configuracion;
use App\Modulos\Compras\Backend\Modelos\Cuadro;
use App\Modulos\Compras\Backend\Modelos\Item;
use App\Modulos\Compras\Backend\Modelos\Producto;
use App\Modulos\Compras\Backend\Modelos\Solicitud;
use App\Modulos\Compras\Backend\Servicios\ComprasServicio;
use App\Nucleo\Backend\Modelos\Proveedor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Compras · Solicitudes: crear, consultar, tablero por etapas y acciones.
 */
class SolicitudesControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function empresa(Request $request)
    {
        $id = (int) $request->input('EMPL_ID');
        abort_unless(ComprasServicio::empresas()->contains('EMPL_ID', $id), 403);
        session(['compras.empl' => $id]);

        return back();
    }

    /* =========================== Crear =========================== */

    /**
     * Solicitud que otro módulo dejó lista en la sesión (p. ej. Mantenimiento › «Pedir a compras»): productos,
     * observación, prioridad, fecha y de dónde viene. La pone solo el servidor, así que quien llega con ella puede
     * enviarla aunque no tenga el permiso compras-solicitar ni esté abierta la ventana. Dura 4 horas.
     */
    protected function prefill(): ?array
    {
        $pre = session('compras.prefill');
        if (! is_array($pre) || empty($pre['token']) || (int) ($pre['creado'] ?? 0) < now()->subHours(4)->timestamp) {
            return null;
        }

        return $pre;
    }

    public function create(Request $request)
    {
        if ($request->boolean('descartar')) {
            $request->session()->forget('compras.prefill');

            return redirect()->route('compras.solicitudes.create');
        }
        $pre = $this->prefill();
        if (! $pre) {
            ComprasServicio::autorizar('solicitar');
        }
        $empl = ComprasServicio::empresa();
        $u = auth()->user();

        $centros = Centro::query()->where(fn ($q) => $q->where('EMPL_ID', $empl)->orWhereNull('EMPL_ID'))
            ->where(fn ($q) => $q->where('USER_ID', $u->id)->orWhereRaw('lower("CENT_EMAIL") = ?', [Str::lower($u->email)])->orWhere('CENT_CEDULA', $u->cedula))
            ->orderBy('CENT_CENTROTRABAJO')->get();
        $propios = $centros->isNotEmpty();
        if (! $propios) {
            // Sin asignación: los centros conocidos de la empresa (primer registro de cada uno)
            $centros = Centro::query()->where(fn ($q) => $q->where('EMPL_ID', $empl)->orWhereNull('EMPL_ID'))->orderBy('CENT_CENTROTRABAJO')->get()->unique('CENT_CENTROTRABAJO')->values();
        }

        return view('compras::solicitudes.create', [
            'empresas' => ComprasServicio::empresas(),
            'empl' => $empl,
            'centros' => $centros,
            'propios' => $propios,
            'ventana' => ComprasServicio::ventana($empl),
            'staff' => ComprasServicio::puede('gestionar'),
            'pre' => $pre,
            'populares' => Producto::query()->where('CPRO_ACTIVO', true)->where(fn ($q) => $q->where('EMPL_ID', $empl)->orWhereNull('EMPL_ID'))
                ->withCount(['precios'])->orderBy('CPRO_DESCRIPCION')->limit(12)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $pre = $this->prefill();
        $pre = $pre && hash_equals((string) $pre['token'], (string) $request->input('prefill')) ? $pre : null;
        if (! $pre) {
            ComprasServicio::autorizar('solicitar');
        }
        $empl = ComprasServicio::empresa();
        $ventana = ComprasServicio::ventana($empl);
        abort_if(! $ventana['abierta'] && ! ComprasServicio::puede('gestionar') && ! ($pre['fuera_ventana'] ?? false), 422, 'La ventana de solicitudes está cerrada.');

        $data = $request->validate([
            'centro' => ['required', 'string', 'max:150'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:80'],
            'items.*.producto' => ['nullable', 'integer'],
            'items.*.descripcion' => ['required', 'string', 'max:300'],
            'items.*.cantidad' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'archivos' => ['nullable', 'array', 'max:10'],
            'archivos.*' => ['file', 'max:4096', 'mimes:pdf,png,jpg,jpeg,webp'],
        ], [], ['centro' => 'centro de trabajo', 'items' => 'productos']);

        $u = auth()->user();
        $sap = Centro::query()->where('CENT_CENTROTRABAJO', $data['centro'])->where(fn ($q) => $q->where('EMPL_ID', $empl)->orWhereNull('EMPL_ID'))
            ->orderByRaw('CASE WHEN "USER_ID" = ? THEN 0 ELSE 1 END', [$u->id])->first();

        $origen = $pre && Schema::hasColumn('CMP_SOLICITUDES', 'SOLI_ORIGEN') ? [
            'SOLI_ORIGEN' => Str::limit((string) $pre['origen'], 20, ''), 'SOLI_ORIGENID' => $pre['origen_id'] ?? null,
            'SOLI_REFERENCIA' => Str::limit((string) ($pre['referencia'] ?? ''), 300, '') ?: null, 'SOLI_ORIGENURL' => Str::limit((string) ($pre['url'] ?? ''), 300, '') ?: null,
        ] : [];
        $sol = DB::transaction(function () use ($data, $empl, $u, $sap, $request, $pre, $origen) {
            $sol = Solicitud::create($origen + [
                'EMPL_ID' => $empl,
                'SOLI_NUMERO' => ComprasServicio::siguiente('SOLI', $empl),
                'USER_ID' => $u->id,
                'SOLI_NOMBRE' => $u->name ?: $u->username,
                'SOLI_EMAIL' => $u->email,
                'SOLI_CENTROTRABAJO' => $data['centro'],
                'SOLI_PRIORIDAD' => in_array($pre['prioridad'] ?? null, ['baja', 'media', 'alta', 'urgente'], true) ? $pre['prioridad'] : 'media',
                'SOLI_FECHAREQUERIDA' => $pre['fecha'] ?? null,
                'SOLI_OBSERVACIONES' => $data['observaciones'] ?? null,
                'SOLI_ESTADO' => 'pendiente',
            ]);
            $prods = Producto::whereIn('CPRO_ID', collect($data['items'])->pluck('producto')->filter())->get()->keyBy('CPRO_ID');
            foreach ($data['items'] as $row) {
                $p = $prods[$row['producto'] ?? 0] ?? null;
                Item::create([
                    'SOLI_ID' => $sol->SOLI_ID,
                    'CPRO_ID' => $p?->CPRO_ID,
                    'SITE_CODIGO' => $p?->CPRO_CODIGO ?? 'OTRO',
                    'SITE_DESCRIPCION' => $p?->CPRO_DESCRIPCION ?? Str::limit($row['descripcion'], 290),
                    'SITE_CANTIDAD' => $row['cantidad'],
                    'SITE_DETALLE' => $data['centro'],
                    'SITE_CLIENTE' => $sap?->CENT_CLIENTE, 'SITE_CONTRATO' => $sap?->CENT_CONTRATO, 'SITE_UNIDADNEGOCIO' => $sap?->CENT_UNIDADNEGOCIO,
                    'SITE_SUCURSAL' => $sap?->CENT_SUCURSAL, 'SITE_PROYECTO' => $sap?->CENT_PROYECTO,
                    'SITE_CUENTAMAYOR' => $p?->CPRO_CUENTAMAYOR, 'SITE_NOMBRECUENTAMAYOR' => $p?->CPRO_NOMBRECUENTAMAYOR,
                    'SITE_INDICADORIMPUESTOS' => $p?->CPRO_INDICADORIMPUESTOS ?: 'IVAD05',
                    'SITE_PRECIO' => (float) ($p?->CPRO_PRECIO ?? 0),
                ]);
            }
            foreach ($request->file('archivos', []) as $f) {
                $this->guardarArchivo($sol, $f, 'Adjunto de la solicitud');
            }
            ComprasServicio::nota($sol, 'Solicitud creada con '.count($data['items']).' ítems.'.($pre ? ' Viene de '.($pre['modulo'] ?? 'otro módulo').': '.($pre['titulo'] ?? '').'.' : ''), 'sistema');

            return $sol;
        });

        $this->correo('nueva', $sol->load('items'));
        flash_alert($sol->codigo.' enviada. El equipo de compras ya fue notificado.', 'success');
        if ($pre) {
            $request->session()->forget('compras.prefill');
            if (! empty($pre['url'])) {
                return redirect()->to($pre['url']);
            }
        }

        return redirect()->route('compras.solicitudes.mine');
    }

    /* =========================== Consultar =========================== */

    public function mine(Request $request)
    {
        ComprasServicio::autorizar('solicitar');
        $sols = Solicitud::query()->where('USER_ID', auth()->id())->with('items')->orderByDesc('SOLI_FECHACREADO')->limit(200)->get();

        return view('compras::solicitudes.mine', ['sols' => $sols, 'filtro' => $request->query('f', 'todas')]);
    }

    public function tablero(Request $request)
    {
        ComprasServicio::autorizar('gestionar');
        $empl = ComprasServicio::empresa();
        $sols = Solicitud::query()->where('EMPL_ID', $empl)
            ->where(fn ($q) => $q->where('SOLI_ARCHIVADO', false)->orWhere('SOLI_FECHAMODIFICADO', '>=', now()->subDays(30)))
            ->with('items.producto.precios')->orderBy('SOLI_FECHACREADO')->get();

        $porEtapa = collect(array_keys(ComprasServicio::ETAPAS))->mapWithKeys(fn ($e) => [$e => collect()])->all();
        $canceladas = collect();
        foreach ($sols as $s) {
            $e = $s->etapa;
            $e === 'cancelada' ? $canceladas->push($s) : $porEtapa[$e]->push($s);
        }
        $orden = ['crit' => 0, 'warn' => 1, 'ok' => 2];
        foreach (['pendiente', 'armando', 'en_pedido'] as $e) {
            $porEtapa[$e] = $porEtapa[$e]->sortBy(fn ($s) => [ComprasServicio::requiereAtencion($s) ? 0 : 1, $s->SOLI_PRIORIDAD === 'urgente' ? 0 : 1, $orden[ComprasServicio::urgencia($s)['nivel']], $s->SOLI_FECHACREADO])->values();
        }
        $porEtapa['finalizada'] = $porEtapa['finalizada']->sortByDesc('SOLI_FECHAMODIFICADO')->values();

        return view('compras::tablero', [
            'empresas' => ComprasServicio::empresas(), 'empl' => $empl,
            'etapas' => $porEtapa, 'canceladas' => $canceladas,
            'atencion' => $sols->filter(fn ($s) => ComprasServicio::requiereAtencion($s))->count(),
            'activas' => $sols->whereIn('SOLI_ESTADO', ['pendiente', 'en_pedido'])->count(),
        ]);
    }

    protected function cargar(Solicitud $s): Solicitud
    {
        $staff = ComprasServicio::puede('gestionar');
        abort_unless($staff || $s->USER_ID === auth()->id(), 403);

        return $s->load(['items.producto.precios', 'items.orden', 'notas', 'archivos', 'empresa']);
    }

    public function show(Solicitud $solicitud)
    {
        $s = $this->cargar($solicitud);
        $staff = ComprasServicio::puede('gestionar');
        $sinOrden = $s->items->whereNull('OCOM_ID')->values();
        $cuadro = $staff ? Cuadro::where('SOLI_ID', $s->SOLI_ID)->first()?->CUAD_DATOS : null;

        // Columnas sugeridas del cuadro: los 3 proveedores del catálogo que más ítems cubren
        $sugeridos = $sinOrden->flatMap(fn ($i) => $i->producto ? $i->producto->precios->pluck('CPRE_PROVEEDOR') : [])->countBy()->sortDesc()->take(3)->keys()->values();

        return view('compras::solicitudes.show', [
            's' => $s, 'staff' => $staff, 'sinOrden' => $sinOrden, 'cuadro' => $cuadro, 'sugeridos' => $sugeridos,
            'urgencia' => ComprasServicio::urgencia($s), 'etapa' => $s->etapa,
            'proveedores' => Proveedor::query()->orderBy('PROV_RAZONSOCIAL')->limit(500)->get(['PROV_ID', 'PROV_RAZONSOCIAL', 'PROV_NOMBRECOMERCIAL', 'PROV_NIT']),
            'cuentas' => $staff ? static::cuentasConocidas() : collect(),
        ]);
    }

    /**
     * Cuentas de mayor para sugerir en el cuadro comparativo: las del catálogo de productos y las ya usadas en ítems
     * ([n => número, nombre]). La cuenta también se puede escribir a mano.
     */
    protected static function cuentasConocidas()
    {
        $prod = Producto::query()->whereNotNull('CPRO_CUENTAMAYOR')->where('CPRO_CUENTAMAYOR', '!=', '')
            ->select('CPRO_CUENTAMAYOR as n', DB::raw('max("CPRO_NOMBRECUENTAMAYOR") as nombre'))->groupBy('CPRO_CUENTAMAYOR')->pluck('nombre', 'n');
        $usadas = Item::query()->whereNotNull('SITE_CUENTAMAYOR')->where('SITE_CUENTAMAYOR', '!=', '')
            ->select('SITE_CUENTAMAYOR as n', DB::raw('max("SITE_NOMBRECUENTAMAYOR") as nombre'))->groupBy('SITE_CUENTAMAYOR')->limit(2000)->pluck('nombre', 'n');

        return $usadas->union($prod)->map(fn ($nombre, $n) => ['n' => (string) $n, 'nombre' => (string) $nombre])->sortKeys()->values()->take(3000);
    }

    /* =========================== Acciones =========================== */

    public function accion(Request $request, Solicitud $solicitud)
    {
        $s = $this->cargar($solicitud);
        $accion = $request->input('accion');
        $staff = ComprasServicio::puede('gestionar');
        $propio = $s->USER_ID === auth()->id();

        switch ($accion) {
            case 'cancelar':
                abort_unless($staff, 403);
                $motivo = trim((string) $request->input('motivo'));
                $s->update(['SOLI_ESTADO' => 'cancelada', 'SOLI_ARCHIVADO' => true, 'SOLI_FECHAARCHIVADO' => now(), 'SOLI_MOTIVO' => Str::limit($motivo, 490)]);
                ComprasServicio::nota($s, 'Canceló la solicitud'.($motivo ? ": $motivo" : '.'), 'seguimiento');
                $this->correo('respuesta', $s, 'Cancelada', $motivo ?: 'Tu solicitud fue cancelada por el equipo de compras.');
                flash_alert($s->codigo.' cancelada.', 'warning');
                break;

            case 'completar':
            case 'recepcion':
                abort_unless($staff || ($propio && $s->SOLI_ESTADO === 'en_pedido'), 403);
                $s->update(['SOLI_ESTADO' => 'completada', 'SOLI_ARCHIVADO' => true, 'SOLI_FECHAARCHIVADO' => now()]);
                ComprasServicio::nota($s, $accion === 'recepcion' ? 'El solicitante confirmó la recepción.' : 'Marcó la solicitud como completada.', 'seguimiento');
                if ($accion === 'completar') {
                    $this->correo('respuesta', $s, 'Completada', 'Tu solicitud fue completada.');
                }
                flash_alert($s->codigo.' completada.', 'success');
                break;

            case 'reprogramar':
                abort_unless($staff, 403);
                $req = $request->validate(['fecha' => ['required', 'date'], 'motivo' => ['nullable', 'string', 'max:300']]);
                $antes = $s->SOLI_FECHAREQUERIDA?->format('d/m/Y') ?? 'sin fecha';
                $s->update(['SOLI_FECHAREQUERIDA' => $req['fecha']]);
                $txt = "Reprogramó la fecha requerida de $antes a ".Carbon::parse($req['fecha'])->format('d/m/Y').(! empty($req['motivo']) ? ' — '.$req['motivo'] : '');
                ComprasServicio::nota($s, $txt, 'seguimiento');
                $this->correo('respuesta', $s, 'Reprogramada', $txt);
                flash_alert('Fecha reprogramada.', 'success');
                break;

            case 'datos':
                abort_unless($staff, 403);
                $req = $request->validate(['prioridad' => ['required', 'in:baja,media,alta,urgente'], 'fecha' => ['nullable', 'date'], 'observaciones' => ['nullable', 'string', 'max:2000'], 'directa' => ['nullable', 'boolean']]);
                $s->update(['SOLI_PRIORIDAD' => $req['prioridad'], 'SOLI_FECHAREQUERIDA' => $req['fecha'] ?? null, 'SOLI_OBSERVACIONES' => $req['observaciones'] ?? null, 'SOLI_COMPRADIRECTA' => (bool) ($req['directa'] ?? false)]);
                flash_alert('Datos actualizados.', 'success');
                break;

            case 'marcar_pedido':
                abort_unless($staff, 403);
                $n = 0;
                foreach ($s->items->whereNotNull('OCOM_ID')->where('SITE_ESTADOPEDIDO', 'pendiente') as $it) {
                    ComprasServicio::toggleSolicitado($it);
                    $n++;
                }
                ComprasServicio::nota($s, "Marcó $n ítems como pedidos al proveedor.", 'seguimiento');
                flash_alert("$n ítems marcados como pedidos.", 'success');
                break;

            case 'archivar':
                abort_unless($staff, 403);
                $s->update(['SOLI_ARCHIVADO' => true, 'SOLI_FECHAARCHIVADO' => now()]);
                flash_alert($s->codigo.' archivada en el historial.', 'success');
                break;

            case 'nota':
                abort_unless($staff, 403);
                $txt = trim((string) $request->validate(['texto' => ['required', 'string', 'max:2000']])['texto']);
                ComprasServicio::nota($s, $txt, 'general');
                break;

            case 'mensaje':
            case 'responder':
                // Una sola caja de respuesta, en la bitácora (la ve el solicitante) y por correo:
                //  · compras le responde al solicitante (o deja una nota interna si marca «solo interna»);
                //  · el solicitante le escribe a compras.
                abort_unless($staff || $propio, 403);
                $req = $request->validate(['asunto' => ['nullable', 'string', 'max:200'], 'texto' => ['required', 'string', 'max:4000']], ['texto.required' => 'Escribe el mensaje.']);
                $txt = trim($req['texto']);
                if ($staff && $request->boolean('interna')) {
                    ComprasServicio::nota($s, $txt, 'general');
                    flash_alert('Nota interna agregada (solo la ve compras).', 'success');
                    break;
                }
                if ($staff) {
                    ComprasServicio::nota($s, $txt, 'respuesta');
                    $ok = $this->correo('respuesta', $s, 'Mensaje', $txt, $req['asunto'] ?? null);
                    flash_alert('Respuesta enviada'.($ok ? '' : ' (quedó en la bitácora; el correo no salió)').'.', $ok ? 'success' : 'warning');
                } else {
                    ComprasServicio::nota($s, $txt, 'solicitante');
                    $this->correo('equipo', $s, null, $txt);
                    flash_alert('Mensaje enviado a compras.', 'success');
                }
                break;

            case 'desistir':
                // «Ya no la necesito»: el solicitante la cancela en un clic mientras nadie la ha pedido al proveedor.
                abort_unless($propio && $s->SOLI_ESTADO === 'pendiente' && $s->items->whereNotNull('OCOM_ID')->isEmpty(), 403, 'Ya hay ítems en una orden de compra: escríbele a compras para cancelarla.');
                $motivo = trim((string) $request->input('motivo'));
                $s->update(['SOLI_ESTADO' => 'cancelada', 'SOLI_ARCHIVADO' => true, 'SOLI_FECHAARCHIVADO' => now(), 'SOLI_MOTIVO' => Str::limit('El solicitante ya no la necesita'.($motivo ? ": $motivo" : '.'), 490)]);
                ComprasServicio::nota($s, 'El solicitante canceló la solicitud: ya no la necesita'.($motivo ? " — $motivo" : '.'), 'seguimiento');
                $this->correo('equipo', $s, 'Cancelada por el solicitante', 'Ya no necesita esta solicitud'.($motivo ? ": $motivo" : '.'), "[{$s->codigo}] Cancelada por el solicitante — {$s->SOLI_CENTROTRABAJO}");
                flash_alert($s->codigo.' cancelada. Compras ya no la atenderá.', 'success');
                break;

            default:
                abort(400, 'Acción no válida.');
        }

        return $request->wantsJson() ? response()->json(['ok' => true]) : back();
    }

    /** Edita cantidad o precio de un ítem que aún no tiene orden, o lo quita. */
    public function item(Request $request, Item $item)
    {
        ComprasServicio::autorizar('gestionar');
        abort_if($item->OCOM_ID, 422, 'El ítem ya tiene orden de compra.');
        if ($request->input('accion') === 'quitar') {
            abort_if(Item::where('SOLI_ID', $item->SOLI_ID)->count() <= 1, 422, 'La solicitud debe tener al menos un ítem.');
            ComprasServicio::nota($item->SOLI_ID, 'Quitó el ítem «'.$item->SITE_DESCRIPCION.'».', 'seguimiento');
            $item->delete();

            return back();
        }
        $req = $request->validate(['cantidad' => ['required', 'numeric', 'min:0.01'], 'precio' => ['nullable', 'numeric', 'min:0']]);
        $item->update(['SITE_CANTIDAD' => $req['cantidad'], 'SITE_PRECIO' => $req['precio'] ?? $item->SITE_PRECIO]);

        return $request->wantsJson() ? response()->json(['ok' => true, 'subtotal' => $item->subtotal]) : back();
    }

    public function subirArchivo(Request $request, Solicitud $solicitud)
    {
        $s = $this->cargar($solicitud);
        abort_unless(ComprasServicio::puede('gestionar') || $s->USER_ID === auth()->id(), 403);
        $req = $request->validate([
            'archivo' => ['required', 'file', 'max:8192', 'mimes:pdf,png,jpg,jpeg,webp,xlsx,xls,docx,doc,csv,txt'],
            'descripcion' => ['required', 'string', 'max:300'],
        ]);
        $this->guardarArchivo($s, $req['archivo'], $req['descripcion']);
        ComprasServicio::nota($s, 'Adjuntó «'.$req['archivo']->getClientOriginalName().'».', 'seguimiento');
        flash_alert('Archivo adjuntado.', 'success');

        return back();
    }

    protected function guardarArchivo(Solicitud $s, $f, string $desc): Archivo
    {
        $ruta = $f->store('compras/solicitudes/'.$s->SOLI_ID, config('filesystems.archivos'));

        return Archivo::create([
            'SOLI_ID' => $s->SOLI_ID, 'ARCH_NOMBRE' => Str::limit($f->getClientOriginalName(), 250), 'ARCH_DESCRIPCION' => $desc,
            'ARCH_RUTA' => $ruta, 'ARCH_TIPO' => $f->getMimeType(), 'ARCH_TAMANO' => $f->getSize(),
        ]);
    }

    public function archivo(Archivo $archivo)
    {
        $this->cargar(Solicitud::findOrFail($archivo->SOLI_ID));
        abort_unless(disco_archivos()->exists($archivo->ARCH_RUTA), 404);

        return disco_archivos()->response($archivo->ARCH_RUTA, $archivo->ARCH_NOMBRE);
    }

    /** Guarda el borrador del cuadro comparativo (autoguardado). */
    public function guardarCuadro(Request $request, Solicitud $solicitud)
    {
        ComprasServicio::autorizar('gestionar');
        // Auditoría 2026-12: el id de columna se pinta en el HTML del cuadro; solo ids como los de uid()
        $datos = $request->validate([
            'datos' => ['required', 'array'],
            'datos.cols.*.id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,20}$/'],
        ])['datos'];
        Cuadro::updateOrCreate(['SOLI_ID' => $solicitud->SOLI_ID], ['CUAD_DATOS' => $datos]);

        return response()->json(['ok' => true, 'guardado' => now()->format('H:i:s')]);
    }

    /* =========================== Correos =========================== */

    protected function correo(string $tipo, Solicitud $s, ?string $estado = null, ?string $texto = null, ?string $asunto = null): bool
    {
        try {
            if ($tipo === 'nueva' || $tipo === 'equipo') {
                // Al equipo de compras: los correos configurados para la empresa o, si no hay, quienes gestionan compras.
                $conf = Configuracion::para($s->EMPL_ID);
                $para = collect(explode(',', (string) $conf->CONF_CORREOS))->map(fn ($x) => trim($x))->filter(fn ($x) => filter_var($x, FILTER_VALIDATE_EMAIL));
                if ($para->isEmpty()) {
                    $para = User::permission('compras-gestionar')->pluck('email')->filter();
                }
                if ($para->isEmpty()) {
                    return false;
                }
                $mail = $tipo === 'nueva'
                    ? new CompraMail($s, 'nueva', null, null, "[{$s->codigo}] Nueva solicitud — {$s->SOLI_CENTROTRABAJO} — {$s->SOLI_NOMBRE}")
                    : new CompraMail($s, 'equipo', $estado ?: 'Mensaje del solicitante', $texto, $asunto ?: "[{$s->codigo}] {$s->SOLI_NOMBRE} escribió — {$s->SOLI_CENTROTRABAJO}");
                Mail::to($para->all())->send($mail->replyTo($s->SOLI_EMAIL ?: config('mail.from.address')));
            } else {
                if (! $s->SOLI_EMAIL) {
                    return false;
                }
                Mail::to($s->SOLI_EMAIL)->send(new CompraMail($s, 'respuesta', $estado, $texto, $asunto ?: "[{$s->codigo}] $estado — {$s->SOLI_CENTROTRABAJO}"));
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('Compras: no se pudo enviar el correo de '.$s->codigo.': '.$e->getMessage());

            return false;
        }
    }
}
