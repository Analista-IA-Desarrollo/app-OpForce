<?php

namespace App\Modulos\Tic\Backend\Servicios\Proyectos;

use App\Models\User;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\Proyecto;
use App\Modulos\Tic\Backend\Modelos\ProyectoNota;
use App\Modulos\Tic\Backend\Modelos\Requerimiento;
use App\Modulos\Tic\Backend\Modelos\Tarea;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use App\Modulos\Tic\Backend\Servicios\Motor\RoiServicio;
use App\Modulos\Tic\Backend\Servicios\Proyectos\Eventos\ProyectoResponsableAsignado;
use App\Modulos\Tic\Backend\Servicios\Proyectos\Eventos\TareaResponsableAsignada;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Proyectos y tareas de la Plataforma TI (§1.4, §1.5, §3.5): reglas de guardado de HOOKS_.Proyectos y HOOKS_.Tareas
 * (gs:861-909), borrado (api_delete gs:917-940) y comentarios. La fase del kanban viejo de Tic se deriva del estado (D7).
 */
class ProyectosServicio
{
    public const ACTIVOS = ['Planeado', 'En curso', 'En pausa'];

    public const COLOR_ESTADO_PROYECTO = ['Planeado' => '#5662b9', 'En curso' => '#2f63c9', 'En pausa' => '#996b00', 'Completado' => '#008358', 'Cancelado' => '#566577'];

    public const COLOR_ESTADO_TAREA = ['Por hacer' => '#566577', 'En curso' => '#2f63c9', 'En revisión' => '#7a4fb3', 'Hecha' => '#008358', 'Bloqueada' => '#be222a'];

    public const ICONO_ESTADO_TAREA = ['Por hacer' => 'far fa-circle', 'En curso' => 'fas fa-person-running', 'En revisión' => 'fas fa-magnifying-glass', 'Hecha' => 'fas fa-check', 'Bloqueada' => 'fas fa-ban'];

    public const COLOR_PRIORIDAD = ['Crítica' => '#be222a', 'Alta' => '#c2410c', 'Media' => '#996b00', 'Baja' => '#566577'];

    public const COLOR_DECISION = ['Se implementa' => '#008358', 'Se evalúa' => '#996b00', 'No se implementa' => '#be222a', 'Obligatorio' => '#5662b9'];

    public function __construct(protected ?User $usuario = null)
    {
        $this->usuario ??= auth()->user();
    }

    /* ------------------------------------------------------------------ utilidades */

    public static function hoy(): string
    {
        return Fecha::ahora()->format('Y-m-d');
    }

    /** TIPR_PRIORIDAD / TIPT_PRIORIDAD ('media') → texto de la Plataforma TI ('Media'). */
    public static function prioridadTexto(?string $z): string
    {
        return array_flip(PlataformaTiCatalogo::PRIORIDAD_A_ZAFORA)[(string) $z] ?? 'Media';
    }

    public static function prioridadOpForce(?string $t): string
    {
        return PlataformaTiCatalogo::PRIORIDAD_A_ZAFORA[in_array($t, PlataformaTiCatalogo::PRIORIDADES, true) ? $t : 'Media'];
    }

    /** Catálogo «Fase» (TIC_CATALOGOS), en orden. */
    public static function fases(): array
    {
        try {
            $f = DB::table('TIC_CATALOGOS')->where('TICT_LISTA', 'Fase')->where('TICT_ACTIVO', true)->whereNull('TICT_FECHAELIMINADO')
                ->orderBy('TICT_ORDEN')->orderBy('TICT_ID')->pluck('TICT_VALOR')->all();
        } catch (\Throwable) {
            $f = [];
        }

        return $f ?: PlataformaTiCatalogo::CATALOGOS['Fase'];
    }

    /**
     * Personas asignables (responsableValido_ gs:384): usuarios con rol ti-admin o ti-equipo cuyo perfil TI no esté
     * inactivo. id => ['nombre', 'email'].
     */
    public static function equipo(): Collection
    {
        $inactivos = DB::table('TIC_PERFILES')->whereNull('TIPF_FECHAELIMINADO')->where('TIPF_ACTIVO', false)->pluck('USER_ID')->all();

        return DB::table('users as u')->join('model_has_roles as m', 'm.model_id', '=', 'u.id')->join('roles as r', 'r.id', '=', 'm.role_id')
            ->whereIn('r.name', ['ti-admin', 'ti-equipo'])->whereNull('u.USER_FECHAELIMINADO')->whereNotIn('u.id', $inactivos)
            ->select('u.id', 'u.name', 'u.email')->distinct()->orderBy('u.name')->get()
            ->mapWithKeys(fn ($u) => [(int) $u->id => ['nombre' => $u->name, 'email' => mb_strtolower((string) $u->email)]]);
    }

    /** Nombres de usuario por id (para mostrar responsables que ya no están en el equipo). */
    public static function nombres(array $ids): array
    {
        $ids = array_values(array_filter(array_unique(array_map('intval', $ids))));

        return $ids ? DB::table('users')->whereIn('id', $ids)->pluck('name', 'id')->all() : [];
    }

    /** Avance de la lista (vProyectos html:3150): Completado = 100; con tareas, hechas/total; si no, el avance manual. */
    public static function avance(Proyecto $p, Collection $tareas): int
    {
        if ($p->TIPR_ESTADO === 'Completado') {
            return 100;
        }
        if ($tareas->count()) {
            return (int) round($tareas->where('TIPT_ESTADO', 'Hecha')->count() / $tareas->count() * 100);
        }

        return (int) $p->TIPR_AVANCEMANUAL;
    }

    public static function atrasado(Proyecto $p, ?string $hoy = null): bool
    {
        return in_array($p->TIPR_ESTADO, self::ACTIVOS, true) && $p->TIPR_FECHAFINPLAN && $p->TIPR_FECHAFINPLAN->format('Y-m-d') < ($hoy ?? self::hoy());
    }

    public static function tareaVencida(Tarea $t, ?string $hoy = null): bool
    {
        return $t->TIPT_ESTADO !== 'Hecha' && $t->TIPT_FECHALIMITE && $t->TIPT_FECHALIMITE->format('Y-m-d') < ($hoy ?? self::hoy());
    }

    protected static function fecha(mixed $v): ?string
    {
        $s = trim((string) $v);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4)) ? $s : null;
    }

    protected static function txt(mixed $v, int $max): string
    {
        return mb_substr(trim((string) $v), 0, $max);
    }

    protected static function error(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }

    protected function permisos(): PlataformaTiPermisos
    {
        return new PlataformaTiPermisos($this->usuario);
    }

    protected function autor(): string
    {
        return mb_substr((string) ($this->usuario->name ?? 'Sistema'), 0, 150);
    }

    /**
     * Responsable válido: vacío, del equipo activo, o el mismo que ya tenía. Devuelve [id, correo].
     * El valor «correo» conserva el correo original importado de alguien que no es usuario de OpForce (exempleado).
     */
    protected function responsable(mixed $id, ?int $actual, string $campo, ?string $correoActual = null): array
    {
        if ($id === 'correo' && ! $actual && $correoActual) {
            return [null, $correoActual];
        }
        $id = (int) $id;
        if (! $id) {
            return [null, null];
        }
        $eq = self::equipo();
        if (! $eq->has($id) && $id !== $actual) {
            $correo = DB::table('users')->where('id', $id)->value('email');
            self::error($campo, 'El responsable "'.($correo ?: $id).'" no es un usuario activo del equipo.');
        }

        return [$id, mb_strtolower((string) ($eq[$id]['email'] ?? DB::table('users')->where('id', $id)->value('email'))) ?: null];
    }

    protected function empresa(mixed $v, ?string $actual): string
    {
        $e = trim((string) $v);
        if (! in_array($e, PlataformaTiCatalogo::EMPRESAS, true) && ! ($actual !== null && $e === $actual && $e !== '')) {
            self::error('Empresa', 'Selecciona una compañía válida.');
        }

        return $e;
    }

    protected static function linea(mixed $v): string
    {
        $l = trim((string) $v);
        if (! in_array($l, PlataformaTiCatalogo::LINEAS_PROYECTO, true)) {
            self::error('Linea', 'Selecciona la línea (Desarrollo o Automatización).');
        }

        return $l;
    }

    /* -------------------------------------------------------------------- proyectos */

    /**
     * Crea o actualiza un proyecto con las reglas de HOOKS_.Proyectos (gs:861-884). $in usa los nombres de la Plataforma TI:
     * Nombre, Empresa, Linea, Responsable (users.id), Estado, Prioridad, Inicio, Compromiso, AvanceManual, Descripcion, _nota,
     * BeneficioMensual, MinutosTarea, VecesMes, CostoDirecto, CostoMensual, Obligatorio, HorizonteMeses.
     */
    public function guardarProyecto(array $in, ?Proyecto $ex = null): Proyecto
    {
        $nombre = self::txt($in['Nombre'] ?? '', 150);
        if ($nombre === '') {
            self::error('Nombre', 'Escribe el nombre del proyecto.');
        }
        $empresa = $this->empresa($in['Empresa'] ?? '', $ex?->TIPR_EMPRESA);
        $linea = self::linea($in['Linea'] ?? '');
        [$respId, $respCorreo] = $this->responsable($in['Responsable'] ?? null, $ex?->TIPR_RESPONSABLE ? (int) $ex->TIPR_RESPONSABLE : null, 'Responsable', $ex?->TIPR_RESPONSABLECORREO);
        $estado = in_array($in['Estado'] ?? '', PlataformaTiCatalogo::ESTADOS_PROYECTO, true) ? $in['Estado'] : 'Planeado';
        $hoy = self::hoy();
        $compromiso = self::fecha($in['Compromiso'] ?? null);
        $antes = $ex?->TIPR_FECHAFINPLAN?->format('Y-m-d');

        $d = [
            'TIPR_NOMBRE' => $nombre, 'TIPR_EMPRESA' => $empresa, 'EMPL_ID' => ConfiguracionTiServicio::emplId($empresa), 'TIPR_LINEA' => $linea,
            'TIPR_RESPONSABLE' => $respId, 'TIPR_RESPONSABLECORREO' => $respCorreo,
            'TIPR_ESTADO' => $estado, 'TIPR_FASE' => PlataformaTiCatalogo::FASE_POR_ESTADO_PROYECTO[$estado],
            'TIPR_PRIORIDAD' => self::prioridadOpForce($in['Prioridad'] ?? 'Media'),
            'TIPR_FECHAINICIO' => self::fecha($in['Inicio'] ?? null), 'TIPR_FECHAFINPLAN' => $compromiso,
            'TIPR_AVANCEMANUAL' => max(0, min(100, (int) round((float) ($in['AvanceManual'] ?? 0)))),
            'TIPR_DESCRIPCION' => self::txt($in['Descripcion'] ?? '', 4000) ?: null,
            'TIPR_FECHAFINREAL' => $estado === 'Completado' ? ($ex?->TIPR_FECHAFINREAL?->format('Y-m-d') ?: $hoy) : null,
            // la fecha compromiso original no cambia: el indicador «entregados en fecha» no se maquilla moviendo la fecha
            'TIPR_FECHAFINPLANORIGINAL' => $ex?->TIPR_FECHAFINPLANORIGINAL?->format('Y-m-d') ?: $compromiso,
            'TIPR_REPROGRAMACIONES' => (int) ($ex->TIPR_REPROGRAMACIONES ?? 0),
            'TIPR_BENEFICIOMENSUAL' => RoiServicio::num($in['BeneficioMensual'] ?? 0), 'TIPR_MINUTOSTAREA' => RoiServicio::num($in['MinutosTarea'] ?? 0),
            'TIPR_VECESMES' => RoiServicio::num($in['VecesMes'] ?? 0),
            'TIPR_OBLIGATORIO' => in_array($in['Obligatorio'] ?? '', ['Sí', 'Si', '1', 1, true, 'on'], true),
            'TIPR_HORIZONTEMESES' => RoiServicio::horizonte($in['HorizonteMeses'] ?? 12),
        ];
        // los costos del ROI solo los edita el administrador; si los manda otro rol se conservan los guardados (gs:880)
        if ($this->permisos()->editaCostosRoi()) {
            $d['TIPR_COSTODIRECTO'] = RoiServicio::num($in['CostoDirecto'] ?? 0);
            $d['TIPR_COSTOMENSUAL'] = RoiServicio::num($in['CostoMensual'] ?? 0);
        } else {
            $d['TIPR_COSTODIRECTO'] = (float) ($ex->TIPR_COSTODIRECTO ?? 0);
            $d['TIPR_COSTOMENSUAL'] = (float) ($ex->TIPR_COSTOMENSUAL ?? 0);
        }
        $nota = null;
        if ($ex && $antes && $compromiso && $antes !== $compromiso) {
            $motivo = self::txt($in['_nota'] ?? '', 300);
            if ($motivo === '') {
                self::error('_nota', 'Cambiaste la fecha compromiso: escribe el motivo del cambio.');
            }
            $d['TIPR_REPROGRAMACIONES']++;
            $nota = 'Reprogramado: '.$antes.' → '.$compromiso.'. Motivo: '.$motivo;
        }

        return DB::transaction(function () use ($d, $ex, $nota, $respId) {
            $antesResp = $ex?->TIPR_RESPONSABLE ? (int) $ex->TIPR_RESPONSABLE : null;
            $p = $ex ?? new Proyecto;
            $p->fill($d)->save();
            if ($nota) {
                $this->nota($p, null, $nota, false, 'reprogramacion');
            }
            if ($respId && $respId !== $antesResp && $respId !== (int) ($this->usuario->id ?? 0)) {
                event(new ProyectoResponsableAsignado($p, $antesResp));
            }

            return $p;
        });
    }

    /** Borra el proyecto con sus tareas, comentarios y requerimientos (api_delete gs:928-931). Solo Admin. */
    public function borrarProyecto(Proyecto $p): void
    {
        DB::transaction(function () use ($p) {
            $tareas = Tarea::where('TIPR_ID', $p->TIPR_ID)->get();
            ProyectoNota::where('TIPR_ID', $p->TIPR_ID)->get()->each->delete();
            ProyectoNota::whereIn('TIPT_ID', $tareas->pluck('TIPT_ID'))->get()->each->delete();
            Requerimiento::where('TIPR_ID', $p->TIPR_ID)->get()->each->delete();
            $tareas->each->delete();
            $p->delete();
        });
    }

    /* ----------------------------------------------------------------------- tareas */

    /**
     * Crea o actualiza una tarea con las reglas de HOOKS_.Tareas (gs:885-909). $in: Titulo, ProyectoID (TIPR_ID o vacío),
     * Empresa, Linea, Responsable (users.id), Estado, Prioridad, Compromiso, Fase, HorasEst, Descripcion.
     */
    public function guardarTarea(array $in, ?Tarea $ex = null): Tarea
    {
        $titulo = self::txt($in['Titulo'] ?? '', 200);
        if ($titulo === '') {
            self::error('Titulo', 'Escribe el título de la tarea.');
        }
        $pid = (int) ($in['ProyectoID'] ?? 0);
        $proy = null;
        if ($pid) {
            $proy = Proyecto::find($pid);
            if (! $proy) {
                self::error('ProyectoID', 'El proyecto seleccionado no existe.');
            }
            [$empresa, $empl, $linea] = [$proy->TIPR_EMPRESA, $proy->EMPL_ID, $proy->TIPR_LINEA];
        } else {
            $empresa = $this->empresa($in['Empresa'] ?? '', $ex?->TIPT_EMPRESA);
            $empl = ConfiguracionTiServicio::emplId($empresa);
            $linea = self::linea($in['Linea'] ?? '');
        }
        [$respId, $respCorreo] = $this->responsable($in['Responsable'] ?? null, $ex?->TIPT_RESPONSABLE ? (int) $ex->TIPT_RESPONSABLE : null, 'Responsable', $ex?->TIPT_RESPONSABLECORREO);
        $estado = in_array($in['Estado'] ?? '', PlataformaTiCatalogo::ESTADOS_TAREA, true) ? $in['Estado'] : 'Por hacer';
        $fase = trim((string) ($in['Fase'] ?? ''));
        $hoy = self::hoy();
        $d = [
            'TIPR_ID' => $proy?->TIPR_ID, 'TIPT_NOMBRE' => $titulo, 'TIPT_EMPRESA' => $empresa, 'EMPL_ID' => $empl, 'TIPT_LINEA' => $linea,
            'TIPT_RESPONSABLE' => $respId, 'TIPT_RESPONSABLECORREO' => $respCorreo,
            'TIPT_ESTADO' => $estado, 'TIPT_HECHA' => $estado === 'Hecha', 'TIPT_PRIORIDAD' => self::prioridadOpForce($in['Prioridad'] ?? 'Media'),
            'TIPT_FECHALIMITE' => self::fecha($in['Compromiso'] ?? null),
            'TIPT_FASE' => in_array($fase, self::fases(), true) ? $fase : null,
            'TIPT_HORASEST' => round(max(0, min(5000, (float) str_replace(',', '.', (string) ($in['HorasEst'] ?? 0)))), 1),
            'TIPT_DESCRIPCION' => self::txt($in['Descripcion'] ?? '', 4000) ?: null,
            'TIPT_FECHAHECHA' => $estado === 'Hecha' ? ($ex?->TIPT_FECHAHECHA?->format('Y-m-d') ?: $hoy) : null,
            // la fecha de inicio se pone sola la primera vez que la tarea sale de «Por hacer»; con ella se calculan las horas
            'TIPT_FECHAINICIO' => $estado === 'Por hacer' ? null : ($ex?->TIPT_FECHAINICIO?->format('Y-m-d') ?: $hoy),
        ];

        return DB::transaction(function () use ($d, $ex, $proy, $estado, $hoy, $respId) {
            $antesResp = $ex?->TIPT_RESPONSABLE ? (int) $ex->TIPT_RESPONSABLE : null;
            $t = $ex ?? new Tarea(['TIPT_ORDEN' => min(32000, (int) Tarea::withTrashed()->max('TIPT_ORDEN') + 1)]);
            $t->fill($d)->save();
            // una tarea «En curso» arranca su proyecto si estaba «Planeado» (gs:904-907)
            if ($estado === 'En curso' && $proy && $proy->TIPR_ESTADO === 'Planeado') {
                $proy->fill(['TIPR_ESTADO' => 'En curso', 'TIPR_FASE' => PlataformaTiCatalogo::FASE_POR_ESTADO_PROYECTO['En curso'],
                    'TIPR_FECHAINICIO' => $proy->TIPR_FECHAINICIO?->format('Y-m-d') ?: $hoy])->save();
            }
            if ($respId && $respId !== $antesResp && $respId !== (int) ($this->usuario->id ?? 0)) {
                event(new TareaResponsableAsignada($t, $antesResp));
            }

            return $t;
        });
    }

    /** Cambia solo el estado (tablero): mismas reglas que guardar. */
    public function moverTarea(Tarea $t, string $estado): Tarea
    {
        return $this->guardarTarea($this->datosTarea($t, ['Estado' => $estado]), $t);
    }

    /** Valores actuales de la tarea con los nombres de la Plataforma TI (para el formulario y para mover). */
    public function datosTarea(Tarea $t, array $cambios = []): array
    {
        return $cambios + [
            'Titulo' => $t->TIPT_NOMBRE, 'ProyectoID' => $t->TIPR_ID, 'Empresa' => $t->TIPT_EMPRESA, 'Linea' => $t->TIPT_LINEA,
            'Responsable' => $t->TIPT_RESPONSABLE ?: ($t->TIPT_RESPONSABLECORREO ? 'correo' : null), 'Estado' => $t->TIPT_ESTADO, 'Prioridad' => self::prioridadTexto($t->TIPT_PRIORIDAD),
            'Compromiso' => $t->TIPT_FECHALIMITE?->format('Y-m-d'), 'Fase' => $t->TIPT_FASE, 'HorasEst' => (float) $t->TIPT_HORASEST, 'Descripcion' => $t->TIPT_DESCRIPCION,
        ];
    }

    /** Borra la tarea y sus comentarios; sus requerimientos quedan sin tarea (gs:932). Solo Admin. */
    public function borrarTarea(Tarea $t): void
    {
        DB::transaction(function () use ($t) {
            ProyectoNota::where('TIPT_ID', $t->TIPT_ID)->get()->each->delete();
            Requerimiento::where('TIPT_ID', $t->TIPT_ID)->update(['TIPT_ID' => null]);
            $t->delete();
        });
    }

    /* ------------------------------------------------------------------ comentarios */

    public function nota(Proyecto $p, ?Tarea $t, string $texto, bool $publico = true, ?string $evento = null): ProyectoNota
    {
        $texto = trim($texto);
        if ($texto === '') {
            self::error('texto', 'Escribe el comentario.');
        }

        return ProyectoNota::create([
            'TIPR_ID' => $p->TIPR_ID, 'TIPT_ID' => $t?->TIPT_ID, 'USER_ID' => $this->usuario->id ?? null, 'TIPN_AUTORNOMBRE' => $this->autor(),
            'TIPN_TEXTO' => mb_substr($texto, 0, 2000), 'TIPN_PUBLICO' => $publico, 'TIPN_EVENTO' => $evento,
        ]);
    }
}
