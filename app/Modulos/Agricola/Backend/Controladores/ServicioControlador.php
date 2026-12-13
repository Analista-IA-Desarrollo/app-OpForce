<?php

namespace App\Modulos\Agricola\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Agricola\Backend\Modelos\Servicio;
use App\Nucleo\Backend\Modelos\UnidadNegocio;
use Yajra\DataTables\Facades\DataTables;

class ServicioControlador extends Controller
{
    protected $route = 'cnfg-parametrizaciones.servicios';

    protected $vista = 'agricola::servicios';

    protected $class = Servicio::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Servicio::join('UNIDADESNEGOCIOS', 'UNIDADESNEGOCIOS.UNNE_ID', '=', 'SERVICIOS.UNNE_ID')
            ->select([
                'SERV_ID',
                'UNIDADESNEGOCIOS.UNNE_DESCRIPCION',
                'SERV_DESCRIPCION',
                'SERV_NOMBRECORTO',
                'SERV_COLOR',
                'SERV_OBSERVACIONES',
                'SERV_CREADOPOR',
                'SERV_FECHACREADO',
                'SERV_MODIFICADOPOR',
                'SERV_FECHAMODIFICADO',
            ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'SERV_DESCRIPCION', ! $trash);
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
        $arrUnidadesNegocios = model_to_array(UnidadNegocio::class, 'UNNE_DESCRIPCION');

        return compact('arrUnidadesNegocios') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $servicio = Servicio::findOrFail($id);

        return view($this->vista('edit'), compact('servicio') + $this->getArrays());
    }
}
