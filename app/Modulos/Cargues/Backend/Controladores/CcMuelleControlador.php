<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcMuelle;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use Yajra\DataTables\Facades\DataTables;

class CcMuelleControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.muelles';

    protected $vista = 'cargues::muelles';

    protected $class = CcMuelle::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = CcMuelle::select([
            'MUEL_ID',
            'MUEL_CODIGO',
            'MUEL_NOMBRE',
            'PLNT_ID',
            'MUEL_ESTADO',
            'MUEL_CREADOPOR',
            'MUEL_FECHACREADO',
            'MUEL_MODIFICADOPOR',
            'MUEL_FECHAMODIFICADO',

        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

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
                        $this->buttonDelete($row, 'MUEL_NOMBRE', ! $trash);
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
        $arrPlantas = CcPlanta::where('PLNT_ESTADO', 'ACTIVO')
            ->when(PlantaAccessServicio::plantaIdsPermitidos(), function ($q, $ids) {
                $q->whereIn('PLNT_ID', $ids);
            })
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        return compact('arrPlantas') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $muelle = CcMuelle::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($muelle->PLNT_ID), 403, 'No tienes permiso para ver/editar esta planta.');

        return view($this->vista('edit'), compact('muelle') + $this->getArrays());
    }

    public function store()
    {
        abort_unless(PlantaAccessServicio::puedeVerPlanta(request()->input('PLNT_ID')), 403, 'No tienes permiso para crear registros en esa planta.');

        return parent::store();
    }

    public function update($id)
    {
        $muelle = CcMuelle::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($muelle->PLNT_ID), 403, 'No tienes permiso para editar esta planta.');
        abort_unless(PlantaAccessServicio::puedeVerPlanta(request()->input('PLNT_ID')), 403, 'No tienes permiso para mover este registro a esa planta.');

        return parent::update($id);
    }

    public function destroy($id)
    {
        $muelle = CcMuelle::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($muelle->PLNT_ID), 403, 'No tienes permiso para eliminar este registro.');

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
