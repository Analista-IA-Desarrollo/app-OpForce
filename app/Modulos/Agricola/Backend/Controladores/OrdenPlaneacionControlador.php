<?php

namespace App\Modulos\Agricola\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Agricola\Backend\Modelos\OrdenPlaneacion;

class OrdenPlaneacionControlador extends Controller
{
    protected $route = 'gestion-negocio.ordenesPlaneacions';

    protected $vista = 'agricola::ordenesPlaneacions';

    protected $class = OrdenPlaneacion::class;

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $ordenPlaneacion = OrdenPlaneacion::findOrFail($id);

        return view($this->vista('edit'), compact('ordenPlaneacion'));
    }
}
