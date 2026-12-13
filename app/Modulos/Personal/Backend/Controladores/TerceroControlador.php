<?php

namespace App\Modulos\Personal\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Cargo;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\UnidadNegocio;
use Yajra\DataTables\Facades\DataTables;

class TerceroControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.terceros';

    protected $vista = 'personal::terceros';

    protected $class = Tercero::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Tercero::with(['jefe'])
            ->join('CARGOS as c', 'c.CARG_ID', '=', 'TERCEROS.CARG_ID')
            ->leftJoin('UNIDADESNEGOCIOS as un', 'un.UNNE_ID', '=', 'TERCEROS.UNNE_ID')
            ->select([
                'TERC_ID',
                'TERC_IDENTIFICACION',
                'TERC_NOMBRE',
                'c.CARG_DESCRIPCION',
                'JEFE_ID',
                'un.UNNE_DESCRIPCION',
                'TERC_ACTIVO',
                'TERC_CREADOPOR',
                'TERC_FECHACREADO',
                'TERC_MODIFICADOPOR',
                'TERC_FECHAMODIFICADO',
            ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('jefe.nombre_completo', function ($row) {
                return $row->jefe ? $row->jefe->nombre_completo : '';
            })
            ->addColumn('TERC_ACTIVO', function ($row) {
                return $row->TERC_ACTIVO ? 'ACTIVO' : 'INACTIVO';
            })
            ->filterColumn('TERC_ACTIVO', function ($query, $keyword) {
                $keyword = strtolower(trim($keyword));
                $status = ! str_starts_with($keyword, 'i'); // true si NO empieza con 'i'
                $query->where('TERC_ACTIVO', $status);
            })
            ->orderColumn('TERC_ACTIVO', '"TERC_ACTIVO" $1')
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'TERC_IDENTIFICACION', ! $trash);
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
        $arrCargos = model_to_array(Cargo::class, 'CARG_DESCRIPCION');
        $arrUnidadesNegocios = model_to_array(UnidadNegocio::class, 'UNNE_DESCRIPCION');

        $primaryKey = 'TERC_ID';
        $columnName = 'TERC_NOMBRECOMPLETO';
        $sqlConcatNombreCompleto = expression_concat(array_merge(Tercero::COL_NOMBRE_COMPLETO, ['CARG_DESCRIPCION']), $columnName);
        // Se crea un array con los jefes activos
        $arrJefes = Tercero::join('CARGOS', 'CARGOS.CARG_ID', '=', 'TERCEROS.CARG_ID')
            ->where('CARG_MANEJAPERSONAL', true)
            ->orderBy('TERCEROS.'.$primaryKey)
            ->select(['TERCEROS.'.$primaryKey, $sqlConcatNombreCompleto])
            ->get();
        $arrJefes = model_to_array($arrJefes, $columnName, $primaryKey);

        return compact('arrCargos', 'arrJefes', 'arrUnidadesNegocios') + ['route' => $this->route];
    }

    /**
     * Funcion para sobrecarga y realizar funciones adicionales antes de crear o modificar el modelo.
     * Ej: Procesar archivos.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function beforeSave($model)
    {
        $model->email = request()->get('email');

        return $model;
    }
}
