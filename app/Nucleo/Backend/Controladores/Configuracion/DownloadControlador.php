<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Download;
use Yajra\DataTables\Facades\DataTables;

class DownloadControlador extends Controller
{
    protected $route = 'app.downloads';

    protected $vista = 'nucleo::configuracion.descargas';

    protected $class = Download::class;

    protected $enableButtons = ['delete'];

    public function __construct()
    {
        // parent::__construct();
        $this->middleware('auth');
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
        $query = Download::where('DOWN_CREADOPOR', request()->user()->username)
            ->select([
                'DOWN_ID',
                'DOWN_JOB_ID',
                'DOWN_NAME',
                'DOWN_COUNT_PROCESS',
                'DOWN_COUNT_ERRORS',
                'DOWN_TOTAL_PROCESS',
                'DOWN_PATHNAME_ZIP',
                'DOWN_STATE',
                'DOWN_LOG',
                'DOWN_CREADOPOR',
            ])
            ->orderBy('DOWN_ID', 'desc');

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($trash) {
                return $this->buttonCancel($row).
                        $this->buttonDownload($row).
                        parent::buttonDelete($row, 'DOWN_NAME', ! $trash);
            }, false)
            ->editColumn('DOWN_COUNT_ERRORS', function ($row) {
                // Auditoría 2026-12: el tooltip es data-html, así que el log se escapa dos veces: cada línea como
                // texto (las une <br>, como las arma BuildDocumentExcel) y el conjunto para el atributo title.
                $log = implode('<br>', array_map('e', preg_split('/<br\s*\/?>/i', (string) $row->DOWN_LOG)));

                return e($row->DOWN_COUNT_ERRORS).
                    ($row->DOWN_LOG ? ' <i class="fas fa-info-circle download-log" aria-hidden="true" data-tooltip="tooltip" data-container="body" data-placement="auto bottom" data-html="true" data-trigger="click hover focus" title="'.e($log).'"></i>' : '');
            }, false)
            ->addColumn('state', function ($row) {
                return $this->buildStateLabel($row);
            }, false)
            ->addColumn('progress_build', function ($row) {
                return $this->buildProgressBar($row);
            }, false)
            ->rawColumns(['DOWN_COUNT_ERRORS', 'state', 'progress_build', 'action'])
            ->make(true);
    }

    /**
     * Contruye html para barra de progreso de la construcción del documento.
     *
     * @param  Model  $row
     * @return Html
     */
    private function buildStateLabel($row)
    {
        $class = 'default';
        switch ($row->DOWN_STATE) {
            case 'Queue':
                $class = 'default';
                break;
            case 'Processing':
                $class = 'info';
                break;
            case 'Finish':
                $class = 'success';
                break;
            default:
                $class = 'danger';
                break;
        }

        return '<span class="label label-'.$class.'">'.$row->DOWN_STATE.'</span>';
    }

    /**
     * Contruye html para barra de progreso de la construcción del documento.
     *
     * @param  Model  $row
     * @return Html
     */
    private function buildProgressBar($row)
    {
        $class = $row->DOWN_COUNT_ERRORS > 0 ? 'warning' : ($row->progress_build == 100 ? 'success' : 'info');

        return '<div class="progress" style="margin-bottom: 0px;">
					<div class="progress-bar progress-bar-'.$class.'" role="progressbar" aria-valuenow="'.$row->progress_build.'" aria-valuemin="0" aria-valuemax="100" style="min-width: 2em;width:'.$row->progress_build.'%">'.
                    $row->progress_build.'%
					</div>
				</div>';
    }

    private function buttonDownload($model)
    {
        return isset($model->DOWN_PATHNAME_ZIP) && file_exists(storage_path().'/'.$model->DOWN_PATHNAME_ZIP)
            ? $this->button($model, 'downloadFile', 'Descargar', 'success', 'fas fa-download fa-fw')
            : '';
    }

    private function buttonCancel($model)
    {
        if (! in_array($model->DOWN_STATE, ['Queue', 'Processing'])) {
            return '';
        }
        // Auditoría 2026-12: cancelar cambia estado → POST con CSRF por el modal de confirmación (como borrar), no un enlace GET.
        $attributes = [
            'name' => 'cancel',
            'class' => 'btn btn-xs btn-warning',
            'data-toggle' => 'modal',
            'data-class' => 'warning',
            'data-id' => $model->getKey(),
            'data-model' => 'Descarga',
            'data-descripcion' => $model->DOWN_NAME,
            'data-method' => 'POST',
            'data-action' => route($this->route.'.cancel', $model->getKey()),
            'data-target' => '#pregModalAction',
            'data-tooltip' => 'tooltip',
            'data-container' => 'body',
            'data-title' => 'Cancelar',
        ];
        $attributeString = '';
        foreach ($attributes as $key => $value) {
            $attributeString .= " {$key}=\"".e($value).'"';
        }

        return "<button type=\"button\"{$attributeString}><i class=\"fas fa-stop fa-fw\" aria-hidden=\"true\"></i></button>";
    }

    /**
     * Descarga documento generado.
     *
     * @return Response
     */
    public function downloadFile(Download $down)
    {
        $this->esDuenoDeDescarga($down);

        return \Response::download(storage_path().'/'.$down->DOWN_PATHNAME_ZIP);
    }

    /**
     * Auditoría 2026-12: las descargas son de quien las generó (o de admin/owner). Antes cualquier
     * usuario con sesión bajaba, cancelaba o borraba la de otro cambiando el número.
     */
    private function esDuenoDeDescarga(Download $down): void
    {
        $user = request()->user();
        abort_unless(
            $user && ($down->DOWN_CREADOPOR === $user->username || $user->hasAnyRole(['admin', 'owner'])),
            403
        );
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @return Response
     */
    public function cancel(Download $down)
    {
        $this->esDuenoDeDescarga($down);
        // $job = \DB::table('jobs')->where('id', $down->DOWN_JOB_ID)->delete();
        if ($down->update(['DOWN_STATE' => 'Cancelled'])) {
            flash_alert('Trabajo cancelado exitosamente.', 'success');
        } else {
            flash_alert('No fue posible cancelar el trabajo.', 'danger');
        }

        return redirect()->back();
    }

    /**
     * Elimina la descarga.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        $down = ($id instanceof Download) ? $id : Download::findOrFail($id);
        $this->esDuenoDeDescarga($down);

        $file = storage_path().'/'.$down->DOWN_PATHNAME_ZIP;
        if (file_exists($file) && ! is_dir($file)) {
            unlink($file);
        }

        // Tambien se debe borrar el JOB
        $this->cancel($down);
        $down->delete();

        flash_alert('Descarga '.$id.' eliminada exitosamente.', 'success');

        return redirect()->back();
    }

    /**
     * Elimina la descarga.
     *
     * @return Response
     */
    public function destroyAll()
    {
        $downs = Download::where('DOWN_CREADOPOR', request()->user()->username)
            ->get();

        foreach ($downs as $down) {
            $this->destroy($down);
        }

        if ($count = count($downs)) {
            flash_alert($count.' descargas eliminadas exitosamente.', 'success');
        } else {
            flash_alert('No hay descargas para eliminar.', 'info');
        }

        return redirect()->back();
    }
}
