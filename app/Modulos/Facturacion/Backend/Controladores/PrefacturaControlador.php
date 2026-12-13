<?php

namespace App\Modulos\Facturacion\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaEnabled;
use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaExcelServicio;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaPdfServicio;
use App\Modulos\Facturacion\Backend\Servicios\ServiciosPrefacturaServicio;
use App\Modulos\Portal\Backend\Modelos\ClienteToken;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class PrefacturaControlador extends Controller
{
    protected $route = 'prefacturacion.prefacturas';

    protected $vista = 'facturacion::prefacturacion.prefacturas';

    protected $class = Prefactura::class;

    public function __construct()
    {
        // Auditoría 2026-12: el cliente decide desde el correo (sin sesión): GET muestra, POST ejecuta.
        $this->middleware('auth')->except(['handleApprovalOrDenial', 'confirmApprovalOrDenial']);
        parent::__construct(false);
        // Auditoría 2026-12: estas acciones solo pedían «auth» (cualquier usuario, cualquier id)
        $this->middleware('permission:prefactura-edit,web', ['only' => ['prefacturar', 'sendEmailCliente']]);
        $this->middleware('permission:prefactura-index,web', ['only' => ['downloadDetailExcel', 'downloadSummaryPdf']]);
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $model = new $this->class;

        $query = Prefactura::join('PREFACTURAS_LOTES as pl', 'pl.PFLO_ID', '=', 'PREFACTURAS.PFLO_ID')
            ->join('CLIENTES as c', 'c.CLIE_ID', '=', 'PREFACTURAS.CLIE_ID')
            ->leftJoin('CLIENTESCONTRATOS as cc', 'cc.CLCO_ID', '=', 'PREFACTURAS.CLCO_ID')
            ->select([
                'PRFA_ID',
                'PREFACTURAS.PFLO_ID',
                'c.CLIE_NOMBRECOMERCIAL',
                'cc.CLCO_CODIGO',
                'pl.PFLO_FECHADESDE',
                'pl.PFLO_FECHAHASTA',
                'PRFA_COUNTAPUNTAMIENTOS',
                'PRFA_SUMVALORVENTA',
                'PRFA_FECHAPREFACTURADO',
                'PRFA_CODIGO',
                'PRFA_FECHAACEPTACION',
                'PRFA_CODIGO_DIAN',
                'PRFA_OBSERVACIONES',
                'PRFA_CREADOPOR',
                'PRFA_FECHAELIMINADO',
            ])->withTrashed();

        return DataTables::eloquent($query)
            ->editColumn('PRFA_ID', function ($row) {
                $status = $this->getStatusLabel($row);

                return $row->PRFA_ID.$status;
            })
            ->editColumn('PRFA_SUMVALORVENTA', '<span class="text-left"><b>${{format_number($PRFA_SUMVALORVENTA)}}</b></span>')
            ->editColumn('PRFA_OBSERVACIONES', '<span class="obs">{{$PRFA_OBSERVACIONES}}</span>')
            ->addColumn('action', function ($row) {
                return $this->buttonPrefacturar($row).
                        $this->buttonEdit($row).
                        $this->buttonEmailCliente($row).
                        $this->buttonDownload($row).
                        ($row->trashed() ? '' : $this->buttonDelete($row, 'PRFA_ID'));
            })
            ->rawColumns(['PRFA_ID', 'PRFA_SUMVALORVENTA', 'PRFA_OBSERVACIONES', 'action'])
            ->make();
    }

    private function getStatusLabel($row)
    {
        [$class, $label] = $row->status;

        return sprintf(
            '<span class="label label-%s pull-right" style="width: 80px; font-size: small;">%s</span>',
            htmlspecialchars($class, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
        );
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        $prefac = Prefactura::findOrFail($id);

        $request = request()->only('PRFA_OBSERVACIONES');
        $rules = Arr::only(Prefactura::rules($id), 'PRFA_OBSERVACIONES');
        $validator = Validator::make($request, $rules);

        if ($validator->passes()) {
            $prefac->update([
                'PRFA_OBSERVACIONES' => mb_strtoupper($request['PRFA_OBSERVACIONES']),
            ]);
            $this->setFlashAlert($prefac);

            return redirect()->back();
        } else {
            return redirect()->back()->withErrors($validator)->withInput();
        }

    }

    /**
     * Funcion para sobrecarga y realizar funciones adicionales antes de borrar el modelo.
     * Ej: Cambiar datos.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function preDestroy($prefactura)
    {
        $update = $prefactura->apuntamientos()
            ->update(['PRFA_ID' => null]);
        // Los servicios de la bodega (Indega) también quedan libres para la siguiente prefactura.
        $update += ServiciosPrefacturaServicio::soltar($prefactura);
        if ($update === 0) {
            flash_modal('No hay apuntamientos ni servicios para soltar.', 'danger');

            return redirect()->back()->send();
        }
    }

    /**
     * Al finalizar creación o actualización, redirige a la vista.
     *
     * @param  Model  $model
     * @return Response
     */
    protected function redirect($model, $route = null)
    {
        if (str_contains(url()->previous(), '/lotes/')) {
            return redirect()->route('prefacturacion.lotes.edit', $model->PFLO_ID)->send();
        } elseif (! isset($route)) {
            $route = $this->route.'.index';
        }

        return redirect()->route($route)->send();
    }

    /**
     * Botón para editar el registro.
     *
     * @return string
     */
    protected function buttonEdit($model, $routeParams = [])
    {
        if (\Auth::user()->can([$this->nameClass.'-edit']) && ! $model->trashed()) {
            $descrip = $model->CLIE_NOMBRECOMERCIAL.' ('.$model->PFLO_FECHADESDE->format('Y-m').')';

            return html()->button('<i class="fas fa-edit fa-fw" aria-hidden="true"></i>')
                ->name('restore')
                ->class('btn btn-xs btn-info btn-edit')
                ->attribute('data-toggle', 'modal')
                ->attribute('data-class', 'info')
                ->attribute('data-id', $model->getKey())
                ->attribute('data-model', str_upperspace(class_basename($model)))
                ->attribute('data-descripcion', $descrip)
                ->attribute('data-method', 'PUT')
                ->attribute('data-action', route($this->route.'.update', [$model->getKey()]))
                ->attribute('data-target', '#pregModalAction')
                ->attribute('data-form', 'prefactura')
                ->attribute('data-tooltip', 'tooltip')
                ->attribute('data-container', 'body')
                ->attribute('data-title', 'Editar');
        }

        return '';
    }

    /**
     * Botón para generar código de prefactura y enviar correo al cliente.
     *
     * @return string
     */
    protected function buttonPrefacturar($model)
    {
        return ! (isset($model->PRFA_FECHAPREFACTURADO) || isset($model->PRFA_FECHAACEPTACION) || $model->trashed())
            ? $this->button($model, $this->route.'.prefacturar', 'Prefacturar', 'info', 'fas fa-stamp', [$model->PRFA_ID])
            : '';
    }

    /**
     * Botón para enviar correo al cliente de una prefactura.
     *
     * @return string
     */
    protected function buttonEmailCliente($model)
    {
        return isset($model->PRFA_FECHAPREFACTURADO) && ! (isset($model->PRFA_FECHAACEPTACION) || $model->trashed())
            ? $this->button($model, $this->route.'.sendEmailCliente', 'Email Cliente', 'purple', 'fas fa-envelope', [$model->PRFA_ID])
            : '';
    }

    /**
     * Botón para descargar XLSX con detalle de apuntamientos prefacturados y PDF carta para prefacturación.
     *
     * @return string
     */
    protected function buttonDownload($model)
    {
        return isset($model->PRFA_FECHAPREFACTURADO) && ! $model->trashed()
            ? $this->button($model, $this->route.'.downloadDetailExcel', 'Descargar Detalles', 'success', 'fas fa-file-excel', [$model->PRFA_ID]).
                $this->button($model, $this->route.'.downloadSummaryPdf', 'Descargar Carta', 'warning', 'fas fa-file-pdf', [$model->PRFA_ID], ['target' => '_blank'])
            : '';
    }

    protected function buttonDelete($model, $modelDescrip = null, $softDelete = true, $id = null, $routeParams = [])
    {
        return ! (isset($model->PRFA_FECHAACEPTACION) || $model->trashed())
            ? parent::buttonDelete($model, $modelDescrip = null, $softDelete = true, $id = null, $routeParams = [])
            : '';
    }

    public function prefacturar($id)
    {
        $prefact = Prefactura::with('lote')->findOrFail($id);
        $lote = $prefact->lote;

        $fecha = now();
        $milisegundos = intval($fecha->micro / 1000);
        $fecha = $fecha->format('ymdHis').sprintf('%03d', $milisegundos);
        $cod = 'PF'.$fecha;

        $prefact->update([
            'PRFA_FECHAPREFACTURADO' => now(),
            'PRFA_CODIGO' => $cod,
        ]);

        flash_alert('Prefactura generada con código '.$prefact->PRFA_CODIGO.' exitosamente.', 'success');

        return redirect()->back();
    }

    public function sendEmailCliente($id)
    {
        $prefact = Prefactura::with('lote', 'cliente')->findOrFail($id);
        if (isset($prefact->PRFA_FECHAPREFACTURADO) && ! (isset($prefact->PRFA_FECHAACEPTACION) || $prefact->trashed())) {
            event(new PrefacturaEnabled($prefact));
            $to = (isset($prefact->CLCO_ID)) ? $prefact->contrato->CLCO_EMAILNOTIFICACION : $prefact->cliente->CLIE_CORREOFACTURA;
            flash_alert('Prefactura '.$prefact->PRFA_CODIGO.' enviada al correo "'.$to.'".', 'success');
        } else {
            flash_alert('Prefactura no se encuentra activada. No se puede enviar el correo.', 'danger');
        }

        return redirect()->back();
    }

    /** Auditoría 2026-12: acciones válidas del enlace del correo => [clase, texto]. */
    protected const DECISIONES = ['approve' => ['success', 'aprobada'], 'decline' => ['danger', 'rechazada']];

    /**
     * Enlace del correo (GET). Auditoría 2026-12: antes aprobaba/rechazaba aquí mismo, así que los escáneres
     * de enlaces del correo disparaban la acción. Ahora solo valida (sin gastar el token) y pide confirmar
     * con un formulario POST (confirmApprovalOrDenial, con CSRF).
     */
    public function handleApprovalOrDenial($id, $token, $action)
    {
        $error = $this->errorDecision($action, $prefact = Prefactura::with('cliente', 'lote')->find($id), $token);
        if ($error) {
            return response()->view($this->vista('confirmarDecision'), ['error' => $error, 'prefact' => null, 'action' => null], 404);
        }

        return view($this->vista('confirmarDecision'), [
            'error' => null, 'prefact' => $prefact, 'action' => $action, 'class' => self::DECISIONES[$action],
            'url' => route($this->route.'.handleApprovalOrDenial.confirmar', [$prefact->PRFA_ID, $token, $action]),
        ]);
    }

    /** Auditoría 2026-12: ejecuta la decisión confirmada (POST). Revalida todo y bloquea token y prefactura. */
    public function confirmApprovalOrDenial($id, $token, $action)
    {
        $error = null;
        $usado = null;
        $prefact = null;
        if (! array_key_exists($action, self::DECISIONES)) {
            $error = 'Acción no válida.'; // antes: 500 y token gastado
        } else {
            DB::transaction(function () use ($id, $token, $action, &$error, &$usado, &$prefact) {
                $prefact = Prefactura::query()->whereKey($id)->lockForUpdate()->first();
                $tk = $prefact ? ClienteToken::getTokenParaUso($token, $prefact->CLIE_ID, $prefact->PRFA_ID) : null;
                if ($error = $this->errorDecision($action, $prefact, $tk)) {
                    return;
                }
                if ($action === 'approve') {
                    $prefact->markAsApproved();
                } else {
                    // Igual que preDestroy (suelta los apuntamientos) pero sin su redirect de la oficina.
                    $prefact->apuntamientos()->update(['PRFA_ID' => null]);
                    ServiciosPrefacturaServicio::soltar($prefact);
                    $prefact->markAsDeclined();
                }
                $tk->markAsUsed();
                $usado = $tk;
            });
        }
        if ($error) {
            return response()->view($this->vista('confirmarDecision'), ['error' => $error, 'prefact' => null, 'action' => null], 422);
        }
        $prefact->load('cliente', 'lote');
        $token = $usado;
        $class = self::DECISIONES[$action];

        return view($this->vista('decisionCliente'), compact('prefact', 'token', 'class'));
    }

    /**
     * Auditoría 2026-12: motivo por el que no se puede decidir (null = se puede).
     * $token: el texto del enlace o el ClienteToken ya buscado.
     */
    protected function errorDecision($action, ?Prefactura $prefact, $token): ?string
    {
        if (! array_key_exists($action, self::DECISIONES)) {
            return 'Acción no válida.';
        }
        if (! $prefact) {
            return 'La prefactura no existe o ya fue rechazada.';
        }
        $valido = $token instanceof ClienteToken ? $token
            : ClienteToken::getToken($token, $prefact->CLIE_ID, $prefact->PRFA_ID);
        if (! $valido) {
            return 'El enlace no es válido, ya se usó o venció.';
        }
        if (! isset($prefact->PRFA_FECHAPREFACTURADO) || isset($prefact->PRFA_FECHAACEPTACION) || $prefact->trashed()) {
            return 'La prefactura ya fue aprobada o rechazada.';
        }

        return null;
    }

    public function downloadDetailExcel($id)
    {
        $prefact = Prefactura::with([
            'lote',
        ])->findOrFail($id);

        $excelService = new PrefacturaExcelServicio;
        $excelPath = $excelService->buildDetailExcel($prefact);

        return response()->download($excelPath)->deleteFileAfterSend();
    }

    public function downloadSummaryPdf($id)
    {

        $prefact = Prefactura::with([
            'lote',
            'cliente',
        ])->findOrFail($id);

        if (! isset($prefact->PRFA_CODIGO)) {
            flash_alert('Prefactura no tiene código.', 'danger');

            return redirect()->back();
        }

        $pdfService = new PrefacturaPdfServicio;
        $pdfPath = $pdfService->buildSummaryPdf($prefact);

        return response()->file($pdfPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($pdfPath).'"',
        ])->deleteFileAfterSend();
    }
}
