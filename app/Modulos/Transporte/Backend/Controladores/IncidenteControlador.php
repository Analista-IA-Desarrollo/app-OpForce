<?php

namespace App\Modulos\Transporte\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Transporte\Backend\Modelos\Incidente;
use App\Modulos\Transporte\Backend\Modelos\Vehiculo;
use Yajra\DataTables\Facades\DataTables;

class IncidenteControlador extends Controller
{
    protected $route = 'cnfg-parametrizaciones.incidentes';

    protected $vista = 'transporte::incidentes';

    protected $class = Incidente::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Incidente::select([
            'INCI_ID',
            'TERCEROS.TERC_NOMBRE as TERC_NOMBRE',
            'VEHICULOS.VEHI_PLACA as VEHI_PLACA',
            'INCI_TIPO',
            'INCI_GRAVEDAD',
            'INCI_LUGAR',
            'INCI_REFERENCIA',
            'INCI_DESCRIPCION',
            'INCI_FECHA',
            'INCI_HORA',
            'INCI_CREADOPOR',
            'INCI_FECHACREADO',
            'INCI_MODIFICADOPOR',
            'INCI_FECHAMODIFICADO',

        ])->join('VEHICULOS', 'INCIDENTES.VEHI_ID', '=', 'VEHICULOS.VEHI_ID')
            ->join('TERCEROS', 'INCIDENTES.TERC_ID', '=', 'TERCEROS.TERC_ID');

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)

            ->filterColumn('VEHI_PLACA', function ($query, $keyword) {// se agrego estos filtros

                $query->whereRaw(
                    'UPPER("VEHICULOS"."VEHI_PLACA") LIKE UPPER(?)',
                    ["%{$keyword}%"]
                );
            })
            ->filterColumn('TERC_NOMBRE', function ($query, $keyword) {

                $query->whereRaw(
                    'UPPER("TERCEROS"."TERC_NOMBRE") LIKE UPPER(?)',
                    ["%{$keyword}%"]
                );
            })

            ->filterColumn('INCI_DESCRIPCION', function ($query, $keyword) {

                $query->whereRaw(
                    'UPPER("INCIDENTES"."INCI_DESCRIPCION") LIKE UPPER(?)',
                    ["%{$keyword}%"]
                );
            })
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'INCI_ID', ! $trash);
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
        $arrTipoIncidentes = [
            'ATROPELLO' => 'ATROPELLO',
            'CHOQUE' => 'CHOQUE',
            'COLISION' => 'COLISION',
            'DAÑO MECANICO' => 'DAÑO MECANICO',
            'FALLA DE FRENOS' => 'FALLA DE FRENOS',
            'PINCHAZO' => 'PINCHAZO',
            'VOLCAMIENTO' => 'VOLCAMIENTO',
            'INCENDIO' => 'INCENDIO',
            'DAÑO A TERCEROS' => 'DAÑO A TERCEROS',
            'LESION A PASAJERO' => 'LESION A PASAJERO',
            'HURTO' => 'HURTO',
            'OTRO' => 'OTRO',
        ];

        $arrGravedad = [

            'LEVE' => 'LEVE',
            'MEDIA' => 'MEDIA',
            'ALTA' => 'ALTA',
        ];
        // $arrTipoIncidentes = getGlobalParameterToArrayCombine('TIPOS_INCIDENTES', null);
        $arrVehiculos = model_to_array(Vehiculo::class, 'VEHI_PLACA');
        $arrConductores = model_to_array(Tercero::class, 'TERC_NOMBRE');
        // $arrGravedad = getGlobalParameterToArrayCombine('GRAVEDAD_INCIDENTE', null);

        return compact('arrTipoIncidentes', 'arrVehiculos', 'arrConductores', 'arrGravedad') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $incidente = Incidente::findOrFail($id);

        return view($this->vista('edit'), compact('incidente') + $this->getArrays());
    }
}
