<?php

namespace App\Modulos\Activos\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ValidarArchivosSubidos;
use App\Models\User;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\OrdenCompra;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use App\Modulos\Activos\Backend\Trabajos\SendEmailOrdenTrabajoAprobed;
use App\Modulos\Activos\Backend\Trabajos\SendEmailOrdenTrabajoConfirmada;
use App\Modulos\Activos\Backend\Trabajos\SendEmailOrdenTrabajoPorAutorizar;
use App\Modulos\Personal\Backend\Modelos\Documento;
use Carbon\Carbon;
use PDF;

class OrdenTrabajoControlador extends Controller
{
    protected $route = 'cnfg-activosfijos.ordenestrabajos';

    protected $vista = 'activos::ordenestrabajos';

    protected $class = OrdenTrabajo::class;

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrActivosFichas = model_to_array(ActivoFicha::class, 'ACFI_DESCRIPCION');

        $arrDocumentos = model_to_array(Documento::class, 'DOCU_TIPO', [['DOCU_MODELO', 'OrdenTrabajo']]);

        return compact('arrActivosFichas', 'arrDocumentos') + ['route' => $this->route];
    }

    /**
     * {@inheritDoc}
     */
    protected function beforeSave($model)
    {
        $this->savePhoto($model);
        if ($model->ORTR_ESTADO == 'POR AUTORIZAR' && ! $model->insumos_completos) {
            throw new \Exception('Los insumos de la orden no se encuentran completos.');
        }

        return $model;
    }

    /**
     * {@inheritDoc}
     */
    protected function afterSave($model, $data)
    {
        $this->sendEmail($model);

        return $model;
    }

    /**
     * Mover foto a carpeta y actualizar modelo
     */
    private function savePhoto($model)
    {
        $field = 'ORTR_ACTA';
        if ($file = request()->file($field)) {
            $path = public_path('fotos/mantenimientos');
            $filename = $model->ORTR_ID.'.'.ValidarArchivosSubidos::extensionSegura($file, ['pdf', 'jpg', 'jpeg', 'png', 'webp']);
            $file->move($path, $filename);
            $model->$field = $filename.'?'.Carbon::now()->timestamp;
        }
    }

    /**
     * Enviar email a compras cuando se confirma una orden
     */
    private function sendEmail($model)
    {
        $ordenEstado = $model->ORTR_ESTADO;
        $emailsCompras = User::role(['compras', 'compras-admin'])->pluck('email')->toArray();

        switch ($ordenEstado) {
            case 'CONFIRMADA':
                SendEmailOrdenTrabajoConfirmada::dispatch($model, \Auth::guard('web')->user(), $emailsCompras);
                break;
            case 'POR AUTORIZAR':
                SendEmailOrdenTrabajoPorAutorizar::dispatch($model, $emailsCompras);
                break;
        }
    }

    /**
     * Autorizar: esta función verifica que el usuario pueda autorizar la O.T de acuerdo con
     * el tope y rol permitido para cada caso. Es decir, si es compras básico se restringirá
     * por el tope configurado en el parámetro general, en caso de ser compras-admin podrá
     * autorizar cualquier O.T sin importar el monto.
     *
     * @param  int  $id
     * @return Response
     */
    public function authorizeOrden($id)
    {
        $isAdminCompras = \Auth::guard('web')->user()->hasRole('compras-admin');
        $isCompras = \Auth::guard('web')->user()->hasRole('compras');
        $maxValorCompras = (int) getGlobalParameter('ORDENESCOMPRAS_TOPE', 0);
        $valorOrden = OrdenTrabajo::findOrFail($id)->insumos->sum('MAIN_VALORTOTAL');
        $autorizar = (bool) request()->get('autorizar');
        $superaTope = $autorizar && ($valorOrden > $maxValorCompras);

        $ordentrabajo = OrdenTrabajo::findOrFail($id);
        $status = 'ERR';
        $msg = '';

        if ($isAdminCompras || ($isCompras && ! $superaTope)) {
            $ordentrabajo->ORTR_ESTADO = $autorizar ? 'APROBADA' : 'RECHAZADA';
            $ordentrabajo->save();

            if ($autorizar) {
                $this->saveDetailOrdenCompra($id);
            }

            try {
                $ordentrabajo->save();
                $status = 'OK';
                $msg = 'La orden de trabajo fue '.$ordentrabajo->ORTR_ESTADO;

                // Job para envío de notificación al correo
                $users = User::role('compras-admin')->select('email')->get()->toArray();
                $usersComprasAdmin = array_column($users, 'email');
                SendEmailOrdenTrabajoAprobed::dispatch($ordentrabajo, \Auth::guard('web')->user(), $usersComprasAdmin);

                flash_alert($msg, $status == 'OK' ? 'success' : 'danger');
            } catch (\Exception $e) {
                $errorCode = method_exists('getStatusCode', $e) ? $e->getStatusCode() : 500;
                $msg = "Error $errorCode: Contacte con el administrador.";
            }
        } else {
            if ($isCompras && $superaTope) {
                $valueFormato = '$'.number_format($maxValorCompras, 0, ',', '.');
                $msg = 'Este monto supera el tope permitido para su autorización: '.$valueFormato;
            } else {
                $msg = 'No tiene permisos para autorizar.';
            }
        }

        return response()->json([
            'reload' => $status == 'OK',
            'status' => $status,
            'msg' => $msg,
        ]);
    }

    /**
     * Realiza el guardado de los detalles a nivel de proveedor que se encuentran involucrados
     * en una O.T, con el objetivo de que se discrimine el valor autorizado por cada una de estas
     * en cabeza de cada proveedor.
     *
     * @param  int  $id
     * @return void
     */
    public function saveDetailOrdenCompra($id)
    {
        $detalleProveedores = OrdenTrabajo::completoProveedor($id);
        foreach ($detalleProveedores as $detalle) {
            $ordenCompra = OrdenCompra::create([
                'ORCO_FECHAAUTORIZADO' => Carbon::now()->toDateTimeString(),
                'ORCO_VALOR' => $detalle->MAIN_VALORTOTAL,
                'USER_ID' => \Auth::guard('web')->user()->id,
                'ORTR_ID' => $detalle->ORTR_ID,
                'PROV_ID' => $detalle->PROV_ID,
            ]);
        }
    }

    public function buildPdf(OrdenTrabajo $ordentrabajo)
    {
        Carbon::setLocale('es');
        $today = Carbon::now();
        $empleador = $ordentrabajo->activoficha->empleador;

        $view = 'activos::ordenestrabajos.ordentrabajo';
        $pdf = PDF::loadView($view, compact('ordentrabajo', 'today', 'empleador'))
            ->setPaper('letter', 'portrait');

        $pdf->output();
        $dom_pdf = $pdf->getDomPDF();

        $canvas = $dom_pdf->get_canvas();
        $canvas->page_text(50, 760, 'Pág {PAGE_NUM} de {PAGE_COUNT}', null, 10, [0, 0, 0]);

        return $pdf->download('OrdenTrabajo_'.$ordentrabajo->ORTR_ID.'_'.$today.'.pdf');
    }

    /**
     * Obtiene los datos recibidos por request, convierte a mayúsculas y elimina los input vacíos
     *
     * @return array
     */
    protected function getRequest($opts = [])
    {
        $data = parent::getRequest($opts);
        $data['PROV_ID'] = $data['PROV_ID_ORDEN'];

        return $data;
    }
}
