<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Modulos\Cargues\Backend\Modelos\CcCargueAuxiliar;
use App\Modulos\Cargues\Backend\Modelos\CcCargueProducto;
use App\Modulos\Cargues\Backend\Modelos\CcChecklist;
use App\Modulos\Cargues\Backend\Modelos\CcChecklistConductor;
use App\Modulos\Cargues\Backend\Modelos\CcChecklistLote;
use App\Modulos\Cargues\Backend\Modelos\CcChecklistTemperatura;
use App\Modulos\Cargues\Backend\Modelos\CcCliente;
use App\Modulos\Cargues\Backend\Modelos\CcLote;
use App\Modulos\Cargues\Backend\Modelos\CcMuelle;
use App\Modulos\Cargues\Backend\Modelos\CcPausaCargue;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcProducto;
use App\Modulos\Cargues\Backend\Modelos\CcTerceroPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcVehiculo;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class CcCargueControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.cargues';

    protected $vista = 'cargues::cargues';

    protected $class = CcCargue::class;

    /**
     * Sobrescribe store() SOLO para blindar contra duplicados cuando
     * el formulario se guardo sin internet (offline-sync.blade.php) y
     * el navegador reintenta sincronizar la MISMA operacion (por
     * ejemplo porque la respuesta del servidor no le llego a tiempo,
     * aunque el servidor si la hubiera procesado). Cada operacion
     * offline trae un identificador unico generado en el navegador
     * (SANIMAX_OP_ID, ver guardarOperacion() en offline-sync.blade.php).
     * Si ese identificador ya se proceso antes, NO se crea un segundo
     * Cargue: se responde "OK" sin tocar la base de datos de nuevo.
     *
     * No afecta en nada la creacion normal CON internet: ahi no viaja
     * SANIMAX_OP_ID, asi que este bloque no hace nada y sigue el
     * comportamiento de siempre (parent::store()).
     *
     * @return Response
     */
    public function store()
    {
        abort_unless(PlantaAccessServicio::puedeVerMuelle(request()->input('MUEL_ID')), 403, 'No tienes permiso para crear cargues en esa planta.');

        /*
         * CANDADO CONTRA ENVIOS SIMULTANEOS (corrige cargues duplicados
         * hechos sin internet).
         *
         * Al volver la conexion, CADA pestana abierta de Control Cargues
         * dispara su propia sincronizacion (evento 'online') y todas leen
         * la MISMA cola offline del navegador. Por eso la misma operacion
         * llegaba aqui 2 veces en el MISMO segundo: las dos peticiones
         * pasaban los blindajes de abajo al mismo tiempo (ninguna habia
         * terminado de guardar todavia) y se creaban 2 cargues, cada uno
         * con sus auxiliares, productos y lotes.
         *
         * Con este candado, los guardados de un mismo usuario se procesan
         * de a uno: la segunda peticion espera a que termine la primera y,
         * cuando entra, los blindajes de abajo ya encuentran el cargue
         * creado y responden "OK" sin crear otro.
         */
        $usuario = \Auth::user()->username ?? 'anonimo';
        $candado = Cache::lock('sanimax_cargue_store_'.$usuario, 60);

        try {
            $candado->block(20);
        } catch (LockTimeoutException $e) {
            // HTTP 503: el navegador lo toma como "todavia no se puede" y
            // reintenta despues (no lo marca como error de validacion).
            return response()->json([
                'reload' => false,
                'status' => 'ERR',
                'msg' => 'Hay otro guardado en curso, intente de nuevo',
            ], 503)->send();
        }

        try {
            return $this->guardarCargueSinDuplicar();
        } finally {
            $candado->release();
        }
    }

    /**
     * Cuerpo original de store(), ahora siempre protegido por el candado
     * de store(). No cambia ninguna regla de guardado.
     */
    private function guardarCargueSinDuplicar()
    {
        $opId = request()->input('SANIMAX_OP_ID');

        if ($opId) {
            $cacheKey = 'sanimax_cargue_op_'.$opId;

            if (Cache::has($cacheKey)) {
                if (request()->ajax()) {
                    return response()->json([
                        'reload' => false,
                        'status' => 'OK',
                        'msg' => 'Ya se habia guardado antes (se evito un registro duplicado)',
                        'id' => Cache::get($cacheKey),
                    ])->send();
                }

                return redirect()->route($this->route.'.index');
            }
        }

        $errorPlaca = $this->resolverPlacaVehiculo();

        if ($errorPlaca) {
            return $errorPlaca;
        }

        /*
         * SEGUNDO BLINDAJE, independiente de SANIMAX_OP_ID.
         *
         * Por que: el primer blindaje (arriba) depende de que el
         * navegador este ejecutando la version mas reciente del
         * JavaScript offline (la que agrega SANIMAX_OP_ID al
         * formulario). Si el navegador todavia tiene en memoria/cache
         * una pagina "Nuevo Cargue" cargada ANTES de ese cambio
         * (tipico con Service Worker: la pagina ya abierta no se
         * refresca sola), ese identificador nunca llega y el primer
         * blindaje no tiene nada que comparar.
         *
         * Esta segunda verificacion no depende del navegador en
         * absoluto: compara, en la base de datos, si YA existe un
         * cargue creado por este mismo usuario con exactamente el
         * mismo vehiculo, responsable, muelle, fecha y hora de inicio,
         * en los ultimos 2 minutos. Si existe, es la MISMA operacion
         * llegando dos veces (p.ej. el navegador reintento el envio al
         * recuperar internet) y NO se crea un segundo registro: se
         * responde con el cargue que ya existe.
         *
         * Dos cargues reales y distintos del mismo usuario jamas
         * comparten las 5 cosas a la vez (mismo vehiculo + mismo
         * responsable + mismo muelle + misma fecha + misma hora de
         * inicio al minuto), asi que esto no afecta ningun caso legitimo,
         * con o sin internet.
         *
         * $vehiId se lee de $this->data (no de request()->input())
         * porque resolverPlacaVehiculo() ya lo dejo convertido al ID
         * numerico real, incluso si lo que llego del formulario fue el
         * texto de una placa nueva.
         */
        $vehiId = $this->data['VEHI_ID'] ?? null;
        $tercId = request()->input('TERC_ID');
        $muelId = request()->input('MUEL_ID');
        $fecha = request()->input('CARG_FECHA');
        $horaInicio = request()->input('CARG_HORAINICIOCARGUE');

        if ($vehiId && $tercId && $muelId && $fecha && $horaInicio) {
            $cargueDuplicado = CcCargue::where('VEHI_ID', $vehiId)
                ->where('TERC_ID', $tercId)
                ->where('MUEL_ID', $muelId)
                ->where('CARG_FECHA', $fecha)
                ->where('CARG_HORAINICIOCARGUE', $horaInicio)
                ->where('CARG_CREADOPOR', \Auth::user()->username ?? null)
                ->where('CARG_FECHACREADO', '>=', now()->subMinutes(2))
                ->orderByDesc('CARG_ID')
                ->first();

            if ($cargueDuplicado) {
                if (request()->ajax()) {
                    return response()->json([
                        'reload' => false,
                        'status' => 'OK',
                        'msg' => 'Ya se habia guardado antes (se evito un registro duplicado)',
                        'id' => $cargueDuplicado->CARG_ID,
                    ])->send();
                }

                return redirect()->route($this->route.'.index');
            }
        }

        parent::store();

        if ($opId) {
            $ultimoCargue = CcCargue::where('CARG_CREADOPOR', \Auth::user()->username ?? null)
                ->orderByDesc('CARG_ID')
                ->first();

            Cache::put(
                'sanimax_cargue_op_'.$opId,
                $ultimoCargue->CARG_ID ?? null,
                now()->addHours(24)
            );
        }
    }

    /**
     * Sobrescribe update() por la MISMA razon que resolverPlacaVehiculo()
     * existe: si al editar un cargue tambien se escribe una placa nueva
     * en el campo "Placa del vehiculo" (el mismo campo, con la misma
     * opcion de crear placa), hay que resolverla/crearla ANTES de que
     * corra la validacion normal de Cargue (que exige VEHI_ID numerico),
     * exactamente igual que en store(). Si no se escribe una placa
     * nueva (caso normal, de siempre), este metodo no cambia nada y
     * sigue el comportamiento de toda la vida (parent::update($id)).
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        $cargueActual = CcCargue::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerMuelle($cargueActual->MUEL_ID), 403, 'No tienes permiso para editar este cargue.');
        abort_unless(PlantaAccessServicio::puedeVerMuelle(request()->input('MUEL_ID')), 403, 'No tienes permiso para mover este cargue a esa planta.');

        $errorPlaca = $this->resolverPlacaVehiculo();

        if ($errorPlaca) {
            return $errorPlaca;
        }

        return parent::update($id);
    }

    /**
     * Elimina validando que el cargue pertenezca a una planta permitida.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        $cargue = CcCargue::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerMuelle($cargue->MUEL_ID), 403, 'No tienes permiso para eliminar este cargue.');

        return parent::destroy($id);
    }

    /**
     * Resuelve que VEHI_ID usar cuando el campo "Placa del vehiculo"
     * del formulario de Cargues (ver form-inputs.blade.php) trae el
     * TEXTO de una placa en vez del ID numerico de un vehiculo ya
     * existente (eso pasa cuando el usuario escribe una placa NUEVA
     * usando la opcion de crear, en vez de elegir una de la lista).
     *
     * - Si VEHI_ID ya es numerico (caso normal, placa existente
     *   elegida de la lista): no hace absolutamente nada y deja todo
     *   igual que siempre.
     * - Si es texto, busca esa placa (en mayuscula, sin espacios) en
     *   CC_VEHICULOS. Si YA existe (activa), usa ese vehiculo: nunca
     *   crea uno repetido, ni siquiera si el navegador no alcanzo a
     *   revisarlo antes (p.ej. una operacion offline que se sincroniza
     *   despues). Si no existe, lo CREA (con el Tipo que vino del campo
     *   nuevo "VEHI_TIPO_NUEVO" del formulario y la Planta que el
     *   usuario haya elegido) para que quede disponible de inmediato en
     *   el modulo de Vehiculos igual que cualquier otro.
     *
     * Deja el resultado en $this->data['VEHI_ID'], que es lo que usa
     * parent::store()/parent::update() para guardar el Cargue (ver
     * Controller::storeModel()/updateModel(): usan $this->data si ya
     * esta definido, en vez de volver a leer el request crudo).
     *
     * @return \Illuminate\Http\Response|null Null si todo quedo listo
     *                                        para seguir. Una respuesta ya armada SOLO si falta el
     *                                        Tipo para crear una placa nueva (el caso que la validacion
     *                                        normal de VEHI_ID no alcanza a explicar, porque ahi
     *                                        todavia no hay ningun VEHI_ID numerico que validar) — en
     *                                        ese caso quien llama debe hacer return de inmediato con
     *                                        lo que devuelva este metodo.
     */
    private function resolverPlacaVehiculo()
    {
        $this->data = $this->getRequest();

        $vehiId = $this->data['VEHI_ID'] ?? null;

        if (! $vehiId || is_numeric($vehiId)) {
            return null;
        }

        $placa = mb_strtoupper(trim($vehiId));

        // Sibate y Amaga comparten vehiculos: la misma placa puede
        // existir como un registro distinto en cada planta, asi que
        // la busqueda de "ya existe" debe quedar acotada a la MISMA
        // planta que se esta usando en este cargue. Sin este filtro,
        // una placa ya registrada en otra planta se reutilizaria por
        // error (o, peor, se le cambiaria la planta a un vehiculo que
        // ya pertenecia a otra).
        $plantaId = $this->data['PLNT_ID'] ?? null;

        $vehiculo = CcVehiculo::where('VEHI_PLACA', $placa)
            ->when(
                $plantaId,
                fn ($q) => $q->where('PLNT_ID', $plantaId),
                fn ($q) => $q->whereNull('PLNT_ID')
            )
            ->first();

        if ($vehiculo) {
            $this->data['VEHI_ID'] = $vehiculo->VEHI_ID;

            return null;
        }

        $tipoNuevo = $this->data['VEHI_TIPO_NUEVO'] ?? null;

        if (! $tipoNuevo) {
            $mensaje = 'Para crear la placa '.$placa.' primero indica si es TRACTOMULA o SENCILLO.';

            if (request()->ajax()) {
                return response()->json([
                    'reload' => false,
                    'status' => 'ERR',
                    'msg' => ['FAIL' => json_encode(['VEHI_TIPO_NUEVO' => [$mensaje]])],
                ])->send();
            }

            return redirect()->back()->withErrors(['VEHI_TIPO_NUEVO' => $mensaje])->withInput();
        }

        $vehiculoNuevo = CcVehiculo::create([
            'VEHI_TIPO' => $tipoNuevo,
            'VEHI_PLACA' => $placa,
            'VEHI_DESCRIPCION' => trim($tipoNuevo.' '.$placa),
            'PLNT_ID' => $this->data['PLNT_ID'] ?? null,
        ]);

        $this->data['VEHI_ID'] = $vehiculoNuevo->VEHI_ID;

        return null;
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        // Vehículos
        $arrVehiculos = CcVehiculo::get()
            ->pluck('VEHI_PLACA', 'VEHI_ID')
            ->toArray();

        // Responsables
        $arrTerceros = Tercero::getArrSelect();

        // Muelles
        $arrMuelles = CcMuelle::get()
            ->pluck('MUEL_NOMBRE', 'MUEL_ID')
            ->toArray();
        // Clientes
        $arrClientes = CcCliente::query()
            ->where('CLIENTE_ESTADO', 'ACTIVO')
            ->orderBy('CLIENTE_NOMBRE')
            ->pluck('CLIENTE_NOMBRE', 'CLIENTE_ID')
            ->toArray();

        $arrDestinos = [
            'AGROKO' => 'AGROKO',
            'AMAGA' => 'AMAGA',
            'ARMENIA' => 'ARMENIA',
            'BARBOSA' => 'BARBOSA',
            'BARRANQUILLA' => 'BARRANQUILLA',
            'BELLO' => 'BELLO',
            'BOGOTÁ' => 'BOGOTÁ',
            'BUCARAMANGA' => 'BUCARAMANGA',
            'BUGA' => 'BUGA',
            'CANDELARIA' => 'CANDELARIA',
            'CARTAGENA' => 'CARTAGENA',
            'CARTAGO' => 'CARTAGO',
            'CIENAGA' => 'CIENAGA',
            'COTA' => 'COTA',
            'DISTRAVES' => 'DISTRAVES',
            'ENVIGADO' => 'ENVIGADO',
            'FACATATIVA' => 'FACATATIVA',
            'FUNZA' => 'FUNZA',
            'GIRARDOTA' => 'GIRARDOTA',
            'GIRON' => 'GIRON',
            'IBAGUE' => 'IBAGUE',
            'ITAGUI' => 'ITAGUI',
            'KARIOCO' => 'KARIOCO',
            'LA UNION' => 'LA UNION',
            'MADRID' => 'MADRID',
            'MASCOTAS' => 'MASCOTAS',
            'MASCOTAS (PALMIRA)' => 'MASCOTAS (PALMIRA)',
            'MEDELLIN' => 'MEDELLIN',
            'MELGAR' => 'MELGAR',
            'MOSQUERA' => 'MOSQUERA',
            'NEIVA' => 'NEIVA',
            'PALMIRA' => 'PALMIRA',
            'PASTO' => 'PASTO',
            'PEREIRA' => 'PEREIRA',
            'PROCAMPEON' => 'PROCAMPEON',
            'PROCAMPEON (ROSALES)' => 'PROCAMPEON (ROSALES)',
            'SANTA ROSA DE OSOS' => 'SANTA ROSA DE OSOS',
            'SIBATE' => 'SIBATE',
            'SPG - BUGA' => 'SPG - BUGA',
            'VILLAVICENCIO' => 'VILLAVICENCIO',
        ];

        // Plantas
        $arrPlantas = CcPlanta::pluck('PLNT_NOMBRE', 'PLNT_ID')->toArray();
        // Lotes por cargue
        $lotesPorCargue = CcLote::query()
            ->join(
                'CC_CARGUES_PRODUCTOS',
                'CC_CARGUES_PRODUCTOS.CPRO_ID',
                '=',
                'CC_LOTES.CPRO_ID'
            )
            ->get([
                'CC_CARGUES_PRODUCTOS.CARG_ID',
                'CC_LOTES.LOTE_NUMERO',
                'CC_LOTES.LOTE_CANTIDAD',
                'CC_LOTES.LOTE_BULTOS_PACTADOS',
                'CC_LOTES.LOTE_BULTOS_REALES',
                'CC_LOTES.LOTE_PESO_REAL_KG',
            ])
            ->groupBy('CARG_ID');

        // Productos por cargue
        $productosPorCargue = CcCargueProducto::query()
            ->join(
                'CC_PRODUCTOS',
                'CC_PRODUCTOS.PROD_ID',
                '=',
                'CC_CARGUES_PRODUCTOS.PROD_ID'
            )
            ->get([
                'CC_CARGUES_PRODUCTOS.CARG_ID',
                'CC_PRODUCTOS.PROD_NOMBRE',
            ])
            ->groupBy('CARG_ID')
            ->map(function ($productos) {
                return $productos
                    ->pluck('PROD_NOMBRE')
                    ->implode(' | ');
            })
            ->toArray();
        // Planta de cada cargue a partir de sus auxiliares
        $plantasPorTercero = CcTerceroPlanta::where('CTP_ESTADO', 'ACTIVO')
            ->pluck('PLNT_ID', 'TERC_ID')
            ->toArray();

        $plantasPorCargue = CcCargueAuxiliar::where('CAUX_ESTADO', 'ACTIVO')
            ->get(['CARG_ID', 'TERC_ID'])
            ->groupBy('CARG_ID')
            ->map(function ($auxiliares) use ($plantasPorTercero) {
                foreach ($auxiliares as $auxiliar) {
                    if (isset($plantasPorTercero[$auxiliar->TERC_ID])) {
                        return $plantasPorTercero[$auxiliar->TERC_ID];
                    }
                }

                return null;
            })
            ->toArray();

        $query = CcCargue::with('auxiliares')->select([
            'CARG_ID',
            'VEHI_ID',
            'TERC_ID',
            'MUEL_ID',
            'CARG_TIPO_ACTIVIDAD',
            'CLIENTE_ID',
            'CARG_DESTINO',
            'CARG_BULTOS_PACTADOS',
            'CARG_BULTOS_REALES',
            'CARG_PESO_REAL_KG',
            'CARG_BULTOS_FALTANTES',
            'CARG_BULTOS_SOBRANTES',
            'CARG_FECHA',
            'CARG_HORAINICIOCARGUE',
            'CARG_HORAFINCARGUE',
            'CARG_ESTADO',
            'CARG_OBSERVACIONES',
            'CARG_CREADOPOR',
            'CARG_FECHACREADO',
            'CARG_MODIFICADOPOR',
            'CARG_FECHAMODIFICADO',
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        PlantaAccessServicio::aplicarEnQueryPorMuelle($query);

        return DataTables::eloquent($query)
            ->addColumn('PRODUCTOS', function ($row) use ($productosPorCargue) {
                return $productosPorCargue[$row->CARG_ID] ?? 'Sin productos';
            })
            ->addColumn('LOTES', function ($row) use ($lotesPorCargue) {
                $lotes = $lotesPorCargue->get($row->CARG_ID, collect());

                if ($lotes->isEmpty()) {
                    return 'Sin lotes';
                }

                return $lotes->map(function ($lote) {
                    return $lote->LOTE_NUMERO.
                        ' ('.$lote->LOTE_CANTIDAD.' bultos)';
                })->implode(' | ');
            })
            ->addColumn('TOTAL_KG', function ($row) use ($lotesPorCargue) {
                $lotes = $lotesPorCargue->get($row->CARG_ID, collect());

                $total = $lotes->sum('LOTE_PESO_REAL_KG');

                return number_format($total, 2, ',', '.').' KG';
            })
            ->editColumn('CARG_BULTOS_REALES', function ($row) use ($lotesPorCargue) {
                $lotes = $lotesPorCargue->get($row->CARG_ID, collect());

                return $lotes->map(function ($lote) {
                    return $lote->LOTE_NUMERO.': '.
                        $lote->LOTE_BULTOS_REALES;
                })->implode(' | ');
            })
            ->editColumn('CARG_PESO_REAL_KG', function ($row) use ($lotesPorCargue) {
                $lotes = $lotesPorCargue->get($row->CARG_ID, collect());

                return $lotes->map(function ($lote) {
                    return $lote->LOTE_NUMERO.': '.
                        number_format(
                            $lote->LOTE_PESO_REAL_KG,
                            2,
                            ',',
                            '.'
                        ).' KG';
                })->implode(' | ');
            })

        // Mostrar planta
            ->addColumn('PLANTA', function ($row) use ($plantasPorCargue, $arrPlantas) {
                $plantaId = $plantasPorCargue[$row->CARG_ID] ?? null;

                return $arrPlantas[$plantaId] ?? 'Sin planta';
            })

            // Mostrar placa
            ->editColumn('VEHI_ID', function ($row) use ($arrVehiculos) {
                return $arrVehiculos[$row->VEHI_ID] ?? $row->VEHI_ID;
            })

            // Mostrar nombre del responsable
            ->editColumn('TERC_ID', function ($row) use ($arrTerceros) {
                return $arrTerceros[$row->TERC_ID] ?? $row->TERC_ID;
            })

            // Mostrar nombre del muelle
            ->editColumn('MUEL_ID', function ($row) use ($arrMuelles) {
                return $arrMuelles[$row->MUEL_ID] ?? $row->MUEL_ID;
            })

            ->editColumn('CLIENTE_ID', function ($row) use ($arrClientes) {
                return $arrClientes[$row->CLIENTE_ID] ?? $row->CLIENTE_ID;
            })

           // Mostrar auxiliares activos
            ->addColumn('AUXILIARES', function ($row) use ($arrTerceros) {

                $nombres = $row->auxiliares
                    ->filter(function ($auxiliar) {
                        return $auxiliar->CAUX_ESTADO === 'ACTIVO';
                    })
                    ->map(function ($auxiliar) use ($arrTerceros) {

                        $nombre = $arrTerceros[$auxiliar->TERC_ID]
                            ?? $auxiliar->TERC_ID;

                        // Quitar documento/identificación del inicio
                        $nombre = preg_replace('/^\d+\s+/', '', $nombre);

                        return trim($nombre);
                    })
                    ->filter()
                    ->values();

                if ($nombres->isEmpty()) {
                    return 'Sin auxiliares';
                }

                return $nombres->implode(', ');
            })

            // --- Filtros de columna (para que el buscador por columna de la
            // tabla funcione sobre lo que se MUESTRA y no sobre el ID/valor
            // crudo que ya no coincide con el texto mostrado) ---

            ->filterColumn('VEHI_ID', function ($query, $keyword) use ($arrVehiculos) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrVehiculos, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('VEHI_ID', $ids);
            })

            ->filterColumn('TERC_ID', function ($query, $keyword) use ($arrTerceros) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrTerceros, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('TERC_ID', $ids);
            })

            ->filterColumn('MUEL_ID', function ($query, $keyword) use ($arrMuelles) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrMuelles, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('MUEL_ID', $ids);
            })

            ->filterColumn('CLIENTE_ID', function ($query, $keyword) use ($arrClientes) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrClientes, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('CLIENTE_ID', $ids);
            })

            ->filterColumn('PLANTA', function ($query, $keyword) use ($plantasPorCargue, $arrPlantas) {
                $keywordLower = mb_strtolower(trim($keyword));
                $plantaIdsMatch = array_keys(array_filter($arrPlantas, function ($nombre) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $nombre), $keywordLower);
                }));
                $cargIds = array_keys(array_filter($plantasPorCargue, function ($plantaId) use ($plantaIdsMatch) {
                    return in_array($plantaId, $plantaIdsMatch);
                }));
                $query->whereIn('CARG_ID', $cargIds);
            })

            ->filterColumn('PRODUCTOS', function ($query, $keyword) use ($productosPorCargue) {
                $keywordLower = mb_strtolower(trim($keyword));
                $cargIds = array_keys(array_filter($productosPorCargue, function ($nombres) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $nombres), $keywordLower);
                }));
                $query->whereIn('CARG_ID', $cargIds);
            })

            ->filterColumn('LOTES', function ($query, $keyword) use ($lotesPorCargue) {
                $keywordLower = mb_strtolower(trim($keyword));
                $cargIds = $lotesPorCargue->filter(function ($lotes) use ($keywordLower) {
                    return $lotes->contains(function ($lote) use ($keywordLower) {
                        return str_contains(mb_strtolower((string) $lote->LOTE_NUMERO), $keywordLower);
                    });
                })->keys()->all();
                $query->whereIn('CARG_ID', $cargIds);
            })

            ->filterColumn('TOTAL_KG', function ($query, $keyword) use ($lotesPorCargue) {
                $keywordLower = mb_strtolower(trim($keyword));
                $cargIds = $lotesPorCargue->filter(function ($lotes) use ($keywordLower) {
                    $total = $lotes->sum('LOTE_PESO_REAL_KG');
                    $formateado = mb_strtolower(number_format($total, 2, ',', '.').' kg');

                    return str_contains($formateado, $keywordLower);
                })->keys()->all();
                $query->whereIn('CARG_ID', $cargIds);
            })

            ->filterColumn('CARG_BULTOS_REALES', function ($query, $keyword) use ($lotesPorCargue) {
                $keywordLower = mb_strtolower(trim($keyword));
                $cargIds = $lotesPorCargue->filter(function ($lotes) use ($keywordLower) {
                    return $lotes->contains(function ($lote) use ($keywordLower) {
                        $texto = mb_strtolower($lote->LOTE_NUMERO.': '.$lote->LOTE_BULTOS_REALES);

                        return str_contains($texto, $keywordLower);
                    });
                })->keys()->all();
                $query->whereIn('CARG_ID', $cargIds);
            })

            ->filterColumn('CARG_PESO_REAL_KG', function ($query, $keyword) use ($lotesPorCargue) {
                $keywordLower = mb_strtolower(trim($keyword));
                $cargIds = $lotesPorCargue->filter(function ($lotes) use ($keywordLower) {
                    return $lotes->contains(function ($lote) use ($keywordLower) {
                        $texto = mb_strtolower($lote->LOTE_NUMERO.': '.number_format($lote->LOTE_PESO_REAL_KG, 2, ',', '.').' kg');

                        return str_contains($texto, $keywordLower);
                    });
                })->keys()->all();
                $query->whereIn('CARG_ID', $cargIds);
            })

            ->filterColumn('AUXILIARES', function ($query, $keyword) use ($arrTerceros) {
                $keywordLower = mb_strtolower(trim($keyword));
                $terceroIds = array_keys(array_filter($arrTerceros, function ($nombre) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $nombre), $keywordLower);
                }));
                $query->whereHas('auxiliares', function ($q) use ($terceroIds) {
                    $q->where('CAUX_ESTADO', 'ACTIVO')->whereIn('TERC_ID', $terceroIds);
                });
            })

            // Botones
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash
                    ? parent::buttonRestore($row, $model)
                    : parent::buttonEdit($row).$this->buttonReporteSubpartes($row)
                ).$this->buttonDelete($row, 'CARG_ID', ! $trash);
            }, false)

            ->make(true);
    }

    /**
     * Construye arrays para usarlos en los selects.
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $plantaIdsPermitidos = PlantaAccessServicio::plantaIdsPermitidos();

        $vehiculos = CcVehiculo::query()
            ->when($plantaIdsPermitidos, function ($q, $ids) {
                $q->whereIn('PLNT_ID', $ids);
            })
            ->get([
                'VEHI_ID',
                'VEHI_PLACA',
                'VEHI_TIPO',
                'PLNT_ID',
            ]);

        $arrVehiculos = $vehiculos
            ->pluck('VEHI_PLACA', 'VEHI_ID')
            ->toArray();

        $tiposVehiculos = $vehiculos
            ->pluck('VEHI_TIPO', 'VEHI_ID')
            ->toArray();

        $plantasPorVehiculo = $vehiculos
            ->pluck('PLNT_ID', 'VEHI_ID')
            ->toArray();

        $arrTerceros = Tercero::getArrSelect();

        // Conductores escritos previamente en el Check List (se va llenando
        // solo: la primera vez que se escribe un nombre nuevo, queda
        // guardado para que aparezca sugerido la próxima vez).
        $arrConductores = CcChecklistConductor::orderBy('CDCT_NOMBRE')
            ->pluck('CDCT_NOMBRE')
            ->toArray();

        $arrMuelles = CcMuelle::query()
            ->when($plantaIdsPermitidos, function ($q, $ids) {
                $q->whereIn('PLNT_ID', $ids);
            })
            ->get()
            ->pluck('MUEL_NOMBRE', 'MUEL_ID')
            ->toArray();

        $arrClientes = CcCliente::query()
            ->where('CLIENTE_ESTADO', 'ACTIVO')
            ->orderBy('CLIENTE_NOMBRE')
            ->pluck('CLIENTE_NOMBRE', 'CLIENTE_ID')
            ->toArray();

        $arrDestinos = [
            'AGROKO' => 'AGROKO',
            'AMAGA' => 'AMAGA',
            'ARMENIA' => 'ARMENIA',
            'BARBOSA' => 'BARBOSA',
            'BARRANQUILLA' => 'BARRANQUILLA',
            'BELLO' => 'BELLO',
            'BOGOTÁ' => 'BOGOTÁ',
            'BUCARAMANGA' => 'BUCARAMANGA',
            'BUGA' => 'BUGA',
            'CANDELARIA' => 'CANDELARIA',
            'CARTAGENA' => 'CARTAGENA',
            'CARTAGO' => 'CARTAGO',
            'CIENAGA' => 'CIENAGA',
            'COTA' => 'COTA',
            'DISTRAVES' => 'DISTRAVES',
            'ENVIGADO' => 'ENVIGADO',
            'FACATATIVA' => 'FACATATIVA',
            'FUNZA' => 'FUNZA',
            'GIRARDOTA' => 'GIRARDOTA',
            'GIRON' => 'GIRON',
            'IBAGUE' => 'IBAGUE',
            'ITAGUI' => 'ITAGUI',
            'KARIOCO' => 'KARIOCO',
            'LA UNION' => 'LA UNION',
            'MADRID' => 'MADRID',
            'MASCOTAS' => 'MASCOTAS',
            'MASCOTAS (PALMIRA)' => 'MASCOTAS (PALMIRA)',
            'MEDELLIN' => 'MEDELLIN',
            'MELGAR' => 'MELGAR',
            'MOSQUERA' => 'MOSQUERA',
            'NEIVA' => 'NEIVA',
            'PALMIRA' => 'PALMIRA',
            'PASTO' => 'PASTO',
            'PEREIRA' => 'PEREIRA',
            'PROCAMPEON' => 'PROCAMPEON',
            'PROCAMPEON (ROSALES)' => 'PROCAMPEON (ROSALES)',
            'SANTA ROSA DE OSOS' => 'SANTA ROSA DE OSOS',
            'SIBATE' => 'SIBATE',
            'SPG - BUGA' => 'SPG - BUGA',
            'VILLAVICENCIO' => 'VILLAVICENCIO',
        ];

        $arrProductos = CcProducto::query()
            ->where('PROD_ESTADO', 'ACTIVO')
            ->orderBy('PROD_NOMBRE')
            ->pluck('PROD_NOMBRE', 'PROD_ID')
            ->toArray();
        // Plantas activas
        $arrPlantas = CcPlanta::query()
            ->where('PLNT_ESTADO', 'ACTIVO')
            ->orderBy('PLNT_NOMBRE')
            ->when($plantaIdsPermitidos, function ($q, $ids) {
                $q->whereIn('PLNT_ID', $ids);
            })
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        // Auxiliares activos agrupados por planta
        $auxiliaresPorPlanta = CcTerceroPlanta::query()
            ->where('CTP_ESTADO', 'ACTIVO')
            ->when($plantaIdsPermitidos, function ($q, $ids) {
                $q->whereIn('CC_TERCEROS_PLANTAS.PLNT_ID', $ids);
            })
            ->join(
                'TERCEROS',
                'TERCEROS.TERC_ID',
                '=',
                'CC_TERCEROS_PLANTAS.TERC_ID'
            )
            ->orderBy('TERCEROS.TERC_NOMBRE')
            ->get([
                'CC_TERCEROS_PLANTAS.PLNT_ID',
                'CC_TERCEROS_PLANTAS.TERC_ID',
                'TERCEROS.TERC_NOMBRE',
            ])
            ->groupBy('PLNT_ID')
            ->map(function ($auxiliares) {
                return $auxiliares
                    ->pluck('TERC_NOMBRE', 'TERC_ID')
                    ->toArray();
            })
            ->toArray();

        // Se conserva el listado general por compatibilidad
        $arrAuxiliares = CcTerceroPlanta::query()
            ->where('CTP_ESTADO', 'ACTIVO')
            ->when($plantaIdsPermitidos, function ($q, $ids) {
                $q->whereIn('CC_TERCEROS_PLANTAS.PLNT_ID', $ids);
            })
            ->join(
                'TERCEROS',
                'TERCEROS.TERC_ID',
                '=',
                'CC_TERCEROS_PLANTAS.TERC_ID'
            )
            ->orderBy('TERCEROS.TERC_NOMBRE')
            ->pluck(
                'TERCEROS.TERC_NOMBRE',
                'CC_TERCEROS_PLANTAS.TERC_ID'
            )
            ->toArray();

        return compact(
            'arrVehiculos',
            'tiposVehiculos',
            'plantasPorVehiculo',
            'arrTerceros',
            'arrConductores',
            'arrMuelles',
            'arrClientes',
            'arrDestinos',
            'arrProductos',
            'arrPlantas',
            'arrAuxiliares',
            'auxiliaresPorPlanta'
        ) + ['route' => $this->route];
    }

    /**
     * Retorna los responsables activos pertenecientes
     * a la planta seleccionada.
     */
    public function responsablesPorPlanta()
    {
        $plntId = request()->get('id');

        if (! $plntId || ! PlantaAccessServicio::puedeVerPlanta($plntId)) {
            return response()->json([]);
        }

        $responsables = CcTerceroPlanta::query()
            ->where('PLNT_ID', $plntId)
            ->where('CTP_ESTADO', 'ACTIVO')
            // El Responsable del cargue solo puede ser un Supervisor
            // (CTP_TIPO_PERSONAL = ADMINISTRATIVO), no un Auxiliar.
            ->where('CTP_TIPO_PERSONAL', 'ADMINISTRATIVO')
            ->whereHas('tercero')
            ->with('tercero')
            ->get()
            ->map(function ($registro) {
                return [
                    'TERC_ID' => $registro->TERC_ID,
                    'TERC_NOMBRE' => $registro->tercero->TERC_IDENTIFICACION.
                        ' '.
                        $registro->tercero->TERC_NOMBRE,
                ];
            })
            ->values();

        return response()->json($responsables);
    }

    protected function afterSave($model, $data)
    {
        $auxiliares = $data['AUXILIARES'] ?? [];
        $plantaId = $data['PLNT_ID'] ?? null;

        /*
         * ==========================================================
         * VALIDAR PLANTA
         * ==========================================================
         */

        if (! $plantaId) {
            throw new \Exception(
                'Debe seleccionar una planta para el cargue.'
            );
        }

        /*
         * ==========================================================
         * VALIDAR CANTIDAD DE AUXILIARES
         * ==========================================================
         */

        if (count($auxiliares) < 1 || count($auxiliares) > 12) {
            throw new \Exception(
                'El cargue debe tener entre 1 y 12 auxiliares.'
            );
        }

        /*
         * ==========================================================
         * VALIDAR PLANTA ACTIVA
         * ==========================================================
         */

        $plantaExiste = CcPlanta::where('PLNT_ID', $plantaId)
            ->where('PLNT_ESTADO', 'ACTIVO')
            ->exists();

        if (! $plantaExiste) {
            throw new \Exception(
                'La planta seleccionada no está habilitada.'
            );
        }

        /*
         * ==========================================================
         * VALIDAR AUXILIARES
         * ==========================================================
         */

        $auxiliaresValidos = CcTerceroPlanta::where('CTP_ESTADO', 'ACTIVO')
            ->where('PLNT_ID', $plantaId)
            ->whereIn('TERC_ID', $auxiliares)
            ->count();

        if ($auxiliaresValidos !== count($auxiliares)) {
            throw new \Exception(
                'Uno o más auxiliares no pertenecen a la planta seleccionada.'
            );
        }

        /*
 * ==========================================================
 * GUARDAR PRODUCTOS DEL CARGUE
 * ==========================================================
 */

        $productos = $data['PRODUCTOS'] ?? [];

        if (count($productos) < 1) {
            throw new \Exception(
                'Debe registrar al menos un producto.'
            );
        }

        $carguesProductos = [];

        foreach ($productos as $productoData) {

            $productoId = $productoData['PROD_ID'] ?? null;
            $cantidadProducto = $productoData['CPRO_CANTIDAD'] ?? null;

            if (! $productoId) {
                throw new \Exception(
                    'Debe seleccionar un producto.'
                );
            }

            if (! $cantidadProducto || (int) $cantidadProducto < 1) {
                throw new \Exception(
                    'La cantidad del producto debe ser mayor a cero.'
                );
            }

            $productoExiste = CcProducto::where('PROD_ID', $productoId)
                ->where('PROD_ESTADO', 'ACTIVO')
                ->exists();

            if (! $productoExiste) {
                throw new \Exception(
                    'El producto seleccionado no está habilitado.'
                );
            }

            $cargueProducto = CcCargueProducto::firstOrNew([
                'CARG_ID' => $model->CARG_ID,
                'PROD_ID' => $productoId,
            ]);

            $cargueProducto->CPRO_CANTIDAD = (int) $cantidadProducto;
            $cargueProducto->CPRO_OBSERVACIONES = null;

            $cargueProducto->save();

            $carguesProductos[] = $cargueProducto;
        }

        /*
     * ==========================================================
     * ACTUALIZAR AUXILIARES
     * ==========================================================
     */

        /*
         * Solo se tocan los auxiliares que realmente cambiaron respecto
         * a los que ya estaban ACTIVOS: los que siguen igual no se
         * vuelven a crear. Antes, cada guardado (aunque no cambiaran
         * los auxiliares) desactivaba TODOS los activos y creaba
         * registros nuevos para todos, generando filas duplicadas en
         * CC_CARGUES_AUXILIARES en cada edición.
         */

        $terceroIdsActivos = CcCargueAuxiliar::where('CARG_ID', $model->CARG_ID)
            ->where('CAUX_ESTADO', 'ACTIVO')
            ->pluck('TERC_ID')
            ->map(fn ($id) => (int) $id)
            ->all();

        $terceroIdsNuevos = array_map('intval', $auxiliares);

        // Desactivar los que ya no están en la lista nueva.
        $terceroIdsAQuitar = array_diff($terceroIdsActivos, $terceroIdsNuevos);

        if (! empty($terceroIdsAQuitar)) {
            CcCargueAuxiliar::where('CARG_ID', $model->CARG_ID)
                ->where('CAUX_ESTADO', 'ACTIVO')
                ->whereIn('TERC_ID', $terceroIdsAQuitar)
                ->update([
                    'CAUX_ESTADO' => 'INACTIVO',
                ]);
        }

        // Crear únicamente los que son nuevos (no estaban ya activos).
        $terceroIdsAAgregar = array_diff($terceroIdsNuevos, $terceroIdsActivos);

        foreach ($terceroIdsAAgregar as $terceroId) {
            CcCargueAuxiliar::create([
                'CARG_ID' => $model->CARG_ID,
                'TERC_ID' => $terceroId,
                'CAUX_ESTADO' => 'ACTIVO',
                'CAUX_OBSERVACIONES' => null,
            ]);
        }
        /*
 * ==========================================================
 * GUARDAR / ACTUALIZAR LOTES POR PRODUCTO
 * ==========================================================
 */

        foreach ($productos as $productoData) {

            $productoId = $productoData['PROD_ID'] ?? null;

            $cargueProducto = CcCargueProducto::where('CARG_ID', $model->CARG_ID)
                ->where('PROD_ID', $productoId)
                ->first();

            if (! $cargueProducto) {
                throw new \Exception(
                    'No se encontró el producto asociado al cargue.'
                );
            }

            $lotes = $productoData['LOTES'] ?? [];

            if (count($lotes) < 1) {
                throw new \Exception(
                    'Cada producto debe tener al menos un lote.'
                );
            }

            foreach ($lotes as $loteData) {

                $loteId = ! empty($loteData['LOTE_ID'])
    ? (int) $loteData['LOTE_ID']
    : null;

                $numero = $loteData['LOTE_NUMERO'] ?? null;

                /*
                 * El Número de lote (PRODUCTOS[..][LOTES][..][LOTE_NUMERO]) viaja
                 * dentro de un arreglo, por lo que NO pasa por el convertidor a
                 * mayúsculas general de getRequest() (ese solo convierte campos de
                 * primer nivel, no arreglos anidados). Se normaliza aquí para que
                 * quede igual sin importar si el usuario escribió con mayúsculas
                 * activadas o no.
                 */
                if ($numero !== null && $numero !== '') {
                    $numero = mb_strtoupper(trim($numero));
                }

                $bultosPactados = 25;

                $pesoReal = $loteData['LOTE_PESO_REAL_KG'] ?? null;

                $descripcion = $loteData['LOTE_DESCRIPCION'] ?? null;

                $descosidos = isset($loteData['LOTE_DESCOSIDOS']) && $loteData['LOTE_DESCOSIDOS'] !== ''
                    ? (int) $loteData['LOTE_DESCOSIDOS']
                    : 0;

                $rotos = isset($loteData['LOTE_ROTOS']) && $loteData['LOTE_ROTOS'] !== ''
                    ? (int) $loteData['LOTE_ROTOS']
                    : 0;

                /*
                 * Subpartes manuales del lote (Parte A a F). Son opcionales, se
                 * digitan a mano y no tienen ninguna validación cruzada contra
                 * Bultos reales: solo se guardan si vienen en el request.
                 */
                $partes = [];
                foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $letra) {
                    $campo = 'LOTE_PARTE_'.$letra;
                    $partes[$campo] = isset($loteData[$campo]) && $loteData[$campo] !== ''
                        ? (int) $loteData[$campo]
                        : null;
                }

                if (
                    ! $numero ||
                    ! $pesoReal ||
                    (float) $pesoReal <= 0
                ) {
                    throw new \Exception(
                        'El número de lote y el peso real son obligatorios.'
                    );
                }

                $pesoReal = (float) $pesoReal;

                /*
                 * Los bultos reales ahora se calculan en backend
                 * dividiendo el peso real entre el peso pactado (25 KG).
                 */
                $bultosReales = (int) round($pesoReal / $bultosPactados);

                /*
                 * Mantener compatibilidad con LOTE_CANTIDAD.
                 */
                $cantidad = $bultosReales;

                /*
                 * LOTE EXISTENTE
                 */

                if ($loteId) {

                    $lote = CcLote::where('LOTE_ID', $loteId)
                        ->where('CPRO_ID', $cargueProducto->CPRO_ID)
                        ->first();

                    if (! $lote) {
                        throw new \Exception(
                            'El lote seleccionado no pertenece al producto de este cargue.'
                        );
                    }

                    $lote->LOTE_NUMERO = $numero;
                    $lote->LOTE_CANTIDAD = $cantidad;
                    $lote->LOTE_BULTOS_PACTADOS = $bultosPactados;
                    $lote->LOTE_BULTOS_REALES = $bultosReales;
                    $lote->LOTE_PESO_REAL_KG = $pesoReal;
                    $lote->LOTE_DESCRIPCION = $descripcion;
                    $lote->LOTE_DESCOSIDOS = $descosidos;
                    $lote->LOTE_ROTOS = $rotos;
                    $lote->LOTE_PARTE_A = $partes['LOTE_PARTE_A'];
                    $lote->LOTE_PARTE_B = $partes['LOTE_PARTE_B'];
                    $lote->LOTE_PARTE_C = $partes['LOTE_PARTE_C'];
                    $lote->LOTE_PARTE_D = $partes['LOTE_PARTE_D'];
                    $lote->LOTE_PARTE_E = $partes['LOTE_PARTE_E'];
                    $lote->LOTE_PARTE_F = $partes['LOTE_PARTE_F'];

                    $lote->save();

                }

                /*
                 * LOTE NUEVO
                 */

                else {

                    CcLote::create([
                        'CPRO_ID' => $cargueProducto->CPRO_ID,
                        'LOTE_NUMERO' => $numero,
                        'LOTE_CANTIDAD' => $cantidad,
                        'LOTE_BULTOS_PACTADOS' => $bultosPactados,
                        'LOTE_BULTOS_REALES' => $bultosReales,
                        'LOTE_PESO_REAL_KG' => $pesoReal,
                        'LOTE_DESCRIPCION' => $descripcion,
                        'LOTE_DESCOSIDOS' => $descosidos,
                        'LOTE_ROTOS' => $rotos,
                        'LOTE_PARTE_A' => $partes['LOTE_PARTE_A'],
                        'LOTE_PARTE_B' => $partes['LOTE_PARTE_B'],
                        'LOTE_PARTE_C' => $partes['LOTE_PARTE_C'],
                        'LOTE_PARTE_D' => $partes['LOTE_PARTE_D'],
                        'LOTE_PARTE_E' => $partes['LOTE_PARTE_E'],
                        'LOTE_PARTE_F' => $partes['LOTE_PARTE_F'],

                    ]);
                }
            }

            /*
             * ELIMINAR LOTES
             */

            $lotesEliminados = $productoData['LOTES_ELIMINADOS'] ?? [];

            foreach ($lotesEliminados as $loteId) {

                $lote = CcLote::where('LOTE_ID', (int) $loteId)
                    ->where('CPRO_ID', $cargueProducto->CPRO_ID)
                    ->first();

                if ($lote) {
                    $lote->delete();
                }
            }
        }

        /*
         * ==========================================================
         * CHECK LIST (Control Despacho / Inspección de Vehículos)
         * ==========================================================
         */

        if (isset($data['CHECKLIST']) && is_array($data['CHECKLIST'])) {
            $this->guardarChecklist($model, $data['CHECKLIST']);
        }

        return $model;
    }

    /**
     * Guarda el Check List completo (datos generales, LOTES y
     * TEMPERATURAS) de un cargue. Factorizado aparte para poder
     * invocarse tanto desde afterSave() (al guardar todo el formulario
     * del cargue) como desde checklistGuardar() (botón "Guardar" del
     * propio modal del Check List, por AJAX, sin tocar el resto del
     * cargue).
     *
     * @param  CcCargue  $model
     * @param  array  $checklistData  El array CHECKLIST tal cual llega del request.
     * @return CcChecklist
     */
    protected function guardarChecklist($model, array $checklistData)
    {
        $checklist = CcChecklist::updateOrCreate(
            ['CARG_ID' => $model->CARG_ID],
            [
                'CHEK_FECHA' => $checklistData['CHEK_FECHA'] ?? null,
                'CHEK_DIA' => $checklistData['CHEK_DIA'] ?? null,
                'CHEK_CONDUCTOR' => $checklistData['CHEK_CONDUCTOR'] ?? null,
                'CHEK_CELULAR' => $checklistData['CHEK_CELULAR'] ?? null,
                'CHEK_PROCESO' => $checklistData['CHEK_PROCESO'] ?? null,
                'CHEK_PESO_BASCULA_FINAL' => $this->normalizarDecimal($checklistData['CHEK_PESO_BASCULA_FINAL'] ?? null),
                'CHEK_PESO_BASCULA_INICIAL' => $this->normalizarDecimal($checklistData['CHEK_PESO_BASCULA_INICIAL'] ?? null),
                'CHEK_PESO_NETO' => isset($checklistData['CHEK_PESO_BASCULA_FINAL'], $checklistData['CHEK_PESO_BASCULA_INICIAL'])
                        ? $this->normalizarDecimal($checklistData['CHEK_PESO_BASCULA_FINAL']) - $this->normalizarDecimal($checklistData['CHEK_PESO_BASCULA_INICIAL'])
                        : null,
                'CHEK_INSPECCION_VEHICULO' => $checklistData['CHEK_INSPECCION_VEHICULO'] ?? null,
                'CHEK_ESP_11' => $checklistData['CHEK_ESP_11'] ?? null,
                'CHEK_ESP_12' => $checklistData['CHEK_ESP_12'] ?? null,
                'CHEK_ESP_13' => $checklistData['CHEK_ESP_13'] ?? null,
                'CHEK_ESP_14' => $checklistData['CHEK_ESP_14'] ?? null,
                'CHEK_ESP_15' => $checklistData['CHEK_ESP_15'] ?? null,
                'CHEK_ESP_16' => $checklistData['CHEK_ESP_16'] ?? null,
                'CHEK_ESP_21' => $checklistData['CHEK_ESP_21'] ?? null,
                'CHEK_ESP_22' => $checklistData['CHEK_ESP_22'] ?? null,
                'CHEK_ESP_23' => $checklistData['CHEK_ESP_23'] ?? null,
                'CHEK_ESP_24' => $checklistData['CHEK_ESP_24'] ?? null,
                'CHEK_ESP_25' => $checklistData['CHEK_ESP_25'] ?? null,
                'CHEK_ESP_26' => $checklistData['CHEK_ESP_26'] ?? null,
                'CHEK_ESP_27' => $checklistData['CHEK_ESP_27'] ?? null,
                'CHEK_ESP_27_CUAL' => $checklistData['CHEK_ESP_27_CUAL'] ?? null,
                'CHEK_ESP_31' => $checklistData['CHEK_ESP_31'] ?? null,
                'CHEK_ESP_32' => $checklistData['CHEK_ESP_32'] ?? null,
                'CHEK_ESP_33' => $checklistData['CHEK_ESP_33'] ?? null,
                'CHEK_ESP_34' => $checklistData['CHEK_ESP_34'] ?? null,
                'CHEK_ESP_41' => $checklistData['CHEK_ESP_41'] ?? null,
                'CHEK_COMENTARIOS' => $checklistData['CHEK_COMENTARIOS'] ?? null,
                'CHEK_OBSERVACIONES' => $checklistData['CHEK_OBSERVACIONES'] ?? null,
                'CHEK_RESP_CARGUE_NOMBRE' => $checklistData['CHEK_RESP_CARGUE_NOMBRE'] ?? null,
                'CHEK_ESTADO' => 'ACTIVO',
            ]
        );

        // Si el nombre del conductor es nuevo (no estaba en el
        // catálogo CC_CHECKLIST_CONDUCTORES), se guarda para que
        // aparezca sugerido la próxima vez que se diligencie un Check
        // List. Si ya existía, no pasa nada (no se duplica).
        if (filled($checklistData['CHEK_CONDUCTOR'] ?? null)) {
            CcChecklistConductor::buscarOCrearPorNombre($checklistData['CHEK_CONDUCTOR']);
        }

        /*
         * Datos por lote: ubicación, saldo, T máx/prom.
         */

        $lotesChecklist = $checklistData['LOTES'] ?? [];

        foreach ($lotesChecklist as $loteId => $loteChecklistData) {

            CcChecklistLote::updateOrCreate(
                [
                    'CHEK_ID' => $checklist->CHEK_ID,
                    'LOTE_ID' => (int) $loteId,
                ],
                [
                    'CKLO_UBICACION' => $loteChecklistData['CKLO_UBICACION'] ?? null,
                    'CKLO_SALDO' => $loteChecklistData['CKLO_SALDO'] ?? null,
                    'CKLO_TMAX_PROM' => $loteChecklistData['CKLO_TMAX_PROM'] ?? null,
                ]
            );
        }

        /*
         * Perfil de temperatura por lote.
         */

        $temperaturasChecklist = $checklistData['TEMPERATURAS'] ?? [];

        foreach ($temperaturasChecklist as $loteId => $tempData) {

            CcChecklistTemperatura::updateOrCreate(
                [
                    'CHEK_ID' => $checklist->CHEK_ID,
                    'LOTE_ID' => (int) $loteId,
                ],
                [
                    'CKTE_TAMANO_LOTE' => $tempData['CKTE_TAMANO_LOTE'] ?? null,
                    'CKTE_N_MUESTRAS' => $tempData['CKTE_N_MUESTRAS'] ?? null,
                    'CKTE_T_AMBIENTE' => $this->normalizarDecimal($tempData['CKTE_T_AMBIENTE'] ?? null),
                    'CKTE_T1' => $this->normalizarDecimal($tempData['CKTE_T1'] ?? null),
                    'CKTE_T2' => $this->normalizarDecimal($tempData['CKTE_T2'] ?? null),
                    'CKTE_T3' => $this->normalizarDecimal($tempData['CKTE_T3'] ?? null),
                    'CKTE_T4' => $this->normalizarDecimal($tempData['CKTE_T4'] ?? null),
                    'CKTE_T5' => $this->normalizarDecimal($tempData['CKTE_T5'] ?? null),
                    'CKTE_T6' => $this->normalizarDecimal($tempData['CKTE_T6'] ?? null),
                    'CKTE_T7' => $this->normalizarDecimal($tempData['CKTE_T7'] ?? null),
                    'CKTE_T8' => $this->normalizarDecimal($tempData['CKTE_T8'] ?? null),
                    'CKTE_T9' => $this->normalizarDecimal($tempData['CKTE_T9'] ?? null),
                    'CKTE_T10' => $this->normalizarDecimal($tempData['CKTE_T10'] ?? null),
                    'CKTE_RESPONSABLE_NOMBRE' => $tempData['CKTE_RESPONSABLE_NOMBRE'] ?? null,
                ]
            );
        }

        return $checklist;
    }

    /**
     * Normaliza un valor numerico decimal que puede venir con coma como
     * separador decimal (formato es-CO, ej: "20,2") en vez de punto, para
     * evitar el error de Postgres "invalid input syntax for type numeric"
     * al guardarlo en una columna decimal (CHEK_PESO_BASCULA_*, CKTE_T*).
     *
     * @param  mixed  $valor
     * @return float|null
     */
    protected function normalizarDecimal($valor)
    {
        if ($valor === null) {
            return null;
        }

        $valor = trim((string) $valor);

        if ($valor === '') {
            return null;
        }

        if (str_contains($valor, ',')) {
            // Quita puntos de miles (si los hay) y cambia la coma decimal por punto.
            $valor = str_replace('.', '', $valor);
            $valor = str_replace(',', '.', $valor);
        }

        return is_numeric($valor) ? (float) $valor : null;
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $cargue = CcCargue::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerMuelle($cargue->MUEL_ID), 403, 'No tienes permiso para ver/editar este cargue.');

        /*
         * ==========================================================
         * PRODUCTOS DEL CARGUE
         * ==========================================================
         */

        $productosSeleccionados = CcCargueProducto::where(
            'CARG_ID',
            $cargue->CARG_ID
        )
            ->with('lotes')
            ->get();

        /*
         * ==========================================================
         * CHECK LIST DEL CARGUE
         * ==========================================================
         */

        $checklist = CcChecklist::where('CARG_ID', $cargue->CARG_ID)
            ->with(['lotes', 'temperaturas'])
            ->first();

        /*
         * ==========================================================
         * AUXILIARES
         * ==========================================================
         */

        $auxiliaresSeleccionados = CcCargueAuxiliar::where(
            'CARG_ID',
            $cargue->CARG_ID
        )
            ->where('CAUX_ESTADO', 'ACTIVO')
            ->pluck('TERC_ID')
            ->toArray();

        /*
 * ==========================================================
 * PLANTA A PARTIR DEL VEHÍCULO
 * ==========================================================
 */

        $plantaSeleccionada = null;

        if ($cargue->VEHI_ID) {
            $plantaSeleccionada = CcVehiculo::where(
                'VEHI_ID',
                $cargue->VEHI_ID
            )->value('PLNT_ID');
        }

        /*
         * ==========================================================
         * VISTA
         * ==========================================================
         */

        return view($this->vista('edit'),
            compact(
                'cargue',
                'auxiliaresSeleccionados',
                'plantaSeleccionada',
                'productosSeleccionados',
                'checklist'
            ) + $this->getArrays()
        );
    }

    /**
     * Genera el PDF del Check List de un cargue, calcado del formato
     * impreso oficial de Sanimax (CORP-CAL-FOR-006), con los datos que
     * ya se guardaron. Si el cargue todavía no tiene Check List
     * diligenciado, lo muestra en blanco (igual que el formato
     * impreso sin llenar), para que nunca truene por falta de datos.
     *
     * Es una ruta NUEVA, aparte (GET cargues/{id}/checklist-pdf): no
     * toca store()/update()/afterSave() ni nada de lo que ya guarda
     * el Check List, solo LEE lo que ya está en la base de datos.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function checklistPdf($id)
    {
        $cargue = CcCargue::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerMuelle($cargue->MUEL_ID), 403, 'No tienes permiso para este cargue.');

        $vehiculo = $cargue->VEHI_ID
            ? CcVehiculo::find($cargue->VEHI_ID)
            : null;

        $cliente = $cargue->CLIENTE_ID
            ? CcCliente::find($cargue->CLIENTE_ID)
            : null;

        // Igual que en el listado (datatable) de cargues: CARG_BULTOS_REALES
        // y CARG_PESO_REAL_KG en CC_CARGUES no son el total confiable, el
        // total real se calcula sumando los lotes del cargue.
        $lotesDelCargue = CcLote::query()
            ->join(
                'CC_CARGUES_PRODUCTOS',
                'CC_CARGUES_PRODUCTOS.CPRO_ID',
                '=',
                'CC_LOTES.CPRO_ID'
            )
            ->where('CC_CARGUES_PRODUCTOS.CARG_ID', $cargue->CARG_ID)
            ->get([
                'CC_LOTES.LOTE_BULTOS_REALES',
                'CC_LOTES.LOTE_PESO_REAL_KG',
            ]);

        $totalBultos = $lotesDelCargue->sum('LOTE_BULTOS_REALES');
        $totalKg = $lotesDelCargue->sum('LOTE_PESO_REAL_KG');

        $checklist = CcChecklist::where('CARG_ID', $cargue->CARG_ID)
            ->with([
                'lotes.lote.cargueProducto.producto',
                'temperaturas.lote.cargueProducto.producto',
            ])
            ->first();

        // Misma lista y mismo texto que en form-inputs.blade.php (bloque
        // "Especificaciones para el cargue"), para que el PDF muestre
        // exactamente las mismas preguntas que se respondieron en pantalla.
        $especificaciones = [
            '1' => [
                'titulo' => '1. Estado general del vehículo',
                'items' => [
                    '11' => '1.1 Presenta buen estado de carrocería, llantas y repuesto',
                    '12' => '1.2 Hay presencia de alguna fuga de combustible, agua o aceites',
                    '13' => '1.3 Carga de acuerdo a la capacidad',
                    '14' => '1.4 Piso en buen estado, sin poros o tablas rotas',
                    '15' => '1.5 Paredes y barandas en buen estado',
                    '16' => '1.6 Hermeticidad en techo o carpa y puertas',
                ],
            ],
            '2' => [
                'titulo' => '2. Controles Físicos y Sanitarios',
                'items' => [
                    '21' => '2.1 Libre de objetos extraños dentro de la carrocería',
                    '22' => '2.2 Presencia de insectos vivos o muertos',
                    '23' => '2.3 Hay olores fuertes, pestilentes o amoniacales',
                    '24' => '2.4 Presenta humedad o grasa',
                    '25' => '2.5 Presenta suciedad en el piso (uniones), carpa y paredes internas',
                    '26' => '2.6 El vehículo se encuentra limpio externamente',
                ],
            ],
            '3' => [
                'titulo' => '3. Operaciones',
                'items' => [
                    '31' => '3.1 Desencarpe fácilmente',
                    '32' => '3.2 Limpieza interna (Barrido del piso)',
                    '33' => '3.3 Desinfección (en Observaciones especificar nombre del desinfectante utilizado)',
                    '34' => '3.4 El desinfectante tuvo un tiempo de contacto mínimo de 5 minutos antes de iniciar el cargue',
                ],
            ],
            '4' => [
                'titulo' => '4. Calificación',
                'items' => [
                    '41' => '4.1 Se autoriza el cargue del vehículo',
                ],
            ],
        ];

        $horaInicio = $cargue->CARG_HORAINICIOCARGUE;
        $horaFin = $cargue->CARG_HORAFINCARGUE;
        $tiempoTotal = null;

        if ($horaInicio && $horaFin) {
            $inicio = Carbon::parse($horaInicio);
            $fin = Carbon::parse($horaFin);

            if ($fin->greaterThanOrEqualTo($inicio)) {
                $diffMinutos = $inicio->diffInMinutes($fin);
                $tiempoTotal = sprintf('%dh %02dmin', intdiv($diffMinutos, 60), $diffMinutos % 60);
            }
        }

        $pdf = \PDF::loadView(
            'cargues::cargues.checklist-pdf',
            compact(
                'cargue',
                'vehiculo',
                'cliente',
                'checklist',
                'especificaciones',
                'horaInicio',
                'horaFin',
                'tiempoTotal',
                'totalBultos',
                'totalKg'
            )
        )->setPaper('letter', 'portrait');

        // Pie de pagina centrado "Pagina N" en cada hoja. El formato original
        // de Sanimax lo trae y el PDF generado no lo incluia. La sustitucion
        // automatica de {PAGE_NUM} en el HTML no esta disponible en esta
        // version de dompdf, asi que se usa la API real del canvas
        // (page_text), que si soporta {PAGE_NUM}/{PAGE_COUNT}.
        $pdf->render();
        $dompdfCanvasSource = $pdf->getDomPDF();
        $canvas = $dompdfCanvasSource->getCanvas();
        $fontMetrics = $dompdfCanvasSource->getFontMetrics();
        $footerFont = $fontMetrics->getFont('DejaVu Sans', 'normal');
        $footerSize = 9;
        $footerSample = $fontMetrics->getTextWidth('Página 1', $footerFont, $footerSize);
        $footerX = ($canvas->get_width() - $footerSample) / 2;
        $footerY = $canvas->get_height() - 24;
        $canvas->page_text($footerX, $footerY, 'Página {PAGE_NUM}', $footerFont, $footerSize, [0, 0, 0]);

        return $pdf->download('checklist-cargue-'.$cargue->CARG_ID.'.pdf');
    }

    /**
     * Genera el Reporte de Subpartes (solicitud de Yulian Vargas /
     * Operaciones) para UN cargue especifico, en Excel.
     *
     * Reutiliza exactamente los mismos datos que ya se guardan hoy en
     * el formulario del cargue (LOTE_PARTE_A..F en CC_LOTES): no se
     * crea ninguna columna ni tabla nueva en la base de datos, solo se
     * lee lo que ya existe.
     *
     * El filtro de "solo aplica a Harina de Pluma Hidrolizada y
     * Harina de Sangre" hoy solo vive en el JS del formulario
     * (PRODUCTOS_CON_SUBPARTES en form-inputs.blade.php); aqui se
     * replica la misma lista en el servidor para que el reporte nunca
     * muestre un desglose de subpartes de un producto que no deberia
     * tenerlo, aunque algun dato quedara guardado por error.
     *
     * Si un producto/lote no tiene subpartes (no aplica o no se
     * diligenciaron), igual se muestra en el reporte (producto y
     * lote), simplemente con las columnas de subpartes en blanco.
     *
     * Es una ruta NUEVA, aparte (GET cargues/{id}/reporte-subpartes):
     * no toca store()/update()/afterSave() ni el boton verde de
     * Excel que ya existe arriba de la tabla (ese sigue exportando
     * toda la tabla via DataTables Buttons, sin cambios).
     *
     * @param  int  $id
     * @return StreamedResponse
     */
    public function reporteSubpartesExcel($id)
    {
        $cargue = CcCargue::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerMuelle($cargue->MUEL_ID), 403, 'No tienes permiso para este cargue.');

        $productosConSubpartes = ['HARINA DE PLUMA HIDROLIZADA', 'HARINA DE SANGRE'];
        $letrasSubpartes = ['A', 'B', 'C', 'D', 'E', 'F'];

        // --- Datos de encabezado (mismo criterio que getData()/checklistPdf()) ---

        $vehiculo = $cargue->VEHI_ID ? CcVehiculo::find($cargue->VEHI_ID) : null;
        $responsable = $cargue->TERC_ID ? Tercero::find($cargue->TERC_ID) : null;
        $cliente = $cargue->CLIENTE_ID ? CcCliente::find($cargue->CLIENTE_ID) : null;

        // La planta de un cargue no es un campo directo: se toma de la
        // planta del primer auxiliar activo que SI tenga planta
        // asignada (mismo criterio que $plantasPorCargue en getData()).
        $plantaNombre = 'Sin planta';
        $auxiliaresActivos = CcCargueAuxiliar::where('CARG_ID', $cargue->CARG_ID)
            ->where('CAUX_ESTADO', 'ACTIVO')
            ->get(['TERC_ID']);

        foreach ($auxiliaresActivos as $auxiliar) {
            $plantaId = CcTerceroPlanta::where('TERC_ID', $auxiliar->TERC_ID)
                ->where('CTP_ESTADO', 'ACTIVO')
                ->value('PLNT_ID');

            if ($plantaId) {
                $planta = CcPlanta::find($plantaId);
                $plantaNombre = $planta->PLNT_NOMBRE ?? 'Sin planta';
                break;
            }
        }

        $nombreResponsable = $responsable->TERC_NOMBRE ?? 'N/A';

        // --- Productos / lotes del cargue ---

        $productos = CcCargueProducto::where('CARG_ID', $cargue->CARG_ID)
            ->with(['producto', 'lotes'])
            ->get();

        // --- Construir el Excel (mismo formato que el ejemplo de
        // Yulian Vargas / Calidad: titulo, datos generales en 2
        // columnas, tabla de productos/lotes con desglose de
        // subpartes, total y bloque de firmas) ---

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Reporte Cargue #'.$cargue->CARG_ID);

        $colorAzulClaro = 'D9E1F2';

        $centrado = function ($rango) use ($sheet) {
            $sheet->getStyle($rango)->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);
        };

        $conBordes = function ($rango) use ($sheet) {
            $sheet->getStyle($rango)->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN);
        };

        // Titulo
        $sheet->setCellValue('B2', 'REPORTE DE SUBPARTES - CARGUE #'.$cargue->CARG_ID);
        $sheet->mergeCells('B2:K2');
        $sheet->getStyle('B2')->getFont()->setBold(true)->setSize(14);
        $centrado('B2:K2');

        // Subtitulo
        $sheet->setCellValue('B3', 'Control Operativo de Despacho y Registro de Trazabilidad por Subpartes');
        $sheet->mergeCells('B3:K3');
        $sheet->getStyle('B3')->getFont()->setItalic(true)->setSize(10);
        $centrado('B3:K3');

        // Seccion: Datos generales del despacho
        $sheet->setCellValue('B5', 'DATOS GENERALES DEL DESPACHO');
        $sheet->mergeCells('B5:K5');
        $sheet->getStyle('B5')->getFont()->setBold(true)->setColor(
            new Color('FFFFFFFF')
        );
        $sheet->getStyle('B5')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('44546A');

        $datosGenerales = [
            6 => ['Placa del vehículo', $vehiculo->VEHI_PLACA ?? 'N/A', 'Fecha del cargue', $cargue->CARG_FECHA
                ? Carbon::parse($cargue->CARG_FECHA)->format('d/m/Y')
                : 'N/A'],
            7 => ['Planta de origen', $plantaNombre, 'Tipo de actividad', $cargue->CARG_TIPO_ACTIVIDAD ?? 'N/A'],
            8 => ['Responsable', $nombreResponsable, 'Cliente', $cliente->CLIENTE_NOMBRE ?? 'N/A'],
            9 => ['Destino', $cargue->CARG_DESTINO ?? 'N/A', null, null],
        ];

        foreach ($datosGenerales as $fila => [$etiquetaIzq, $valorIzq, $etiquetaDer, $valorDer]) {
            $sheet->setCellValue('B'.$fila, $etiquetaIzq);
            $sheet->getStyle('B'.$fila)->getFont()->setBold(true);
            $sheet->mergeCells('C'.$fila.':E'.$fila);
            $sheet->setCellValue('C'.$fila, $valorIzq);

            if ($etiquetaDer !== null) {
                $sheet->mergeCells('F'.$fila.':G'.$fila);
                $sheet->setCellValue('F'.$fila, $etiquetaDer);
                $sheet->getStyle('F'.$fila)->getFont()->setBold(true);
                $sheet->mergeCells('H'.$fila.':K'.$fila);
                $sheet->setCellValue('H'.$fila, $valorDer);
            }
        }
        $conBordes('B6:K9');

        // Tabla de productos / lotes / subpartes
        $filaEncabezado = 11;
        $sheet->mergeCells('B'.$filaEncabezado.':B'.($filaEncabezado + 1));
        $sheet->setCellValue('B'.$filaEncabezado, 'PRODUCTO');
        $sheet->mergeCells('C'.$filaEncabezado.':C'.($filaEncabezado + 1));
        $sheet->setCellValue('C'.$filaEncabezado, 'LOTE');
        $sheet->mergeCells('D'.$filaEncabezado.':D'.($filaEncabezado + 1));
        $sheet->setCellValue('D'.$filaEncabezado, 'CANTIDAD');
        $sheet->mergeCells('E'.$filaEncabezado.':E'.($filaEncabezado + 1));
        $sheet->setCellValue('E'.$filaEncabezado, 'BULTOS REALES');
        $sheet->mergeCells('F'.$filaEncabezado.':K'.$filaEncabezado);
        $sheet->setCellValue('F'.$filaEncabezado, 'DESGLOSE DE SUBPARTES');

        $columnasSubpartes = ['F', 'G', 'H', 'I', 'J', 'K'];
        foreach ($letrasSubpartes as $i => $letra) {
            $sheet->setCellValue($columnasSubpartes[$i].($filaEncabezado + 1), 'SUBPARTE '.$letra);
        }

        $rangoEncabezado = 'B'.$filaEncabezado.':K'.($filaEncabezado + 1);
        $sheet->getStyle($rangoEncabezado)->getFont()->setBold(true);
        $sheet->getStyle($rangoEncabezado)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB($colorAzulClaro);
        $centrado($rangoEncabezado);
        $conBordes($rangoEncabezado);

        $fila = $filaEncabezado + 2;
        $primeraFilaDatos = $fila;

        foreach ($productos as $cargueProducto) {
            $nombreProducto = $cargueProducto->producto->PROD_NOMBRE ?? 'Sin producto';
            $aplicaSubpartes = in_array(
                mb_strtoupper(trim($nombreProducto)),
                $productosConSubpartes
            );

            $lotes = $cargueProducto->lotes;

            if ($lotes->isEmpty()) {
                // Producto sin lotes registrados: se muestra igual,
                // para que nunca "desaparezca" del reporte.
                $sheet->setCellValue('B'.$fila, $nombreProducto);
                $sheet->setCellValue('C'.$fila, 'Sin lotes');
                foreach ($columnasSubpartes as $col) {
                    $sheet->setCellValue($col.$fila, '-');
                }
                $fila++;

                continue;
            }

            foreach ($lotes as $lote) {
                $sheet->setCellValue('B'.$fila, $nombreProducto);
                $sheet->setCellValue('C'.$fila, $lote->LOTE_NUMERO);
                $sheet->setCellValue('D'.$fila, $lote->LOTE_CANTIDAD);
                $sheet->setCellValue('E'.$fila, $lote->LOTE_BULTOS_REALES);

                $partes = [
                    'F' => $lote->LOTE_PARTE_A,
                    'G' => $lote->LOTE_PARTE_B,
                    'H' => $lote->LOTE_PARTE_C,
                    'I' => $lote->LOTE_PARTE_D,
                    'J' => $lote->LOTE_PARTE_E,
                    'K' => $lote->LOTE_PARTE_F,
                ];

                foreach ($partes as $col => $valor) {
                    if ($aplicaSubpartes && $valor !== null) {
                        $sheet->setCellValue($col.$fila, $valor);
                    } else {
                        // No aplica (producto distinto a Harina de
                        // Pluma Hidrolizada / Harina de Sangre) o no
                        // se diligencio esa subparte: se muestra '-',
                        // nunca se inventa un valor.
                        $sheet->setCellValue($col.$fila, '-');
                    }
                }

                $fila++;
            }
        }

        $ultimaFilaDatos = $fila - 1;
        if ($ultimaFilaDatos >= $primeraFilaDatos) {
            $conBordes('B'.$primeraFilaDatos.':K'.$ultimaFilaDatos);
        }

        // Bloque de firmas
        $filaFirmasTitulo = $fila + 3;
        $sheet->mergeCells('B'.$filaFirmasTitulo.':E'.$filaFirmasTitulo);
        $sheet->setCellValue('B'.$filaFirmasTitulo, 'FIRMA / RESPONSABLE DE CARGUE');
        $sheet->getStyle('B'.$filaFirmasTitulo)->getFont()->setBold(true);

        $filaFirmasValor = $filaFirmasTitulo + 2;
        $sheet->mergeCells('B'.$filaFirmasValor.':E'.$filaFirmasValor);
        $sheet->setCellValue('B'.$filaFirmasValor, $nombreResponsable);

        // Anchos de columna
        foreach (['B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        $nombreArchivo = 'reporte-subpartes-cargue-'.$cargue->CARG_ID.'.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $nombreArchivo, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Boton de la fila (lista de Cargues) para descargar el Reporte
     * de Subpartes de ESE cargue especifico. Mismo patron que
     * buttonEdit()/buttonDelete() (ver Controller::button()), para
     * que se vea y se comporte igual que los demas botones de accion.
     */
    protected function buttonReporteSubpartes($model)
    {
        if (auth()->user()->can([$this->nameClass.'-index'])) {
            return $this->button(
                $model,
                'reporte-subpartes',
                'Reporte de Subpartes',
                'success',
                'fas fa-file-excel'
            );
        }

        return '';
    }

    /**
     * Guarda SOLO el Check List (botón "Guardar" dentro del propio
     * modal), sin tocar el resto de los datos del cargue y sin
     * cerrar el modal ni recargar la página. Así se puede guardar y
     * luego usar "Descargar PDF" de una vez, en lugar de tener que
     * guardar todo el formulario del cargue primero.
     *
     * Reutiliza la misma lógica (y por lo tanto las mismas reglas)
     * que el guardado normal del cargue: ver guardarChecklist().
     *
     * Ruta: POST cargues/{id}/checklist-guardar
     *
     * @param  int  $id
     * @return JsonResponse
     */
    public function checklistGuardar($id)
    {
        $cargue = CcCargue::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerMuelle($cargue->MUEL_ID), 403, 'No tienes permiso para este cargue.');

        $checklistData = request()->input('CHECKLIST', []);

        if (! is_array($checklistData)) {
            $checklistData = [];
        }

        try {
            $this->guardarChecklist($cargue, $checklistData);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'No se pudo guardar el Check List: '.$e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Check List guardado correctamente.',
        ]);
    }

    /**
     * Finaliza un cargue directamente desde el Monitor Operativo
     * (botón "Finalizar cargue" en la tarjeta), sin necesidad de
     * entrar a Editar: pone CARG_HORAFINCARGUE en la hora actual.
     *
     * Usa el mismo campo CARG_HORAFINCARGUE que ya se guarda desde
     * el formulario de Editar, así que al entrar a editar un cargue
     * finalizado desde el Monitor, el campo "Fin Cargue" ya aparece
     * diligenciado con la hora puesta aquí. El flujo de editar y
     * poner la hora fin manualmente sigue funcionando igual, sin
     * ningún cambio.
     *
     * Ruta: POST cargues/finalizar
     *
     * @return JsonResponse
     */
    public function finalizar()
    {
        request()->validate([
            'CARG_ID' => ['required', 'numeric'],
        ]);

        $cargue = CcCargue::find(request()->CARG_ID);

        if (! $cargue) {
            return response()->json([
                'ok' => false,
                'message' => 'El cargue no existe.',
            ], 404);
        }

        if (! PlantaAccessServicio::puedeVerMuelle($cargue->MUEL_ID)) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permiso para este cargue.',
            ], 403);
        }

        /*
         * El cargue debe haber iniciado.
         */
        if (! $cargue->CARG_HORAINICIOCARGUE) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede finalizar un cargue que todavía no ha iniciado.',
            ], 422);
        }

        /*
         * Ya está finalizado, no se sobreescribe.
         */
        if ($cargue->CARG_HORAFINCARGUE) {
            return response()->json([
                'ok' => false,
                'message' => 'El cargue ya estaba finalizado.',
            ], 422);
        }

        /*
         * No se puede finalizar con una pausa activa: primero hay
         * que reanudar, para que el tiempo pausado quede completo.
         */
        $pausaActiva = CcPausaCargue::where('CARG_ID', $cargue->CARG_ID)
            ->whereNull('CPAU_FECHAHORAFIN')
            ->first();

        if ($pausaActiva) {
            return response()->json([
                'ok' => false,
                'message' => 'El cargue tiene una pausa activa. Reanúdalo antes de finalizarlo.',
            ], 422);
        }

        $cargue->CARG_HORAFINCARGUE = Carbon::now();
        $cargue->save();

        return response()->json([
            'ok' => true,
            'message' => 'El cargue fue finalizado correctamente.',
            'cargue' => [
                'CARG_ID' => $cargue->CARG_ID,
                'CARG_HORAFINCARGUE' => $cargue->CARG_HORAFINCARGUE,
            ],
        ]);
    }

    /**
     * Calcula los bultos faltantes y sobrantes antes de guardar.
     *
     * @param  mixed  $model
     * @return mixed
     */
    protected function beforeSave($model)
    {
        // Los bultos y el peso ahora se manejan por cada lote.
        // Los campos globales ya no se utilizan en el formulario.

        $model->CARG_BULTOS_FALTANTES = 0;
        $model->CARG_BULTOS_SOBRANTES = 0;

        /*
         * Inicio/Fin Cargue ahora se diligencian en formato 12 horas
         * (ej. "2026-10-28 10:10 AM", ver x-forms.input format="..." en
         * form-inputs.blade.php) para que no se vea la hora militar.
         * Aquí se normaliza a formato de 24 horas antes de guardar, que
         * es lo que espera la columna DATETIME de la base de datos.
         * Carbon::parse() entiende el sufijo AM/PM sin problema.
         */
        if (filled($model->CARG_HORAINICIOCARGUE)) {
            $model->CARG_HORAINICIOCARGUE = Carbon::parse(
                $model->CARG_HORAINICIOCARGUE
            )->format('Y-m-d H:i:s');
        }

        if (filled($model->CARG_HORAFINCARGUE)) {
            $model->CARG_HORAFINCARGUE = Carbon::parse(
                $model->CARG_HORAFINCARGUE
            )->format('Y-m-d H:i:s');
        }

        return parent::beforeSave($model);
    }
}
