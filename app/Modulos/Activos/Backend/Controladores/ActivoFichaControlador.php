<?php

namespace App\Modulos\Activos\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ValidarArchivosSubidos;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\ActivoGrupo;
use App\Modulos\Activos\Backend\Modelos\ActivoLocacion;
use App\Modulos\Activos\Backend\Modelos\MantenimientoInsumo;
use App\Modulos\Personal\Backend\Modelos\Documento;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Backend\Modelos\Proveedor;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;

class ActivoFichaControlador extends Controller
{
    protected $route = 'cnfg-activosfijos.activosfichas';

    protected $vista = 'activos::activosfichas';

    protected $class = ActivoFicha::class;

    /**
     * Vista para mostrar el modelo
     *
     * @return json
     */
    public function show($id)
    {
        $activoficha = ActivoFicha::with([
            'ordenestrabajos',
            'ordenestrabajos.insumos',
            'ordenestrabajos.ordenescompras',
            'ordenestrabajos.ordenescompras.proveedor',
            'ordenestrabajos.proveedor',
        ])->findOrFail($id);

        $column = expression_concat(['TERC_IDENTIFICACION', 'TERC_NOMBRE'], 'TERCERO', null, ' - ');
        $filters = [['TERC_ACTIVO', true]];
        $arrTerceros = model_to_array(Tercero::class, $column, $filters);

        $arrDocumentos = model_to_array(Documento::class, 'DOCU_TIPO', [['DOCU_MODELO', 'ActivoFicha']]);
        $arrDocumentosOt = model_to_array(Documento::class, 'DOCU_TIPO', [['DOCU_MODELO', 'OrdenTrabajo']]);

        $arrProveedores = model_to_array(Proveedor::class, 'PROV_NOMBRECOMERCIAL');

        $arrMarcas = MantenimientoInsumo::select('MAIN_MARCA')->distinct()->get();
        $arrMarcas = model_to_array($arrMarcas, 'MAIN_MARCA', 'MAIN_MARCA');

        $arrUnidades = MantenimientoInsumo::select('MAIN_UNIDADMEDIDA')->distinct()->get();
        $arrUnidades = model_to_array($arrUnidades, 'MAIN_UNIDADMEDIDA', 'MAIN_UNIDADMEDIDA');

        return view($this->vista('show'), compact('activoficha', 'arrTerceros', 'arrDocumentos', 'arrDocumentosOt', 'arrProveedores', 'arrMarcas', 'arrUnidades') + ['route' => $this->route]);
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

        $query = ActivoFicha::join('EMPLEADORES', 'EMPLEADORES.EMPL_ID', '=', 'ACTIVOS_FICHAS.EMPL_ID')
            ->join('ACTIVOS_GRUPOS', 'ACTIVOS_GRUPOS.ACGR_ID', '=', 'ACTIVOS_FICHAS.ACGR_ID')
            ->leftJoin('PROVEEDORES', 'PROVEEDORES.PROV_ID', '=', 'ACTIVOS_FICHAS.PROV_ID')
            ->leftJoin('TERCEROS', 'TERCEROS.TERC_ID', '=', 'ACTIVOS_FICHAS.TERC_ID')
            ->leftJoin('ACTIVOS_LOCACIONES', 'ACTIVOS_LOCACIONES.ACLO_ID', '=', 'ACTIVOS_FICHAS.ACLO_ID')
            ->select([
                'ACFI_ID',
                'EMPL_NOMBRECOMERCIAL',
                'ACFI_CODIGO',
                'ACFI_SERIAL',
                'ACFI_DESCRIPCION',
                'ACFI_MARCA',
                'ACFI_MODELO',
                'ACFI_FECHACOMPRA',
                'ACFI_FECHAULTIMOMTTO',
                'ACFI_FECHASIGUIENTEMTTO',
                'ACFI_VIDAUTIL',
                'ACFI_PESO',
                'ACFI_ALTO',
                'ACFI_ANCHO',
                'ACFI_LARGO',
                'ACFI_PRECIOCOMPRA',
                'ACFI_FECHAGARANTIA',
                'ACFI_OBSERVACIONES',
                'ACGR_DESCRIPCION',
                'PROV_NOMBRECOMERCIAL',
                'ACLO_DESCRIPCION',
                'TERC_NOMBRE',
                'ACFI_CREADOPOR',
                'ACFI_FECHACREADO',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return parent::buttonShow($row).
                    ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                    $this->buttonDelete($row, 'ACFI_DESCRIPCION', ! $trash);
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
        $arrActivosGrupos = model_to_array(ActivoGrupo::class, 'ACGR_DESCRIPCION');
        $arrProveedores = model_to_array(Proveedor::class, 'PROV_NOMBRECOMERCIAL');

        $column = expression_concat(['TERC_IDENTIFICACION', 'TERC_NOMBRE'], 'TERCERO', null, ' - ');
        $filters = [['TERC_ACTIVO', true]];
        $arrTerceros = model_to_array(Tercero::class, $column, $filters);

        $arrActivosUbicaciones = model_to_array(ActivoLocacion::class, 'ACLO_DESCRIPCION');
        $arrEmpleadores = model_to_array(Empleador::class, 'EMPL_RAZONSOCIAL');
        $arrDocumentos = model_to_array(Documento::class, 'DOCU_TIPO', [['DOCU_MODELO', 'ActivoFicha']]);

        return compact('arrActivosGrupos', 'arrProveedores', 'arrTerceros', 'arrActivosUbicaciones', 'arrEmpleadores', 'arrDocumentos') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $activoficha = ActivoFicha::findOrFail($id);

        return view($this->vista('edit'), compact('activoficha') + $this->getArrays());
    }

    /**
     * {@inheritDoc}
     */
    protected function beforeSave($model)
    {
        $model = $this->setCode($model);
        $this->savePhoto($model);

        return $model;
    }

    /**
     * Asignar un código basado en el grupo y el id del activo
     */
    private function setCode($model)
    {
        if (! $model->exists) {
            $model->ACFI_CODIGO = 'temp';
            $model->save(); // Se debe guardar para obtener ACFI_ID
            $code = 'GR'.str_pad($model->activogrupo->ACGR_CODIGO, 4, '0', STR_PAD_LEFT).'-AF'.str_pad($model->ACFI_ID, 4, '0', STR_PAD_LEFT);
            $model->ACFI_CODIGO = $code;
        }

        return $model;
    }

    /**
     * Mover foto a carpeta y actualizar modelo
     */
    private function savePhoto($model)
    {
        $field = 'ACFI_FOTO';
        if ($file = request()->file($field)) {
            $path = public_path('fotos/activosfijos');
            $filename = $model->ACFI_ID.'.'.ValidarArchivosSubidos::extensionSegura($file, ['jpg', 'jpeg', 'png', 'webp']);
            $file->move($path, $filename);
            $model->$field = $filename.'?'.Carbon::now()->timestamp;
        }
    }
}
