<?php

namespace App\Modulos\Agricola\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ValidarArchivosSubidos;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Agricola\Backend\Modelos\OrdenRecurso;
use App\Modulos\Agricola\Backend\Modelos\OrdenServicio;
use App\Modulos\Agricola\Backend\Servicios\ApuntamientoPdfServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Cliente;
use App\Nucleo\Backend\Modelos\Proveedor;
use App\Nucleo\Backend\Modelos\Zona;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class ApuntamientoControlador extends Controller
{
    protected $route = 'gestion-negocio.apuntamientos';

    protected $vista = 'agricola::apuntamientos';

    protected $class = Apuntamiento::class;

    public function __construct()
    {
        parent::__construct();
        $this->middleware('permission:'.$this->nameClass.'-delete', ['only' => ['destroy', 'destroyModelAjax']]);
        // Auditoría 2026-12: el PDF de cobros solo tenía «auth»
        $this->middleware('permission:'.$this->nameClass.'-index', ['only' => ['downloadCobrosPdf', 'foto']]);
    }

    /**
     * Auditoría 2026-12: sirve la foto antes/después; las nuevas están en storage/app, las antiguas en public/.
     */
    public function foto($id, $campo)
    {
        $apun = Apuntamiento::withTrashed()->findOrFail($id);
        $user = \Auth::guard('web')->user();
        if ($user->hasRole(['superagricola', 'superfluvial', 'superlogistico'])) {
            abort_unless($apun->APUN_CREADOPOR === $user->username, 404);
        }
        $valor = $campo === 'antes' ? $apun->APUN_FOTOANTES : $apun->APUN_FOTODESPUES;
        abort_unless($valor, 404);
        $nombre = basename(explode('?', $valor)[0]);
        foreach ([storage_path('app/fotos/apuntamientos/'), public_path('fotos/apuntamientos/')] as $dir) {
            if (is_file($dir.$nombre)) {
                return response()->file($dir.$nombre);
            }
        }
        abort(404);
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

        $TERC_NOMBRECOMPLETO = expression_concat(Tercero::COL_NOMBRE_COMPLETO, 'TERC_NOMBRECOMPLETO', 'TERC');
        $PROV_NOMBRECOMPLETO = expression_concat(Proveedor::COL_NOMBRE_COMPLETO, 'PROV_NOMBRECOMPLETO', 'PROV');

        $query = Apuntamiento::join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('ORDENESSERVICIOS', 'ORDENESSERVICIOS.ORSE_ID', '=', 'ORDENESRECURSOS.ORSE_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'TARIFAS.CLIE_ID')
            ->join('SERVICIOS', 'SERVICIOS.SERV_ID', '=', 'ORDENESSERVICIOS.SERV_ID')
            ->join('ZONAS', 'ZONAS.ZONA_ID', '=', 'APUNTAMIENTOS.ZONA_ID')
            ->leftJoin('TERCEROS as TERC', 'TERC.TERC_ID', '=', 'APUNTAMIENTOS.TERC_ID')
            ->leftJoin('PROVEEDORES as PROV', 'PROV.PROV_ID', '=', 'APUNTAMIENTOS.PROV_ID')
            ->where('APUN_ESPROVEEDOR', false) // eliminar después de la auditoría
            ->select([
                'APUN_ID',
                'ORDENESRECURSOS.ORRE_ID',
                'ORDENESSERVICIOS.ORSE_ID',
                'ORDENESSERVICIOS.ORSE_DESCRIPCION',
                'CLIENTES.CLIE_RAZONSOCIAL',
                'SERVICIOS.SERV_DESCRIPCION',
                $TERC_NOMBRECOMPLETO,
                $PROV_NOMBRECOMPLETO,
                'ZONAS.ZONA_DESCRIPCION',
                'APUN_FECHA',
                'APUN_CANTIDAD',
                'APUN_VALORCOSTO',
                'APUN_VALORVENTA',
                'APUN_OBSERVACIONES',
                'APUN_FOTOANTES',
                'APUN_FOTODESPUES',
                'APUN_FECHACREADO',
                'APUN_CREADOPOR',
                'PRFA_ID',
                'TARIFAS.TARI_ID',
            ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        $user = \Auth::guard('web')->user();
        $hasRoleSuper = $user->hasRole(['superagricola', 'superfluvial', 'superlogistico']);
        if ($hasRoleSuper) {
            $query = $query->where('APUN_CREADOPOR', $user->username);
        }

        return DataTables::eloquent($query)
            ->filterColumn('TERC_NOMBRECOMPLETO', function ($query, $keyword) {
                $TERC_NOMBRECOMPLETO = expression2string(expression_concat(Tercero::COL_NOMBRE_COMPLETO, null, 'TERC'));
                $sql = $TERC_NOMBRECOMPLETO.' like UPPER(?)';
                $query->whereRaw($sql, ["%{$keyword}%"]);
            })
            ->filterColumn('PROV_NOMBRECOMPLETO', function ($query, $keyword) {
                $PROV_NOMBRECOMPLETO = expression2string(expression_concat(Proveedor::COL_NOMBRE_COMPLETO, null, 'PROV'));
                $sql = $PROV_NOMBRECOMPLETO.' like UPPER(?)';
                $query->whereRaw($sql, ["%{$keyword}%"]);
            })
            ->editColumn('APUN_FOTOANTES', function ($row) {
                if (! $row->APUN_FOTOANTES) {
                    return '';
                }
                // Auditoría 2026-12: por la ruta con permiso, no por public/.
                $url = route('gestion-negocio.apuntamientos.foto', [$row->APUN_ID, 'antes']);

                return '<a href="'.$url.'" target="_blank">Ver antes</a>';
            })
            ->editColumn('APUN_FOTODESPUES', function ($row) {
                if (! $row->APUN_FOTODESPUES) {
                    return '';
                }
                $url = route('gestion-negocio.apuntamientos.foto', [$row->APUN_ID, 'despues']);

                return '<a href="'.$url.'" target="_blank">Ver después</a>';
            })
            ->addColumn('action', function ($row) use ($trash, $model) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'APUN_ID', ! $trash);
            }, false)
            ->rawColumns(['APUN_FOTOANTES', 'APUN_FOTODESPUES', 'action'])
            ->make(true);
    }

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function indexCobros($trash = false)
    {
        return view($this->vista('cobros'), ['route' => $this->route, 'trash' => $trash]);
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getDataCobros()
    {
        $model = new $this->class;

        $query = Apuntamiento::join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('ORDENESSERVICIOS', 'ORDENESSERVICIOS.ORSE_ID', '=', 'ORDENESRECURSOS.ORSE_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'TARIFAS.CLIE_ID')
            ->join('SERVICIOS', 'SERVICIOS.SERV_ID', '=', 'ORDENESSERVICIOS.SERV_ID')
            ->join('ZONAS', 'ZONAS.ZONA_ID', '=', 'APUNTAMIENTOS.ZONA_ID')
            ->join('PROVEEDORES as PROV', 'PROV.PROV_ID', '=', 'APUNTAMIENTOS.PROV_ID')
            ->select([
                \DB::raw('EXTRACT(YEAR FROM "APUNTAMIENTOS"."APUN_FECHA")::INT AS "ANIO"'),
                \DB::raw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA")::INT AS "MES"'),
                \DB::raw('COUNT(DISTINCT "APUNTAMIENTOS"."PROV_ID") AS "CANTIDAD"'),
                \DB::raw('SUM(
                    CASE WHEN "APUNTAMIENTOS"."APUN_ESPROVEEDOR" = TRUE
                    THEN "APUNTAMIENTOS"."APUN_VALOREMPLEADO" ELSE 0 END
                ) AS "VALOR"'),
            ])->distinct()
            ->groupBy(\DB::raw('EXTRACT(YEAR  FROM "APUNTAMIENTOS"."APUN_FECHA")'))
            ->groupBy(\DB::raw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA")'));

        return DataTables::eloquent($query)
            ->filterColumn('ANIO', function ($query, $keyword) {
                $query->whereRaw(
                    'CAST(EXTRACT(YEAR FROM "APUNTAMIENTOS"."APUN_FECHA") AS TEXT) LIKE ?',
                    ["%{$keyword}%"]
                );
            })
            ->filterColumn('MES', function ($query, $keyword) {
                $query->whereRaw(
                    'CAST(EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA") AS TEXT) LIKE ?',
                    ["%{$keyword}%"]
                );
            })
            ->filterColumn('CANTIDAD', function ($query, $keyword) {
                $query->havingRaw(
                    '"CANTIDAD"::TEXT LIKE ?',
                    ["%{$keyword}%"]
                );
            })
            ->filterColumn('VALOR', function ($query, $keyword) {
                $query->havingRaw(
                    '"VALOR"::TEXT LIKE ?',
                    ["%{$keyword}%"]
                );
            })
            ->addColumn('action', function ($row) {
                return $this->buttonDownloadCobros($row);
            }, false)
            ->make(true);
    }

    /**
     * Botón para descargar XLSX con detalle de apuntamientos prefacturados y PDF carta para prefacturación.
     *
     * @return string
     */
    protected function buttonDownloadCobros($model)
    {
        return $this->button($model, 'downloadCobrosPdf', 'Descargar Cuentas', 'danger', 'fas fa-file-pdf', [$model->ANIO.'_'.$model->MES], ['target' => '_blank']);
    }

    public function downloadCobrosPdf($filter)
    {
        $filters = explode('_', $filter);

        $apuntamientos = Apuntamiento::join('PROVEEDORES as PROV', 'PROV.PROV_ID', '=', 'APUNTAMIENTOS.PROV_ID')
            ->whereRaw('EXTRACT(YEAR FROM "APUNTAMIENTOS"."APUN_FECHA") = ?', [(int) $filters[0]])
            ->whereRaw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA") = ?', [(int) ($filters[1] ?? 0)])
            ->get();

        if (! isset($apuntamientos)) {
            flash_alert('No hay registros con este periodo.', 'danger');

            return redirect()->back();
        }

        $pdfService = new ApuntamientoPdfServicio;
        $pdfPath = $pdfService->buildCobrosPdf($filters);

        return response()->file($pdfPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($pdfPath).'"',
        ])->deleteFileAfterSend();
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $clienteId = isset($model) ? $model->CLIE_ID : old('CLIE_ID');
        $horasLabDiaMax = getGlobalParameter('HORAS_LABORALES_DIARIAS_MAX', 7.33);

        // id 2 corresponde a Unidad Negocio Agrícola. Si se presenta escenario en el que cambie, se debe manejar por parámetro general.
        // $filters = [['TERC_ACTIVO', true], ['UNNE_ID', 3]];
        $arrTerceros = model_to_array(
            Tercero::class,
            expression_concat(['TERC_IDENTIFICACION', 'TERC_NOMBRE'], 'TERCERO', null, ' - '),
            [['TERC_ACTIVO', true]]
        );

        $arrProveedores = model_to_array(Proveedor::class, 'PROV_NOMBRECOMERCIAL');
        $arrClientes = model_to_array(Cliente::class, 'CLIE_RAZONSOCIAL');

        $arrays = compact('arrTerceros', 'arrClientes', 'arrProveedores', 'horasLabDiaMax');

        // Mantenimiento: máquinas que se pueden elegir por recurso (RECU_ID => [{id, texto, lectura}]).
        $arrays['arrMaquinasPorRecurso'] = class_exists(Fuentes::class)
            ? Fuentes::maquinasPorRecurso() : [];

        // Select2 con ajax
        // ORSE_ID
        if ($clienteId) {
            $ordenServ = OrdenServicio::whereActivos($clienteId)->get();
            $arrOrdenesServicios = model_to_array($ordenServ, 'ORSE_DATOS');
            $arrays['arrOrdenesServicios'] = $arrOrdenesServicios;
        }

        // ORRE_ID No funciona ya que tiene $optgroup
        // if(old('ORRE_ID')){
        //     $arrOrdenesRecursos = OrdenRecurso::getRecursos(old('ORSE_ID'));
        //     $arrays['arrOrdenesRecursos'] = $arrOrdenesRecursos;
        // }

        // ZONA_ID
        if (old('ZONA_ID')) {
            $arrZonas = model_to_array(Zona::class, 'ZONA_DESCRIPCION', [['CLIE_ID', $clienteId]]);
            $arrays['arrZonas'] = $arrZonas;
        }

        return $arrays + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para crear un nuevo registro.
     *
     * @return Response
     */
    public function create()
    {
        $apuntamientos = Apuntamiento::with([
            'ordenrecurso.ordenservicio.servicio',
            'ordenrecurso.ordenservicio.zona',
            'ordenrecurso.ordenservicio.cliente',
            'ordenrecurso.recurso',
            'ordenrecurso.unidadmedida',
            'tercero',
            'proveedor',
        ])
            ->where('APUN_FECHACREADO', '>=', Carbon::today())
            ->where('APUN_CREADOPOR', auth()->user()->username)
            ->select([
                'APUN_ID',
                'ORRE_ID',
                'TERC_ID',
                'APUN_FECHA',
                'APUN_CANTIDAD',
                'APUN_VALORCOSTO',
                'APUN_VALORVENTA',
                'APUN_FECHACREADO',
            ])
            ->get();

        return view($this->vista('create'), compact('apuntamientos') + $this->getArrays());
    }

    /**
     * Obtener las reglas comunes para un apuntamiento desde el modelo.
     *
     * @return Validator
     */
    protected function validateRulesCommon()
    {
        $rules = Apuntamiento::rulesCommon();

        return Validator::make(request()->all(), $rules);
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store()
    {
        // Determinar el tipo de responsable y obtener los IDs
        $responsablesKey = request()->has('TERC_ID') ? 'TERC_ID' : 'PROV_ID';
        $responsablesIds = request()->get($responsablesKey, []);

        // Validar que haya al menos un responsable seleccionado
        if (empty($responsablesIds)) {
            flash_modal('Debe seleccionar al menos un responsable.', 'danger');

            return redirect()->back()->withInput()->send();
        }

        // Validar reglas comunes
        $validator = $this->validateRulesCommon();
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Procesar cada responsable
        $cont = 0;
        $errores = [];

        foreach ($responsablesIds as $id) {
            request()->merge([$responsablesKey => $id]);
            $result = parent::storeModel(['redirectindex' => false, 'reload' => false]);
            request()->request->remove($responsablesKey);

            if ($result instanceof \Illuminate\Validation\Validator) {
                $msgError = $result->errors()->all();
                $errores[] = "Responsable {$id}: ".implode(', ', $msgError);
            } else {
                $cont++;
            }
        }

        // Manejar resultados
        if (! empty($errores)) {
            $msg = 'Se presentaron errores:<br>'.implode('<br>', $errores);
            flash_modal($msg, 'danger');
        }

        if ($cont > 0) {
            flash_alert('Apuntamiento creado exitosamente ('.$cont.' registros)', 'success');

            return redirect()->route($this->route.'.create')->send();
        }

        // Si no se creó ningún registro
        return redirect()->back()->withInput()->send();
    }

    /**
     * Funcion para sobrecarga y realizar funciones adicionales antes de borrar el modelo.
     * Ej: Cambiar datos.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function preDestroy($model)
    {
        if (isset($model->PRFA_ID)) {
            $msg = 'El apuntamiento se encuentra prefacturado en '.$model->prefactura->PRFA_CODIGO.'. No se puede borrar.';
            if (request()->ajax()) {
                return $this->return($msg);
            } else {
                flash_modal($msg, 'danger');

                return redirect()->back()->send();
            }
        }

        return $model;
    }

    protected function buttonDelete($model, $modelDescrip = null, $softDelete = true, $id = null, $routeParams = [])
    {
        if (isset($model->PRFA_ID)) {
            return '';
        }

        return parent::buttonDelete($model, $modelDescrip, $softDelete, $id, $routeParams);
    }

    /**
     * Busca los datos de los recursos asociados a una orden de servicio basado en su identificador
     *
     * @return Response json
     */
    public function buscaRecursosOrdenesServicio()
    {
        $idOrdenServ = request()->get('id');
        $ordenRecurso = OrdenRecurso::getRecursos($idOrdenServ);

        return response()->json($ordenRecurso);
    }

    /** Asignación de valores de costo y venta desde la tarifa.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function beforeSave($model)
    {
        $tarifa = $model->ordenrecurso->tarifa;
        $valorEmpleado = isset($model->PROV_ID) ? $tarifa->TARI_VALORPROVEEDOR : $tarifa->TARI_VALOREMPLEADO;
        $model->APUN_VALORUNIEMPLEADO = round((int) $valorEmpleado, 0);
        $model->APUN_VALORUNICOSTO = round((int) $tarifa->TARI_VALORCOSTO, 0);
        $model->APUN_VALORUNIVENTA = round((int) $tarifa->TARI_VALORVENTA, 0);

        if (isset($model->TATE_ID)) {
            $model->APUN_VALOREMPLEADO = $model->tarifatercero->TATE_VALORTOTAL;
        } else {
            $model->APUN_VALOREMPLEADO = round((float) $model->APUN_CANTIDAD * $valorEmpleado, 0);
        }
        $model->APUN_VALORCOSTO = round((float) $model->APUN_CANTIDAD * $tarifa->TARI_VALORCOSTO, 0);
        $model->APUN_VALORVENTA = round((float) $model->APUN_CANTIDAD * $tarifa->TARI_VALORVENTA, 0);

        $model->APUN_UNIDADRENDIMIENTOHIST = $tarifa->servicio->SERV_UNIDADRENDIMIENTO ?? 0;
        $this->savePhoto($model);

        return $model;
    }

    /**
     * Obtiene los datos recibidos por request, convierte a mayúsculas y elimina los input vacíos
     *
     * @return array
     */
    protected function getRequest($opts = [])
    {
        $data = parent::getRequest($opts);
        $actionMethod = request()->route()->getActionMethod();

        if ($actionMethod != 'update') {
            $data['APUN_METRICAANTERIOR'] = Apuntamiento::metricaLast($data['ORRE_ID']);
            // Mantenimiento: si se eligió la máquina usada, el horómetro anterior es el de esa máquina.
            if (! empty($data['ACFI_ID']) && class_exists(Fuentes::class)) {
                $data['APUN_METRICAANTERIOR'] = Fuentes::metricaAnteriorMaquina((int) $data['ACFI_ID'], $data['APUN_METRICAANTERIOR']);
            }
        } else {
            $data['APUN_OBSERVACIONES'] .= ' '.Carbon::now()->toDateTimeString().' Actualizado por opción sin validaciones en la vista update.';
        }

        return $data;
    }

    /**
     * Mover foto a carpeta y actualizar modelo
     */
    private function savePhoto($model)
    {
        $field = 'APUN_FOTOANTES';
        if ($file = request()->file($field)) {
            $path = storage_path('app/fotos/apuntamientos'); // Auditoría 2026-12: fuera de public/, se sirve por la ruta «foto».
            $filename = $model->APUN_ID.'_FotoAntes.'.ValidarArchivosSubidos::extensionSegura($file, ['jpg', 'jpeg', 'png', 'webp']);
            $file->move($path, $filename);
            $model->$field = $filename.'?'.Carbon::now()->timestamp;
        }

        $field = 'APUN_FOTODESPUES';
        if ($file = request()->file($field)) {
            $path = storage_path('app/fotos/apuntamientos'); // Auditoría 2026-12: fuera de public/, se sirve por la ruta «foto».
            $filename = $model->APUN_ID.'_FotoDespues.'.ValidarArchivosSubidos::extensionSegura($file, ['jpg', 'jpeg', 'png', 'webp']);
            $file->move($path, $filename);
            $model->$field = $filename.'?'.Carbon::now()->timestamp;
        }
    }
}
