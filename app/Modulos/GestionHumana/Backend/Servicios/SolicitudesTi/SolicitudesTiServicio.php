<?php

namespace App\Modulos\GestionHumana\Backend\Servicios\SolicitudesTi;

use App\Models\User;
use App\Modulos\GestionHumana\Backend\Catalogos\SolicitudesTiCatalogo as Cat;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use App\Modulos\Tic\Backend\Servicios\Soporte\CasosServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\CasosUsuarioServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Solicitudes de usuario de Gestión Humana a TI (especificación §2). Cada solicitud es un caso de la mesa de ayuda de TI
 * (TIC_SOLICITUDES, línea «Gestión de usuarios»), creado con CasosServicio y atendido por TI en «Casos de soporte».
 * Este servicio solo:
 *  - busca o crea la persona (TERCERO por cédula; TerceroObserver le crea su usuario de OpForce) y nunca la duplica;
 *  - valida el formulario y arma el asunto, la descripción y TISO_DATOS (CasosUsuarioServicio documenta las claves);
 *  - lista los casos de esta línea para las pantallas de Gestión Humana.
 * El efecto al resolverse (activar o inactivar a la persona) lo aplica Eventos\Escuchas\CasosUsuarioEscucha.
 */
class SolicitudesTiServicio
{
    public function __construct(protected ?User $actor = null)
    {
        $this->actor ??= auth()->user();
    }

    public function puedeCrear(): bool
    {
        return (bool) $this->actor?->can(Cat::PERMISO_CREAR);
    }

    /** Casos de gestión de usuarios (los que nacen en Gestión Humana). */
    public static function casos(): Builder
    {
        return Solicitud::query()->where('TISO_LINEA', PlataformaTiCatalogo::LINEA_USUARIOS);
    }

    /* ================================================================ personas */

    /** Persona por cédula exacta (incluye los terceros eliminados, que se restauran al usarlos). */
    public function personaPorCedula(string $cedula): ?array
    {
        $cedula = self::soloDigitos($cedula);
        if ($cedula === '') {
            return null;
        }

        return $this->personas(fn ($q) => $q->where('t.TERC_IDENTIFICACION', $cedula), 1, true)[0] ?? null;
    }

    /**
     * Búsqueda por nombre o cédula para elegir a quien se reemplaza o se retira. Cada palabra debe aparecer en el
     * nombre (en cualquier orden, sin importar tildes ni mayúsculas); con dígitos busca también por inicio de cédula.
     */
    public function buscarPersonas(string $q, int $limite = 15): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 3) {
            return [];
        }
        $digitos = self::soloDigitos($q);
        $palabras = array_values(array_filter(preg_split('/\s+/u', mb_strtoupper(Texto::sinTildes($q)))));

        return $this->personas(function ($w) use ($palabras, $digitos) {
            $w->where(function ($x) use ($palabras, $digitos) {
                $x->where(function ($y) use ($palabras) {
                    foreach ($palabras as $p) {
                        $y->whereRaw('translate(upper("t"."TERC_NOMBRE"), \'ÁÉÍÓÚÜÑ\', \'AEIOUUN\') like ?', ['%'.$p.'%']);
                    }
                });
                if ($digitos !== '') {
                    $x->orWhere('t.TERC_IDENTIFICACION', 'like', $digitos.'%');
                }
            });
        }, $limite);
    }

    /**
     * Personas con su cargo, correo y caso abierto en 3 consultas en total (antes eran 4 por persona):
     * terceros + usuario + cargo en una sola, y luego los casos abiertos y el último correo creado por TI para todo el grupo.
     */
    protected function personas(\Closure $filtro, int $limite, bool $conEliminados = false): array
    {
        $q = DB::table('TERCEROS as t')
            ->leftJoin('users as u', function ($j) {
                $j->on('u.cedula', '=', 't.TERC_IDENTIFICACION')->whereNull('u.USER_FECHAELIMINADO');
            })
            ->leftJoin('CARGOS as c', 'c.CARG_ID', '=', 't.CARG_ID')
            ->select('t.TERC_ID', 't.TERC_IDENTIFICACION', 't.TERC_NOMBRE', 't.TERC_ACTIVO', 't.TERC_FECHAELIMINADO', 'c.CARG_DESCRIPCION', 'u.email');
        if (! $conEliminados) {
            $q->whereNull('t.TERC_FECHAELIMINADO');
        }
        $filtro($q);
        $filas = $q->orderByDesc('t.TERC_ACTIVO')->orderBy('t.TERC_NOMBRE')->limit($limite)->get()->unique('TERC_ID')->values();
        if ($filas->isEmpty()) {
            return [];
        }
        $ids = $filas->pluck('TERC_ID')->map(fn ($i) => (int) $i)->all();
        $abiertas = self::casos()->whereIn('TERC_ID', $ids)->whereIn('TISO_ESTADO', MesaCatalogo::ABIERTOS)->orderByDesc('TISO_ID')->get()
            ->unique('TERC_ID')->mapWithKeys(fn (Solicitud $s) => [(int) $s->TERC_ID => $s->codigo])->all();
        $correos = self::casos()->whereIn('TERC_ID', $ids)->whereRaw('"TISO_DATOS"->>\'correo_asignado\' is not null')->orderByDesc('TISO_ID')
            ->get(['TERC_ID', DB::raw('"TISO_DATOS"->>\'correo_asignado\' as c')])->unique('TERC_ID')->pluck('c', 'TERC_ID')->all();

        return $filas->map(fn ($f) => [
            'terc_id' => (int) $f->TERC_ID,
            'cedula' => (string) $f->TERC_IDENTIFICACION,
            'nombre' => (string) $f->TERC_NOMBRE,
            'cargo' => trim((string) $f->CARG_DESCRIPCION),
            'correo' => Cat::correoReal($f->email) ?? ($correos[$f->TERC_ID] ?? null),
            'activo' => (bool) $f->TERC_ACTIVO && ! $f->TERC_FECHAELIMINADO,
            'abierta' => $abiertas[(int) $f->TERC_ID] ?? null,
        ])->all();
    }

    protected function aPersona(Tercero $t): array
    {
        return $this->personas(fn ($q) => $q->where('t.TERC_ID', $t->TERC_ID), 1, true)[0];
    }

    /** Caso de gestión de usuarios abierto para la persona (no se permiten dos a la vez). */
    protected function abiertaDe(int $tercId): ?Solicitud
    {
        return self::casos()->where('TERC_ID', $tercId)->whereIn('TISO_ESTADO', MesaCatalogo::ABIERTOS)->orderByDesc('TISO_ID')->first();
    }

    /** Busca el tercero por cédula y lo reutiliza; si no existe lo crea (como PersonalPisoServicio de Indega). */
    protected function terceroPara(string $cedula, string $nombre, ?string $cargo): Tercero
    {
        $t = Tercero::withTrashed()->where('TERC_IDENTIFICACION', $cedula)->first();
        if ($t?->trashed()) {
            $t->restore();
        }
        if (! $t) {
            $t = Tercero::create(['TERC_IDENTIFICACION' => $cedula, 'TERC_NOMBRE' => mb_substr($nombre, 0, 100), 'TERC_ACTIVO' => true,
                'CARG_ID' => $this->cargoId($cargo)]);
        }

        return $t;
    }

    protected function cargoId(?string $cargo): ?int
    {
        $c = mb_strtoupper(trim((string) $cargo));
        if ($c === '') {
            return null;
        }
        $id = DB::table('CARGOS')->whereNull('CARG_FECHAELIMINADO')->whereRaw('upper(trim("CARG_DESCRIPCION")) = ?', [$c])->value('CARG_ID');

        return $id ? (int) $id : null;
    }

    /** Cargos sugeridos: los de CARGOS, los ya usados en solicitudes y los del original. */
    public function cargosSugeridos(): array
    {
        $db = DB::table('CARGOS')->whereNull('CARG_FECHAELIMINADO')->pluck('CARG_DESCRIPCION')->map(fn ($c) => mb_strtoupper(trim((string) $c)))->all();
        $usados = self::casos()->whereRaw('"TISO_DATOS"->>\'cargo\' is not null')->selectRaw('distinct "TISO_DATOS"->>\'cargo\' as c')->pluck('c')->all();
        $todos = array_unique(array_filter(array_merge(Cat::CARGOS, $db, $usados)));
        sort($todos);

        return $todos;
    }

    /* ================================================================ crear */

    /**
     * Ingreso. Claves: tipo (REEMPLAZO|CARGO_NUEVO), cedula, nombre, empresa, ciudad, fecha, cargo, celular, jefe, comentario,
     * equipo, sistemas[]; reemplazo: reemplaza_terc, reemplaza_cargo, reemplaza_correo; cargo nuevo: correo_solicitado.
     */
    public function crearIngreso(array $d): Solicitud
    {
        $this->exigir($this->puedeCrear());
        $tipo = in_array($d['tipo'] ?? '', ['REEMPLAZO', 'CARGO_NUEVO'], true) ? $d['tipo'] : $this->falla('Elige si la persona reemplaza a alguien o es un cargo nuevo.', 'tipo');
        $p = $this->datosPersona($d);
        $cargo = $this->mayus($d['cargo'] ?? '', 150);
        $datos = ['tipo' => $tipo];
        if ($tipo === 'REEMPLAZO') {
            $rem = Tercero::withTrashed()->find((int) ($d['reemplaza_terc'] ?? 0));
            if (! $rem) {
                $this->falla('Busca y elige a la persona que va a reemplazar.', 'reemplaza_terc');
            }
            if ((string) $rem->TERC_IDENTIFICACION === $p['cedula']) {
                $this->falla('La persona que ingresa no puede reemplazarse a sí misma.', 'reemplaza_terc');
            }
            $info = $this->aPersona($rem);
            $datos['reemplaza'] = array_filter([
                'terc_id' => (int) $rem->TERC_ID, 'nombre' => mb_substr((string) $rem->TERC_NOMBRE, 0, 150),
                'cargo' => $this->mayus($d['reemplaza_cargo'] ?? '', 150) ?: ($info['cargo'] ?: null),
                'correo' => $this->correo($d['reemplaza_correo'] ?? '', 'reemplaza_correo') ?? $info['correo'],
            ]);
            $cargo = $cargo ?: (string) ($datos['reemplaza']['cargo'] ?? '');
        } else {
            $datos['correo_solicitado'] = $this->correo($d['correo_solicitado'] ?? '', 'correo_solicitado');
        }
        if ($cargo === '') {
            $this->falla('Escribe el cargo.', 'cargo');
        }
        $equipo = (string) ($d['equipo'] ?? '');
        $equipo = isset(Cat::EQUIPO[$equipo]) ? $equipo : null;
        if ($equipo === 'REUTILIZAR' && $tipo !== 'REEMPLAZO') {
            $equipo = 'ASIGNAR';
        }
        $datos['equipo'] = $equipo;
        $datos['sistemas'] = array_values(array_intersect(Cat::SISTEMAS, (array) ($d['sistemas'] ?? [])));

        return $this->crearCaso($datos, $p, $cargo, $d);
    }

    /** Retiro. Claves: terc_id, empresa, ciudad, fecha, cargo, correo_actual, comentario. */
    public function crearRetiro(array $d): Solicitud
    {
        $this->exigir($this->puedeCrear());
        $t = Tercero::withTrashed()->find((int) ($d['terc_id'] ?? 0));
        if (! $t) {
            $this->falla('Busca y elige a la persona que se retira.', 'terc_id');
        }
        $info = $this->aPersona($t);
        $p = $this->datosPersona(['cedula' => $t->TERC_IDENTIFICACION, 'nombre' => $t->TERC_NOMBRE] + $d, 'fecha de retiro');
        $datos = ['tipo' => 'RETIRO', 'correo_actual' => $this->correo($d['correo_actual'] ?? '', 'correo_actual') ?? $info['correo']];
        $cargo = $this->mayus($d['cargo'] ?? '', 150) ?: $info['cargo'];

        return $this->crearCaso($datos, $p, $cargo, $d);
    }

    protected function datosPersona(array $d, string $etqFecha = 'fecha de ingreso'): array
    {
        $cedula = self::soloDigitos((string) ($d['cedula'] ?? ''));
        if (strlen($cedula) < 6 || strlen($cedula) > 12) {
            $this->falla('La cédula debe tener entre 6 y 12 dígitos.', 'cedula');
        }
        $nombre = $this->mayus($d['nombre'] ?? '', 150);
        if (mb_strlen($nombre) < 3) {
            $this->falla('Escribe el nombre completo.', 'nombre');
        }
        $empresa = trim((string) ($d['empresa'] ?? ''));
        if (! in_array($empresa, Cat::EMPRESAS, true)) {
            $this->falla('Elige la empresa.', 'empresa');
        }
        $ciudad = $this->mayus($d['ciudad'] ?? '', 80);
        if ($ciudad === '') {
            $this->falla('Escribe la ciudad.', 'ciudad');
        }
        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($d['fecha'] ?? ''));
        if (! $fecha) {
            $this->falla('Escribe la '.$etqFecha.'.', 'fecha');
        }
        $t = Tercero::withTrashed()->where('TERC_IDENTIFICACION', $cedula)->first();
        if ($t && ($abierta = $this->abiertaDe((int) $t->TERC_ID))) {
            $this->falla('Esta persona ya tiene la solicitud '.$abierta->codigo.' abierta ('.Cat::tipo(($abierta->TISO_DATOS ?? [])['tipo'] ?? null).'). Espera a que TI la resuelva.', 'cedula');
        }

        return compact('cedula', 'nombre', 'empresa', 'ciudad') + ['fecha' => $fecha->format('Y-m-d')];
    }

    /** Crea el caso en la mesa de ayuda (con la persona buscada o creada en la misma transacción). */
    protected function crearCaso(array $datos, array $p, string $cargo, array $d): Solicitud
    {
        $datos = array_filter($p + ['cargo' => $cargo !== '' ? $cargo : null] + $datos + [
            'celular' => mb_substr(preg_replace('/[^\d+ ]/', '', (string) ($d['celular'] ?? '')), 0, 30) ?: null,
            'jefe' => $this->mayus($d['jefe'] ?? '', 150) ?: null,
            'comentario' => trim(mb_substr((string) ($d['comentario'] ?? ''), 0, 2000)) ?: null,
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);
        $ingreso = Cat::esIngreso($datos['tipo']);
        $correo = mb_strtolower((string) $this->actor->email);

        return DB::transaction(function () use ($datos, $p, $cargo, $ingreso, $correo) {
            $t = $this->terceroPara($p['cedula'], $p['nombre'], $cargo);

            return (new CasosServicio($this->actor))->crear([
                'empresa' => $p['empresa'], 'linea' => PlataformaTiCatalogo::LINEA_USUARIOS, 'prioridad' => 'Media',
                'asunto' => self::asunto($datos), 'descripcion' => self::descripcion($datos),
                // si quien pide es del equipo de TI (o admin), CasosServicio toma el solicitante de aquí
                'solicitante_nombre' => $this->actor->name, 'solicitante_correo' => $correo,
            ], [], [
                'TERC_ID' => (int) $t->TERC_ID, 'TISO_DATOS' => $datos, 'TISO_TIPO' => $ingreso ? PlataformaTiCatalogo::TIPO_INGRESO : PlataformaTiCatalogo::TIPO_RETIRO,
                'USER_ID' => $this->actor->id, 'TISO_SOLICITANTENOMBRE' => mb_substr((string) $this->actor->name, 0, 150), 'TISO_SOLICITANTECORREO' => $correo ?: null,
                // el límite de solución es la fecha de ingreso (al empezar el día) o de retiro (al terminarlo), si es posterior al SLA
                'TISO_VENCESOLUCION' => $p['fecha'].($ingreso ? ' 08:00:00' : ' 18:00:00'),
            ]);
        });
    }

    /** «Ingreso · reemplazo · NOMBRE», «Ingreso · cargo nuevo · NOMBRE» o «Retiro · NOMBRE». */
    public static function asunto(array $datos): string
    {
        return mb_substr(Cat::tipo($datos['tipo'] ?? null).' · '.($datos['nombre'] ?? ''), 0, 300);
    }

    /** Resumen legible para la descripción del caso (los datos completos quedan en TISO_DATOS). */
    public static function descripcion(array $datos): string
    {
        $lineas = [];
        foreach (CasosUsuarioServicio::filas($datos) as $etq => $val) {
            $lineas[] = $etq.': '.$val;
        }

        return implode("\n", $lineas);
    }

    /* ================================================================ consulta */

    /** Filtros: estado (abiertos|resueltos|cerrados|todos), tipo (REEMPLAZO|CARGO_NUEVO|RETIRO), q (código, cédula o nombre). */
    public function listar(array $f, int $porPagina = 25)
    {
        $q = self::casos()->with('asignado:id,name');
        match ((string) ($f['estado'] ?? 'abiertos')) {
            'resueltos' => $q->where('TISO_ESTADO', 'resuelta'),
            'cerrados' => $q->where('TISO_ESTADO', 'cerrada'),
            'todos' => null,
            default => $q->whereIn('TISO_ESTADO', MesaCatalogo::ABIERTOS),
        };
        if (isset(Cat::TIPOS[$f['tipo'] ?? ''])) {
            $q->whereRaw('"TISO_DATOS"->>\'tipo\' = ?', [$f['tipo']]);
        }
        $texto = trim((string) ($f['q'] ?? ''));
        if ($texto !== '') {
            $dig = self::soloDigitos($texto);
            $q->where(function ($w) use ($texto, $dig) {
                if (preg_match('/^(?:TIC-)?0*(\d{1,6})$/i', $texto, $m)) {
                    $w->orWhere('TISO_ID', (int) $m[1]);
                }
                if ($dig !== '') {
                    $w->orWhereRaw('"TISO_DATOS"->>\'cedula\' like ?', [$dig.'%']);
                }
                $like = '%'.mb_strtoupper($texto).'%';
                $w->orWhereRaw('upper("TISO_TITULO") like ?', [$like])
                    ->orWhereRaw('upper(coalesce("TISO_DATOS"->\'reemplaza\'->>\'nombre\', \'\')) like ?', [$like])
                    ->orWhereRaw('upper(coalesce("TISO_DATOS"->>\'codigo_gh\', \'\')) like ?', [$like]);
            });
        }

        return $q->orderByRaw("case when \"TISO_ESTADO\" in ('nueva','asignada','en_curso','en_espera') then 0 else 1 end")
            ->orderByRaw('"TISO_DATOS"->>\'fecha\'')->orderByDesc('TISO_ID')->paginate($porPagina)->withQueryString();
    }

    /** Conteo por grupo: abiertos, resueltos, cerrados. */
    public function conteos(): array
    {
        $n = self::casos()->groupBy('TISO_ESTADO')->selectRaw('"TISO_ESTADO" as e, count(*) as n')->pluck('n', 'e')->map(fn ($x) => (int) $x)->all();
        $abiertos = array_sum(array_intersect_key($n, array_flip(MesaCatalogo::ABIERTOS)));

        return ['abiertos' => $abiertos, 'resueltos' => $n['resuelta'] ?? 0, 'cerrados' => $n['cerrada'] ?? 0, 'todos' => array_sum($n)];
    }

    /* ================================================================ apoyo */

    protected function correo(mixed $v, string $campo): ?string
    {
        $c = mb_strtolower(trim((string) $v));
        if ($c === '') {
            return null;
        }
        if (! filter_var($c, FILTER_VALIDATE_EMAIL) || mb_strlen($c) > 150) {
            $this->falla('El correo «'.$c.'» no es válido.', $campo);
        }

        return $c;
    }

    protected function mayus(mixed $v, int $max): string
    {
        return mb_substr(preg_replace('/\s+/u', ' ', mb_strtoupper(trim((string) $v))), 0, $max);
    }

    public static function soloDigitos(string $v): string
    {
        return preg_replace('/\D+/', '', $v);
    }

    protected function exigir(bool $ok): void
    {
        if (! $this->actor || ! $ok) {
            $this->falla('No tienes permiso para esta acción.');
        }
    }

    protected function falla(string $mensaje, string $campo = 'solicitud'): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
