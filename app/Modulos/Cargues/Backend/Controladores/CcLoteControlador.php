<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Modulos\Cargues\Backend\Modelos\CcCargueAuxiliar;
use App\Modulos\Cargues\Backend\Modelos\CcCargueProducto;
use App\Modulos\Cargues\Backend\Modelos\CcLote;
use App\Modulos\Cargues\Backend\Modelos\CcMuelle;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Yajra\DataTables\Facades\DataTables;

class CcLoteControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.lotes';

    protected $vista = 'cargues::lotes';

    protected $class = CcLote::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $arrCarguesProductos = CcCargueProducto::get()
            ->mapWithKeys(function ($cargueProducto) {
                return [
                    $cargueProducto->CPRO_ID => 'Cargue #'.$cargueProducto->CARG_ID,
                ];
            })
            ->toArray();
        $arrCarguePorCargueProducto = CcCargueProducto::get()
            ->mapWithKeys(function ($cargueProducto) {
                return [
                    $cargueProducto->CPRO_ID => $cargueProducto->CARG_ID,
                ];
            })
            ->toArray();

        $arrAuxiliaresPorCargue = CcCargueAuxiliar::query()
            ->where('CAUX_ESTADO', 'ACTIVO')
            ->get([
                'CARG_ID',
                'TERC_ID',
            ])
            ->groupBy('CARG_ID');

        $arrTerceros = Tercero::getArrSelect();

        $arrAuxiliaresPorCargue = $arrAuxiliaresPorCargue
            ->map(function ($asignaciones) use ($arrTerceros) {
                return $asignaciones
                    ->map(function ($asignacion) use ($arrTerceros) {

                        $nombre = $arrTerceros[$asignacion->TERC_ID]
                            ?? $asignacion->TERC_ID;

                        // Mostrar el nombre sin la identificación.
                        $nombre = preg_replace('/^\d+\s+/', '', $nombre);

                        return trim($nombre);
                    })
                    ->unique()
                    ->values()
                    ->implode(', ');
            })
            ->toArray();

        $query = CcLote::select([
            'LOTE_ID',
            'CPRO_ID',
            'LOTE_NUMERO',
            'LOTE_CANTIDAD',
            'LOTE_DESCRIPCION',
            'LOTE_CREADOPOR',
            'LOTE_FECHACREADO',
            'LOTE_MODIFICADOPOR',
            'LOTE_FECHAMODIFICADO',

        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        PlantaAccessServicio::aplicarEnQueryPorCargueProducto($query);

        return DataTables::eloquent($query)

         // Mostrar ID del cargue-producto
            ->editColumn('CPRO_ID', function ($row) use ($arrCarguesProductos) {
                return $arrCarguesProductos[$row->CPRO_ID] ?? $row->CPRO_ID;
            })

            ->addColumn('AUXILIARES', function ($row) use (
                $arrCarguePorCargueProducto,
                $arrAuxiliaresPorCargue
            ) {
                $cargueId = $arrCarguePorCargueProducto[$row->CPRO_ID] ?? null;

                if (! $cargueId) {
                    return 'Sin auxiliares';
                }

                return $arrAuxiliaresPorCargue[$cargueId] ?? 'Sin auxiliares';
            })
            ->addColumn('action', function ($row) use ($model, $trash) {

                return ($trash
                    ? parent::buttonRestore($row, $model)
                    : parent::buttonEdit($row))
                    .$this->buttonDelete($row, 'LOTE_ID', ! $trash);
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
        $arrCarguesProductos = CcCargueProducto::query()
            ->when(PlantaAccessServicio::plantaIdsPermitidos(), function ($q, $ids) {
                $muelleIds = CcMuelle::whereIn('PLNT_ID', $ids)->pluck('MUEL_ID');
                $cargIds = CcCargue::whereIn('MUEL_ID', $muelleIds)->pluck('CARG_ID');
                $q->whereIn('CARG_ID', $cargIds);
            })
            ->get()
            ->mapWithKeys(function ($cargueProducto) {
                return [
                    $cargueProducto->CPRO_ID => 'Cargue #'.$cargueProducto->CARG_ID,
                ];
            })
            ->toArray();

        return compact('arrCarguesProductos')
            + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $lote = CcLote::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerCargueProducto($lote->CPRO_ID), 403, 'No tienes permiso para ver/editar este registro.');

        return view($this->vista('edit'), compact('lote') + $this->getArrays());
    }

    public function store()
    {
        abort_unless(PlantaAccessServicio::puedeVerCargueProducto(request()->input('CPRO_ID')), 403, 'No tienes permiso para crear registros en ese cargue.');

        return parent::store();
    }

    public function update($id)
    {
        $lote = CcLote::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerCargueProducto($lote->CPRO_ID), 403, 'No tienes permiso para editar este registro.');
        abort_unless(PlantaAccessServicio::puedeVerCargueProducto(request()->input('CPRO_ID')), 403, 'No tienes permiso para mover este registro.');

        return parent::update($id);
    }

    public function destroy($id)
    {
        $lote = CcLote::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerCargueProducto($lote->CPRO_ID), 403, 'No tienes permiso para eliminar este registro.');

        return parent::destroy($id);
    }

    // Auditoría 2026-12: forceDelete (papelera) y restore tampoco comprobaban la planta.
    protected function preDestroy($model)
    {
        abort_unless(PlantaAccessServicio::puedeVerCargueProducto($model->CPRO_ID), 403, 'No tienes permiso para eliminar este registro.');

        return $model;
    }

    protected function preRestore($model)
    {
        abort_unless(PlantaAccessServicio::puedeVerCargueProducto($model->CPRO_ID), 403, 'No tienes permiso para restaurar este registro.');

        return $model;
    }
}
