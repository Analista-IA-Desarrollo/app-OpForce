<?php

namespace App\Modulos\Infraestructura\Backend\Controladores\Plataforma;

use App\Modulos\Infraestructura\Backend\Modelos\Mantenimiento;
use App\Modulos\Infraestructura\Backend\Modelos\MantenimientoArchivo;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ActaFor002;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ActasMantenimientoServicio as Actas;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\Eventos\MantenimientosProgramados;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\InventarioTiServicio as Inv;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\MantenimientosTiServicio as Mant;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasMantenimiento as RM;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Plataforma TI · Mantenimientos preventivos (§3.7.1): programar por franjas, programados (lote), actas, calendario,
 * ejecutar con lista de chequeo y costo, y el acta FOR-TI-002 (PDF, fotos, firmada, envío).
 */
class MantenimientosTiControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function mant(int $id): Mantenimiento
    {
        $m = Mantenimiento::query()->find($id);
        abort_unless($m, 404, 'No encontré ese mantenimiento.');

        return $m;
    }

    public function index(Request $request)
    {
        $perm = Inv::autorizar('ver');
        $cfg = Inv::cfg();
        $equipos = collect(Inv::evaluadas()['filas'])->keyBy('id')->all();
        $todo = $request->boolean('todo');
        $lista = Mant::lista($equipos, $perm, $todo);
        $vista = in_array($request->query('vista'), ['programar', 'lista', 'actas', 'calendario'], true) ? $request->query('vista') : ($perm['gestionar'] ? 'programar' : 'lista');
        if ($vista === 'programar' && ! $perm['gestionar']) {
            $vista = 'lista';
        }
        $y = (int) date('Y');

        return view('infraestructura::plataforma.mantenimientos.index', [
            'perm' => $perm, 'vista' => $vista, 'todo' => $todo,
            'datos' => [
                'hoy' => Inv::hoy(), 'filas' => $lista, 'equipos' => $perm['gestionar'] ? Mant::equiposParaProgramar($equipos, Mant::lista($equipos, $perm, false), $cfg) : [],
                'tecnicos' => Mant::tecnicos(), 'yo' => auth()->id(), 'jornada' => RM::jornada($cfg), 'cada' => RM::CADA,
                'festivos' => ConfiguracionTiServicio::festivos([$y, $y + 1], $cfg),
                'minEquipo' => (int) ($cfg['mant_min_equipo'] ?? 45) ?: 45, 'meses' => (int) ($cfg['inv_mant_meses'] ?? 12) ?: 12,
                'avisoUsuario' => ($cfg['mant_aviso_usuario'] ?? 'SI') !== 'NO', 'avisoDias' => (int) ($cfg['mant_aviso_dias'] ?? 1), 'avisos' => Mant::hayAvisos(),
                'lista' => RM::LISTA, 'listaGeneral' => RM::LISTA_GENERAL, 'actaItems' => array_map(fn ($v) => $v[1], ActaFor002::CHEQUEO),
                'tiposActa' => RM::TIPOS_ACTA, 'puedeEditar' => $perm['gestionar'], 'esAdmin' => $perm['admin'],
                'url' => [
                    'base' => url('tecnologia/inventario/mantenimientos'), 'agendar' => route('infra.pti.mantenimientos.agendar'), 'desprogramar' => route('infra.pti.mantenimientos.desprogramar'),
                    'lote' => route('infra.pti.mantenimientos.lote'), 'avisar' => route('infra.pti.mantenimientos.avisar'), 'csv' => route('infra.pti.mantenimientos.cronograma'),
                    'ficha' => url('tecnologia/inventario'),
                ],
            ],
            'cfg' => ['mant_aviso_usuario' => $cfg['mant_aviso_usuario'] ?? 'SI', 'mant_acta_usuario' => $cfg['mant_acta_usuario'] ?? 'NO', 'mant_aviso_dias' => (int) ($cfg['mant_aviso_dias'] ?? 1),
                'mant_min_equipo' => (int) ($cfg['mant_min_equipo'] ?? 45), 'mant_festivos' => (string) ($cfg['mant_festivos'] ?? '')],
        ]);
    }

    public function agendar(Request $request)
    {
        Inv::autorizar('gestionar');

        return response()->json(Mant::agendar($request->only(['equipos', 'fecha', 'hora', 'cada', 'responsable', 'avisarUsuarios', 'avisarResponsable', 'forzar', 'correos', 'jefe'])));
    }

    public function desprogramar(Request $request)
    {
        Inv::autorizar('gestionar');

        return response()->json(['n' => Mant::desprogramar((array) $request->input('equipos', []))]);
    }

    public function lote(Request $request)
    {
        Inv::autorizar('gestionar');
        $accion = (string) $request->input('accion');
        abort_unless(in_array($accion, ['responsable', 'fecha', 'hecho'], true), 422, 'Acción no válida.');

        return response()->json(['n' => Mant::lote((array) $request->input('ids', []), $accion, $request->only(['responsable', 'fecha', 'nota', 'minutos']))]);
    }

    /** Avisar ya a los usuarios (api_mantAvisar): lo envía la fase 3 escuchando el evento. */
    public function avisar(Request $request)
    {
        Inv::autorizar('gestionar');
        $ids = Mantenimiento::query()->whereIn('INMA_ID', array_map('intval', (array) $request->input('ids', [])) ?: [0])->whereNull('INMA_HECHA')->pluck('INMA_ID')->map(fn ($x) => (int) $x)->all();
        MantenimientosProgramados::dispatch($ids, true, false, [], auth()->id());

        return response()->json(['n' => count($ids), 'avisos' => Mant::hayAvisos()]);
    }

    public function editar(Request $request, int $mantenimiento)
    {
        Inv::autorizar('gestionar');
        $m = Mant::editar($this->mant($mantenimiento), $request->only(['Programada', 'Hora', 'Responsable', 'Notas']));

        return response()->json(['ok' => true, 'id' => $m->INMA_ID]);
    }

    public function destroy(int $mantenimiento)
    {
        Inv::autorizar('borrar');
        Mant::borrar($this->mant($mantenimiento));

        return request()->expectsJson() ? response()->json(['ok' => true]) : redirect()->route('infra.pti.mantenimientos.index', ['vista' => 'lista']);
    }

    /** Datos para el formulario de ejecutar y de corregir el acta. */
    public function datosActa(int $mantenimiento)
    {
        Inv::autorizar('gestionar');
        $m = $this->mant($mantenimiento);
        $e = Actas::equipoDe($m, false);

        return response()->json(['tipo' => $e['Tipo'], 'acta' => RM::llevaActa($e['Tipo']), 'datos' => Actas::datosActa($m, $e), 'guardado' => Actas::guardado($m),
            'items' => array_map(fn ($v) => $v[1], ActaFor002::itemsPara($e['Tipo']))]);
    }

    /** Ejecutar uno: registra el mantenimiento y, si el equipo lleva acta, la genera para revisarla. */
    public function ejecutar(Request $request, int $mantenimiento)
    {
        $perm = Inv::autorizar('gestionar');
        $m = $this->mant($mantenimiento);
        $r = Mant::ejecutar($m, $request->input('fecha'), (string) ($request->input('nota') ?: $request->input('obs', '')), $request->input('minutos'));
        $m->refresh();
        $acta = null;
        $e = Inv::fila((int) $m->ACFI_ID);
        if ($e && RM::llevaActa($e['Tipo']) && $request->boolean('generarActa', true)) {
            try {
                Actas::generar($m, $this->chequeo($request), (string) $request->input('obs', ''), $request->boolean('cuentaGoogle'), (array) $request->input('datos', []), $perm);
                $acta = route('infra.pti.mantenimientos.show', $m->INMA_ID);
            } catch (\Throwable $ex) {
                report($ex);
                $r['avisoActa'] = 'El mantenimiento quedó registrado, pero no se pudo generar el acta: '.$ex->getMessage();
            }
        }

        if (! $request->expectsJson()) {
            flash_alert(($r['avisoActa'] ?? null) ?: 'Mantenimiento registrado en la hoja de vida.'.($r['siguiente'] ? ' Se programó el siguiente.' : '').($acta ? ' Revisa el acta antes de enviarla.' : ''), isset($r['avisoActa']) ? 'warning' : 'success');

            return redirect()->route('infra.pti.mantenimientos.show', $m->INMA_ID);
        }

        return response()->json($r + ['ok' => true, 'acta' => $acta]);
    }

    public function ajustes(Request $request)
    {
        Inv::autorizar('admin');
        Mant::guardarAjustes($request->all());
        flash_alert('Ajustes de mantenimientos guardados.', 'success');

        return redirect()->route('infra.pti.mantenimientos.index', ['vista' => $request->input('vista', 'lista')]);
    }

    /** Cronograma en CSV (mantCsv html:4258). */
    public function cronograma(Request $request)
    {
        $perm = Inv::autorizar('ver');
        $equipos = collect(Inv::evaluadas()['filas'])->keyBy('id')->all();
        $filas = Mant::lista($equipos, $perm, $request->boolean('todo'));
        $est = (string) $request->query('estado', 'abiertos');
        $filas = array_values(array_filter($filas, fn ($m) => $est === 'todos' ? true : ($est === 'abiertos' ? $m['estado'] !== 'Hecho' : $m['estado'] === $est)));
        $q = fn ($v) => preg_match('/[";\n\r]/', (string) $v) ? '"'.str_replace('"', '""', (string) $v).'"' : (string) $v;
        $out = "\xEF\xBB\xBF".implode(';', ['Programado', 'Hora', 'Estado', 'Equipo', 'Usuario', 'Compañía', 'Ciudad', 'Responsable', 'Hecho el', 'Notas'])."\r\n";
        foreach ($filas as $m) {
            $eq = implode(' · ', array_filter([$m['equipo']['Etiqueta'], $m['equipo']['Tipo'], $m['equipo']['NombreEquipo'] ?: $m['equipo']['Marca']])) ?: $m['equipo']['ID'];
            $out .= implode(';', array_map($q, [$m['Programada'], RM::hhmm($m['Hora']), $m['estado'], $eq, $m['equipo']['Usuario'], $m['Empresa'], $m['equipo']['Ciudad'], $m['responsableNombre'], $m['Hecha'], $m['Notas']]))."\r\n";
        }

        return response($out, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="Cronograma_mantenimiento_'.Inv::hoy().'.csv"']);
    }

    /* ------------------------------------------------------------------ acta */

    /** Revisar el acta: vista previa, datos, fotos, envío y firmada. */
    public function show(int $mantenimiento)
    {
        $perm = Inv::autorizar('ver');
        $m = $this->mant($mantenimiento);
        $e = Actas::equipoDe($m, false);
        $arch = Actas::archivos($m);

        return view('infraestructura::plataforma.mantenimientos.acta', [
            'perm' => $perm, 'm' => $m, 'e' => Inv::recortar($e, $perm), 'arch' => $arch, 'llevaActa' => RM::llevaActa($e['Tipo']),
            'datos' => $m->INMA_HECHA ? Actas::datosActa($m, $e) : [], 'guardado' => Actas::guardado($m), 'items' => ActaFor002::itemsPara($e['Tipo']),
            'diasEnviada' => Actas::diasEnviada($m->INMA_ACTAENVIADA?->format('Y-m-d')), 'hoy' => Inv::hoy(),
            'estado' => RM::estado($m->INMA_PROGRAMADA->format('Y-m-d'), $m->INMA_HECHA?->format('Y-m-d'), Inv::hoy()),
            'tecnicos' => Mant::tecnicos(), 'responsable' => $m->responsable->name ?? ($m->INMA_RESPONSABLECORREO ?: ''),
        ]);
    }

    public function generar(Request $request, int $mantenimiento)
    {
        $perm = Inv::autorizar('gestionar');
        $m = $this->mant($mantenimiento);
        Actas::generar($m, $this->chequeo($request), (string) $request->input('obs', ''), $request->boolean('cuentaGoogle'), (array) $request->input('datos', []), $perm);
        flash_alert('Acta generada: revísala antes de enviarla.', 'success');

        return redirect()->route('infra.pti.mantenimientos.show', $mantenimiento);
    }

    /** Lista de chequeo: desde el formulario (casillas marcadas + «marcado») o desde JS ({clave: bool}); null = todo hecho. */
    protected function chequeo(Request $request): ?array
    {
        if ($request->has('marcado')) {
            $marcadas = (array) $request->input('chequeo', []);

            return array_combine(array_keys(ActaFor002::CHEQUEO), array_map(fn ($k) => in_array($k, $marcadas, true), array_keys(ActaFor002::CHEQUEO)));
        }
        $c = $request->input('chequeo');

        return is_array($c) && $c ? $c : null;
    }

    public function archivo(Request $request, int $mantenimiento, int $archivo)
    {
        Inv::autorizar('ver');
        $a = MantenimientoArchivo::query()->where('INMA_ID', $mantenimiento)->find($archivo);
        abort_unless($a, 404, 'No encontré ese archivo.');

        return Actas::respuesta($a, $request->boolean('descargar'));
    }

    /** Vista previa en PDF sin guardar (para el que aún no tiene acta generada). */
    public function previa(int $mantenimiento)
    {
        Inv::autorizar('ver');
        $m = $this->mant($mantenimiento);
        $e = Actas::equipoDe($m);
        $g = Actas::guardado($m);
        [$c] = Actas::preparar($m, $e, $g['chk'], $g['obs'], $g['cg'], (array) (($m->INMA_ACTADATOS ?? [])['datos'] ?? []));

        return Actas::pdf($c)->stream('Vista previa acta.pdf');
    }

    public function fotos(Request $request, int $mantenimiento)
    {
        Inv::autorizar('gestionar');
        Actas::subirFotos($this->mant($mantenimiento), $request->file('archivo'));
        flash_alert('Fotos guardadas junto al acta.', 'success');

        return redirect()->route('infra.pti.mantenimientos.show', $mantenimiento);
    }

    public function quitarFoto(int $mantenimiento, int $archivo)
    {
        Inv::autorizar('gestionar');
        $a = MantenimientoArchivo::query()->find($archivo);
        abort_unless($a, 404, 'No encontré ese archivo.');
        Actas::quitarFoto($this->mant($mantenimiento), $a);
        flash_alert('Archivo quitado.', 'success');

        return redirect()->route('infra.pti.mantenimientos.show', $mantenimiento);
    }

    public function firmada(Request $request, int $mantenimiento)
    {
        Inv::autorizar('gestionar');
        Actas::subirFirmada($this->mant($mantenimiento), $request->file('archivo'));
        flash_alert('Acta firmada guardada.', 'success');

        return redirect()->route('infra.pti.mantenimientos.show', $mantenimiento);
    }

    public function enviar(Request $request, int $mantenimiento)
    {
        Inv::autorizar('gestionar');
        $para = Actas::enviar($this->mant($mantenimiento), (string) $request->input('correo', ''), $request->boolean('conFotos'));
        flash_alert('Acta enviada a '.$para.'. Las respuestas te llegan a tu correo.', 'success');

        return redirect()->route('infra.pti.mantenimientos.show', $mantenimiento);
    }

    /** Programar o cambiar uno desde la ficha (formulario simple). */
    public function guardarUno(Request $request, int $mantenimiento)
    {
        Inv::autorizar('gestionar');
        $m = $this->mant($mantenimiento);
        Mant::editar($m, $request->only(['Programada', 'Hora', 'Responsable', 'Notas']));
        flash_alert('Mantenimiento actualizado.', 'success');

        return redirect()->route('infra.pti.mantenimientos.show', $mantenimiento);
    }
}
