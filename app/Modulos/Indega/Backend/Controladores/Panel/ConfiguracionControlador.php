<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Models\User;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Servicios\Analisis\EstandarTiempoServicio;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\FormatosBodegaServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\MaestroServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Configuración de la bodega: horario, almuerzo, metas, costos, motivos de pausa, SKU prioritarios, formatos, estiba y maestro. */
class ConfiguracionControlador extends Controller
{
    public function __construct(protected ConfiguracionServicio $config) {}

    public function ver()
    {
        return response()->json($this->config->paraVista(Contexto::bodega()));
    }

    public function general(Request $request)
    {
        $hora = ['nullable', 'date_format:H:i'];
        $d = $request->validate([
            'nombre' => ['nullable', 'string', 'max:120'], 'direccion' => ['nullable', 'string', 'max:200'], 'logo' => ['nullable', 'url', 'max:300'],
            'turnoMananaInicio' => $hora, 'turnoMananaFin' => $hora, 'turnoTardeInicio' => $hora, 'turnoTardeFin' => $hora,
            'turnoNocheInicio' => $hora, 'turnoNocheFin' => $hora, 'almuerzoInicio' => $hora,
            'almuerzoDuracionMin' => ['nullable', 'integer', 'min:0', 'max:240'], 'metaProdHora' => ['nullable', 'numeric', 'min:0'],
            'metaMinutosZona' => ['nullable', 'numeric', 'min:0'], 'costoHoraDefault' => ['nullable', 'numeric', 'min:0'],
            'escaneoPicking' => ['nullable', 'in:no,opcional,obligatorio'],
        ]);
        $this->config->general(Contexto::bodega(), $d);

        return response()->json(['ok' => true, 'mensaje' => 'Configuración guardada.']);
    }

    public function pausas(Request $request)
    {
        $request->validate(['motivos' => ['present', 'array', 'max:30'], 'motivos.*.nombre' => ['required', 'string', 'max:60'], 'motivos.*.minutos' => ['required', 'integer', 'min:1', 'max:240']]);
        // validate() solo devuelve las claves con regla: se toman las filas completas (id, maxPorTurno, activo).
        $lista = $this->config->pausas(Contexto::bodega(), $request->input('motivos', []));

        return response()->json(['ok' => true, 'mensaje' => 'Motivos de pausa guardados ('.count($lista).').', 'motivos' => $lista]);
    }

    /** Ritmo medido por familia (mediana sin atípicos) y el de toda la operación («*»). */
    public function ritmoMedido(Request $request, EstandarTiempoServicio $s)
    {
        $d = $request->validate(['dias' => ['nullable', 'integer', 'in:7,30,90'], 'min' => ['nullable', 'numeric', 'in:0.5,1,2,3,5']]);

        return response()->json(['medido' => $s->medir(Contexto::bodega(), (int) ($d['dias'] ?? 30), (float) ($d['min'] ?? 1))]);
    }

    /** Guarda el ritmo (und/h) de varias familias a la vez: {ritmos: {familiaId: und/h | null}}. */
    public function ritmos(Request $request)
    {
        $d = $request->validate(['ritmos' => ['required', 'array', 'max:200'], 'ritmos.*' => ['nullable', 'numeric', 'min:0', 'max:100000']]);
        $b = Contexto::bodega();
        $n = 0;
        foreach (Familia::where('BODE_ID', $b->BODE_ID)->whereIn('FAMI_ID', array_map('intval', array_keys($d['ritmos'])))->get() as $f) {
            $v = $d['ritmos'][$f->FAMI_ID] ?? null;
            $v = $v ? (float) $v : null;
            if ($f->FAMI_METAUNDHORA != $v) {
                $f->FAMI_METAUNDHORA = $v;
                $f->save();
                $n++;
            }
        }
        if ($n) {
            BitacoraServicio::registrar($b->BODE_ID, 'configuracion', "Ritmo por familia actualizado ({$n} familia".($n === 1 ? '' : 's').')');
            TiempoReal::avisar($b->BODE_ID, 'configuracion');
        }

        return response()->json(['ok' => true, 'mensaje' => $n ? "Ritmo guardado en {$n} familia".($n === 1 ? '' : 's').'.' : 'No había cambios.']);
    }

    public function incidencias(Request $request)
    {
        $request->validate(['motivos' => ['present', 'array', 'max:30'], 'motivos.*.nombre' => ['required', 'string', 'max:80']]);
        $lista = $this->config->incidencias(Contexto::bodega(), $request->input('motivos', []));

        return response()->json(['ok' => true, 'mensaje' => 'Motivos de incidencia guardados ('.count($lista).').', 'motivos' => $lista]);
    }

    public function prioritarios(Request $request)
    {
        $skus = $this->config->prioritarios(Contexto::bodega(), (string) $request->validate(['texto' => ['nullable', 'string', 'max:20000']])['texto']);

        return response()->json(['ok' => true, 'mensaje' => count($skus).' SKU prioritarios guardados.', 'skus' => $skus]);
    }

    /** Despacho y retornos: parámetros del día completo, tipos de envase y tipos de kit. */
    public function operacion(Request $request)
    {
        $request->validate([
            'parametros' => ['nullable', 'array'], 'parametros.*' => ['numeric', 'min:0'],
            'envases' => ['nullable', 'array', 'max:40'], 'envases.*.nombre' => ['required', 'string', 'max:60'],
            'kits' => ['nullable', 'array', 'max:100'], 'kits.*.nombre' => ['required', 'string', 'max:80'], 'kits.*.minutos' => ['required', 'numeric', 'min:0.1', 'max:600'],
            'kits.*.receta' => ['nullable', 'array', 'max:50'],
        ]);
        $this->config->guardarOperacion(Contexto::bodega(), $request->only(['parametros', 'envases', 'kits']));

        return response()->json(['ok' => true, 'mensaje' => 'Parámetros de despacho y retornos guardados.', 'config' => $this->config->paraVista(Contexto::bodega())]);
    }

    // ─── Formatos y estiba ────────────────────────────────────────────────

    public function formatos(FormatosBodegaServicio $f)
    {
        return response()->json($f->vista(Contexto::bodega()));
    }

    public function guardarFormatos(Request $request, FormatosBodegaServicio $f)
    {
        $request->validate(['estiba' => ['required', 'array'], 'formatos' => ['present', 'array', 'max:500']]);
        $f->guardar(Contexto::bodega(), (array) $request->input('estiba'), (array) $request->input('formatos'));

        return response()->json(['ok' => true, 'mensaje' => 'Guardado. El plan por capas de los armadores ya usa estos datos.']);
    }

    /** Lee el Excel del maestro y devuelve la vista previa (se guarda al confirmar). */
    public function leerMaestro(Request $request)
    {
        $request->validate(['archivo' => ['required', 'file', 'max:20480', 'mimes:xlsx,xls']]);
        $archivo = $request->file('archivo');
        try {
            $r = MaestroServicio::leerArchivo($archivo->getRealPath());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            // Auditoría 2026-12: los mensajes propios llegan por RuntimeException (arriba); el resto, genérico y al log.
            report($e);

            return response()->json(['message' => 'No se pudo leer el archivo. Verifique que sea el Excel del maestro.'], 422);
        }
        $r['archivo'] = $archivo->getClientOriginalName();
        Cache::put($this->claveMaestro(), $r, now()->addMinutes(30));

        return response()->json(['total' => $r['maestro']['total'], 'conTendido' => $r['maestro']['conTendido'], 'archivo' => $r['archivo'], 'avisos' => $r['avisos']]);
    }

    public function guardarMaestro(FormatosBodegaServicio $f)
    {
        $r = Cache::pull($this->claveMaestro());
        if (! $r) {
            return response()->json(['message' => 'La vista previa expiró: vuelve a subir el archivo.'], 422);
        }
        $info = $f->guardarMaestro(Contexto::bodega(), $r['maestro'], $r['archivo']);

        return response()->json(['ok' => true, 'mensaje' => "Maestro guardado: {$info['total']} productos ({$info['conTendido']} con tendido y altura). El plan por capas ya lo usa.", 'maestro' => $info]);
    }

    public function maestro(Request $request, FormatosBodegaServicio $f)
    {
        return response()->json($f->listaMaestro(Contexto::bodega(), $request->query('buscar')));
    }

    // ─── Acceso a la bodega (auditoría 2026-12, M17) ──────────────────────
    // Solo quien tiene «indega-bodegas» (ruta). Candidatos: usuarios con indega-operar o clientes-indega;
    // los que tienen «indega-bodegas» ven todas y no necesitan asignación.

    public function acceso()
    {
        $b = Contexto::bodega();
        $asignados = DB::table('IDG_BODEGAS_USUARIOS')->where('BODE_ID', $b->BODE_ID)->pluck('USER_ID')->flip();
        $usuarios = User::permission(['indega-operar', 'clientes-indega'])->orderBy('name')->get(['id', 'name', 'username'])
            ->map(fn (User $u) => ['id' => $u->id, 'nombre' => $u->name, 'usuario' => $u->username,
                'operar' => $u->can('indega-operar'), 'todas' => $u->can('indega-bodegas'), 'asignado' => $asignados->has($u->id)]);

        return response()->json(['bodega' => $b->BODE_NOMBRE, 'usuarios' => $usuarios->values()]);
    }

    public function guardarAcceso(Request $request)
    {
        $ids = $request->validate(['usuarios' => ['present', 'array', 'max:2000'], 'usuarios.*' => ['integer']])['usuarios'];
        $b = Contexto::bodega();
        // Solo se pueden asignar candidatos válidos: lo demás se ignora.
        $validos = User::permission(['indega-operar', 'clientes-indega'])->whereIn('id', $ids)->pluck('id');

        DB::transaction(function () use ($b, $validos) {
            DB::table('IDG_BODEGAS_USUARIOS')->where('BODE_ID', $b->BODE_ID)->whereNotIn('USER_ID', $validos)->delete();
            $ya = DB::table('IDG_BODEGAS_USUARIOS')->where('BODE_ID', $b->BODE_ID)->pluck('USER_ID')->all();
            $nuevos = $validos->diff($ya)->map(fn ($u) => ['BODE_ID' => $b->BODE_ID, 'USER_ID' => $u,
                'BOUS_CREADOPOR' => auth()->user()->username, 'BOUS_FECHACREADO' => now()])->values()->all();
            if ($nuevos) {
                DB::table('IDG_BODEGAS_USUARIOS')->insert($nuevos);
            }
        });
        Log::info('INDEGA: acceso a bodega actualizado', ['bodega' => $b->BODE_ID, 'usuarios' => $validos->all(), 'por' => auth()->user()->username]);

        return response()->json(['ok' => true, 'mensaje' => 'Acceso guardado: '.$validos->count().' usuario(s) con acceso a '.$b->BODE_NOMBRE.'.']);
    }

    protected function claveMaestro(): string
    {
        return 'indega.maestro.'.auth()->id().'.'.Contexto::bodega()->BODE_ID;
    }
}
