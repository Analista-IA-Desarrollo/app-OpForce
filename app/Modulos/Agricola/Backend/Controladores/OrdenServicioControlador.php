<?php

namespace App\Modulos\Agricola\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Agricola\Backend\Modelos\OrdenPlaneacion;
use App\Modulos\Agricola\Backend\Modelos\OrdenRecurso;
use App\Modulos\Agricola\Backend\Modelos\OrdenServicio;
use App\Modulos\Agricola\Backend\Modelos\Servicio;
use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Modulos\Facturacion\Backend\Modelos\Tarifa;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Cliente;
use App\Nucleo\Backend\Modelos\Proveedor;
use App\Nucleo\Backend\Modelos\Zona;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class OrdenServicioControlador extends Controller
{
    protected $route = 'gestion-negocio.ordenesservicios';

    protected $vista = 'agricola::ordenesservicios';

    protected $class = OrdenServicio::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = OrdenServicio::join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'ORDENESSERVICIOS.CLIE_ID')
            ->leftJoin('CLIENTESCONTRATOS', 'CLIENTESCONTRATOS.CLCO_ID', '=', 'ORDENESSERVICIOS.CLCO_ID')
            ->join('SERVICIOS', 'SERVICIOS.SERV_ID', '=', 'ORDENESSERVICIOS.SERV_ID')
            ->join('ZONAS', 'ZONAS.ZONA_ID', '=', 'ORDENESSERVICIOS.ZONA_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'ORDENESSERVICIOS.TERC_ID')
            ->select([
                'ORSE_ID',
                'ORSE_DESCRIPCION',
                'CLIENTES.CLIE_RAZONSOCIAL',
                'CLIENTESCONTRATOS.CLCO_CODIGO',
                'ZONAS.ZONA_DESCRIPCION',
                'SERVICIOS.SERV_DESCRIPCION',
                'TERCEROS.TERC_NOMBRE',
                'ORSE_FECHASOLICITUD',
                'ORSE_FECHACUMPLIMIENTO',
                'ORSE_FECHACIERRE',
                'ORSE_CREADOPOR',
                'ORSE_FECHACREADO',
                'ORSE_OBSERVACIONES',
            ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        $user = \Auth::guard('web')->user();
        $hasRoleSuper = $user->hasRole(['superagricola', 'superfluvial', 'superlogistico']);
        if ($hasRoleSuper) {
            $query = $query->where('ORSE_CREADOPOR', $user->username);
        }

        return DataTables::eloquent($query)
            ->addColumn('orden_estado', function ($row) {
                return '<h4><span class="label label-'.$row->class_status.'">'.
                    $row->text_status.
                '</span></h4>';
            })
            ->addColumn('avance_pctg', function ($row) {
                return '<h4><span class="label label-default">'.
                    $row->avance_pctg.
                '</span></h4>';
            })
            ->addColumn('action', function ($row) use ($model, $trash) {
                return parent::buttonShow($row).($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'ORSE_ID', ! $trash);
            }, false)
            ->rawColumns(['orden_estado', 'avance_pctg', 'action'])
            ->make(true);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrClientes = model_to_array(Cliente::class, 'CLIE_RAZONSOCIAL');
        $arrContrato = model_to_array(ClienteContrato::class, 'CLCO_CODIGO', [['CLIE_ID', isset($model) ? $model->CLIE_ID : 0]]);
        $arrZonas = model_to_array(Zona::class, 'ZONA_DESCRIPCION', [['CLIE_ID', isset($model) ? $model->CLIE_ID : 0]]);
        $arrServicios = model_to_array(Servicio::class, 'SERV_DESCRIPCION');

        $column = expression_concat(['TERC_IDENTIFICACION', 'TERC_NOMBRE'], 'TERCERO', null, ' - ');
        $filters = [['TERC_ACTIVO', true]];
        $arrTerceros = model_to_array(Tercero::class, $column, $filters);

        $arrTiposAnotaciones = getGlobalParameterToArrayCombine('TIPOS_ANOTACIONES', 'SIN DEFINIR');

        return compact('arrClientes', 'arrContrato', 'arrZonas', 'arrServicios', 'arrTerceros', 'arrTiposAnotaciones') + ['route' => $this->route];
    }

    /**
     * Vista para mostrar el modelo
     *
     * @return View
     */
    public function show($id)
    {
        $ordenServicio = OrdenServicio::with([
            'cliente',
            'zona',
            'servicio',
            'responsable',
            'ordenesrecursos',
            'ordenesrecursos.tarifa',
            'ordenesrecursos.recurso',
            'ordenesrecursos.unidadmedida',
            'ordenesplaneaciones',
            'ordenesplaneaciones.tercero',
            'ordenesplaneaciones.proveedor',
        ])->findOrFail($id);

        $clienteId = $ordenServicio->CLIE_ID;
        $contratoId = $ordenServicio->CLCO_ID;
        $servId = $ordenServicio->SERV_ID;
        $zonaId = $ordenServicio->ZONA_ID;

        $arrTarifasRecursos = Tarifa::getTarifas($clienteId, $contratoId, $servId, $zonaId);
        $arrApuntamientos = Apuntamiento::join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('ORDENESSERVICIOS', 'ORDENESSERVICIOS.ORSE_ID', '=', 'ORDENESRECURSOS.ORSE_ID')
            ->join('ZONAS', 'ZONAS.ZONA_ID', '=', 'APUNTAMIENTOS.ZONA_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('RECURSOS', 'RECURSOS.RECU_ID', '=', 'TARIFAS.RECU_ID')
            ->join('UNIDADES_MEDIDA', 'UNIDADES_MEDIDA.UNME_ID', '=', 'TARIFAS.UNME_ID')
            ->leftJoin('TERCEROS', 'TERCEROS.TERC_ID', '=', 'APUNTAMIENTOS.TERC_ID')
            ->leftJoin('PROVEEDORES', 'PROVEEDORES.PROV_ID', '=', 'APUNTAMIENTOS.PROV_ID')
            ->where('ORDENESSERVICIOS.ORSE_ID', $ordenServicio->ORSE_ID)
            ->get();

        $arrPlaneaciones = OrdenPlaneacion::leftJoin('TERCEROS', 'TERCEROS.TERC_ID', '=', 'ORDENESPLANEACIONES.TERC_ID')
            ->leftJoin('PROVEEDORES', 'PROVEEDORES.PROV_ID', '=', 'ORDENESPLANEACIONES.PROV_ID')
            ->where('ORSE_ID', $id)
            ->get();

        $arrTerceros = model_to_array(
            Tercero::class,
            expression_concat(['TERC_IDENTIFICACION', 'TERC_NOMBRE'], 'TERCERO', null, ' - '),
            [['TERC_ACTIVO', true]]
        );
        $arrProveedores = model_to_array(Proveedor::class, 'PROV_NOMBRECOMERCIAL');

        return view($this->vista('show'), compact('ordenServicio', 'arrTarifasRecursos', 'arrApuntamientos', 'arrPlaneaciones', 'arrTerceros', 'arrProveedores') + ['route' => $this->route] + $this->getArrays());
    }

    /**
     * Obtener las reglas comunes para un apuntamiento desde el modelo.
     *
     * @return Validator
     */
    protected function validateRulesCommon()
    {
        $rules = OrdenServicio::rulesCommon();

        return Validator::make(request()->all(), $rules);
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store()
    {
        $groupKey = 'ZONA_ID';
        $zonasIds = request()->get($groupKey, []);

        // Validar que haya al menos un responsable seleccionado
        if (empty($zonasIds)) {
            flash_modal('Debe seleccionar al menos una zona.', 'danger');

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

        foreach ($zonasIds as $id) {
            request()->merge([$groupKey => $id]);
            $result = parent::storeModel(['redirectindex' => false, 'reload' => false]);
            request()->request->remove($groupKey);

            if ($result instanceof \Illuminate\Validation\Validator) {
                $msgError = $result->errors()->all();
                $errores[] = "Zona {$id}: ".implode(', ', $msgError);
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
            flash_alert('Órdenes de Servicio creadas exitosamente ('.$cont.' registros)', 'success');
            if ($cont === 1) {
                return redirect()->route($this->route.'.show', $result->getKey())->send();
            } else {
                return redirect()->route($this->route.'.index')->send();
            }
        }

        // Si no se creó ningún registro
        flash_alert('Algo pasó y no se crearon registros...', 'warning');

        return redirect()->back()->withInput()->send();
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $ordenServicio = OrdenServicio::findOrFail($id);

        return view($this->vista('edit'), compact('ordenServicio') + $this->getArrays($ordenServicio));
    }

    public function buscaOrdenesServicio()
    {
        $clienteId = request()->get('id');

        $data = OrdenServicio::whereActivos($clienteId)
            ->get();

        $data = $data->map(function ($ordenServicio) {
            return [
                'ORSE_ID' => $ordenServicio->ORSE_ID,
                'ORSE_DATOS' => $ordenServicio->ORSE_DATOS,
                'tags' => [
                    'cliente' => $ordenServicio->CLIE_ID,
                    'contrato' => $ordenServicio->CLCO_ID,
                    'zona' => $ordenServicio->ZONA_ID,
                ],
            ];
        })->toArray();

        return response()->json($data);
    }

    /**
     * {@inheritDoc}
     */
    protected function beforeSave($model)
    {
        $actionMethod = request()->route()->getActionMethod();
        $data = request()->all();

        // Solo se ejecuta esta lógica para la acción de actualización
        if ($actionMethod == 'update' && $model->isDirty('SERV_ID')) {

            $tarifaChange = $this->makeTarifaChange($model);
            if ($tarifaChange) {
                $code = 'OS: '.str_pad($model->ORSE_ID, 5, '0', STR_PAD_LEFT).
                    ', CL: '.$model->cliente->CLIE_NOMBRECOMERCIAL.
                    ', CONT: '.(isset($model->contrato) ? $model->contrato->CLCO_CODIGO : 'N.A').
                    ', SRV: '.$model->servicio->SERV_DESCRIPCION.
                    ', ZONA: '.$model->zona->ZONA_DESCRIPCION.
                    ', FECHAS: '.$model->ORSE_FECHASOLICITUD.' - '.$model->ORSE_FECHACUMPLIMIENTO;
                $model->ORSE_DESCRIPCION = $code;

                return $model;
            }

        } else {
            $model = $this->setCode($model);

            return $model;
        }
    }

    /**
     * Asignar un código basado en atributos del modelo
     */
    private function setCode($model)
    {
        if (! $model->exists) {
            $model->ORSE_DESCRIPCION = 'temp';
            $model->save(); // Se debe guardar para obtener ORSE_ID
            $code = 'OS: '.str_pad($model->ORSE_ID, 5, '0', STR_PAD_LEFT).
            ', CL: '.$model->cliente->CLIE_NOMBRECOMERCIAL.
            ', CONT: '.(isset($model->contrato) ? $model->contrato->CLCO_CODIGO : 'N.A').
            ', SRV: '.$model->servicio->SERV_DESCRIPCION.
            ', ZONA: '.$model->zona->ZONA_DESCRIPCION.
            ', FECHAS: '.$model->ORSE_FECHASOLICITUD.
            ' - '.$model->ORSE_FECHACUMPLIMIENTO;

            $model->ORSE_DESCRIPCION = $code;
        }

        return $model;
    }

    /**
     * Recalcula y actualiza los apuntamientos asociados a una orden de servicio tras un cambio en la tarifa.
     *
     * Esta función realiza las siguientes tareas:
     * - Obtiene las tarifas asociadas a la orden de recurso (mediante un join entre las tablas ORDENESRECURSOS y TARIFAS) utilizando el ORSE_ID del modelo.
     * - Para cada registro obtenido, verifica que exista una configuración de tarifa en la tabla Tarifa, comparando los campos:
     *   CARG_ID, RECU_ID, UNME_ID, CLIE_ID, ZONA_ID y SERV_ID (del modelo).
     * - Si al menos una tarifa no está configurada (es decir, no existe coincidencia en Tarifa), se muestra un mensaje de error
     *   mediante flash_modal y se retorna false, evitando continuar el proceso.
     * - Si todas las tarifas están configuradas, se procede a:
     *   - Obtener la nueva tarifa (tarifaNew) para cada tarifa de la orden.
     *   - Actualizar el campo TARI_ID de la orden de recurso correspondiente.
     *   - Recalcular los valores unitarios y totales (empleado, costo y venta) de los apuntamientos asociados, utilizando los valores
     *     de la nueva tarifa.
     *   - Agregar en cada apuntamiento una observación que incluye la fecha y hora del recalculo, indicando el cambio de TARI_ID.
     * - Al finalizar, se muestra un mensaje de éxito mediante flash_modal y se retorna true.
     *
     * @param  mixed  $model  Instancia del modelo de orden de servicio, que debe contener al menos los atributos ORSE_ID y SERV_ID.
     * @return bool Retorna true si el proceso de recalculo y actualización se completa correctamente, o false si existe alguna tarifa sin configurar.
     */
    public function makeTarifaChange($model)
    {
        $tarifasOrden = OrdenRecurso::join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->where('ORSE_ID', $model->ORSE_ID)
            ->get();

        $cont = 0;
        foreach ($tarifasOrden as $tarifaOrden) {
            $tarifaCheck = Tarifa::where('CARG_ID', $tarifaOrden->CARG_ID)
                ->where('RECU_ID', $tarifaOrden->RECU_ID)
                ->where('UNME_ID', $tarifaOrden->UNME_ID)
                ->where('CLIE_ID', $tarifaOrden->CLIE_ID)
                ->where('ZONA_ID', $tarifaOrden->ZONA_ID)
                ->where('SERV_ID', $model->SERV_ID)
                ->count();

            if ($tarifaCheck == 0) {
                $cont++;
            }
        }

        if ($cont > 0) {
            flash_modal('No se pueden recalcular los apuntamientos porque hay al menos una tarifa sin configurar.', 'danger');

            return false;
        } else {
            foreach ($tarifasOrden as $tarifaOrden) {
                $tarifaNew = Tarifa::where('CARG_ID', $tarifaOrden->CARG_ID)
                    ->where('RECU_ID', $tarifaOrden->RECU_ID)
                    ->where('UNME_ID', $tarifaOrden->UNME_ID)
                    ->where('CLIE_ID', $tarifaOrden->CLIE_ID)
                    ->where('ZONA_ID', $tarifaOrden->ZONA_ID)
                    ->where('SERV_ID', $model->SERV_ID)
                    ->first();

                $ordenRecurso = OrdenRecurso::findOrFail($tarifaOrden->ORRE_ID)
                    ->update(['TARI_ID' => $tarifaNew->TARI_ID]);
                $apuntamientos = Apuntamiento::where('ORRE_ID', $tarifaOrden->ORRE_ID)
                    ->whereNull('PRFA_ID')
                    ->get();
                $test = 0;
                foreach ($apuntamientos as $apunt) {
                    $valorProveedor = round((int) $tarifaNew->TARI_VALORPROVEEDOR, 0);
                    $valorEmpleado = round((int) $tarifaNew->TARI_VALOREMPLEADO, 0);
                    $valorEmpleadoDef = ($apunt->APUN_ESPROVEEDOR) ? $valorProveedor : $valorEmpleado;
                    $valorCosto = round((int) $tarifaNew->TARI_VALORCOSTO, 0);
                    $valorVenta = round((int) $tarifaNew->TARI_VALORVENTA, 0);

                    $apunt->APUN_VALORUNIEMPLEADO = $valorEmpleadoDef;
                    $apunt->APUN_VALORUNICOSTO = $valorCosto;
                    $apunt->APUN_VALORUNIVENTA = $valorVenta;

                    if (isset($apunt->TATE_ID)) {
                        $apunt->APUN_VALOREMPLEADO = $apunt->tarifatercero->TATE_VALORTOTAL;
                    } else {
                        $apunt->APUN_VALOREMPLEADO = round((float) $apunt->APUN_CANTIDAD * $valorEmpleadoDef, 0);
                    }
                    $apunt->APUN_VALORCOSTO = round((float) $apunt->APUN_CANTIDAD * $valorCosto, 0);
                    $apunt->APUN_VALORVENTA = round((float) $apunt->APUN_CANTIDAD * $valorVenta, 0);
                    $apunt->APUN_OBSERVACIONES .= ' '.Carbon::now()->toDateTimeString().' Recalculado por actualización de servicio: TARI_ID de '.$tarifaOrden->TARI_ID.' a '.$tarifaNew->TARI_ID;
                    $apunt->save();
                    $test++;
                }
            }
            flash_modal('Se han recalculado todos los apuntamientos asociados a esta O.S, por favor asegúrese que todo está correcto.', 'success');

            return true;
        }
    }

    /**
     * Al finalizar creación o actualización, redirige a la vista.
     *
     * @param  Model  $model
     * @return Response
     */
    protected function redirect($model, $route = null)
    {
        if (in_array(current_route_action(), ['store', 'update'])) {
            return redirect()->route($this->route.'.show', $model->getKey())->send();
        }

        return redirect()->route($this->route.'.index')->send();
    }
}
