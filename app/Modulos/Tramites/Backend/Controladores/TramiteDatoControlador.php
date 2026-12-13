<?php

namespace App\Modulos\Tramites\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Tramites\Backend\Eventos\TramiteRadicadoFinish;
use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Yajra\DataTables\Facades\DataTables;

class TramiteDatoControlador extends Controller
{
    protected $route = 'workflows.tramitesdatos';

    protected $vista = 'tramites::tramitesdatos';

    protected $class = TramiteDato::class;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:tramitedato-index', ['only' => ['index', 'getData']]);
        $this->middleware('permission:tramitedato-create|tramiteradicado-edit', ['only' => ['create', 'store']]);
        $this->middleware('permission:tramitedato-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:tramitedato-delete', ['only' => ['destroy']]);
        // Auditoría 2026-12: el soporte se descarga desde el detalle del radicado; antes bastaba «auth».
        $this->middleware('permission:tramitedato-index|tramiteradicado-index|tramiteradicado-create|tramiteradicado-edit|tramiteautorizador-index,web', ['only' => ['downloadFile']]);
        // parent::__construct();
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

        $query = TramiteDato::join('TRAMITESCAMPOS', 'TRAMITESCAMPOS.TRCA_ID', '=', 'TRAMITESDATOS.TRCA_ID')
            ->join('TRAMITESFASES', 'TRAMITESFASES.TRFA_ID', '=', 'TRAMITESCAMPOS.TRFA_ID')
            ->join('TRAMITES', 'TRAMITES.TRAM_ID', '=', 'TRAMITESFASES.TRAM_ID')
            ->select([
                'TRAMITESDATOS.TRDA_ID',
                'TRAMITES.TRAM_NOMBRE',
                'TRAMITESFASES.TRFA_ORDEN',
                'TRAMITESFASES.TRFA_NOMBRE',
                'TRAMITESCAMPOS.TRCA_ORDER',
                'TRAMITESCAMPOS.TRCA_NAME',
                'TRAMITESDATOS.TRDA_VALOR',
                'TRAMITESDATOS.TRDA_CREADOPOR',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                // Sin «Editar»: la ruta tramitesdatos.edit no existe (route_resource la excluye)
                return ($trash ? parent::buttonRestore($row, $model) : '').
                        $this->buttonDelete($row, 'TRDA_ID', ! $trash);
            }, false)
            ->make(true);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrTramites = model_to_array(Tramite::class, 'TRAM_NOMBRE');
        $arrTramitesRadicados = model_to_array(TramiteRadicado::class, 'TRRA_ID');
        $arrTramitesFases = model_to_array(TramiteFase::class, 'TRFA_NOMBRE');
        $arrTramitesCampos = model_to_array(TramiteCampo::class, 'TRCA_NAME');

        return compact('arrTramites', 'arrTramitesRadicados', 'arrTramitesFases', 'arrTramitesCampos') + ['route' => $this->route];
    }

    /**
     * Vista ver el formulario parcial de tramitedato
     *
     * @return json
     */
    public function show($id)
    {
        $tramitedato = TramiteDato::findOrFail($id);

        return view($this->vista('show'), compact('tramitedato'));
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store()
    {
        try {
            \DB::beginTransaction();
            [$lastDatoSave, $rechazada] = $this->saveDataAndFiles();
            \DB::commit();
        } catch (\Exception $e) {
            \DB::rollBack();

            $msg = match (true) {
                $e instanceof QueryException => 'Error de base de datos. Intente nuevamente.',
                $e instanceof ValidationException => 'Datos inválidos. Verifique los campos.',
                $e instanceof HttpException => 'Error en el sistema.',
                default => 'Error inesperado. Contacte al soporte.'
            };

            // Log del error completo para diagnóstico
            Log::error("Error en trámite: {$e->getMessage()}", [
                'exception' => $e,
                // Auditoría 2026-12: solo las claves; los valores pueden traer datos personales o claves.
                'input_claves' => array_keys(request()->except('_token')),
            ]);

            flash_alert($e->getCode().': '.$msg, 'danger');

            return redirect()->back()->withInput();
        }

        // Se debe crear una función privada para esto.
        // Tambien se debe definir si debe ir en beginTransaction, ya que si se presenta un error se deben reversar todos los cambios.
        if (isset($lastDatoSave)) {
            if ($rechazada) {
                $prevFase = $lastDatoSave->tramitefase->TRFA_ORDEN - 1;
                $datosRechazo = $lastDatoSave->tramiteradicado->tramitesdatos
                    ->where('TRFA_ORDEN', '>=', $prevFase);
                $historico = $lastDatoSave->tramiteradicado->historicofases
                    ->whereIn('TRFA_ID', $datosRechazo->pluck('TRFA_ID')->unique());

                foreach ($datosRechazo as $dato) {
                    $dato->delete();
                }
                foreach ($historico as $hist) {
                    $hist->delete();
                }
                flash_alert('Trámite '.$lastDatoSave->TRRA_ID.' fue regresado a la fase '.$prevFase, 'warning');
            } else {
                // Se crea registro en TRAMITESRADICADOS_HISTORICOFASES
                $lastDatoSave->tramiteradicado->historicofases()->create([
                    'TRFA_ID' => $lastDatoSave->TRFA_ID,
                ]);
                flash_alert('Datos del Trámite '.$lastDatoSave->TRRA_ID.' han sido creados exitosamente.', 'success');
            }
        } else {
            flash_modal('Error guardando datos en trámite '.$lastDatoSave->TRRA_ID, 'danger');
        }

        // Envío de correo notificando la finalización del trámite radicado.
        try {
            if ($lastDatoSave->tramiteradicado->TRRA_FINALIZADO) {
                event(new TramiteRadicadoFinish($lastDatoSave->tramiteradicado));
            }
        } catch (\Exception $e) {
            flash_alert('Error enviando correo: '.$e->getMessage(), 'danger');
            // throw $e;
        }

        return redirect()->route('workflows.tramitesradicados.edit', $lastDatoSave->TRRA_ID);
    }

    /**
     * Guarda los datos capturados por los campos configurados en las fases de un trámite
     *
     * @param  array  $request  Variable que contiene el request en la petición http
     * @param  array  $files  Variable que contiene todos los archivos del request en la petición http
     * @return array(TramiteDato, string)
     */
    private function saveDataAndFiles()
    {
        $datos = request()->except(['_token', 'submit']);
        $files = request()->allFiles();
        $keysfiles = array_keys($files);
        $TRAM_ID = $datos['TRAM_ID'];
        $TRRA_ID = $datos['TRRA_ID'];
        $TRFA_ID = $datos['TRFA_ID'];

        $arrayFiltrado = Arr::except($datos, ['TRFA_ID', 'TRAM_ID', 'TRRA_ID']);
        $lastDatoSave = null;
        $rechazada = false;
        $savedFiles = [];

        try {
            foreach ($arrayFiltrado as $TRCA_ID => $TRDA_VALOR) {
                // Se determina sí es un campo de tipo File, esto con base en las Keys del arreglo $files
                //   y cuando es un archivo, se mueve al path y se asigna el nombre del archivo al campo
                if (in_array($TRCA_ID, $keysfiles)) {
                    $path = storage_path('app/TramitesDatos');
                    $ext = $files[$TRCA_ID]->getClientOriginalExtension();
                    $filename = 'TramiteR_'.$TRRA_ID.'_Fase_'.$TRFA_ID.'_Campo_'.$TRCA_ID.'.'.$ext;
                    $files[$TRCA_ID]->move($path, $filename);
                    $TRDA_VALOR = $filename;
                    $savedFiles[] = $path.'/'.$filename; // Guardar ruta para posible rollback
                }
                // se guarda el registro de TramiteDato
                $lastDatoSave = TramiteDato::create([
                    'TRAM_ID' => $TRAM_ID,
                    'TRRA_ID' => $TRRA_ID,
                    'TRFA_ID' => $TRFA_ID,
                    'TRCA_ID' => $TRCA_ID,
                    'TRDA_VALOR' => $TRDA_VALOR,
                ]);
                if (! $rechazada) {
                    $rechazada = $this->determinateFaseAuthorized($lastDatoSave);
                }
            }

            $this->determinateFaseEnd($lastDatoSave);

            return [$lastDatoSave, $rechazada];
        } catch (\Exception $e) {
            // Limpiar archivos subidos si hubo error
            foreach ($savedFiles as $filePath) {
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }
            }

            throw $e; // Laravel hará rollback automático de la transacción
        }
    }

    /**
     * Determina sí el TramiteCampo es decisivo para la TramiteFase con dos posibles respuestas y acciones:
     * 	1- TRCA_ISDECISIVE: debe estar configurado en valor SI para el TramiteCampo
     *  2- TRCA_DECISIVEVALUE: valor configurado como en el TramiteCampo que determina el valor correcto
     *
     * @return null || string
     */
    private function determinateFaseAuthorized(TramiteDato $dato)
    {
        $tramitecampo = $dato->tramitecampo;
        $decision = null;

        if ($tramitecampo->TRCA_ISDECISIVE == 'SI') {
            $decision = $tramitecampo->TRCA_DECISIVEVALUE == $dato->TRDA_VALOR ? 'APROBADA' : 'NO APROBADA';
            TramiteDato::create([
                'TRAM_ID' => $dato->tramiteradicado->TRAM_ID,
                'TRRA_ID' => $dato->TRRA_ID,
                'TRFA_ID' => $dato->TRFA_ID,
                'TRCA_ID' => $tramitecampo->TRCA_ID,
                'TRDA_VALOR' => $decision,
            ]);
        }

        return $decision == 'NO APROBADA';
    }

    /**
     * Determina sí es la última fase del trámite y marca el trámite radicado como FINALIZADO.
     *
     * @return TramiteDato
     */
    private function determinateFaseEnd(TramiteDato $dato)
    {
        // Verificamos que el trámite radicado exista
        if (! $dato->tramiteradicado) {
            return;
        }

        // Obtenemos la última fase del trámite (solo el ID)
        $ultimaFaseId = TramiteFase::where('TRAM_ID', $dato->tramiteradicado->TRAM_ID)
            ->max('TRFA_ID');

        // Sí es la última fase del trámite se marca el trámite radicado como FINALIZADO.
        if ($dato->TRFA_ID == $ultimaFaseId) {
            // Actualizar y obtener el modelo actualizado
            $tramiteRadicado = $dato->tramiteradicado;
            $tramiteRadicado->TRRA_FINALIZADO = true;
            $tramiteRadicado->save();

            // Asignar la relación actualizada
            $dato->setRelation('tramiteradicado', $tramiteRadicado);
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
        $tramitedato = TramiteDato::findOrFail($id);

        return view($this->vista('edit'), compact('tramitedato') + $this->getArrays());
    }

    /**
     * Descarga Soporte.
     *
     * @return Response
     */
    public function downloadFile(TramiteDato $dato)
    {
        // Auditoría 2026-12: TRDA_VALOR también guarda texto libre de campos que no son archivo;
        // con «../../.env» se leía cualquier archivo del servidor. Solo el nombre, y dentro de la carpeta.
        $base = realpath(storage_path('app/TramitesDatos'));
        $pathFile = $base ? realpath($base.DIRECTORY_SEPARATOR.basename((string) $dato->TRDA_VALOR)) : false;
        abort_unless($pathFile && str_starts_with($pathFile, $base.DIRECTORY_SEPARATOR) && is_file($pathFile), 404);

        return file_stream($pathFile);
    }
}
