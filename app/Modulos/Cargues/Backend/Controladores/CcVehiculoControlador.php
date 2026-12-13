<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcVehiculo;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use Yajra\DataTables\Facades\DataTables;

class CcVehiculoControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.vehiculos';

    protected $vista = 'cargues::vehiculos';

    protected $class = CcVehiculo::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = CcVehiculo::select([
            'VEHI_ID',
            'VEHI_TIPO',
            'VEHI_PLACA',
            'VEHI_DESCRIPCION',
            'PLNT_ID',
            'VEHI_OBSERVACIONES',
            'VEHI_CREADOPOR',
            'VEHI_FECHACREADO',
            'VEHI_MODIFICADOPOR',
            'VEHI_FECHAMODIFICADO',

        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        // Restringe el listado a la(s) planta(s) del usuario, si su rol tiene una asignada.
        PlantaAccessServicio::aplicarEnQuery($query);

        $arrPlantas = CcPlanta::pluck('PLNT_NOMBRE', 'PLNT_ID')->toArray();

        return DataTables::eloquent($query)
            ->addColumn('PLANTA', function ($row) use ($arrPlantas) {
                return $arrPlantas[$row->PLNT_ID] ?? 'Sin planta';
            })
            ->filterColumn('PLANTA', function ($query, $keyword) use ($arrPlantas) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrPlantas, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('PLNT_ID', $ids);
            })
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'VEHI_DESCRIPCION', ! $trash);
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
        $arrTipos = [
            'TRACTOMULA' => 'TRACTOMULA',
            'SENCILLO' => 'SENCILLO',
        ];

        $arrPlantas = CcPlanta::where('PLNT_ESTADO', 'ACTIVO')
            ->when(PlantaAccessServicio::plantaIdsPermitidos(), function ($q, $ids) {
                $q->whereIn('PLNT_ID', $ids);
            })
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        return compact('arrTipos', 'arrPlantas') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $vehiculo = CcVehiculo::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($vehiculo->PLNT_ID), 403, 'No tienes permiso para ver/editar esta planta.');

        return view($this->vista('edit'), compact('vehiculo') + $this->getArrays());
    }

    /**
     * Guarda el registro validando que la planta elegida esté permitida.
     *
     * @return Response
     */
    public function store()
    {
        abort_unless(PlantaAccessServicio::puedeVerPlanta(request()->input('PLNT_ID')), 403, 'No tienes permiso para crear registros en esa planta.');

        return parent::store();
    }

    /**
     * Actualiza validando que la planta actual y la nueva estén permitidas.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        $vehiculo = CcVehiculo::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($vehiculo->PLNT_ID), 403, 'No tienes permiso para editar esta planta.');
        abort_unless(PlantaAccessServicio::puedeVerPlanta(request()->input('PLNT_ID')), 403, 'No tienes permiso para mover este registro a esa planta.');

        return parent::update($id);
    }

    /**
     * Elimina validando que el registro pertenezca a una planta permitida.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        $vehiculo = CcVehiculo::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($vehiculo->PLNT_ID), 403, 'No tienes permiso para eliminar este registro.');

        return parent::destroy($id);
    }

    // Auditoría 2026-12: forceDelete (papelera) y restore tampoco comprobaban la planta.
    protected function preDestroy($model)
    {
        abort_unless(PlantaAccessServicio::puedeVerPlanta($model->PLNT_ID), 403, 'No tienes permiso para eliminar este registro.');

        return $model;
    }

    protected function preRestore($model)
    {
        abort_unless(PlantaAccessServicio::puedeVerPlanta($model->PLNT_ID), 403, 'No tienes permiso para restaurar este registro.');

        return $model;
    }
}
