<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcTerceroPlanta;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Yajra\DataTables\Facades\DataTables;

class CcTerceroPlantaControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.terceros-plantas';

    protected $vista = 'cargues::terceros-plantas';

    protected $class = CcTerceroPlanta::class;

    /**
     * Retorna json para DataTable.
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;

        $model = new $this->class;

        $arrTerceros = Tercero::getArrSelect();

        $arrPlantas = CcPlanta::where('PLNT_ESTADO', 'ACTIVO')
            ->orderBy('PLNT_NOMBRE')
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        $query = CcTerceroPlanta::select([
            'CTP_ID',
            'TERC_ID',
            'PLNT_ID',
            'CTP_TIPO_PERSONAL',
            'CTP_ESTADO',
            'CTP_OBSERVACIONES',
            'CTPL_CREADOPOR',
            'CTPL_FECHACREADO',
            'CTPL_MODIFICADOPOR',
            'CTPL_FECHAMODIFICADO',
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        PlantaAccessServicio::aplicarEnQuery($query);

        return DataTables::eloquent($query)

            ->editColumn('TERC_ID', function ($row) use ($arrTerceros) {
                return $arrTerceros[$row->TERC_ID] ?? $row->TERC_ID;
            })

            ->editColumn('PLNT_ID', function ($row) use ($arrPlantas) {
                return $arrPlantas[$row->PLNT_ID] ?? $row->PLNT_ID;
            })

            ->editColumn('CTP_TIPO_PERSONAL', function ($row) {
                return $row->CTP_TIPO_PERSONAL === 'ADMINISTRATIVO'
                    ? 'Supervisor'
                    : 'Auxiliar';
            })

            // --- Filtros de columna ---

            ->filterColumn('TERC_ID', function ($query, $keyword) use ($arrTerceros) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrTerceros, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('TERC_ID', $ids);
            })

            ->filterColumn('PLNT_ID', function ($query, $keyword) use ($arrPlantas) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrPlantas, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('PLNT_ID', $ids);
            })

            ->filterColumn('CTP_TIPO_PERSONAL', function ($query, $keyword) {
                $keyword = mb_strtolower(trim($keyword));
                if (str_starts_with($keyword, 'sup')) {
                    $query->where('CTP_TIPO_PERSONAL', 'ADMINISTRATIVO');
                } elseif (str_starts_with($keyword, 'aux')) {
                    $query->where('CTP_TIPO_PERSONAL', '!=', 'ADMINISTRATIVO');
                } else {
                    $query->where('CTP_TIPO_PERSONAL', 'ilike', "%{$keyword}%");
                }
            })

            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash
                    ? parent::buttonRestore($row, $model)
                    : parent::buttonEdit($row)
                )
                .$this->buttonDelete($row, 'CTP_ID', ! $trash);
            }, false)

            ->make(true);
    }

    /**
     * Construye arrays para los selects.
     */
    protected function getArrays($model = null)
    {
        $arrTerceros = Tercero::onlyActive()
            ->orderBy('TERC_NOMBRE')
            ->get()
            ->mapWithKeys(function ($tercero) {
                return [
                    $tercero->TERC_ID => $tercero->TERC_IDENTIFICACION.' - '.$tercero->TERC_NOMBRE,
                ];
            })
            ->toArray();

        $arrPlantas = CcPlanta::where('PLNT_ESTADO', 'ACTIVO')
            ->orderBy('PLNT_NOMBRE')
            ->when(PlantaAccessServicio::plantaIdsPermitidos(), function ($q, $ids) {
                $q->whereIn('PLNT_ID', $ids);
            })
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        return compact(
            'arrTerceros',
            'arrPlantas'
        ) + [
            'route' => $this->route,
        ];
    }

    /**
     * Muestra el formulario para editar un registro.
     */
    public function edit($id)
    {
        $terceroPlanta = CcTerceroPlanta::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($terceroPlanta->PLNT_ID), 403, 'No tienes permiso para ver/editar esta planta.');

        return view($this->vista('edit'),
            compact('terceroPlanta') + $this->getArrays()
        );
    }

    public function store()
    {
        abort_unless(PlantaAccessServicio::puedeVerPlanta(request()->input('PLNT_ID')), 403, 'No tienes permiso para crear registros en esa planta.');

        return parent::store();
    }

    public function update($id)
    {
        $terceroPlanta = CcTerceroPlanta::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($terceroPlanta->PLNT_ID), 403, 'No tienes permiso para editar esta planta.');
        abort_unless(PlantaAccessServicio::puedeVerPlanta(request()->input('PLNT_ID')), 403, 'No tienes permiso para mover este registro a esa planta.');

        return parent::update($id);
    }

    public function destroy($id)
    {
        $terceroPlanta = CcTerceroPlanta::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($terceroPlanta->PLNT_ID), 403, 'No tienes permiso para eliminar este registro.');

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
