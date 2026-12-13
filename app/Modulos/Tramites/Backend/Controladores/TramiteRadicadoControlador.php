<?php

namespace App\Modulos\Tramites\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use Yajra\DataTables\Facades\DataTables;

class TramiteRadicadoControlador extends Controller
{
    protected $route = 'workflows.tramitesradicados';

    protected $vista = 'tramites::tramitesradicados';

    protected $class = TramiteRadicado::class;

    public function __construct()
    {
        parent::__construct();
        // Auditoría 2026-12: show solo tenía «auth». Lo usan quien lista, radica (tras crear) y quien
        // diligencia/autoriza fases (edit redirige a show al finalizar), por eso el OR de los tres.
        $this->middleware('permission:tramiteradicado-index|tramiteradicado-create|tramiteradicado-edit,web', ['only' => ['show']]);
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

        $query = TramiteRadicado::onlyAuthorized()
            ->join('TRAMITES', 'TRAMITES.TRAM_ID', '=', 'TRAMITESRADICADOS.TRAM_ID')
            ->leftJoin('TERCEROS', 'TERCEROS.TERC_ID', '=', 'TRAMITESRADICADOS.TERC_ID')
            ->select([
                'TRAMITESRADICADOS.TRRA_ID',
                'TRAMITES.TRAM_ID',
                'TRAMITES.TRAM_NOMBRE',
                'TERCEROS.TERC_IDENTIFICACION',
                'TRRA_CREADOPOR',
                'TRRA_FECHACREADO',
            ]);

        // Roles que, además de Admin y SST, ven TODOS los radicados de
        // los trámites a los que ya tienen acceso por su rol (no solo
        // los que ellos mismos crearon) -- por ejemplo, un supervisor
        // que revisa lo que radican varias personas a su cargo. Para
        // agregar otro rol con esta misma visibilidad amplia, basta con
        // sumarlo a este arreglo.
        $rolesVenTodosLosRadicados = ['admin', 'sst', 'Workflow-celsia'];

        if (! \Auth::user()->hasAnyRole($rolesVenTodosLosRadicados)) {
            $query = $query->where('TRAMITESRADICADOS.TRRA_CREADOPOR', '=', \Auth::user()->username);
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($trash) {
                return $this->buttonShow($row).
                        ($row->tramite_finalizado ? '' : $this->buttonEdit($row)).
                        $this->buttonDelete($row, 'TRRA_ID', ! $trash); // se agrega campo eliminar
            }, false)
            ->addColumn('progress_fase', function ($row) {
                return $this->buildProgressBar($row);
            }, false)
            ->rawColumns(['progress_fase', 'action'])
            ->make(true);
    }

    /**
     * Contruye html para barra de progreso del tramite radicado.
     *
     * @param  Model  $row
     * @return Html
     */
    private function buildProgressBar($row)
    {
        $label = $row->tramite_finalizado
                        ? ($row->progress_fase == 100 ? ['success', 'finalizado'] : ['danger', 'no aprobado'])
                        : ['info', 'en proceso'];

        return '<div class="progress" style="margin-bottom: 0px;">
					<div class="progress-bar progress-bar-'.$label[0].'" role="progressbar" aria-valuenow="'.$row->progress_fase.'" aria-valuemin="0" aria-valuemax="100" style="min-width: 2em;width:'.$row->progress_fase.'%">'.
                    $row->progress_fase.'%
					</div>
				</div>
                <div class="labels" style="display: flex; justify-content: space-between; margin-top: 4px;">
				    <span class="label label-'.$label[0].'">'.$label[1].'</span>'.
                    ($row->current_fase > 0 ? '<span class="label label-default">'.$row->current_fase.'/'.$row->tramite->total_fases.'</span>' : '').
                '</div>';
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrTramites = Tramite::onlyAuthorized()->has('tramitesfases')->select(['TRAM_ID', 'TRAM_NOMBRE'])->get();
        $arrTramites = model_to_array($arrTramites, 'TRAM_NOMBRE');
        $arrTerceros = model_to_array(Tercero::class, expression_concat(['TERC_IDENTIFICACION', 'TERC_NOMBRE'], 'TERCERO', null, ' - '));

        return compact('arrTramites', 'arrTerceros') + ['route' => $this->route];
    }

    /**
     * Ver detalles y avace del trámite radicado
     *
     * @param  int  $id
     * @return Response
     */
    public function show($id)
    {
        $tramiteradicado = ($id instanceof TramiteRadicado)
            ? $id
            : TramiteRadicado::with([
                'tramite',
                'tramite.tramitesfases',
                'tramitesdatos',
                'tramitesdatos.tramitefase',
                'tramitesdatos.tramitecampo',
                'historicofases',
                'historicofases.tramitefase',
            ])
                ->findOrFail($id);

        $tramitesdatos = $tramiteradicado->tramitesdatos;

        $faseorden = $tramiteradicado->tramite_finalizado
            ? null
            : TramiteFase::where('TRAM_ID', $tramiteradicado->TRAM_ID)
                ->whereNotIn('TRFA_ID', $tramitesdatos->pluck('TRFA_ID')->unique())
                ->orderby('TRFA_ORDEN', 'ASC')
                ->first();

        // Si usuario no tiene el rol requerido para diligenciar la fase actual, será redirigido a show
        if (isset($faseorden->ROLE_ID) && \Auth::guard('web')->user()->hasRole($faseorden->ROLE_ID)) {
            return redirect()->route($this->route.'.edit', $id)->send();
        }

        $motivoRechazo = $this->getMotivoRechazo($tramiteradicado, $faseorden);

        $arrPanelHistoricoFases = $this->getDataPanelFases($tramiteradicado);

        return view($this->vista('show'), compact('tramiteradicado', 'faseorden', 'arrPanelHistoricoFases', 'motivoRechazo'));
    }

    /**
     * Al finalizar creación o actualización, redirige a la vista.
     *
     * @param  Model  $model
     * @return Response
     */
    protected function redirect($model, $route = null)
    {
        if (isset($model)) {
            return redirect()->route($this->route.'.edit', $model->getKey())->send();
        } else {
            return redirect()->route($this->route.'.index')->send();
        }
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $tramiteradicado = ($id instanceof TramiteRadicado)
            ? $id
            : TramiteRadicado::with('tramite', 'tramite.tramitesfases', 'tramitesdatos')
                ->findOrFail($id);

        $tramiteisended = $tramiteradicado->tramite_finalizado;
        if ($tramiteisended) {
            flash_alert('Trámite '.$tramiteradicado->TRRA_ID.' finalizado.', 'success');

            return redirect()->route($this->route.'.show', $tramiteradicado)->send();
        }

        $tramitesdatos = $tramiteradicado->tramitesdatos;

        $tramitescampos = TramiteCampo::join('TRAMITESFASES', 'TRAMITESFASES.TRFA_ID', '=', 'TRAMITESCAMPOS.TRFA_ID')
            ->join('TRAMITES', 'TRAMITES.TRAM_ID', '=', 'TRAMITESFASES.TRAM_ID')
            ->where('TRAMITES.TRAM_ID', '=', $tramiteradicado->TRAM_ID)->orderBy('TRAMITESCAMPOS.TRCA_ORDER', 'ASC');

        $faseorden = TramiteFase::where('TRAM_ID', $tramiteradicado->TRAM_ID);

        if ($tramitesdatos->count() == 0) {
            // Sí no tiene datos, debe ir a la primera fase del trámite
            $faseorden = $faseorden->where('TRFA_ORDEN', 1)->first();
            $tramitescampos->where('TRAMITESFASES.TRFA_ORDEN', $faseorden->TRFA_ORDEN);
        } else {
            $faseorden = $faseorden->whereNotIn('TRFA_ID', $tramitesdatos->pluck('TRFA_ID')->unique())
                ->orderby('TRFA_ORDEN', 'ASC')
                ->first();

            $tramitescampos->where('TRAMITESFASES.TRFA_ID', $faseorden->TRFA_ID ?? null);
        }

        if (isset($faseorden)) {
            // Si usuario no tiene el rol requerido para diligenciar la fase actual, será redirigido a show
            if (isset($faseorden->ROLE_ID) && ! \Auth::guard('web')->user()->hasRole($faseorden->ROLE_ID)) {
                return redirect()->route($this->route.'.show', $id)->send();
            }

            // Sí la TramiteFase requiere autorizacion, entonces hace unión con la tabla de Autorizadores y condiciona a que sea la persona logueada
            if ($faseorden->TRFA_REQAUTORIZACION == 'SI') {
                $tramitescampos->join('TRAMITESAUTORIZADORES', 'TRAMITESAUTORIZADORES.TRFA_ID', '=', 'TRAMITESFASES.TRFA_ID')
                    ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'TRAMITESAUTORIZADORES.TERC_ID')
                    ->where('TERCEROS.TERC_IDENTIFICACION', \Auth::guard('web')->user()->cedula);
            }
            $tramitescampos = $tramitescampos->get();
        } else {

            $tramitescampos = [];
        }

        // variable que contiene las fases en caso de que esté FINALIZADO
        $fasesended = null;

        if ($tramiteisended) {
            // Fases del trámite con un distinct() por usuario
            $fasesended = TramiteFase::join('TRAMITESDATOS', 'TRAMITESDATOS.TRFA_ID', '=', 'TRAMITESFASES.TRFA_ID')
                ->where('TRAMITESDATOS.TRRA_ID', $id)
                ->select(['TRFA_NOMBRE', 'TRDA_CREADOPOR'])->distinct()->get();
        }

        $motivoRechazo = $this->getMotivoRechazo($tramiteradicado, $faseorden);

        return view($this->vista('edit'), compact('tramiteradicado', 'tramitescampos', 'id', 'faseorden', 'tramiteisended', 'fasesended', 'motivoRechazo'));
    }

    /**
     * Obtiene los datos de la fase trámite si fue previamente rechazada
     *
     * @param  Collection<TramiteDato>  $tramiteradicado
     * @param  TramiteFase  $faseorden
     * @return TramiteDato
     */
    public function getMotivoRechazo($tramiteradicado, $faseorden)
    {
        return (isset($tramiteradicado->tramite_finalizado))
            ? null
            : $tramiteradicado->tramitesdatoseliminados
                ->where('TRFA_ORDEN', $faseorden->TRFA_ORDEN + 1)
                ->where('TRCA_TYPE', 'textarea')
                ->first();
    }

    /**
     * Si el tramite radicado es creado por un empleado, se toma el id de prospecto de la sesión.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function beforeSave($model)
    {
        if (session()->has('employee_id')) {
            $model->TERC_ID = session()->get('employee_id');
        }

        return $model;
    }

    /**
     * Contruye array con datos para los paneles de avance del trámite.
     *
     * @param  TramiteRadicado  $tramiteradicado
     * @return array
     */
    private function getDataPanelFases($tramiteradicado)
    {
        $arrPanelHistoricoFases = [];

        $datosGroupFases = $tramiteradicado->tramitesdatos->groupBy('TRFA_ORDEN');
        foreach ($datosGroupFases as $i => $faseWithDatos) {
            $tramitefase = $faseWithDatos->first()->tramitefase;
            $panel['histFaseAnterior'] = null;
            $panel['fechaInicioFase'] = null;
            $panel['fechaCierre'] = null;

            if ($i == 1) {
                $panel['fechaInicioFase'] = $tramiteradicado->TRRA_FECHACREADO;
            } else {
                $panel['histFaseAnterior'] = $tramiteradicado->historicofases
                    ->filter(function ($histFase) use ($tramitefase) {
                        return $tramitefase->TRFA_ORDEN - 1 == $histFase->tramitefase->TRFA_ORDEN;
                    })->first();

                $panel['fechaInicioFase'] = $panel['histFaseAnterior']->TRHF_FECHACREADO ?? null;
            }

            $panel['fechaAns'] = $panel['fechaInicioFase'] ? $panel['fechaInicioFase']->copy()->addDays($tramitefase->TRFA_ANSDIAS) : null;
            $panel['fechaCierre'] = $faseWithDatos->first()->TRDA_FECHACREADO;
            $panel['diffFecha'] = $panel['fechaCierre']->diffInMinutes($panel['fechaAns'], false) / ($tramitefase->TRFA_ANSDIAS * 3600);

            $panel['classPanel'] = 'info';
            if ($panel['diffFecha'] >= 0.25) {
                $panel['classPanel'] = 'success';
            } elseif ($panel['diffFecha'] >= 0) {
                $panel['classPanel'] = 'warning';
            } else {
                $panel['classPanel'] = 'danger';
            }

            $panel['tramitefase'] = $tramitefase;
            $panel['datos'] = $faseWithDatos;
            $arrPanelHistoricoFases[] = $panel;
        }

        return $arrPanelHistoricoFases;
    }
}
