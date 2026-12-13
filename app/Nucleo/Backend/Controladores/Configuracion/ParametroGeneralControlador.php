<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\ParametroGeneral;
use Yajra\DataTables\Facades\DataTables;

class ParametroGeneralControlador extends Controller
{
    protected $route = 'app.parametrosgenerales';

    protected $vista = 'nucleo::configuracion.parametros-generales';

    protected $class = ParametroGeneral::class;

    public function __construct()
    {
        // parent::__construct();
        $this->middleware('auth');
        $this->middleware('permission:app-parametrosgenerales');
        $this->enableButtons = ['create', 'edit', 'delete', 'restore'];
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

        $query = ParametroGeneral::select([
            'PAGE_ID',
            'PAGE_DESCRIPCION',
            'PAGE_VALOR',
            'PAGE_OBSERVACIONES',
            \DB::raw('CASE WHEN "PAGE_MODIFICADOPOR" IS NULL THEN "PAGE_CREADOPOR" ELSE "PAGE_MODIFICADOPOR" END AS usuario'),
            'PAGE_FECHAMODIFICADO',
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'PAGE_DESCRIPCION', ! $trash);
            }, false)
            ->filterColumn('usuario', function ($query, $keyword) {
                $keyword = '%'.$keyword.'%';
                $sql = 'UPPER("PAGE_CREADOPOR") like UPPER(?) or UPPER("PAGE_MODIFICADOPOR") like UPPER(?)';
                $query->whereRaw($sql, [$keyword, $keyword]);
            })
            ->make(true);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        return ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $parametrogeneral = ParametroGeneral::findOrFail($id);

        return view($this->vista('edit'), compact('parametrogeneral') + $this->getArrays());
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        parent::destroyModel($id, ['afterSave' => true]);
    }

    /**
     * Cuando se modifica un parámetro se debe olvidar su valor en caché
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function afterSave($model, $data)
    {
        $cacheKey = 'gparam_'.$model->PAGE_DESCRIPCION;
        cache()->forget($cacheKey);

        return $model;
    }

    /**
     * Cuando se elimina un parámetro se debe olvidar su valor en caché
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function preDestroy($model)
    {
        return $this->afterSave($model, $data);
    }

    /**
     * Cuando se restaura un parámetro se debe olvidar su valor en caché
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function preRestore($model)
    {
        return $this->afterSave($model, $data);
    }
}
