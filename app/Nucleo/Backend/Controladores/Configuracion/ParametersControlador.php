<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use Intervention\Image\ImageManagerStatic as Image;

class ParametersControlador extends Controller
{
    protected $route = 'app.parameters';

    protected $vista = 'nucleo::configuracion.parametros';

    public function __construct()
    {
        // parent::__construct();
        $this->middleware('auth');
        $this->middleware('role:admin|owner');
    }

    /**
     * Recibe parámetro a modificar.
     *
     * @return json
     */
    public function store()
    {
        $parameter = request()->except('_token');
        if (! empty($parameter)) {
            $key = array_keys($parameter)[0];
            switch ($key) {
                case 'logo-emp':
                    $this->changeLogoEmp($parameter[$key]);
                    break;

                case 'logo-brand':
                    $this->changeLogoBrand($parameter[$key]);
                    break;

                default:
                    flash_alert('Algo pasó, pero no se que fue.', 'danger');

                    return redirect()->back()->withInput()->send();
                    break;
            }
        }

        return redirect()->route($this->route)->send();
    }

    /**
     * Cambia imagen de la empresa
     *
     * @param  UploadedFile  $file
     * @return void
     */
    private function changeLogoEmp(\Illuminate\Http\UploadedFile $file)
    {
        // $image_resize = Image::make($file->getRealPath())->widen(300);
        // dd($image_resize);
        // $path = \Storage::putFileAs('/', , 'logo-emp.png');
        // $path = $file->storeAs('', 'logo-emp.png');

        $image_resize = Image::make($file)->widen(300)->encode('png');
        // dd($image_resize->stream());
        // $path = \Storage::putFileAs('', $image_resize->stream(), $filename);

        $path = public_path('assets/images');
        $filename = 'logo-emp.png';
        $image_resize->save($path.'/'.$filename);
    }

    /**
     * Cambia imagen brand
     *
     * @param  UploadedFile  $file
     * @return void
     */
    private function changeLogoBrand(\Illuminate\Http\UploadedFile $file)
    {
        $image_resize = Image::make($file->getRealPath())->heighten(50); // ->resize(50, 50);
        $path = public_path('assets/images');
        $filename = 'logo-brand.png';
        $image_resize->save($path.'/'.$filename);
    }
}
