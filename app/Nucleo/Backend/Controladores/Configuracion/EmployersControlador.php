<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\Empleador;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Intervention\Image\ImageManagerStatic as Image;
use PDF;

class EmployersControlador extends Controller
{
    protected $route = 'app.employers';

    protected $vista = 'nucleo::configuracion.membretes-empresas';

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:app-employers');
    }

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $user = \Auth::guard('web')->user();
        $companies = $user->hasRole(['admin', 'owner']) && class_exists(Empleador::class)
            ? Empleador::class
            : $user->empleadores;
        $companies = model_to_array($companies, 'EMPL_NOMBRECOMERCIAL');

        return view($this->vista('index'), compact('companies'));
    }

    /**
     * Recibe parámetro a modificar.
     *
     * @return json
     */
    public function store()
    {
        $images = request()->except(['_token', 'company']);

        if (empty($images)) {
            flash_alert('No cargaste imagenes para actualizar.', 'warning');

            return redirect()->back()->withInput()->send();
        }

        $company = request()->get('company');
        $pathImages = public_path('assets/images/empleadores/'.$company);

        foreach ($images as $filename => $file) {
            $this->updateImage($file, $pathImages, strtolower($filename).'.png');
        }

        return redirect()->route($this->route)->withInput(request()->all())->send();
    }

    /**
     * Actualizar imagen
     *
     * @param  updateImage  $file
     * @return void
     */
    private function updateImage(UploadedFile $file, string $pathImages, string $filename)
    {
        if (! file_exists($pathImages)) {
            mkdir($pathImages, 0777, true);
        }
        $image_resize = Image::make($file->getRealPath()); // ->heighten(50);//->resize(50, 50);
        $image_resize->save($pathImages.'/'.$filename);
    }

    /**
     * Test generación de pdf
     *
     * @return void
     */
    public function testPdf(Empleador $empleador)
    {
        Carbon::setLocale('es');
        $today = Carbon::today();

        $view = $this->route.'.test_pdf';
        $title = 'PRUEBA';
        $body = 'PRUEBA';

        $firmareplegal = getGlobalParameter('REPLEGAL_FIRMA_CERTIFICADOS', 'NO');
        $url = getGlobalParameter('URL_VALIDA_CERTIFICADOS', url('/'));

        $pdf = PDF::loadView($view, compact('title', 'body', 'today', 'empleador', 'firmareplegal', 'url'))
            ->setPaper('letter', 'portrait');

        $pdf->output();
        $dom_pdf = $pdf->getDomPDF();

        $canvas = $dom_pdf->get_canvas();
        $canvas->page_text(50, 770, null, null, 10, [0, 0, 0]);

        return $pdf->stream('test.pdf');
    }
}
