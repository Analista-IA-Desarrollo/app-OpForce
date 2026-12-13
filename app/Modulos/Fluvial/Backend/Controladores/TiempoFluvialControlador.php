<?php

namespace App\Modulos\Fluvial\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvial;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvialIndisponibilidad;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;

class TiempoFluvialControlador extends Controller
{
    protected $route = 'gestion-operativa.tiemposfluviales';

    protected $vista = 'fluvial::viajes';

    protected $class = TiempoFluvial::class;

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        return view($this->vista('index'), ['route' => $this->route, 'trash' => $trash]);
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

        $query = TiempoFluvial::join('EMPLEADORES', 'EMPLEADORES.EMPL_ID', '=', 'TIEMPOS_FLUVIALES.EMPL_ID')
            ->select([
                'TIFL_ID',
                'EMPLEADORES.EMPL_NOMBRECOMERCIAL',
                'TIFL_FECHA_INICIO',
                'TIFL_EMBARCACION',
                'TIFL_RUTA',
                'TIFL_PERSONAS',
                'TIFL_SEMOVIENTES',
                'TIFL_MOTOS',
                'TIFL_REMESAS',
                'TIFL_AGRICOLAS',
                'TIFL_CONSTRUCCION',
                'TIFL_METRICA_ACTUAL',
                'TIFL_CREADOPOR',
                'TIFL_FECHACREADO',
                'TIFL_MODIFICADOPOR',
                'TIFL_FECHAMODIFICADO',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'TIFL_ID', ! $trash);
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
        $bultoPesoKg = getGlobalParameter('FLUVIAL_BULTO_PESO_KG', 25);
        $bultoPesoConstKg = getGlobalParameter('FLUVIAL_BULTO_CONST_PESO_KG', 50);

        return compact('bultoPesoKg', 'bultoPesoConstKg') + ['route' => $this->route];
    }

    /**
     * Obtiene los datos recibidos por request, convierte a mayúsculas y elimina los input vacíos
     *
     * @return array
     */
    protected function getRequest($opts = [])
    {
        $data = parent::getRequest($opts);
        $isIndisp = filter_var($data['TIFL_INDISPONIBILIDAD'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($isIndisp) {
            $this->class = TiempoFluvialIndisponibilidad::class;
        } else {
            $bultoPesoKg = getGlobalParameter('FLUVIAL_BULTO_PESO_KG', 25);
            $bultoPesoConstKg = getGlobalParameter('FLUVIAL_BULTO_CONST_PESO_KG', 50);

            $data['EMPL_ID'] = 1;
            $data['TIFL_REMESAS'] *= $bultoPesoKg;
            $data['TIFL_AGRICOLAS'] *= $bultoPesoKg;
            $data['TIFL_CONSTRUCCION'] *= $bultoPesoConstKg;
            $data['TIFL_METRICA_ANTERIOR'] = TiempoFluvial::metricaLast($data['TIFL_EMBARCACION']);
        }

        return $data;
    }

    /**
     * Guardar documento en TIFL_MTTO_DOCUMENTO.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function beforeSave($model)
    {
        $field = 'TIFL_MTTO_DOCUMENTO';
        if ($file = $model->$field) {
            $path = storage_path('app/TiempoFluvial/Mtto/');
            $filename = 'Mtto_'.$model->TIFL_ID.'_'.$model->TIFL_FECHA_INICIO->format('Ymd').'.'.$file->getClientOriginalExtension();
            $file->move($path, $filename);
            $model->$field = $filename;
        }

        return $model;
    }

    /**
     * Verifica si la petición fue por ajax y retorna el resultado
     *
     * @param  int  $id
     * @param  array  $relations
     * @return Response
     */
    protected function return($data, $reload = false, $includeModel = true)
    {
        return parent::return($data, $reload, $includeModel);
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $tiempoFluvial = TiempoFluvial::findOrFail($id);

        return view($this->vista('edit'), compact('tiempoFluvial') + $this->getArrays());
    }

    public function readData($dateIni)
    {
        // Auditoría 2026-12: fecha inválida → 422 en vez de 500.
        try {
            $dateIni = $dateIni === 'active' ? Carbon::now() : Carbon::parse($dateIni);
        } catch (\Throwable $e) {
            abort(422, 'Fecha inválida.');
        }
        $day = $dateIni->clone()->startOfDay();

        $data['fluvial'] = TiempoFluvial::join('EMPLEADORES', 'EMPLEADORES.EMPL_ID', '=', 'TIEMPOS_FLUVIALES.EMPL_ID')
            ->select([
                'TIFL_ID',
                'EMPLEADORES.EMPL_NOMBRECOMERCIAL',
                'TIFL_FECHA_INICIO',
                'TIFL_EMBARCACION',
                'TIFL_RUTA',
                'TIFL_PERSONAS',
                'TIFL_SEMOVIENTES',
                'TIFL_MOTOS',
                'TIFL_REMESAS',
                'TIFL_AGRICOLAS',
                'TIFL_CONSTRUCCION',
                'TIFL_METRICA_ANTERIOR',
                'TIFL_METRICA_ACTUAL',
                'TIFL_CREADOPOR',
                'TIFL_FECHACREADO',
                'TIFL_MODIFICADOPOR',
                'TIFL_FECHAMODIFICADO',
            ])->addSelectsText()
            ->where('TIFL_FECHA_INICIO', '>=', $day)
            // ->where('TIFL_CREADOPOR', \Auth::user()->username)
            ->orderBy('TIFL_FECHA_INICIO', 'desc')
            ->get()->toArray();

        $data['indisp'] = TiempoFluvialIndisponibilidad::select([
            'TIFL_ID',
            'TIFL_FECHA_INICIO',
            'TIFL_FECHA_FIN',
            'TIFL_EMBARCACION',
            'TIFL_CAUSAL_INDISPONIBILIDAD',
            'TIFL_CAUSAL_MANTENIMIENTO',
            'TIFL_MTTO_DOCUMENTO',
            'TIFL_OBSERVACIONES',
            'TIFL_CREADOPOR',
            'TIFL_FECHACREADO',
            'TIFL_MODIFICADOPOR',
            'TIFL_FECHAMODIFICADO',
        ])->addSelectsText()
            ->where('TIFL_FECHA_INICIO', '<=', $dateIni)
            ->where('TIFL_FECHA_FIN', '>=', $dateIni)
            ->orderBy('TIFL_FECHA_INICIO', 'desc')
            ->get()->toArray();

        return response()->json([
            'status' => 'OK',
            'data' => $data,
        ]);
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        $type = request()->get('type');
        $redirect = $type == null ? null : $this->route.'.create';
        if ($type === 'indisp') {
            $this->class = TiempoFluvialIndisponibilidad::class;
        }
        self::destroyModel($id, true, $redirect);
    }
}
