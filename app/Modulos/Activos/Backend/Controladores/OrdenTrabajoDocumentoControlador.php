<?php

namespace App\Modulos\Activos\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ValidarArchivosSubidos;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajoDocumento;
use App\Modulos\Personal\Backend\Modelos\Documento;
use Yajra\DataTables\Facades\DataTables;

class OrdenTrabajoDocumentoControlador extends Controller
{
    protected $route = 'cnfg-activosfijos.ordenestrabajos.documentos';

    protected $vista = 'activos::ordenestrabajos.documentos';

    protected $class = OrdenTrabajoDocumento::class;

    public function __construct()
    {
        $this->nameClass = 'ordentrabajo';
        parent::__construct();
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData($ordentrabajo = null)
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = OrdenTrabajoDocumento::join('DOCUMENTOS', 'DOCUMENTOS.DOCU_ID', '=', 'ORDENESTRABAJOS_DOCUMENTOS.DOCU_ID')
            ->where('ORTR_ID', $ordentrabajo)
            ->select([
                'ORTR_ID',
                'ORTD_ID',
                'DOCUMENTOS.DOCU_ID',
                'DOCUMENTOS.DOCU_TIPO as Tipo',
                'ORTD_FECHAEXPEDICION as Expedición',
                'ORTD_FECHAVENCIMIENTO as Vencimiento',
                'ORTD_FILENAME',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($trash, $ordentrabajo) {
                return $this->buttonEdit($row, [$ordentrabajo]).$this->buttonFileDownload($row).
                        parent::buttonDelete($row, 'Tipo', ! $trash, null, [$ordentrabajo]);
            }, false)
            ->make(true);
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getDataJson($ordentrabajo = null)
    {
        $data = $this->getData($ordentrabajo);

        return response()->json([
            'status' => 'OK',
            'data' => $data,
        ]);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrDocumentos = model_to_array(Documento::class, 'DOCU_TIPO');

        return compact('arrDocumentos') + ['route' => $this->route];
    }

    /**
     * Obtiene los datos recibidos por request, convierte a mayúsculas y elimina los input vacíos
     *
     * @return array
     */
    protected function getRequest($opts = [])
    {
        $data = parent::getRequest($opts);

        if (array_key_exists('ORTD_DOCU_ID', $data)) {
            $data['DOCU_ID'] = $data['ORTD_DOCU_ID'];
            unset($data['ORTD_DOCU_ID']);
        }

        return $data;
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store($ordentrabajo = null)
    {
        if (isset($ordentrabajo)) {
            request()->merge(['ORTR_ID' => $ordentrabajo]);
        }
        parent::storeModel();
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $prospDocumento = OrdenTrabajoDocumento::findOrFail($id);

        return view($this->vista('edit'), $this->getArrays());
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($ordentrabajo, $id = null)
    {
        if (isset($ordentrabajo)) {
            request()->merge(['ORTR_ID' => $ordentrabajo]);
        }
        parent::updateModel($id);
    }

    /**
     * Guarda el documento en app/ActivosFijos/Documentos/ y actualiza el nombre en el campo COND_FILENAME.
     */
    protected function beforeSave($model)
    {
        $field = 'ORTD_FILENAME';
        if ($file = request()->file($field)) {
            // Auditoría 2026-12: lista blanca de tipos y extensión según el contenido, no la del cliente.
            request()->validate([$field => 'file|max:20480']);
            $ext = ValidarArchivosSubidos::extensionSegura($file, ['pdf', 'jpg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx']);
            $path = storage_path('app/OrdenesTrabajos/Documentos/');
            $filename = 'OrdenTrabajoDocumento_'.$model->ORTR_ID.'_Doc_'.$model->DOCU_ID.'.'.$ext;
            $file->move($path, $filename);
            $model->$field = $filename;
        }

        return $model;
    }

    /**
     * Descargar documento.
     *
     * @param  OrdenTrabajo  $ordentrabajo
     * @return Response
     */
    public function downloadFile($ordentrabajo, OrdenTrabajoDocumento $documento)
    {
        // Auditoría 2026-12: el documento debe ser de la OT de la URL; nombre con basename.
        abort_unless((string) $documento->ORTR_ID === (string) $ordentrabajo && $documento->ORTD_FILENAME, 404);
        $pathFile = storage_path('app/OrdenesTrabajos/Documentos/').basename($documento->ORTD_FILENAME);

        return file_stream($pathFile) ?? abort(404);
    }

    protected function buttonEdit($model, $routeParams = [])
    {
        if (\Auth::guard('web')->user()->can([$this->nameClass.'-edit'])) {
            array_push($routeParams, (string) $model->getKey());

            return html()->button('<i class="fas fa-edit fa-fw" aria-hidden="true"></i>')
                ->name('edit')
                ->class('btn btn-xs btn-info btn-edit')
                ->attribute('data-toggle', 'modal')
                ->attribute('data-class', 'info')
                ->attribute('data-ajax', true)
                ->attribute('data-form', 'documentos_ordentrabajo')
                ->attribute('data-action', route($this->route.'.update', $routeParams))
                ->attribute('data-method', 'PUT')
                ->attribute('data-target', '#pregModalAction')
                ->attribute('data-tooltip', 'tooltip')
                ->attribute('data-title', 'Editar')
                ->attribute('data-textBtnOk', 'Guardar');
        }

        return '';
    }

    protected function buttonFileDownload($model)
    {
        return html()->a(
            route($this->route.'.download', [$model->ORTR_ID, $model->getKey()]),
            '<i class="fas fa-file-download fa-fw" aria-hidden="true"></i>'
        )
            ->class('btn btn-xs '.(isset($model->ORTD_FILENAME) ? 'btn-success' : 'btn-default disabled'))
            ->attribute('data-id', $model->getKey())
            ->attribute('target', '_blank')
            ->attribute('data-tooltip', 'tooltip')
            ->attribute('title', 'Descargar Documento')
            ->escape(false);
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($ordentrabajo, $documento = null)
    {
        parent::destroyModel($documento, false, 'json');
    }
}
