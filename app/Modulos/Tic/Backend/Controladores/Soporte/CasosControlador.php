<?php

namespace App\Modulos\Tic\Backend\Controladores\Soporte;

use App\Modulos\Tic\Backend\Modelos\Adjunto;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use App\Modulos\Tic\Backend\Servicios\Soporte\CasosServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\CasosUsuarioServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\ConsultaCasosServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\ContextoAyudaServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\EquipoTiServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Plataforma TI · Casos de soporte (§3.2): lista del equipo, registrar, detalle, editar, tomar, comentar, adjuntar,
 * eliminar, y las acciones del solicitante (reabrir, confirmar el cierre, calificar).
 */
class CasosControlador extends Controller
{
    use AutorizaSoporte;

    /** Campos que el formulario del equipo puede mandar (CasosServicio::actualizar solo cambia los presentes). */
    protected const CAMPOS_EDITAR = ['empresa', 'linea', 'asunto', 'descripcion', 'solicitante_nombre', 'solicitante_correo', 'relacionado', 'cliente', 'negocio',
        'tipo', 'reincidente', 'prioridad', 'responsable', 'estado', 'inicio', 'caida_desde', 'caida_hasta', 'cierre'];

    protected function servicio(): CasosServicio
    {
        return new CasosServicio(auth()->user());
    }

    public function index(Request $request)
    {
        if (! $this->veTodo()) {
            return redirect()->route('tic.pti.solicitudes');
        }
        $f = $request->only(['estado', 'prioridad', 'responsable', 'empresa', 'anio', 'q', 'todo']);
        $f['estado'] ??= 'abiertos';
        $r = ConsultaCasosServicio::lista($f);

        return view('tic::soporte.casos.index', $r + [
            'f' => $f, 'cap' => $this->capacidades(), 'tecnicos' => EquipoTiServicio::tecnicos(),
            'estados' => array_keys(MesaCatalogo::ESTADOS), 'prioridades' => array_keys(MesaCatalogo::PRIORIDADES),
        ]);
    }

    public function create(Request $request)
    {
        $cap = $this->capacidades();
        abort_unless($cap['solicitar'], 403, 'No tienes permiso para registrar casos.');
        // La línea de gestión de usuarios la usa Gestión Humana desde sus formularios, no el formulario general.
        $cat = $this->catalogos();
        $cat['lineas'] = array_values(array_filter($cat['lineas'], fn ($l) => ! MesaCatalogo::esGestionUsuarios($l)));

        // «Pedir ayuda» desde cualquier pantalla: se llena lo que se sabe sin preguntar (ContextoAyudaServicio).
        $auto = ContextoAyudaServicio::prellenar(auth()->user(), $request->query('desde'), $cat['empresas'], $cat['lineas']);
        $pre = [
            'empresa' => $request->query('empresa') ?: $auto['empresa'],
            'linea' => $auto['linea'],
            'asunto' => $request->query('asunto') ?: $auto['asunto'],
            'descripcion' => $auto['descripcion'],
            'equipo' => $request->query('equipo'),
            'origen' => $request->query('origen'),
            'contexto' => $auto['contexto'],
        ];
        if ($pre['equipo'] && ! $request->query('asunto')) {
            $pre['asunto'] = 'Equipo '.$pre['equipo'].': ';
        }

        return view('tic::soporte.casos.create', $cat + ['cap' => $cap, 'pre' => $pre]);
    }

    public function store(Request $request)
    {
        $request->validate(['archivos' => ['nullable', 'array', 'max:'.MesaCatalogo::ADJ_POR_VEZ], 'archivos.*' => ['file', 'max:'.MesaCatalogo::ADJ_MAX_KB]],
            ['archivos.max' => 'Máximo '.MesaCatalogo::ADJ_POR_VEZ.' archivos por envío.', 'archivos.*.max' => 'Cada archivo puede pesar hasta 4 MB.']);
        $s = $this->servicio()->crear($request->except(['_token', 'archivos']), $request->file('archivos', []));
        flash_alert('Caso '.$s->codigo.' registrado.'.($s->TISO_ASIGNADO ? ' Quedó a cargo de '.EquipoTiServicio::nombre((int) $s->TISO_ASIGNADO).'.' : ''), 'success');

        return redirect()->route('tic.pti.casos.show', $s->TISO_ID);
    }

    public function show(Solicitud $caso)
    {
        $sv = $this->servicio();
        abort_unless($sv->puedeVer($caso), 403, 'No tienes permiso para ver este caso.');
        $cap = $this->capacidades();
        $rol = $sv->rolEn($caso);
        $esSol = $rol === 'Solicitante';
        $caso->load(['asignado:id,name', 'relacionado:TISO_ID,TISO_CODIGOPTI,TISO_TITULO', 'adjuntos']);
        $equipo = $caso->ACFI_ID ? DB::table('ACTIVOS_FICHAS as a')->leftJoin('INFRA_ESPECIFICACIONES as e', 'e.ACFI_ID', '=', 'a.ACFI_ID')
            ->where('a.ACFI_ID', $caso->ACFI_ID)->first(['e.INES_CODIGOPTI', 'a.ACFI_CODIGO', 'e.INES_ETIQUETA', 'a.ACFI_MARCA', 'a.ACFI_MODELO', 'e.INES_USUARIONOMBRE']) : null;

        return view('tic::soporte.casos.show', $this->catalogos() + [
            's' => $caso, 'cap' => $cap, 'rol' => $rol, 'esSol' => $esSol, 'esSolicitante' => $sv->esSolicitanteDe($caso),
            'notas' => ConsultaCasosServicio::notas($caso, ! $esSol && $cap['todo']),
            'semaforo' => ConsultaCasosServicio::semaforo($caso),
            'parecidos' => $cap['equipo'], // se cargan aparte (JSON) para no demorar el detalle
            'equipoTxt' => $equipo ? implode(' · ', array_filter([$equipo->INES_CODIGOPTI ?: $equipo->ACFI_CODIGO, $equipo->INES_ETIQUETA, trim($equipo->ACFI_MARCA.' '.$equipo->ACFI_MODELO), $equipo->INES_USUARIONOMBRE])) : null,
            'responsable' => ConsultaCasosServicio::responsable($caso),
            'usuario' => CasosUsuarioServicio::es($caso) ? CasosUsuarioServicio::panel($caso) : null,
        ]);
    }

    /** Gestión de usuarios: TI completa (correo creado, sistemas entregados y respuesta) y el caso queda Resuelto. */
    public function usuario(Request $request, Solicitud $caso)
    {
        $s = (new CasosUsuarioServicio(auth()->user()))->completar($caso, $request->only(['correo_asignado', 'sistemas_entregados', 'nota', 'enviar', 'respuesta', 'para']));
        $envio = (string) (($s->TISO_DATOS ?? [])['respuesta_envio'] ?? '');
        flash_alert('Caso '.$s->codigo.' resuelto.'.($request->boolean('enviar') ? (str_starts_with($envio, 'Error') || str_starts_with($envio, 'Omitido') ? ' No se pudo enviar la respuesta: '.$envio : ' Respuesta enviada.') : ''), 'success');

        return redirect()->route('tic.pti.casos.show', $s->TISO_ID);
    }

    public function usuarioRechazar(Request $request, Solicitud $caso)
    {
        $s = (new CasosUsuarioServicio(auth()->user()))->rechazar($caso, $request->input('motivo'));
        flash_alert('Solicitud '.$s->codigo.' rechazada.', 'success');

        return redirect()->route('tic.pti.casos.show', $s->TISO_ID);
    }

    public function update(Request $request, Solicitud $caso)
    {
        $d = $request->only(self::CAMPOS_EDITAR);
        if ($request->has('_reincidente')) {
            $d['reincidente'] = $request->boolean('reincidente');
        }
        $antes = $caso->TISO_ESTADO;
        $s = $this->servicio()->actualizar($caso, $d);
        flash_alert('Caso '.$s->codigo.' actualizado'.($antes !== $s->TISO_ESTADO ? ': ahora está '.mb_strtolower(MesaCatalogo::estado($s->TISO_ESTADO)) : '').'.', 'success');

        return redirect()->route('tic.pti.casos.show', $s->TISO_ID);
    }

    public function tomar(Request $request, Solicitud $caso)
    {
        $s = $this->servicio()->tomar($caso);
        flash_alert('Listo: el caso '.$s->codigo.' quedó a tu cargo.', 'success');

        return $request->boolean('volver') ? back() : redirect()->route('tic.pti.casos.show', $s->TISO_ID);
    }

    public function comentar(Request $request, Solicitud $caso)
    {
        $request->validate(['texto' => ['required', 'string', 'max:10000']], ['texto.required' => 'Escribe el comentario.']);
        $publico = ! $request->has('_publico') || $request->boolean('publico');
        $antes = $caso->TISO_ESTADO;
        $this->servicio()->comentar($caso, $request->input('texto'), $publico, $request->boolean('resolver'));
        $ahora = (string) Solicitud::query()->whereKey($caso->TISO_ID)->value('TISO_ESTADO');
        flash_alert(match (true) {
            $ahora === 'resuelta' && $antes !== 'resuelta' => 'Respuesta enviada y caso marcado como resuelto. El solicitante confirma o lo reabre; si no contesta, se cierra solo.',
            $ahora !== $antes => ($publico ? 'Respuesta enviada' : 'Nota agregada').': el caso ahora está '.mb_strtolower(MesaCatalogo::estado($ahora)).'.',
            default => $publico ? 'Comentario agregado.' : 'Nota interna agregada.',
        }, 'success');

        return redirect()->to(route('tic.pti.casos.show', $caso->TISO_ID).'#seguimiento');
    }

    public function adjuntar(Request $request, Solicitud $caso)
    {
        $request->validate(['archivos' => ['required', 'array', 'max:'.MesaCatalogo::ADJ_POR_VEZ], 'archivos.*' => ['file', 'max:'.MesaCatalogo::ADJ_MAX_KB]],
            ['archivos.required' => 'Selecciona al menos un archivo.', 'archivos.max' => 'Máximo '.MesaCatalogo::ADJ_POR_VEZ.' archivos por envío.', 'archivos.*.max' => 'Cada archivo puede pesar hasta 4 MB.']);
        $n = $this->servicio()->adjuntar($caso, $request->file('archivos', []));
        flash_alert(count($n) === 1 ? 'Archivo adjuntado: '.$n[0].'.' : count($n).' archivos adjuntados.', 'success');

        return redirect()->to(route('tic.pti.casos.show', $caso->TISO_ID).'#adjuntos');
    }

    /** Descarga un adjunto (disco local) o abre su enlace original si se importó sin archivo. */
    public function archivo(Solicitud $caso, Adjunto $adjunto)
    {
        abort_unless((int) $adjunto->TISO_ID === (int) $caso->TISO_ID, 404);
        abort_unless($this->servicio()->puedeVer($caso), 403, 'No tienes permiso para ver este caso.');
        if ($adjunto->TIAJ_ARCHIVO && disco_archivos()->exists($adjunto->TIAJ_ARCHIVO)) {
            return disco_archivos()->response($adjunto->TIAJ_ARCHIVO, $adjunto->TIAJ_NOMBRE);
        }
        if ($adjunto->TIAJ_URLEXTERNA && preg_match('#^https://#i', $adjunto->TIAJ_URLEXTERNA)) {
            return redirect()->away($adjunto->TIAJ_URLEXTERNA);
        }
        abort(404, 'El archivo no está disponible.');
    }

    public function destroy(Solicitud $caso)
    {
        $cod = $caso->codigo;
        $this->servicio()->eliminar($caso);
        flash_alert('Caso '.$cod.' eliminado.', 'success');

        return redirect()->route('tic.pti.casos.index');
    }

    /* ------------------------------------------------------------ solicitante */

    public function reabrir(Request $request, Solicitud $caso)
    {
        $s = $this->servicio()->reabrir($caso, $request->input('motivo'));
        flash_alert('Reabrimos el caso '.$s->codigo.' y avisamos al equipo. Te contactarán pronto.', 'success');

        return redirect()->route('tic.pti.casos.show', $s->TISO_ID);
    }

    public function cerrar(Request $request, Solicitud $caso)
    {
        $s = $this->servicio()->cerrarPorSolicitante($caso, $request->input('calificacion'), $request->input('comentario'));
        $c = (int) $s->TISO_CALIFICACION;
        flash_alert($c && $request->filled('calificacion') ? 'Gracias por calificar con '.$c.' de 5. El caso '.$s->codigo.' quedó cerrado.' : 'El caso '.$s->codigo.' quedó cerrado.', 'success');

        return redirect()->route('tic.pti.casos.show', $s->TISO_ID);
    }

    public function calificar(Request $request, Solicitud $caso)
    {
        $s = $this->servicio()->calificar($caso, $request->input('calificacion'), $request->input('comentario'));
        flash_alert('Gracias por calificar con '.(int) $s->TISO_CALIFICACION.' de 5.', 'success');

        return redirect()->route('tic.pti.casos.show', $s->TISO_ID);
    }

    /** Casos parecidos ya resueltos (§3.2.5), en JSON. Solo Admin y Equipo. */
    public function parecidos(Solicitud $caso)
    {
        abort_unless($this->permisos()->esEquipo(), 403);

        return response()->json(['parecidos' => ConsultaCasosServicio::parecidos($caso)]);
    }

    protected function catalogos(): array
    {
        return [
            'empresas' => MesaCatalogo::empresas(), 'lineas' => MesaCatalogo::lista('LineaSoporte'), 'clientes' => MesaCatalogo::lista('Cliente'),
            'negocios' => MesaCatalogo::lista('Negocio'), 'tipos' => MesaCatalogo::lista('Tipo'), 'tecnicos' => EquipoTiServicio::tecnicos(),
            'estados' => array_keys(MesaCatalogo::ESTADOS), 'prioridades' => array_keys(MesaCatalogo::PRIORIDADES),
        ];
    }
}
