<?php

namespace App\Modulos\Agricola\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ValidarArchivosSubidos;
use App\Modulos\Agricola\Backend\Modelos\OrdenAnotacion;
use Carbon\Carbon;

class OrdenAnotacionControlador extends Controller
{
    protected $route = 'gestion-negocio.ordenesanotaciones';

    protected $vista = 'agricola::ordenesanotaciones';

    protected $class = OrdenAnotacion::class;

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $ordenAnotacion = OrdenAnotacion::findOrFail($id);

        return view($this->vista('edit'), compact('ordenAnotacion'));
    }

    /**
     * Guarda el documento en app/OrdenesServicios/Anotaciones/ y actualiza el nombre en el campo ORAN_ARCHIVO.
     */
    protected function beforeSave($model)
    {
        $field = 'ORAN_ARCHIVO';
        if ($file = request()->file($field)) {
            // Auditoría 2026-12: lista blanca de tipos y extensión según el contenido, no la del cliente.
            request()->validate([$field => 'file|max:20480']);
            $ext = ValidarArchivosSubidos::extensionSegura($file, ['pdf', 'jpg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx']);
            $path = storage_path('app/OrdenesServicios/Anotaciones/');
            $filename = 'OS_'.$model->ORSE_ID.'_Doc_'.Carbon::now()->timestamp.'.'.$ext;
            $file->move($path, $filename);
            $model->$field = $filename;
        }

        return $model;
    }

    /**
     * Descargar documento.
     *
     *
     * @return Response
     */
    public function downloadFile(OrdenAnotacion $ordenAnotacion)
    {
        // Auditoría 2026-12: permiso en la ruta; nombre con basename y 404 si no hay archivo.
        abort_unless($ordenAnotacion->ORAN_ARCHIVO, 404);
        $pathFile = storage_path('app/OrdenesServicios/Anotaciones/').basename($ordenAnotacion->ORAN_ARCHIVO);

        return file_stream($pathFile) ?? abort(404);
    }
}
