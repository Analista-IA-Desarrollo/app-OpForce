<?php

namespace App\Modulos\Transporte\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Transporte\Backend\Modelos\Tanqueo;
use App\Modulos\Transporte\Backend\Modelos\Vehiculo; // importar Vehiculo porque se esta utilizando una llava foranea
use Yajra\DataTables\Facades\DataTables;

class TanqueoControlador extends Controller
{
    protected $route = 'cnfg-parametrizaciones.tanqueos';

    protected $vista = 'transporte::tanqueos';

    protected $class = Tanqueo::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Tanqueo::select([
            'TANQ_ID',
            'VEHICULOS.VEHI_PLACA',
            'TANQ_FECHAHORA',
            'TANQ_KMACTUAL',
            'TANQ_KMANTERIOR',
            'TANQ_VALOR',
            'TANQ_GALONES',
            'TANQ_GALONESPROMEDIO',
            'TANQ_OBSERVACIONES',
            'TANQ_CREADOPOR',
            'TANQ_FECHACREADO',
            'TANQ_MODIFICADOPOR',
            'TANQ_FECHAMODIFICADO',
        ])->join('VEHICULOS', 'VEHICULOS.VEHI_ID', '=', 'TANQUEOS.VEHI_ID');

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        $user = \Auth::guard('web')->user();
        $hasRoleEmpl = $user->hasRole(['empleado']);
        if ($hasRoleEmpl) {
            $query = $query->where('TANQ_CREADOPOR', $user->username);
        }

        return DataTables::eloquent($query)
            ->filterColumn('VEHI_PLACA', function ($query, $keyword) {

                $query->whereRaw(
                    'UPPER("VEHICULOS"."VEHI_PLACA") LIKE UPPER(?)',
                    ["%{$keyword}%"]
                );
            })
           // ->rawColumns(['VEHICULOS.VEHI_DESCRIPCION'])

            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'TANQ_ID', ! $trash);
            }, false)
            ->make(true);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrVehiculos = model_to_array(Vehiculo::class, 'VEHI_PLACA');

        return compact('arrVehiculos') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $tanqueo = Tanqueo::findOrFail($id);

        return view($this->vista('edit'), compact('tanqueo') + $this->getArrays());
    }

    /**
     * {@inheritDoc}
     */
    protected function beforeSave($model)
    {
        $model = $this->setGalonesPromedio($model);

        return $model;
    }

    /**
     * Calcula los galones promedio basado en los datos entrantes e históricos
     */
    private function setGalonesPromedio($model)
    {
        $vehiculo = $model->VEHI_ID;
        $kmActual = (int) $model->TANQ_KMACTUAL;
        $galones = (int) $model->TANQ_GALONES;

        $ultimoTanqueo = Tanqueo::where('VEHI_ID', $vehiculo)
            ->orderBy('TANQ_ID', 'DESC')
            ->first();

        if (! $ultimoTanqueo) {
            $model->TANQ_KMANTERIOR = 0;
            $model->TANQ_GALONESPROMEDIO = 0;

            return $model;
        }

        $kmAnterior = (int) $ultimoTanqueo->TANQ_KMACTUAL;

        $galonPromedio = $galones > 0
            ? round(($kmActual - $kmAnterior) / $galones, 2)
            : 0;

        $model->TANQ_GALONESPROMEDIO = $galonPromedio;
        $model->TANQ_KMANTERIOR = $kmAnterior;

        return $model;

    }
}
