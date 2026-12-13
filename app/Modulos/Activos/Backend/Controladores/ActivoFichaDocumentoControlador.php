<?php

namespace App\Modulos\Activos\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ValidarArchivosSubidos;
use App\Modulos\Activos\Backend\Modelos\ActivoFichaDocumento;
use App\Modulos\Personal\Backend\Modelos\Documento;
use Yajra\DataTables\Facades\DataTables;

class ActivoFichaDocumentoControlador extends Controller
{
    protected $route = 'cnfg-activosfijos.activosfichas.documentos';

    protected $vista = 'activos::activosfichas.documentos';

    protected $class = ActivoFichaDocumento::class;

    public function __construct()
    {
        $this->nameClass = 'activoficha';
        parent::__construct();
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData($activoficha)
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = ActivoFichaDocumento::join('DOCUMENTOS', 'DOCUMENTOS.DOCU_ID', '=', 'ACTIVOSFICHAS_DOCUMENTOS.DOCU_ID')
            ->where('ACFI_ID', $activoficha)
            ->select([
                'ACFI_ID',
                'ACFD_ID',
                'DOCUMENTOS.DOCU_ID',
                'DOCUMENTOS.DOCU_TIPO as Tipo',
                'ACFD_FECHAEXPEDICION as Expedición',
                'ACFD_FECHAVENCIMIENTO as Vencimiento',
                'ACFD_FILENAME',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($trash, $activoficha) {
                return $this->buttonEdit($row, [$activoficha]).$this->buttonFileDownload($row).
                        parent::buttonDelete($row, 'Tipo', ! $trash, null, [$activoficha]);
            }, false)
            ->make(true);
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getDataJson($activoficha)
    {
        $data = $this->getData($activoficha);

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

        if (array_key_exists('ACFD_DOCU_ID', $data)) {
            $data['DOCU_ID'] = $data['ACFD_DOCU_ID'];
            unset($data['ACFD_DOCU_ID']);
        }

        return $data;
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store($activoficha = null)
    {
        if ($activoficha !== null) {
            request()->merge(['ACFI_ID' => $activoficha]);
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
        $prospDocumento = ActivoFichaDocumento::findOrFail($id);

        return view($this->vista('edit'), $this->getArrays());
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($activoficha, $id = null)
    {
        if (isset($activoficha)) {
            request()->merge(['ACFI_ID' => $activoficha]);
        }
        parent::updateModel($id);
    }

    /**
     * Guarda el documento en app/ActivosFijos/Documentos/ y actualiza el nombre en el campo COND_FILENAME.
     */
    protected function beforeSave($model)
    {
        $field = 'ACFD_FILENAME';
        if ($file = request()->file($field)) {
            // Auditoría 2026-12: lista blanca de tipos y extensión según el contenido, no la del cliente.
            request()->validate([$field => 'file|max:20480']);
            $ext = ValidarArchivosSubidos::extensionSegura($file, ['pdf', 'jpg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx']);
            $path = storage_path('app/ActivosFijos/Documentos/');
            $filename = 'ActivoFicha_'.$model->ACFI_ID.'_Doc_'.$model->DOCU_ID.'.'.$ext;
            $file->move($path, $filename);
            $model->$field = $filename;
        }

        return $model;
    }

    /**
     * Descargar documento.
     *
     * @param  ActivoFicha  $activoficha
     * @return Response
     */
    public function downloadFile($activoficha, ActivoFichaDocumento $documento)
    {
        // Auditoría 2026-12: el documento debe ser de la ficha de la URL; nombre con basename.
        abort_unless((string) $documento->ACFI_ID === (string) $activoficha && $documento->ACFD_FILENAME, 404);
        $pathFile = storage_path('app/ActivosFijos/Documentos/').basename($documento->ACFD_FILENAME);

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
                ->attribute('data-form', 'documentos_activoficha')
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
        return \Html::link(
            route($this->route.'.download', [$model->ACFI_ID, $model->getKey()]),
            '<i class="fas fa-file-download fa-fw" aria-hidden="true"></i>',
            [
                'class' => 'btn btn-xs '.(isset($model->ACFD_FILENAME) ? 'btn-success' : 'btn-default disabled'),
                'data-id' => $model->getKey(),
                // 'download'=>'',
                'target' => '_blank',
                'data-tooltip' => 'tooltip',
                'title' => 'Descargar Documento',
            ], $secure = null, $escape = false
        );
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($activoficha, $documento = null)
    {
        parent::destroyModel($documento, false, 'json');
    }
}
