<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcLote;
use App\Modulos\Cargues\Backend\Modelos\CcMuestraTemperatura;
use App\Modulos\Cargues\Backend\Modelos\CcPerfilTemperatura;
use App\Modulos\Cargues\Backend\Modelos\CcPerfilTemperaturaDetalle;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcProducto;
use App\Modulos\Cargues\Backend\Modelos\CcTerceroPlanta;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Yajra\DataTables\Facades\DataTables;

class CcPerfilTemperaturaControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.perfiles-temperaturas';

    protected $vista = 'cargues::perfiles-temperaturas';

    protected $class = CcPerfilTemperatura::class;

    public function __construct()
    {
        parent::__construct();
        // Auditoría 2026-12: show y pdf solo tenían «auth»; piden el permiso de lectura del recurso.
        $this->middleware('permission:'.$this->nameClass.'-index,web', ['only' => ['show', 'pdf']]);
    }

    /**
     * Número máximo de líneas (Fecha/Producto/Lote) que puede tener un
     * mismo Perfil de Temperatura.
     */
    protected $maxFilasCrear = 30;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = CcPerfilTemperatura::select([
            'PETE_ID',
            'PLNT_ID',
            'PETE_BODEGA',
            'PETE_DESCRIPCION',
            'PETE_CREADOPOR',
            'PETE_FECHACREADO',
            'PETE_MODIFICADOPOR',
            'PETE_FECHAMODIFICADO',
        ])->with([
            'planta',
            'detalles.producto',
        ])->withCount('detalles');

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        PlantaAccessServicio::aplicarEnQuery($query);

        return DataTables::eloquent($query)

            // Nombre de la planta
            ->editColumn('PLNT_ID', function ($row) {
                return optional($row->planta)->PLNT_NOMBRE ?? '-';
            })

            ->filterColumn('PLNT_ID', function ($query, $keyword) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = CcPlanta::get()
                    ->pluck('PLNT_NOMBRE', 'PLNT_ID')
                    ->filter(function ($nombre) use ($keywordLower) {
                        return str_contains(mb_strtolower((string) $nombre), $keywordLower);
                    })
                    ->keys()
                    ->all();
                $query->whereIn('PLNT_ID', $ids);
            })

            // Cantidad de líneas (Fecha/Producto/Lote) que tiene el perfil.
            ->addColumn('pete_cant_lineas', function ($row) {
                return $row->detalles_count;
            })

            // Fecha o rango de fechas de las líneas del perfil.
            ->addColumn('pete_fechas', function ($row) {
                $fechas = $row->detalles->pluck('PTDE_FECHA')->filter()->unique()->sort()->values();

                if ($fechas->isEmpty()) {
                    return '-';
                }

                return $fechas->count() === 1
                    ? $fechas->first()
                    : $fechas->first().' a '.$fechas->last();
            })

            // Productos distintos usados en las líneas del perfil.
            ->addColumn('pete_productos', function ($row) {
                $productos = $row->detalles
                    ->pluck('producto.PROD_NOMBRE')
                    ->filter()
                    ->unique()
                    ->values();

                return $productos->isEmpty() ? '-' : $productos->implode(', ');
            })

            // Lotes distintos usados en las líneas del perfil.
            ->addColumn('pete_lotes', function ($row) {
                $lotes = $row->detalles
                    ->pluck('PTDE_LOTE')
                    ->filter()
                    ->unique()
                    ->values();

                return $lotes->isEmpty() ? '-' : $lotes->implode(', ');
            })

            // No. de muestras de cada línea del perfil.
            ->addColumn('pete_muestras', function ($row) {
                $muestras = $row->detalles
                    ->pluck('PTDE_CANTIDAD_MUESTRAS')
                    ->filter(fn ($valor) => $valor !== null)
                    ->values();

                return $muestras->isEmpty() ? '-' : $muestras->implode(', ');
            })

            // Temperatura ambiente de cada línea del perfil.
            ->addColumn('pete_temp_ambiente', function ($row) {
                $temperaturas = $row->detalles
                    ->pluck('PTDE_TEMP_AMBIENTE')
                    ->filter(fn ($valor) => $valor !== null)
                    ->values();

                return $temperaturas->isEmpty() ? '-' : $temperaturas->implode(', ');
            })

            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash
                    ? parent::buttonRestore($row, $model)
                    : (parent::buttonShow($row).parent::buttonEdit($row)
                        .$this->button($row, 'pdf', 'Descargar PDF', 'danger', 'fas fa-file-pdf', [], ['target' => '_blank'])))
                    .$this->buttonDelete($row, 'PETE_ID', ! $trash);
            }, false)
            ->make(true);

    }

    /**
     * Construye arrays para usarlos en los selects.
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        // Lotes con su número visible y, cuando existe, la fecha del
        // cargue correspondiente, para que sea fácil identificar cuál
        // es cuál (se usan solo como sugerencias en el campo de texto
        // libre de Lote).
        $arrLotes = CcLote::query()
            ->with(['cargueProducto.cargue'])
            ->get()
            ->mapWithKeys(function ($lote) {
                $fecha = optional(optional($lote->cargueProducto)->cargue)->CARG_FECHA;
                $etiqueta = $lote->LOTE_NUMERO
                    .($fecha ? ' ('.$fecha.')' : '');

                return [$lote->LOTE_ID => $etiqueta];
            })
            ->toArray();

        // Productos activos, para la lista desplegable de Producto de
        // cada línea.
        $arrProductos = CcProducto::query()
            ->where('PROD_ESTADO', 'ACTIVO')
            ->orderBy('PROD_NOMBRE')
            ->pluck('PROD_NOMBRE', 'PROD_ID')
            ->toArray();

        // Plantas activas
        $arrPlantas = CcPlanta::query()
            ->where('PLNT_ESTADO', 'ACTIVO')
            ->orderBy('PLNT_NOMBRE')
            ->when(PlantaAccessServicio::plantaIdsPermitidos(), function ($q, $ids) {
                $q->whereIn('PLNT_ID', $ids);
            })
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        // Auxiliares activos agrupados por planta (para el campo
        // "Responsable toma de temperatura" de cada línea).
        $auxiliaresPorPlanta = CcTerceroPlanta::query()
            ->where('CTP_ESTADO', 'ACTIVO')
            ->join(
                'TERCEROS',
                'TERCEROS.TERC_ID',
                '=',
                'CC_TERCEROS_PLANTAS.TERC_ID'
            )
            ->orderBy('TERCEROS.TERC_NOMBRE')
            ->get([
                'CC_TERCEROS_PLANTAS.PLNT_ID',
                'CC_TERCEROS_PLANTAS.TERC_ID',
                'TERCEROS.TERC_NOMBRE',
            ])
            ->groupBy('PLNT_ID')
            ->map(function ($auxiliares) {
                return $auxiliares
                    ->pluck('TERC_NOMBRE', 'TERC_ID')
                    ->toArray();
            })
            ->toArray();

        return compact(
            'arrLotes',
            'arrPlantas',
            'arrProductos',
            'auxiliaresPorPlanta'
        ) + [
            'route' => $this->route,
            'maxFilasCrear' => $this->maxFilasCrear,
        ];
    }

    /**
     * Descarga la plantilla de Excel para el "cargue parametrizable"
     * del Registro de Temperatura (botón "Importar Excel" del
     * formulario). Se sirve desde storage/ (no desde public/) porque
     * public/ no es un volumen montado en el contenedor de Docker: un
     * archivo nuevo ahí no se reflejaría sin reconstruir la imagen.
     *
     * @return BinaryFileResponse
     */
    public function descargarPlantillaExcel()
    {
        return response()->download(
            storage_path('app/templates/TemplatePerfilesTemperaturas.xlsx'),
            'CARGUE_PERFILES_TEMPERATURA.xlsx'
        );
    }

    /**
     * Muestra el formulario para editar un registro (encabezado + sus
     * líneas) en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $perfiltemperatura = CcPerfilTemperatura::with(['detalles.producto', 'detalles.muestras'])
            ->findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($perfiltemperatura->PLNT_ID), 403, 'No tienes permiso para ver/editar esta planta.');

        return view($this->vista('edit'), compact('perfiltemperatura') + $this->getArrays());
    }

    /**
     * Muestra el detalle (solo lectura) de un Perfil de Temperatura:
     * el encabezado y todas sus líneas.
     *
     * @param  int  $id
     * @return Response
     */
    public function show($id)
    {
        $perfiltemperatura = CcPerfilTemperatura::with([
            'planta',
            'detalles' => function ($query) {
                $query->orderBy('PTDE_FECHA')->orderBy('PTDE_ID');
            },
            'detalles.producto',
            'detalles.muestras',
        ])->findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerPlanta($perfiltemperatura->PLNT_ID), 403, 'No tienes permiso para ver esta planta.');

        return view($this->vista('show'), compact('perfiltemperatura') + $this->getArrays());
    }

    /**
     * Genera el PDF del Perfil de Temperatura, replicando el formato
     * físico de Sanimax "REGISTRO DE CONTROL DE TEMPERATURA PRODUCTO
     * TERMINADO" (Código CORP-CAL-FOR-022).
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function pdf($id)
    {
        $perfiltemperatura = CcPerfilTemperatura::with([
            'planta',
            'detalles' => function ($query) {
                $query->orderBy('PTDE_FECHA')->orderBy('PTDE_ID');
            },
            'detalles.producto',
            'detalles.muestras',
        ])->findOrFail($id);

        // Auditoría 2026-12: igual que show/edit, solo si la planta del perfil está permitida.
        abort_unless(PlantaAccessServicio::puedeVerPlanta($perfiltemperatura->PLNT_ID), 403, 'No tienes permiso para ver esta planta.');

        $pdf = \PDF::loadView(
            'cargues::perfiles-temperaturas.pdf',
            compact('perfiltemperatura')
        )->setPaper('letter', 'portrait');

        // Pie de página igual al formato físico de Sanimax: el nombre
        // de la empresa a la izquierda y "Página N de M" a la derecha.
        $pdf->render();
        $dompdfCanvasSource = $pdf->getDomPDF();
        $canvas = $dompdfCanvasSource->getCanvas();
        $fontMetrics = $dompdfCanvasSource->getFontMetrics();
        $footerFont = $fontMetrics->getFont('DejaVu Sans', 'normal');
        $footerSize = 8;
        $footerY = $canvas->get_height() - 20;
        $margenX = 20;

        $canvas->page_text($margenX, $footerY, 'Sanimax - Sistema de Gestión de Calidad', $footerFont, $footerSize, [0, 0, 0]);

        $textoPagina = 'Página {PAGE_NUM} de {PAGE_COUNT}';
        $anchoPagina = $fontMetrics->getTextWidth('Página 1 de 1', $footerFont, $footerSize);
        $canvas->page_text($canvas->get_width() - $margenX - $anchoPagina, $footerY, $textoPagina, $footerFont, $footerSize, [0, 0, 0]);

        return $pdf->download('perfil-temperatura-'.$perfiltemperatura->PETE_ID.'.pdf');
    }

    /**
     * Crea UN Perfil de Temperatura (encabezado) con una línea de
     * detalle por cada fila diligenciada de la pantalla de creación.
     * Planta, Bodega y Descripción se escriben una sola vez arriba del
     * formulario y aplican a todas las líneas, igual que en la hoja de
     * papel (CORP-CAL-FOR-022).
     *
     * @return Response
     */
    public function store()
    {
        $camposComunes = $this->validarCamposComunes();

        if ($camposComunes instanceof RedirectResponse) {
            return $camposComunes;
        }

        [$filasUsadas, $validadorFilas] = $this->validarFilas(request()->input('FILAS', []));

        if (is_null($validadorFilas)) {
            return redirect()->back()
                ->withErrors(['FILAS' => 'Debe diligenciar al menos una línea (escribir un Lote) antes de guardar.'])
                ->withInput();
        }

        if ($validadorFilas->fails()) {
            return redirect()->back()->withErrors($validadorFilas)->withInput();
        }

        $perfil = new CcPerfilTemperatura;
        $perfil->fill($camposComunes);
        $perfil->save();

        foreach ($filasUsadas as $fila) {
            $this->guardarFila($perfil->PETE_ID, $fila);
        }

        flash_alert('Perfil de Temperatura '.$perfil->PETE_ID.' creado exitosamente con '.count($filasUsadas).' línea(s).', 'success');

        return redirect()->route($this->route.'.index');
    }

    /**
     * Actualiza el encabezado y sincroniza sus líneas: las que traigan
     * PTDE_ID se actualizan, las nuevas (sin PTDE_ID, agregadas con el
     * botón "Agregar fila") se crean, y las que ya existían pero no
     * vinieron en este envío (porque se eliminaron con el botón "x")
     * se borran.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        $perfil = CcPerfilTemperatura::findOrFail($id);

        $camposComunes = $this->validarCamposComunes();

        if ($camposComunes instanceof RedirectResponse) {
            return $camposComunes;
        }

        [$filasUsadas, $validadorFilas] = $this->validarFilas(request()->input('FILAS', []));

        if (is_null($validadorFilas)) {
            return redirect()->back()
                ->withErrors(['FILAS' => 'Debe diligenciar al menos una línea (escribir un Lote) antes de guardar.'])
                ->withInput();
        }

        if ($validadorFilas->fails()) {
            return redirect()->back()->withErrors($validadorFilas)->withInput();
        }

        $perfil->fill($camposComunes);
        $perfil->save();

        $idsConservados = [];

        foreach ($filasUsadas as $fila) {
            $ptdeId = $fila['PTDE_ID'] ?? null;
            $detalle = $ptdeId ? $perfil->detalles()->find($ptdeId) : null;

            $detalle = $this->guardarFila($perfil->PETE_ID, $fila, $detalle);

            $idsConservados[] = $detalle->PTDE_ID;
        }

        // Las líneas que ya existían y no vinieron en este envío se
        // borran (se eliminaron con el botón "x" antes de guardar).
        $perfil->detalles()
            ->whereNotIn('PTDE_ID', $idsConservados)
            ->get()
            ->each(function ($detalleSobrante) {
                foreach ($detalleSobrante->muestras as $muestra) {
                    $muestra->delete();
                }
                $detalleSobrante->delete();
            });

        flash_alert('Perfil de Temperatura '.$perfil->PETE_ID.' actualizado exitosamente.', 'success');

        return redirect()->route($this->route.'.index');
    }

    /**
     * Valida los campos que se escriben una sola vez arriba del
     * formulario (Planta, Bodega, Descripción).
     *
     * @return array|RedirectResponse
     */
    protected function validarCamposComunes()
    {
        $data = $this->getRequest();

        $camposComunes = [
            'PLNT_ID' => $data['PLNT_ID'] ?? null,
            'PETE_BODEGA' => $data['PETE_BODEGA'] ?? null,
            'PETE_DESCRIPCION' => $data['PETE_DESCRIPCION'] ?? null,
        ];

        $validador = Validator::make($camposComunes, [
            'PLNT_ID' => ['required', 'integer'],
            'PETE_BODEGA' => ['nullable', 'string', 'max:150'],
            'PETE_DESCRIPCION' => ['nullable', 'string', 'max:300'],
        ], [], [
            'PLNT_ID' => 'Planta',
            'PETE_DESCRIPCION' => 'Descripción',
        ]);

        if ($validador->fails()) {
            return redirect()->back()->withErrors($validador)->withInput();
        }

        abort_unless(PlantaAccessServicio::puedeVerPlanta($camposComunes['PLNT_ID']), 403, 'No tienes permiso para esa planta.');

        return $camposComunes;
    }

    /**
     * Valida las líneas enviadas (las que sí traen un Lote escrito; el
     * resto se ignoran por estar vacías).
     *
     * @param  array  $filas
     * @return array{0: array, 1: \Illuminate\Validation\Validator|null}
     */
    protected function validarFilas($filas)
    {
        $filasUsadas = [];
        $reglasFilas = [];
        $nombresFilas = [];

        foreach ($filas as $numeroFila => $fila) {
            if (empty($fila['PTDE_LOTE'])) {
                continue;
            }

            $filasUsadas[$numeroFila] = $fila;

            $reglasFilas["FILAS.$numeroFila.PTDE_LOTE"] = ['required', 'string', 'max:150'];
            $reglasFilas["FILAS.$numeroFila.PROD_ID"] = ['required', 'numeric', Rule::exists('CC_PRODUCTOS', 'PROD_ID')->whereNull('PROD_FECHAELIMINADO')];
            $reglasFilas["FILAS.$numeroFila.PTDE_FECHA"] = ['required', 'date'];
            $reglasFilas["FILAS.$numeroFila.PTDE_CANTIDAD_MUESTRAS"] = ['required', 'integer'];
            $reglasFilas["FILAS.$numeroFila.PTDE_TEMP_AMBIENTE"] = ['nullable', 'numeric'];
            $reglasFilas["FILAS.$numeroFila.PTDE_HORA"] = ['nullable', 'string', 'max:10'];
            $reglasFilas["FILAS.$numeroFila.PTDE_RESPONSABLE"] = ['nullable', 'string', 'max:150'];

            $nombresFilas["FILAS.$numeroFila.PTDE_LOTE"] = 'Lote (fila '.$numeroFila.')';
            $nombresFilas["FILAS.$numeroFila.PROD_ID"] = 'Producto (fila '.$numeroFila.')';
            $nombresFilas["FILAS.$numeroFila.PTDE_FECHA"] = 'Fecha (fila '.$numeroFila.')';
            $nombresFilas["FILAS.$numeroFila.PTDE_CANTIDAD_MUESTRAS"] = 'No. Muestras Parciales (fila '.$numeroFila.')';
        }

        if (empty($filasUsadas)) {
            return [[], null];
        }

        $validador = Validator::make(['FILAS' => $filas], $reglasFilas, [], $nombresFilas);

        return [$filasUsadas, $validador];
    }

    /**
     * Crea o actualiza una línea de detalle (con sus 10 muestras) de un
     * Perfil de Temperatura.
     *
     * @param  int  $peteId
     * @param  array  $fila
     * @param  CcPerfilTemperaturaDetalle|null  $detalle
     * @return CcPerfilTemperaturaDetalle
     */
    protected function guardarFila($peteId, $fila, $detalle = null)
    {
        $detalle = $detalle ?? new CcPerfilTemperaturaDetalle;

        $detalle->fill([
            'PETE_ID' => $peteId,
            'PTDE_LOTE' => mb_strtoupper($fila['PTDE_LOTE']),
            'PROD_ID' => $fila['PROD_ID'],
            'PTDE_FECHA' => $fila['PTDE_FECHA'],
            'PTDE_HORA' => filled($fila['PTDE_HORA'] ?? null) ? mb_strtoupper($fila['PTDE_HORA']) : null,
            'PTDE_CANTIDAD_MUESTRAS' => $fila['PTDE_CANTIDAD_MUESTRAS'],
            'PTDE_TEMP_AMBIENTE' => $fila['PTDE_TEMP_AMBIENTE'] ?? null,
            'PTDE_RESPONSABLE' => filled($fila['PTDE_RESPONSABLE'] ?? null) ? mb_strtoupper($fila['PTDE_RESPONSABLE']) : null,
        ]);

        $detalle->save();

        $this->afterSaveDetalle($detalle, $fila['MUESTRAS'] ?? []);

        return $detalle;
    }

    /**
     * Procesa las 10 muestras de temperatura (T1...T10) de una línea y
     * calcula su promedio. Se guardan como registros de
     * CC_MUESTRAS_TEMPERATURAS, uno por cada número de muestra. Si una
     * muestra que ya existía se deja vacía (al editar), se borra para
     * no dejar un valor viejo.
     *
     * @param  CcPerfilTemperaturaDetalle  $detalle
     * @param  array  $muestras
     * @return void
     */
    protected function afterSaveDetalle($detalle, $muestras)
    {
        $valores = [];

        for ($numero = 1; $numero <= 10; $numero++) {

            $valor = $muestras[$numero] ?? null;

            if ($valor === null || $valor === '') {
                CcMuestraTemperatura::where('PTDE_ID', $detalle->PTDE_ID)
                    ->where('MTEM_NUMERO', $numero)
                    ->get()
                    ->each(function ($muestraVieja) {
                        $muestraVieja->delete();
                    });

                continue;
            }

            CcMuestraTemperatura::updateOrCreate(
                [
                    'PTDE_ID' => $detalle->PTDE_ID,
                    'MTEM_NUMERO' => $numero,
                ],
                [
                    'MTEM_TEMPERATURA' => $valor,
                ]
            );

            $valores[] = (float) $valor;
        }

        // El promedio solo se calcula (y se guarda) cuando están las
        // 10 muestras, igual que en el formato en papel ("se suman las
        // 10 muestras y se dividen entre 10"). Si falta alguna, se deja
        // en blanco para no guardar un promedio engañoso con datos
        // incompletos.
        $promedio = count($valores) === 10
            ? round(array_sum($valores) / 10, 2)
            : null;

        $detalle->PTDE_PROMEDIO = $promedio;
        $detalle->saveQuietly();
    }

    /**
     * Antes de borrar un Perfil de Temperatura, borra (lógicamente)
     * todas sus líneas y las muestras de cada línea, para que no
     * queden "huérfanas" y para que el borrado del encabezado no quede
     * bloqueado por tener relaciones.
     *
     * @param  CcPerfilTemperatura  $model
     * @return CcPerfilTemperatura
     */
    protected function preDestroy($model)
    {
        abort_unless(PlantaAccessServicio::puedeVerPlanta($model->PLNT_ID), 403, 'No tienes permiso para eliminar este registro.');

        foreach ($model->detalles as $detalle) {
            foreach ($detalle->muestras as $muestra) {
                $muestra->delete();
            }
            $detalle->delete();
        }

        return $model;
    }

    /**
     * Al restaurar un Perfil de Temperatura desde la papelera, restaura
     * también todas sus líneas y las muestras de cada línea.
     *
     * @param  CcPerfilTemperatura  $model
     * @return CcPerfilTemperatura
     */
    protected function preRestore($model)
    {
        // Auditoría 2026-12: restaurar también exige que la planta esté permitida.
        abort_unless(PlantaAccessServicio::puedeVerPlanta($model->PLNT_ID), 403, 'No tienes permiso para restaurar este registro.');

        CcPerfilTemperaturaDetalle::onlyTrashed()
            ->where('PETE_ID', $model->PETE_ID)
            ->get()
            ->each(function ($detalle) {
                $detalle->muestras()->onlyTrashed()->get()->each(function ($muestra) {
                    $muestra->restore();
                });
                $detalle->restore();
            });

        return $model;
    }
}
