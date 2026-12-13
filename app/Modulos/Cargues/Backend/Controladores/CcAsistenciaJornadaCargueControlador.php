<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcAsistenciaJornadaCargue;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcTerceroPlanta;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class CcAsistenciaJornadaCargueControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.asistencias-jornadas-cargues';

    protected $vista = 'cargues::asistencias-jornadas-cargues';

    protected $class = CcAsistenciaJornadaCargue::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        // Array para mostrar el nombre del tercero
        $arrTerceros = Tercero::get()
            ->pluck('TERC_NOMBRE', 'TERC_ID')
            ->toArray();

        // Array para mostrar el nombre de la planta
        $arrPlantas = CcPlanta::get()
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        $query = CcAsistenciaJornadaCargue::select([
            'CASI_ID',
            'TERC_ID',
            'PLNT_ID',
            'CASI_TIPO_PERSONAL',
            'CASI_TIPO_JORNADA',
            'CASI_DIA_DESCANSO',
            'CASI_GRUPO',
            'CASI_FECHA',
            'CASI_HORAENTRADA',
            'CASI_HORASALIDA',
            'CASI_HORASTRABAJADAS',
            'CASI_HORASEXTRAS',
            'CASI_HORASEXTRASDIURNAS',
            'CASI_HORASEXTRASNOCTURNAS',
            'CASI_ESTADO',
            'CASI_OBSERVACIONES',
            'CASI_CREADOPOR',
            'CASI_FECHACREADO',
            'CASI_MODIFICADOPOR',
            'CASI_FECHAMODIFICADO',

        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        PlantaAccessServicio::aplicarEnQuery($query);

        return DataTables::eloquent($query)

          // Mostrar ID del tercero
            ->editColumn('TERC_ID', function ($row) use ($arrTerceros) {
                $nombre = e($arrTerceros[$row->TERC_ID] ?? $row->TERC_ID);

                // Esta asistencia es de UNA sola persona (así está
                // armada la tabla, necesario para calcular horas por
                // persona), pero si se creó junto con otras desde el
                // mismo "Guardar" (varias personas marcadas a la vez
                // en Crear), se agrupan visualmente mostrando con
                // quién más se creó -- sin tocar la base de datos.
                if ($row->CASI_FECHACREADO) {
                    $companeros = CcAsistenciaJornadaCargue::where('CASI_FECHACREADO', $row->CASI_FECHACREADO)
                        ->where('CASI_CREADOPOR', $row->CASI_CREADOPOR)
                        ->where('CASI_ID', '!=', $row->CASI_ID)
                        ->pluck('TERC_ID')
                        ->map(fn ($id) => $arrTerceros[$id] ?? $id);

                    if ($companeros->isNotEmpty()) {
                        $total = $companeros->count() + 1;
                        $nombre .= ' <span class="label label-info" data-tooltip="tooltip" '
                            .'title="Creada junto con: '.e($companeros->implode(', ')).'">'
                            .$total.' personas</span>';
                    }
                }

                return $nombre;
            })
            // Mostrar nombre de la planta
            ->editColumn('PLNT_ID', function ($row) use ($arrPlantas) {
                return $arrPlantas[$row->PLNT_ID] ?? $row->PLNT_ID;
            })

            ->editColumn('CASI_TIPO_PERSONAL', function ($row) {
                return match ($row->CASI_TIPO_PERSONAL) {
                    'AUXILIAR' => 'Auxiliar',
                    'ADMINISTRATIVO' => 'Supervisor',
                    default => $row->CASI_TIPO_PERSONAL ?? '—',
                };
            })
            ->editColumn('CASI_TIPO_JORNADA', function ($row) {
                return match ($row->CASI_TIPO_JORNADA) {
                    'OPERATIVO' => 'Operativo',
                    'ADMINISTRATIVO' => 'Supervisor',
                    default => $row->CASI_TIPO_JORNADA ?? '—',
                };
            })
            ->editColumn('CASI_DIA_DESCANSO', function ($row) {
                return match ((string) $row->CASI_DIA_DESCANSO) {
                    '1' => 'Sí',
                    '0' => 'No',
                    default => '—',
                };
            })
            ->editColumn('CASI_GRUPO', function ($row) {
                return match ($row->CASI_GRUPO) {
                    'G1' => 'Grupo 1',
                    'G2' => 'Grupo 2',
                    default => $row->CASI_GRUPO ?? '—',
                };
            })
            ->addColumn('UMBRAL', function ($row) {
                /*
     * Umbral de horas ordinarias aplicado a este registro (informativo,
     * no se guarda en BD: se deriva igual que en afterSave()).
     */
                if ($row->CASI_TIPO_JORNADA === 'ADMINISTRATIVO') {
                    $diaSemanaISO = $row->CASI_FECHA
                        ? Carbon::parse($row->CASI_FECHA)->dayOfWeekIso
                        : null;

                    return $diaSemanaISO == 6
                        ? '0h (Supervisor - Sábado, todo es extra)'
                        : '9h pagadas / 10h permanencia (Supervisor L-V)';
                }

                return $row->CASI_DIA_DESCANSO
                    ? '8.4h pagadas / 9.4h permanencia (Auxiliar con Descanso)'
                    : '7h pagadas / 8h permanencia (Auxiliar)';
            })

            // --- Filtros de columna ---

            ->filterColumn('TERC_ID', function ($query, $keyword) use ($arrTerceros) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrTerceros, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('TERC_ID', $ids);
            })

            ->filterColumn('PLNT_ID', function ($query, $keyword) use ($arrPlantas) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrPlantas, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('PLNT_ID', $ids);
            })

            ->filterColumn('CASI_TIPO_PERSONAL', function ($query, $keyword) {
                $keyword = mb_strtolower(trim($keyword));
                if (str_starts_with($keyword, 'sup')) {
                    $query->where('CASI_TIPO_PERSONAL', 'ADMINISTRATIVO');
                } elseif (str_starts_with($keyword, 'aux')) {
                    $query->where('CASI_TIPO_PERSONAL', 'AUXILIAR');
                } else {
                    $query->where('CASI_TIPO_PERSONAL', 'ilike', "%{$keyword}%");
                }
            })

            ->filterColumn('CASI_TIPO_JORNADA', function ($query, $keyword) {
                $keyword = mb_strtolower(trim($keyword));
                if (str_starts_with($keyword, 'sup')) {
                    $query->where('CASI_TIPO_JORNADA', 'ADMINISTRATIVO');
                } elseif (str_starts_with($keyword, 'ope')) {
                    $query->where('CASI_TIPO_JORNADA', 'OPERATIVO');
                } else {
                    $query->where('CASI_TIPO_JORNADA', 'ilike', "%{$keyword}%");
                }
            })

            ->filterColumn('CASI_DIA_DESCANSO', function ($query, $keyword) {
                $keyword = mb_strtolower(trim($keyword));
                if (str_starts_with($keyword, 's')) {
                    $query->where('CASI_DIA_DESCANSO', 1);
                } elseif (str_starts_with($keyword, 'n')) {
                    $query->where('CASI_DIA_DESCANSO', 0);
                } else {
                    $query->whereRaw('1 = 0');
                }
            })

            ->filterColumn('CASI_GRUPO', function ($query, $keyword) {
                $keyword = mb_strtolower(trim($keyword));
                if (str_contains($keyword, '1')) {
                    $query->where('CASI_GRUPO', 'G1');
                } elseif (str_contains($keyword, '2')) {
                    $query->where('CASI_GRUPO', 'G2');
                } else {
                    $query->where('CASI_GRUPO', 'ilike', "%{$keyword}%");
                }
            })

            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash
                    ? parent::buttonRestore($row, $model)
                    : parent::buttonEdit($row))
                    .$this->buttonDelete($row, 'CASI_ID', ! $trash);
            }, false)
            ->rawColumns(['TERC_ID', 'action'])
            ->make(true);

    }

    /**
     * Construye arrays para usarlos en los selects.
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrTerceros = Tercero::get()
            ->pluck('TERC_NOMBRE', 'TERC_ID')
            ->toArray();

        $arrPlantas = CcPlanta::where('PLNT_ESTADO', 'ACTIVO')
            ->when(PlantaAccessServicio::plantaIdsPermitidos(), function ($q, $ids) {
                $q->whereIn('PLNT_ID', $ids);
            })
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        $arrEstados = [
            'ACTIVO' => 'ACTIVO',
            'INACTIVO' => 'INACTIVO',
        ];

        return compact(
            'arrTerceros',
            'arrPlantas',
            'arrEstados'
        ) + ['route' => $this->route];
    }

    /**
     * Crea UNA Asistencia de Jornada de Cargue por cada persona
     * seleccionada en "Personal Asignado" (en la pantalla de Crear
     * ese campo ahora es un multiselect: llega como TERC_ID[]). Todas
     * las asistencias creadas comparten los mismos datos comunes
     * (Planta, Tipo de Personal, Tipo de Jornada, Fecha, Hora de
     * Entrada, Estado, Observaciones, etc.) — solo cambia a quién
     * pertenece cada registro.
     *
     * Editar sigue siendo de UNA sola persona a la vez, sin ningún
     * cambio: sigue usando el store()/update() genéricos heredados de
     * Controller.php (este método solo sobrescribe store()).
     *
     * @return Response
     */
    public function store()
    {
        $data = $this->getRequest();

        abort_unless(PlantaAccessServicio::puedeVerPlanta($data['PLNT_ID'] ?? null), 403, 'No tienes permiso para crear registros en esa planta.');

        $terceroIds = $data['TERC_ID'] ?? null;

        // Si por algún motivo llega como un solo valor (por ejemplo,
        // una operación offline vieja que ya estaba en la cola antes
        // de este cambio) se normaliza a array de un elemento, para
        // que el mismo código sirva en los dos casos.
        if (! is_array($terceroIds)) {
            $terceroIds = filled($terceroIds) ? [$terceroIds] : [];
        }

        $terceroIds = collect($terceroIds)
            ->filter(fn ($id) => filled($id))
            ->unique()
            ->values();

        if ($terceroIds->isEmpty()) {
            return redirect()->back()
                ->withErrors(['TERC_ID' => 'Debe seleccionar al menos una persona en "Personal Asignado".'])
                ->withInput();
        }

        // Los demás campos (Planta, Fecha, Hora, Estado, etc.) son
        // los mismos para todas las personas seleccionadas: se
        // validan UNA sola vez aquí (sin TERC_ID, que ya se validó
        // arriba por separado, porque ahora puede venir como array).
        $camposComunes = collect($data)->except('TERC_ID')->all();

        $reglas = CcAsistenciaJornadaCargue::rules();
        unset($reglas['TERC_ID']);

        $validador = Validator::make($camposComunes, $reglas);

        if ($validador->fails()) {
            return redirect()->back()->withErrors($validador)->withInput();
        }

        $idsValidos = Tercero::whereIn('TERC_ID', $terceroIds)->pluck('TERC_ID');

        if ($idsValidos->isEmpty()) {
            return redirect()->back()
                ->withErrors(['TERC_ID' => 'Ninguna de las personas seleccionadas es válida.'])
                ->withInput();
        }

        $creados = [];

        foreach ($idsValidos as $terceroId) {
            $model = new CcAsistenciaJornadaCargue;
            $model->fill($camposComunes + ['TERC_ID' => $terceroId]);
            $model = $this->beforeSave($model);
            $model->save();
            $model = $this->afterSave($model, $camposComunes);

            $creados[] = $model;
        }

        flash_alert(
            count($creados).' Asistencia(s) de Jornada de Cargue creada(s) exitosamente.',
            'success'
        );

        return redirect()->route($this->route.'.index');
    }

    public function auxiliaresPorPlanta(Request $request)
    {
        $request->validate([
            'id' => ['required', 'integer'],
            'tipo_personal' => ['nullable', 'in:AUXILIAR,ADMINISTRATIVO'],
        ]);

        $consulta = CcTerceroPlanta::query()
            ->where('PLNT_ID', $request->id)
            ->where('CTP_ESTADO', 'ACTIVO')
            ->whereHas('tercero')
            ->with('tercero');

        // Si selecciona un tipo, filtrar por ese tipo.
        // Si no selecciona ninguno, mostrar todo el personal activo de la planta.
        if ($request->filled('tipo_personal')) {
            $consulta->where(
                'CTP_TIPO_PERSONAL',
                $request->tipo_personal
            );
        }

        $personas = $consulta->get()
            ->map(function ($asignacion) {
                return [
                    'TERC_ID' => $asignacion->TERC_ID,
                    'TERC_NOMBRE' => $asignacion->tercero->TERC_NOMBRE,
                ];
            })
            ->unique('TERC_ID')
            ->values();

        return response()->json($personas);
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $asistencia = CcAsistenciaJornadaCargue::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($asistencia->PLNT_ID), 403, 'No tienes permiso para ver/editar esta planta.');

        $arrAuxiliaresSeleccionado = [];

        if ($asistencia->TERC_ID) {
            $auxiliar = Tercero::find($asistencia->TERC_ID);

            if ($auxiliar) {
                $arrAuxiliaresSeleccionado = [
                    $auxiliar->TERC_ID => $auxiliar->TERC_NOMBRE,
                ];
            }
        }

        return view($this->vista('edit'),
            compact(
                'asistencia',
                'arrAuxiliaresSeleccionado'
            ) + $this->getArrays()
        );
    }

    /**
     * Actualiza validando que la planta actual y la nueva estén permitidas.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        $asistencia = CcAsistenciaJornadaCargue::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($asistencia->PLNT_ID), 403, 'No tienes permiso para editar esta planta.');
        abort_unless(PlantaAccessServicio::puedeVerPlanta(request()->input('PLNT_ID')), 403, 'No tienes permiso para mover este registro a esa planta.');

        return parent::update($id);
    }

    /**
     * Elimina validando que el registro pertenezca a una planta permitida.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        $asistencia = CcAsistenciaJornadaCargue::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($asistencia->PLNT_ID), 403, 'No tienes permiso para eliminar este registro.');

        return parent::destroy($id);
    }

    protected function beforeSave($model)
    {
        /*
         * Hora de Entrada / Hora de Salida ahora se diligencian en
         * formato 12 horas con AM/PM (ej. "07:00 AM"), igual que en
         * Control Cargues. Se normaliza aquí a "H:i:s" (24 horas), que
         * es lo que espera la columna de la base de datos y lo que usan
         * los cálculos de horas trabajadas/extras más abajo.
         */
        if (filled($model->CASI_HORAENTRADA)) {
            $model->CASI_HORAENTRADA = Carbon::parse(
                $model->CASI_HORAENTRADA
            )->format('H:i:s');
        }

        if (filled($model->CASI_HORASALIDA)) {
            $model->CASI_HORASALIDA = Carbon::parse(
                $model->CASI_HORASALIDA
            )->format('H:i:s');
        }

        if ($model->CASI_HORAENTRADA && $model->CASI_HORASALIDA) {

            $entrada = Carbon::parse($model->CASI_HORAENTRADA);
            $salida = Carbon::parse($model->CASI_HORASALIDA);

            // Si la salida es menor que la entrada,
            // significa que la jornada terminó al día siguiente.
            if ($salida->lessThan($entrada)) {
                $salida->addDay();
            }

            $minutosTotales = $entrada->diffInMinutes($salida);

            /*
             * ==========================================================
             * DETERMINAR FIN DE JORNADA NORMAL
             * ==========================================================
             */

            if ($model->CASI_TIPO_JORNADA === 'ADMINISTRATIVO') {

                /*
                 * SUPERVISOR (Jornada Administrativa).
                 *
                 * El turno Administrativo es solo para Supervisores
                 * (CASI_TIPO_PERSONAL = ADMINISTRATIVO). El umbral es el
                 * mismo en Sibaté y en Amagá.
                 *
                 * Lunes a viernes:
                 * 10 horas de permanencia - 1 hora de almuerzo
                 * = 9 horas pagadas.
                 *
                 * Sábado: todo el tiempo trabajado es hora extra
                 * (umbral de horas ordinarias = 0).
                 */

                $diaSemanaISO = $model->CASI_FECHA
                    ? Carbon::parse($model->CASI_FECHA)->dayOfWeekIso
                    : null; // 1=lunes ... 6=sabado, 7=domingo

                $permanenciaNormal = ($diaSemanaISO == 6) ? 0 : (10 * 60);

            } else {

                /*
                 * AUXILIAR (Jornada Operativa).
                 *
                 * El umbral es el MISMO en Sibaté y en Amagá (antes
                 * dependia de Planta/Grupo, se corrigio).
                 *
                 * Sin Dia de Descanso Programado:
                 * 8 horas de permanencia - 1 hora de almuerzo
                 * = 7 horas pagadas.
                 *
                 * Con Dia de Descanso Programado:
                 * 9.4 horas de permanencia - 1 hora de almuerzo
                 * = 8.4 horas pagadas.
                 */

                $permanenciaNormal = $model->CASI_DIA_DESCANSO
                    ? (int) round(9.4 * 60)
                    : (8 * 60);
            }

            // La salida normal se desplaza segun la entrada real.
            $horaFinJornada = $entrada->copy()
                ->addMinutes($permanenciaNormal);

            /*
             * ==========================================================
             * HORAS TRABAJADAS
             * ==========================================================
             *
             * La hora de almuerzo (1h, no remunerada) se descuenta al
             * completar la permanencia normal del dia.
             *
             * Caso especial: sabado de Supervisor (permanencia normal
             * = 0, todo el tiempo trabajado es hora extra). Confirmado
             * con el usuario: ese dia NUNCA se descuenta almuerzo, sin
             * importar cuantas horas se trabajen -- se paga como extra
             * la totalidad de lo trabajado.
             */
            $minutosTrabajados = $minutosTotales;

            if ($permanenciaNormal > 0 && $minutosTrabajados >= $permanenciaNormal) {
                $minutosTrabajados -= 60;
            }

            $horasTrabajadas =
                round($minutosTrabajados / 60, 2);

            /*
             * ==========================================================
             * HORAS EXTRAS
             * ==========================================================
             */

            $minutosExtras = 0;
            $minutosExtrasDiurnas = 0;
            $minutosExtrasNocturnas = 0;

            if ($salida->greaterThan($horaFinJornada)) {

                /*
                 * Total de horas extras.
                 */
                $minutosExtras =
                    $horaFinJornada->diffInMinutes($salida);

                /*
                 * ======================================================
                 * FRANJAS HORARIAS
                 *
                 * Diurna: 06:00 - 19:00
                 * Nocturna: 19:00 - 06:00
                 * ======================================================
                 */

                $inicioExtra = $horaFinJornada->copy();

                /*
                 * Calculamos la parte diurna de las extras.
                 *
                 * Si la hora de inicio de extra está antes de las 06:00,
                 * el cálculo diurno empieza a las 06:00.
                 */
                $inicioDiurno = $inicioExtra->copy()->setTime(6, 0, 0);
                $finDiurno = $inicioExtra->copy()->setTime(19, 0, 0);

                if ($inicioExtra->lessThan($inicioDiurno)) {
                    $inicioCalculoDiurno = $inicioDiurno;
                } else {
                    $inicioCalculoDiurno = $inicioExtra;
                }

                if (
                    $inicioCalculoDiurno->lessThan($finDiurno) &&
                    $salida->greaterThan($inicioCalculoDiurno)
                ) {

                    $finCalculoDiurno = $salida->copy();

                    if ($finCalculoDiurno->greaterThan($finDiurno)) {
                        $finCalculoDiurno = $finDiurno;
                    }

                    if ($finCalculoDiurno->greaterThan($inicioCalculoDiurno)) {
                        $minutosExtrasDiurnas =
                            $inicioCalculoDiurno->diffInMinutes(
                                $finCalculoDiurno
                            );
                    }
                }

                /*
                 * ======================================================
                 * PARTE NOCTURNA
                 * ======================================================
                 *
                 * Para una jornada que termina después de las 19:00,
                 * las extras nocturnas comienzan a las 19:00.
                 */
                $inicioNocturno =
                    $inicioExtra->copy()->setTime(19, 0, 0);

                if ($inicioExtra->greaterThanOrEqualTo($inicioNocturno)) {

                    $minutosExtrasNocturnas =
                        $inicioExtra->diffInMinutes($salida);

                } elseif ($salida->greaterThan($inicioNocturno)) {

                    $minutosExtrasNocturnas =
                        $inicioNocturno->diffInMinutes($salida);
                }
            }

            /*
             * ==========================================================
             * GUARDAR RESULTADOS
             * ==========================================================
             */

            $model->CASI_HORASTRABAJADAS =
                $horasTrabajadas;

            $model->CASI_HORASEXTRAS =
                round($minutosExtras / 60, 2);

            $model->CASI_HORASEXTRASDIURNAS =
                round($minutosExtrasDiurnas / 60, 2);

            $model->CASI_HORASEXTRASNOCTURNAS =
                round($minutosExtrasNocturnas / 60, 2);

        } else {

            $model->CASI_HORASTRABAJADAS = null;
            $model->CASI_HORASEXTRAS = null;
            $model->CASI_HORASEXTRASDIURNAS = null;
            $model->CASI_HORASEXTRASNOCTURNAS = null;
        }

        return $model;
    }
}
