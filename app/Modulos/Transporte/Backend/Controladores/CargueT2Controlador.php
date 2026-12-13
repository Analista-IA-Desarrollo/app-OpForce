<?php

namespace App\Modulos\Transporte\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Transporte\Backend\Servicios\CargueT2\CargueT2Servicio as S;
use App\Modulos\Transporte\Backend\Servicios\CargueT2\ComparativaSapT2;
use App\Modulos\Transporte\Backend\Servicios\CargueT2\ErrorT2;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Pantalla «Control de rutas» (Cargue T2): tablero por andén, Monitor, ingreso / salida con un toque,
 * editor del orden, SAP ↔ T2, indicadores, historial y opciones. Réplica de Indega `components/t2/*`.
 * Toda la lógica está en CargueT2Servicio; aquí solo se valida la entrada y se responde JSON.
 *
 * Permisos (los mismos de transportessecundarios):
 *  - ver: transportesecundario-index o -edit (el menú «Control de rutas» pide -edit);
 *  - marcar, editar el tablero del día, reiniciar: -edit o -create (como reiniciar y limpiar de antes);
 *  - opciones (y la base cuando «el supervisor guarda la base» está apagado): -delete o rol admin / owner.
 */
class CargueT2Controlador extends Controller
{
    protected const VER = 'transportesecundario-index|transportesecundario-edit';

    protected const EDITAR = 'transportesecundario-edit|transportesecundario-create';

    public function __construct()
    {
        parent::__construct();
        $this->middleware('permission:'.static::VER.',web');
        $this->middleware('permission:'.static::EDITAR.',web', ['only' => [
            'horas', 'deshacer', 'limpiar', 'reiniciar', 'iniciarBase', 'guardarTablero', 'guardarBase', 'opciones',
        ]]);
    }

    // ── Pantalla ───────────────────────────────────────────────────────────

    public function pantalla(Request $request)
    {
        $cfg = S::config();
        $op = S::opciones($cfg['opciones'] ?? []);
        $hoy = S::fechaOperativa(null, $op);
        $fecha = $this->fecha($request->query('fecha')) ?? $hoy;

        return view('transporte::cargue-t2.pantalla', [
            'inicial' => $this->estadoDe($fecha, true),
            'rutas' => $this->rutasJs(),
        ]);
    }

    /** Estado del tablero de un día (lo consulta la pantalla cada pocos segundos). */
    public function estado(Request $request): JsonResponse
    {
        $fecha = $this->fecha($request->query('fecha')) ?? S::fechaOperativa();

        return response()->json($this->estadoDe($fecha, $request->boolean('asegurar', true), $request->boolean('marbetes', true)));
    }

    protected function estadoDe(string $fecha, bool $asegurar, bool $conMarbetes = true): array
    {
        $cfg = S::config();
        $op = S::opciones($cfg['opciones'] ?? []);
        $hoy = S::fechaOperativa(null, $op);
        $creado = null;
        // El día de hoy se crea solo copiando la base (no hay que volver a subir el Excel cada día).
        if ($asegurar && $fecha === $hoy && $this->puede(static::EDITAR)) {
            $creado = S::asegurarDia($fecha);
        }
        $dia = S::dia($fecha);
        $base = S::tableroDeConfig($cfg);
        $tablero = $dia ? S::tableroDeDia($dia) : null;
        $monitor = S::monitor($dia);
        $plan = S::planEfectivo($fecha);
        $marbetes = $conMarbetes && $fecha === $hoy ? ComparativaSapT2::marbetesDelTurno() : [];

        return [
            'fecha' => $fecha,
            'hoy' => $hoy,
            'ahora' => now()->getTimestampMs(),
            'creado' => $creado,
            'dia' => $dia,
            'tablero' => $tablero,
            'stats' => S::statsAndenes($dia),
            'monitor' => $monitor,
            'avance' => S::avanceEsperadoDia($fecha, now(), $monitor['total'], $op),
            'opciones' => $op,
            'base' => $cfg ? [
                'version' => $cfg['version'], 'origen' => $cfg['origen'], 'actualizadoPor' => $cfg['actualizadoPor'],
                'actualizadoAt' => $cfg['actualizadoAt'], 'rutas' => S::totalRutas($base), 'andenes' => count($base['andenes']),
                'tablero' => $base,
            ] : null,
            'igualBase' => $tablero && S::totalRutas($base) ? S::mismoTablero($tablero, $base) : null,
            'sospechosos' => ['base' => S::codigosSospechosos($base), 'dia' => $tablero ? S::codigosSospechosos($tablero) : []],
            'marbetes' => [
                'disponible' => ComparativaSapT2::disponible(),
                'aplica' => $fecha === $hoy,
                'porRuta' => $marbetes ? ComparativaSapT2::porRuta($plan, $marbetes) : (object) [],
            ],
            'permisos' => [
                'editar' => $this->puede(static::EDITAR),
                'admin' => $this->esAdmin(),
                'base' => $this->puedeBase($op),
            ],
            'limites' => ['ruta' => S::MAX_RUTA, 'anden' => S::MAX_ANDEN, 'andenes' => S::MAX_ANDENES, 'rutasAnden' => S::MAX_RUTAS_ANDEN],
        ];
    }

    // ── Ingreso / salida ───────────────────────────────────────────────────

    /** Ingreso y/o salida (en ms). Sin horas: el toque rápido marca lo que sigue (ingreso o salida) con la hora actual. */
    public function horas(Request $request): JsonResponse
    {
        $d = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'], 'codigo' => ['required', 'string', 'max:20'],
            'inicio' => ['nullable', 'integer'], 'fin' => ['nullable', 'integer'], 'rapido' => ['nullable', 'boolean'],
        ]);

        return $this->intentar(function () use ($d) {
            $marco = null;
            if (! empty($d['rapido'])) {
                $r = collect(S::dia($d['fecha'])['rutas'] ?? [])->firstWhere('codigo', $d['codigo']);
                if (! $r) {
                    throw new ErrorT2("La ruta {$d['codigo']} no está en el tablero de este día.");
                }
                $ahora = now()->getTimestampMs();
                if (! $r['inicio']) {
                    S::marcarHoras($d['fecha'], $d['codigo'], $ahora, null);
                    $marco = 'ingreso';
                } elseif (! $r['fin']) {
                    S::marcarHoras($d['fecha'], $d['codigo'], null, max($ahora, $r['inicio']));
                    $marco = 'salida';
                } else {
                    throw new ErrorT2("La ruta {$d['codigo']} ya salió. Ábrala para corregir o limpiar sus horas.");
                }
            } else {
                S::marcarHoras($d['fecha'], $d['codigo'], $d['inicio'] ?? null, $d['fin'] ?? null);
            }

            return ['marco' => $marco];
        }, $d['fecha']);
    }

    public function deshacer(Request $request): JsonResponse
    {
        $d = $request->validate(['fecha' => ['required', 'date_format:Y-m-d'], 'codigo' => ['required', 'string', 'max:20'], 'que' => ['required', 'in:ingreso,salida']]);

        return $this->intentar(fn () => S::deshacerMarca($d['fecha'], $d['codigo'], $d['que']), $d['fecha']);
    }

    public function limpiar(Request $request): JsonResponse
    {
        $d = $request->validate(['fecha' => ['required', 'date_format:Y-m-d'], 'codigo' => ['required', 'string', 'max:20']]);

        return $this->intentar(fn () => S::limpiarRuta($d['fecha'], $d['codigo']), $d['fecha']);
    }

    public function reiniciar(Request $request): JsonResponse
    {
        $d = $request->validate(['fecha' => ['required', 'date_format:Y-m-d']]);

        return $this->intentar(fn () => ['limpiadas' => S::reiniciar($d['fecha'])], $d['fecha']);
    }

    // ── Tablero y base ─────────────────────────────────────────────────────

    public function iniciarBase(Request $request): JsonResponse
    {
        $d = $request->validate(['fecha' => ['required', 'date_format:Y-m-d']]);

        return $this->intentar(fn () => S::iniciarConBase($d['fecha']), $d['fecha']);
    }

    public function guardarTablero(Request $request): JsonResponse
    {
        $d = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'], 'tablero' => ['required', 'array'], 'tablero.andenes' => ['present', 'array'],
            'tambienBase' => ['nullable', 'boolean'], 'origen' => ['nullable', 'in:editor,excel,copia'], 'archivo' => ['nullable', 'string', 'max:200'],
            'copiadoDe' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $d['tablero'] = (array) $request->input('tablero'); // validate() deja fuera las rutas (llaves libres)
        $base = ! empty($d['tambienBase']);
        if ($base && ! $this->puedeBase()) {
            return $this->error('Solo un administrador puede guardar la configuración base (ver Opciones).', 403);
        }

        return $this->intentar(function () use ($d, $base) {
            $origen = ($d['origen'] ?? 'editor') === 'excel' ? 'excel' : 'editor';
            S::guardarTableroDia($d['fecha'], $this->tablero($d['tablero']), $base, $origen, $d['archivo'] ?? null);
            if (($d['origen'] ?? null) === 'copia' && ! empty($d['copiadoDe'])) {
                S::historial($d['fecha'], 'copiar_dia', "El orden se tomó del día {$d['copiadoDe']}.");
            }
        }, $d['fecha']);
    }

    public function guardarBase(Request $request): JsonResponse
    {
        $d = $request->validate(['fecha' => ['required', 'date_format:Y-m-d'], 'tablero' => ['required', 'array'], 'tablero.andenes' => ['present', 'array'], 'origen' => ['nullable', 'in:editor,excel,dia']]);
        $d['tablero'] = (array) $request->input('tablero');
        if (! $this->puedeBase()) {
            return $this->error('Solo un administrador puede guardar la configuración base (ver Opciones).', 403);
        }

        return $this->intentar(fn () => ['version' => S::guardarConfigBase($d['fecha'], $this->tablero($d['tablero']), $d['origen'] ?? 'editor')['version']], $d['fecha']);
    }

    /** Tablero de otro día (para «Copiar el orden de ayer» o «de una fecha…» en el editor). Solo lectura. */
    public function copiar(Request $request): JsonResponse
    {
        $desde = $this->fecha($request->query('desde'));
        if (! $desde) {
            return $this->error('Elija una fecha válida.');
        }
        $t = S::tableroDeFecha($desde);

        return $t ? response()->json(['ok' => true, 'tablero' => $t, 'rutas' => S::totalRutas($t), 'desde' => $desde])
            : $this->error("El día {$desde} no tiene tablero para copiar.", 404);
    }

    // ── Excel con el formato de Tools ──────────────────────────────────────

    /** Lee el Excel (fila 2 = andenes; debajo, las rutas en orden) y devuelve el tablero para revisarlo en el editor. */
    public function leerExcel(Request $request): JsonResponse
    {
        $request->validate(['archivo' => ['required', 'file', 'max:5120', 'mimes:xlsx,xls,csv,txt'], 'previo' => ['nullable', 'string']]);
        try {
            $libro = IOFactory::load($request->file('archivo')->getRealPath());
            $filas = $libro->getSheet(0)->toArray(null, true, true, false);
        } catch (\Throwable) {
            return $this->error('No se pudo leer el archivo. Use el Excel de Tools (.xlsx o .xls).');
        }
        $previo = json_decode((string) $request->input('previo'), true);
        $r = S::tableroDesdeExcel($filas, is_array($previo) ? $previo : null);
        if (! S::totalRutas($r['tablero'])) {
            return $this->error($r['avisos'][0] ?? 'El archivo no trae rutas.');
        }

        return response()->json(['ok' => true, 'tablero' => $r['tablero'], 'avisos' => $r['avisos'], 'archivo' => $request->file('archivo')->getClientOriginalName()]);
    }

    /** Descarga el tablero (del día, o el que viene del editor) en el formato de Tools. */
    public function descargarExcel(Request $request)
    {
        $fecha = $this->fecha($request->input('fecha')) ?? S::fechaOperativa();
        $t = $request->filled('tablero') ? json_decode((string) $request->input('tablero'), true) : null;
        if (! is_array($t)) {
            $t = S::tableroDeFecha($fecha) ?? S::tableroDeConfig(S::config());
        }
        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet()->setTitle('T2');
        $hoja->fromArray(S::filasExcel($this->tablero($t)), null, 'A1', true);
        $hoja->getStyle('A1:A2')->getFont()->setBold(true);
        $hoja->getStyle('2:2')->getFont()->setBold(true);

        return response()->streamDownload(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
        }, "cargue-t2-{$fecha}.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    // ── Pestañas ───────────────────────────────────────────────────────────

    public function sap(Request $request): JsonResponse
    {
        $fecha = $this->fecha($request->query('fecha')) ?? S::fechaOperativa();
        $hoy = S::fechaOperativa();
        $c = ComparativaSapT2::comparar(S::planEfectivo($fecha), $fecha === $hoy ? ComparativaSapT2::marbetesDelTurno() : []);

        return response()->json($c + ['fecha' => $fecha, 'aplica' => $fecha === $hoy, 'disponible' => ComparativaSapT2::disponible()]);
    }

    /** Marbetes de una ruta del tablero de hoy (se ven al abrir la ruta). */
    public function marbetesRuta(Request $request): JsonResponse
    {
        $codigo = trim((string) $request->query('ruta'));
        $fecha = $this->fecha($request->query('fecha')) ?? S::fechaOperativa();
        if ($codigo === '' || $fecha !== S::fechaOperativa()) {
            return response()->json(['marbetes' => [], 'aplica' => false]);
        }

        return response()->json(['marbetes' => ComparativaSapT2::deRuta(S::planEfectivo($fecha), $codigo), 'aplica' => true]);
    }

    public function indicadores(Request $request): JsonResponse
    {
        $hoy = S::fechaOperativa();
        $hasta = $this->fecha($request->query('hasta')) ?? $hoy;
        $desde = $this->fecha($request->query('desde')) ?? Carbon::parse($hasta)->subDays(29)->format('Y-m-d');
        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        if (Carbon::parse($desde)->diffInDays(Carbon::parse($hasta)) > 366) {
            return $this->error('Elija un rango de máximo un año.');
        }

        return response()->json(S::indicadores($desde, $hasta) + ['desde' => $desde, 'hasta' => $hasta]);
    }

    public function historial(Request $request): JsonResponse
    {
        $fecha = $this->fecha($request->query('fecha')) ?? S::fechaOperativa();

        return response()->json(['fecha' => $fecha, 'historial' => S::leerHistorial($fecha)]);
    }

    public function opciones(Request $request): JsonResponse
    {
        if (! $this->esAdmin()) {
            return $this->error('Solo un administrador cambia las opciones del Cargue T2.', 403);
        }
        $d = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'],
            'ordenarCola' => ['required', 'boolean'], 'despachadas' => ['required', 'in:final,excluir,normal'],
            'turnoInicio' => ['required', 'regex:/^\d{1,2}:\d{2}$/'], 'turnoFin' => ['required', 'regex:/^\d{1,2}:\d{2}$/'],
            'modoFecha' => ['required', 'in:calendario,turnoDiaSiguiente'], 'supervisorGuardaBase' => ['required', 'boolean'],
            'metaMinutos' => ['required', 'numeric', 'min:1', 'max:1440'],
        ]);
        $fecha = $d['fecha'];
        unset($d['fecha']);

        return $this->intentar(fn () => ['opciones' => S::guardarOpciones($d, $fecha)], $fecha);
    }

    // ── Apoyo ──────────────────────────────────────────────────────────────

    protected function intentar(callable $fn, string $fecha): JsonResponse
    {
        try {
            $extra = $fn();
        } catch (ErrorT2 $e) {
            return $this->error($e->getMessage());
        }

        return response()->json(['ok' => true] + (is_array($extra) ? $extra : []) + ['estado' => $this->estadoDe($fecha, false)]);
    }

    protected function error(string $msg, int $code = 422): JsonResponse
    {
        return response()->json(['ok' => false, 'msg' => $msg], $code);
    }

    /** Fecha Y-m-d válida o null. */
    protected function fecha($v): ?string
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int) substr($v, 5, 2), (int) substr($v, 8, 2), (int) substr($v, 0, 4)) ? $v : null;
    }

    /** Tablero que llega del navegador: solo andenes (id, nombre, orden) y listas de códigos (texto). */
    protected function tablero(array $t): array
    {
        $andenes = [];
        foreach (array_values((array) ($t['andenes'] ?? [])) as $i => $a) {
            if (! is_array($a) || ! isset($a['id'])) {
                continue;
            }
            $andenes[] = ['id' => mb_substr((string) $a['id'], 0, 30), 'nombre' => (string) ($a['nombre'] ?? ''), 'orden' => (int) ($a['orden'] ?? $i + 1)];
        }
        $rutas = [];
        foreach ($andenes as $a) {
            $rutas[$a['id']] = array_values(array_map(fn ($r) => mb_substr((string) (is_scalar($r) ? $r : ''), 0, 40), (array) ($t['rutas'][$a['id']] ?? [])));
        }

        return ['andenes' => $andenes, 'rutas' => $rutas];
    }

    protected function puede(string $permisos): bool
    {
        $u = auth()->user();

        return $u && collect(explode('|', $permisos))->contains(fn ($p) => $u->can($p));
    }

    protected function esAdmin(): bool
    {
        $u = auth()->user();

        return $u && ($u->can('transportesecundario-delete') || (method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['admin', 'owner'])));
    }

    protected function puedeBase(?array $op = null): bool
    {
        $op ??= S::opciones(S::config()['opciones'] ?? []);

        return $this->esAdmin() || ($op['supervisorGuardaBase'] && $this->puede(static::EDITAR));
    }

    protected function rutasJs(): array
    {
        $n = 'gestion-operativa.transportessecundarios.t2.';

        return [
            'estado' => route($n.'estado'), 'horas' => route($n.'horas'), 'deshacer' => route($n.'deshacer'), 'limpiar' => route($n.'limpiar'),
            'reiniciar' => route($n.'reiniciar'), 'iniciarBase' => route($n.'iniciar-base'), 'tablero' => route($n.'tablero'),
            'base' => route($n.'base'), 'copiar' => route($n.'copiar'), 'leerExcel' => route($n.'excel.leer'), 'excel' => route($n.'excel'),
            'sap' => route($n.'sap'), 'marbetes' => route($n.'marbetes'), 'indicadores' => route($n.'indicadores'), 'historial' => route($n.'historial'), 'opciones' => route($n.'opciones'),
            'anterior' => route('gestion-operativa.transportessecundarios.control-anterior'),
        ];
    }
}
