<?php

namespace App\Modulos\Infraestructura\Backend\Servicios\Plataforma;

use App\Modulos\Infraestructura\Backend\Modelos\Historial;
use App\Modulos\Infraestructura\Backend\Modelos\Mantenimiento;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\Eventos\MantenimientoEjecutado;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\Eventos\MantenimientosProgramados;
use App\Modulos\Tic\Backend\Servicios\Importacion\ImportadorPlataformaTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mantenimientos preventivos de los equipos de TI (§3.7.1, D9): programar por franjas, lista, lote, ejecutar con costo
 * y siguiente automático. Tabla INFRA_MANTENIMIENTOS; al cerrar se sincronizan ACFI_FECHAULTIMOMTTO y
 * ACFI_FECHASIGUIENTEMTTO para que Activos y Mantenimiento los vean.
 */
class MantenimientosTiServicio
{
    protected static function falla(string $msg, string $campo = 'mantenimiento'): never
    {
        throw ValidationException::withMessages([$campo => $msg]);
    }

    public static function calendario(?array $cfg = null): CalendarioLaboralServicio
    {
        $cfg ??= ConfiguracionTiServicio::todo();
        $y = (int) date('Y');

        return new CalendarioLaboralServicio($cfg, ConfiguracionTiServicio::festivos([$y - 1, $y, $y + 1, $y + 2], $cfg));
    }

    /** Técnicos que pueden ser responsables: roles ti-admin / ti-equipo, sin los marcados inactivos en su perfil TI. */
    public static function tecnicos(): array
    {
        $ids = DB::table('model_has_roles as m')->join('roles as r', 'r.id', '=', 'm.role_id')->whereIn('r.name', ['ti-admin', 'ti-equipo'])->pluck('m.model_id')->unique();
        $inactivos = DB::table('TIC_PERFILES')->whereNull('TIPF_FECHAELIMINADO')->where('TIPF_ACTIVO', false)->pluck('USER_ID')->all();

        return DB::table('users')->whereIn('id', $ids)->whereNotIn('id', $inactivos ?: [0])->whereNull('USER_FECHAELIMINADO')->orderBy('name')
            ->get(['id', 'name', 'email'])->map(fn ($u) => ['id' => (int) $u->id, 'nombre' => $u->name, 'email' => mb_strtolower((string) $u->email)])->values()->all();
    }

    public static function esTecnico(int $userId): bool
    {
        return in_array($userId, array_column(self::tecnicos(), 'id'), true);
    }

    public static function costoHoraDe(?int $userId): float
    {
        return $userId ? (float) (DB::table('TIC_PERFILES')->whereNull('TIPF_FECHAELIMINADO')->where('USER_ID', $userId)->value('TIPF_COSTOHORA') ?? 0) : 0.0;
    }

    /**
     * Correos conocidos por nombre de usuario, en el orden de mantEmailUsuario_ (gs:3493): directorio (por nombre y
     * compañía, luego solo nombre), usuario de OpForce con el mismo nombre y último caso del mismo solicitante.
     */
    public static function directorioCorreos(): array
    {
        $k = fn ($n) => ImportadorPlataformaTiServicio::claveNombre((string) $n);
        $m = [];
        foreach (DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->whereNotNull('TISO_SOLICITANTECORREO')->whereNotNull('TISO_SOLICITANTENOMBRE')
            ->orderBy('TISO_FECHACREADO')->get(['TISO_SOLICITANTENOMBRE', 'TISO_SOLICITANTECORREO']) as $c) {
            $m[$k($c->TISO_SOLICITANTENOMBRE)] = mb_strtolower($c->TISO_SOLICITANTECORREO);
        }
        foreach (DB::table('users')->whereNull('USER_FECHAELIMINADO')->whereNotNull('email')->get(['name', 'email']) as $u) {
            $m[$k($u->name)] = mb_strtolower($u->email);
        }
        foreach (DB::table('TIC_DIRECTORIO')->whereNull('TIDI_FECHAELIMINADO')->whereNotNull('TIDI_CORREO')->orderBy('TIDI_ACTIVO')->get(['TIDI_CLAVE', 'TIDI_EMPRESA', 'TIDI_CORREO']) as $d) {
            $m[$d->TIDI_CLAVE] = mb_strtolower($d->TIDI_CORREO);
            if ($d->TIDI_EMPRESA) {
                $m[$d->TIDI_CLAVE.'|'.ConfiguracionTiServicio::empresaCanonica($d->TIDI_EMPRESA)] = mb_strtolower($d->TIDI_CORREO);
            }
        }
        unset($m['']);

        return $m;
    }

    public static function correoUsuario(array $e, ?array $dir = null): string
    {
        $c = Texto::correo($e['Correo'] ?? '');
        if ($c !== '') {
            return $c;
        }
        $n = ImportadorPlataformaTiServicio::claveNombre((string) ($e['Usuario'] ?? ''));
        if ($n === '') {
            return '';
        }
        $dir ??= self::directorioCorreos();

        return Texto::correo($dir[$n.'|'.($e['Empresa'] ?? '')] ?? $dir[$n] ?? '');
    }

    /** Filas de la lista (api_mantList gs:3378): abiertos + hechos de los últimos 90 días, o todo. */
    public static function lista(array $equipos, array $perm, bool $todo = false): array
    {
        $hoy = InventarioTiServicio::hoy();
        $corte = date('Y-m-d', strtotime($hoy.' -90 days'));
        $usuarios = DB::table('users')->pluck('name', 'id')->all();
        $q = DB::table('INFRA_MANTENIMIENTOS as m')->whereNull('m.INMA_FECHAELIMINADO');
        if (! $todo) {
            $q->where(fn ($w) => $w->whereNull('m.INMA_HECHA')->orWhere('m.INMA_HECHA', '>=', $corte));
        }
        $ms = $q->orderBy('m.INMA_PROGRAMADA')->orderBy('m.INMA_HORA')->get();
        $arch = DB::table('INFRA_MANT_ARCHIVOS')->whereNull('INMR_FECHAELIMINADO')->whereIn('INMA_ID', $ms->pluck('INMA_ID')->all() ?: [0])
            ->get(['INMA_ID', 'INMR_TIPO', 'INMR_VIGENTE'])->groupBy('INMA_ID');
        $out = [];
        foreach ($ms as $m) {
            $e = $equipos[$m->ACFI_ID] ?? null;
            if (! $e) {
                continue; // equipo borrado
            }
            $a = $arch[$m->INMA_ID] ?? collect();
            $tieneActa = $a->contains(fn ($x) => $x->INMR_TIPO === 'acta' && $x->INMR_VIGENTE);
            $o = [
                'id' => (int) $m->INMA_ID, 'ID' => $m->INMA_CODIGOPTI ?: 'MT-'.str_pad((string) $m->INMA_ID, 4, '0', STR_PAD_LEFT), 'acfi' => (int) $m->ACFI_ID,
                'Empresa' => $m->INMA_EMPRESA ?: $e['Empresa'], 'Programada' => substr((string) $m->INMA_PROGRAMADA, 0, 10), 'Hora' => $m->INMA_HORA === null ? null : (int) $m->INMA_HORA,
                'Hecha' => $m->INMA_HECHA ? substr((string) $m->INMA_HECHA, 0, 10) : '', 'Responsable' => $m->INMA_RESPONSABLE ? (int) $m->INMA_RESPONSABLE : null,
                'responsableNombre' => $m->INMA_RESPONSABLE ? ($usuarios[$m->INMA_RESPONSABLE] ?? '') : (string) $m->INMA_RESPONSABLECORREO,
                'Notas' => (string) $m->INMA_NOTAS, 'Minutos' => $m->INMA_MINUTOS === null ? null : (int) $m->INMA_MINUTOS,
                'estado' => ReglasMantenimiento::estado(substr((string) $m->INMA_PROGRAMADA, 0, 10), $m->INMA_HECHA, $hoy),
                'acta' => self::estadoActa($m->INMA_ACTAESTADO, $tieneActa), 'ActaEnviada' => $m->INMA_ACTAENVIADA ? substr((string) $m->INMA_ACTAENVIADA, 0, 10) : '',
                'fotos' => $a->where('INMR_TIPO', 'fotos')->count(),
                'equipo' => ['ID' => $e['ID'], 'Etiqueta' => $e['Etiqueta'], 'Tipo' => $e['Tipo'], 'Usuario' => $e['Usuario'], 'NombreEquipo' => $e['NombreEquipo'], 'Marca' => $e['Marca'], 'Ciudad' => $e['Ciudad']],
            ];
            if ($perm['costos'] ?? false) {
                $o['CostoHora'] = (float) $m->INMA_COSTOHORA;
                $o['Costo'] = (float) $m->INMA_COSTO;
            }
            $out[] = $o;
        }

        return $out;
    }

    /** sin | revisar | enviada | firmada (pestaña Actas). */
    public static function estadoActa(?string $estado, bool $tieneArchivo): string
    {
        return match (true) {
            $estado === 'Firmada' => 'firmada',
            $estado === 'Enviada' => 'enviada',
            $tieneArchivo || $estado === 'Por revisar' => 'revisar',
            default => 'sin',
        };
    }

    /** Equipos elegibles con su mantenimiento abierto (para «Programar equipos»). */
    public static function equiposParaProgramar(array $equipos, array $lista, array $cfg): array
    {
        $hoy = InventarioTiServicio::hoy();
        $meses = (int) ($cfg['inv_mant_meses'] ?? 0) ?: 12;
        $abiertos = [];
        foreach ($lista as $m) {
            if (! $m['Hecha'] && ! isset($abiertos[$m['acfi']])) {
                $abiertos[$m['acfi']] = $m;
            }
        }
        $dir = self::directorioCorreos();
        $out = [];
        foreach ($equipos as $e) {
            if (! ReglasMantenimiento::elegible($e['Tipo'], $e['Estado'])) {
                continue;
            }
            $m = $abiertos[$e['id']] ?? null;
            $vence = $e['UltMantenimiento'] ? CalendarioLaboralServicio::sumaMeses($e['UltMantenimiento'], $meses) : '';
            $out[] = [
                'id' => $e['id'], 'ID' => $e['ID'], 'Etiqueta' => $e['Etiqueta'], 'Tipo' => $e['Tipo'], 'Empresa' => $e['Empresa'], 'Ciudad' => $e['Ciudad'], 'Usuario' => $e['Usuario'],
                'Cargo' => $e['Cargo'], 'Correo' => self::correoUsuario($e, $dir), 'NombreEquipo' => $e['NombreEquipo'], 'Ult' => $e['UltMantenimiento'], 'Vence' => $vence,
                'mantID' => $m['id'] ?? null, 'Programada' => $m['Programada'] ?? '', 'Hora' => $m['Hora'] ?? null, 'responsableNombre' => $m['responsableNombre'] ?? '',
                'estado' => $m ? $m['estado'] : ($vence && $vence < $hoy ? 'Vencido' : 'Sin programar'),
            ];
        }

        return $out;
    }

    protected static function nuevo(int $acfi, string $empresa, string $programada, ?int $hora, ?int $responsable): Mantenimiento
    {
        return Mantenimiento::create([
            'ACFI_ID' => $acfi, 'EMPL_ID' => ConfiguracionTiServicio::emplId($empresa), 'INMA_EMPRESA' => $empresa !== '' ? mb_substr($empresa, 0, 80) : null,
            'INMA_PROGRAMADA' => $programada, 'INMA_HORA' => $hora, 'INMA_RESPONSABLE' => $responsable,
        ]);
    }

    /**
     * Programar equipos por franjas (api_mantAgendar gs:3711). $o: equipos (ACFI_ID), fecha, hora (min), cada, responsable (user id|null),
     * avisarUsuarios, avisarResponsable, forzar, correos [ACFI_ID => correo], jefe (texto).
     */
    public static function agendar(array $o): array
    {
        $ids = array_slice(array_values(array_unique(array_map('intval', (array) ($o['equipos'] ?? [])))), 0, 200);
        $fecha = substr((string) ($o['fecha'] ?? ''), 0, 10);
        $hoy = InventarioTiServicio::hoy();
        if (! $ids) {
            self::falla('Selecciona al menos un equipo.', 'equipos');
        }
        if (! Fecha::soloFecha($fecha)) {
            self::falla('Escribe el día del mantenimiento.', 'fecha');
        }
        if ($fecha < $hoy) {
            self::falla('El día no puede ser anterior a hoy.', 'fecha');
        }
        $cfg = ConfiguracionTiServicio::todo();
        $cal = self::calendario($cfg);
        $d = Fecha::soloFecha($fecha);
        if (empty($o['forzar']) && (! $cal->esHabil($d) || $cal->esFestivo($d))) {
            self::falla('El '.date('d/m/Y', strtotime($fecha)).' es '.($cal->esFestivo($d) ? 'festivo' : 'fin de semana').'. Elige un día hábil o confirma que quieres programarlo igual.', 'fecha');
        }
        $j = ReglasMantenimiento::jornada($cfg);
        $ini = ($o['hora'] ?? '') === '' || ($o['hora'] ?? null) === null ? $j['ini'] : (int) round((float) $o['hora']);
        if ($ini < 0 || $ini >= 1440) {
            self::falla('La hora de inicio no es válida.', 'hora');
        }
        $cada = max(0, min(240, (int) ($o['cada'] ?? 0)));
        $resp = array_key_exists('responsable', $o) ? (($o['responsable'] ?? '') === '' || $o['responsable'] === null ? null : (int) $o['responsable']) : false;
        if ($resp && ! self::esTecnico($resp)) {
            self::falla('El responsable no es un usuario activo del equipo de TI.', 'responsable');
        }

        $equipos = collect(InventarioTiServicio::evaluadas()['filas'])->keyBy('id');
        $lista = array_values(array_filter(array_map(fn ($i) => $equipos[$i] ?? null, $ids), fn ($e) => $e && $e['Estado'] === 'Activo'));
        if (! $lista) {
            self::falla('Los equipos elegidos no están activos.', 'equipos');
        }
        $sl = ReglasMantenimiento::franjas(count($lista), $ini, $cada, $j);

        return DB::transaction(function () use ($lista, $sl, $fecha, $resp, $o) {
            $creados = 0;
            $act = 0;
            $filas = [];
            foreach ($lista as $i => $e) {
                $m = Mantenimiento::query()->where('ACFI_ID', $e['id'])->whereNull('INMA_HECHA')->orderBy('INMA_PROGRAMADA')->first();
                if ($m) {
                    $m->INMA_PROGRAMADA = $fecha;
                    $m->INMA_HORA = $sl['horas'][$i];
                    if ($resp !== false) {
                        $m->INMA_RESPONSABLE = $resp;
                    }
                    $m->save();
                    $act++;
                } else {
                    $m = self::nuevo($e['id'], $e['Empresa'], $fecha, $sl['horas'][$i], $resp ?: null);
                    $creados++;
                }
                $filas[] = (int) $m->INMA_ID;
                DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $e['id'])->update(['ACFI_FECHASIGUIENTEMTTO' => $fecha]);
            }
            // correos que el técnico completó al programar: quedan en la ficha del equipo
            foreach ((array) ($o['correos'] ?? []) as $acfi => $c) {
                $c = Texto::correo($c);
                if ($c !== '') {
                    DB::table('INFRA_ESPECIFICACIONES')->where('ACFI_ID', (int) $acfi)->update(['INES_USUARIOCORREO' => $c]);
                }
            }
            $jefes = array_values(array_filter(array_map(fn ($x) => Texto::correo($x), preg_split('/[;,\s]+/', (string) ($o['jefe'] ?? '')))));
            MantenimientosProgramados::dispatch($filas, ! empty($o['avisarUsuarios']), ! empty($o['avisarResponsable']) && $resp, $jefes, auth()->id());

            return ['n' => count($filas), 'creados' => $creados, 'actualizados' => $act, 'fueraJornada' => $sl['fuera'], 'horas' => $sl['horas'],
                'avisos' => self::hayAvisos()];
        });
    }

    /** ¿Hay quién envíe los correos (fase 3)? */
    public static function hayAvisos(): bool
    {
        return app('events')->hasListeners(MantenimientosProgramados::class);
    }

    /** Quita la programación pendiente de esos equipos (api_mantDesprogramar). */
    public static function desprogramar(array $equipos): int
    {
        $ids = array_map('intval', $equipos);

        return DB::transaction(function () use ($ids) {
            $n = DB::table('INFRA_MANTENIMIENTOS')->whereIn('ACFI_ID', $ids ?: [0])->whereNull('INMA_HECHA')->whereNull('INMA_FECHAELIMINADO')
                ->update(['INMA_FECHAELIMINADO' => now(), 'INMA_ELIMINADOPOR' => auth()->user()->username ?? 'SYSTEM']);
            DB::table('ACTIVOS_FICHAS')->whereIn('ACFI_ID', $ids ?: [0])->update(['ACFI_FECHASIGUIENTEMTTO' => null]);

            return $n;
        });
    }

    /** Cambia fecha, hora, responsable o notas de uno abierto (api_mantSave). */
    public static function editar(Mantenimiento $m, array $o): Mantenimiento
    {
        if ($m->INMA_HECHA) {
            self::falla('Ese mantenimiento ya está registrado como hecho.');
        }
        if (array_key_exists('Programada', $o)) {
            if (! Fecha::soloFecha((string) $o['Programada'])) {
                self::falla('Escribe la fecha programada.', 'Programada');
            }
            $m->INMA_PROGRAMADA = substr((string) $o['Programada'], 0, 10);
        }
        if (array_key_exists('Responsable', $o)) {
            $r = $o['Responsable'] === '' || $o['Responsable'] === null ? null : (int) $o['Responsable'];
            if ($r && ! self::esTecnico($r)) {
                self::falla('El responsable no es un usuario activo del equipo de TI.', 'Responsable');
            }
            $m->INMA_RESPONSABLE = $r;
        }
        if (array_key_exists('Hora', $o)) {
            $h = is_numeric($o['Hora']) ? (int) $o['Hora'] : ReglasMantenimiento::minutosDe((string) $o['Hora']);
            $m->INMA_HORA = $h === null ? null : max(0, min(1439, $h));
        }
        if (array_key_exists('Notas', $o)) {
            $m->INMA_NOTAS = mb_substr(trim((string) $o['Notas']), 0, 300) ?: null;
        }
        $m->save();
        DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $m->ACFI_ID)->update(['ACFI_FECHASIGUIENTEMTTO' => self::proximaFecha($m->ACFI_ID)]);

        return $m;
    }

    protected static function proximaFecha(int $acfi): ?string
    {
        $f = DB::table('INFRA_MANTENIMIENTOS')->where('ACFI_ID', $acfi)->whereNull('INMA_HECHA')->whereNull('INMA_FECHAELIMINADO')->min('INMA_PROGRAMADA');

        return $f ? substr((string) $f, 0, 10) : null;
    }

    /**
     * Ejecutar (api_mantHecho gs:3547): fecha ≤ hoy, notas, último mantenimiento + hoja de vida, costo (minutos × costo hora del
     * responsable o de quien registra) y el siguiente al ciclo. Cierra SOLO este mantenimiento: el original lo cerraba dos veces
     * (por la hoja de vida y otra vez aquí) y podía cerrar otro abierto y duplicar el siguiente.
     */
    public static function ejecutar(Mantenimiento $m, ?string $fecha, string $nota = '', mixed $minutos = null): array
    {
        if ($m->INMA_HECHA) {
            self::falla('Ese mantenimiento ya está registrado como hecho.');
        }
        $hoy = InventarioTiServicio::hoy();
        $f = $fecha ? substr($fecha, 0, 10) : $hoy;
        if (! Fecha::soloFecha($f) || $f > $hoy) {
            self::falla('La fecha del mantenimiento no puede ser futura.', 'fecha');
        }
        $cfg = ConfiguracionTiServicio::todo();
        $nt = mb_substr(trim($nota), 0, 600);

        return DB::transaction(function () use ($m, $f, $nt, $minutos, $cfg) {
            $quien = $m->INMA_RESPONSABLE ?: auth()->id();
            $min = ReglasMantenimiento::minutos($minutos, $cfg['mant_min_equipo'] ?? 45);
            $cph = self::costoHoraDe($quien);
            if ($nt !== '') {
                $m->INMA_NOTAS = mb_substr(($m->INMA_NOTAS ? $m->INMA_NOTAS.' | ' : '').'Hecho '.$f.': '.$nt, 0, 800);
            }
            $m->forceFill(['INMA_HECHA' => $f, 'INMA_RESPONSABLE' => $quien, 'INMA_MINUTOS' => $min, 'INMA_COSTOHORA' => $cph, 'INMA_COSTO' => ReglasMantenimiento::costo($min, $cph)])->save();

            $e = InventarioTiServicio::fila($m->ACFI_ID);
            if ($e && $f > (string) $e['UltMantenimiento']) {
                InventarioTiServicio::guardar(['UltMantenimiento' => $f], $m->ACFI_ID, ['sensibles' => true, 'costos' => true], $nt !== '' ? mb_substr($nt, 0, 200) : 'Mantenimiento preventivo', false);
            } else {
                Historial::create(['ACFI_ID' => $m->ACFI_ID, 'INHI_FECHA' => now(), 'USER_ID' => auth()->id(),
                    'INHI_AUTORNOMBRE' => mb_substr((string) (auth()->user()->name ?? 'Sistema'), 0, 150), 'INHI_TIPO' => 'Mantenimiento',
                    'INHI_DETALLE' => mb_substr('Mantenimiento registrado el '.date('d/m/Y', strtotime($f)).' · '.($nt !== '' ? $nt : 'Mantenimiento preventivo'), 0, 500)]);
            }
            $sig = self::programarSiguiente($m->ACFI_ID, $f, $cfg);
            MantenimientoEjecutado::dispatch((int) $m->INMA_ID, $sig, auth()->id());

            return ['siguiente' => $sig, 'minutos' => $min, 'costo' => (float) $m->INMA_COSTO];
        });
    }

    /**
     * Desde la hoja de vida (formulario o «Registrar mantenimiento»): cierra el abierto más antiguo con esa fecha y programa el
     * siguiente (mantCerrar_ gs:3595). Devuelve el id del cerrado (o null).
     */
    public static function cerrar(int $acfi, string $fecha): ?int
    {
        $m = Mantenimiento::query()->where('ACFI_ID', $acfi)->whereNull('INMA_HECHA')->orderBy('INMA_PROGRAMADA')->first();
        if ($m) {
            $cfg = ConfiguracionTiServicio::todo();
            $quien = $m->INMA_RESPONSABLE ?: auth()->id();
            $min = ReglasMantenimiento::minutos(null, $cfg['mant_min_equipo'] ?? 45);
            $cph = self::costoHoraDe($quien);
            $m->forceFill(['INMA_HECHA' => $fecha, 'INMA_RESPONSABLE' => $quien, 'INMA_MINUTOS' => $min, 'INMA_COSTOHORA' => $cph, 'INMA_COSTO' => ReglasMantenimiento::costo($min, $cph)])->save();
        }
        $sig = self::programarSiguiente($acfi, $fecha);
        if ($m) {
            MantenimientoEjecutado::dispatch((int) $m->INMA_ID, $sig, auth()->id());
        }

        return $m?->INMA_ID;
    }

    /** Si el equipo sigue elegible y no le queda ninguno abierto: el siguiente a los inv_mant_meses, en día hábil sin festivo. */
    public static function programarSiguiente(int $acfi, string $fecha, ?array $cfg = null): ?int
    {
        $cfg ??= ConfiguracionTiServicio::todo();
        $quedan = Mantenimiento::query()->where('ACFI_ID', $acfi)->whereNull('INMA_HECHA')->exists();
        $e = InventarioTiServicio::fila($acfi);
        $id = null;
        if (! $quedan && $e && ReglasMantenimiento::elegible($e['Tipo'], $e['Estado'])) {
            $meses = (int) ($cfg['inv_mant_meses'] ?? 0) ?: 12;
            $prog = self::calendario($cfg)->diaHabilMantenimiento(CalendarioLaboralServicio::sumaMeses($fecha, $meses));
            $id = (int) self::nuevo($acfi, $e['Empresa'], $prog, null, null)->INMA_ID;
        }
        DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $acfi)->update(['ACFI_FECHASIGUIENTEMTTO' => self::proximaFecha($acfi)]);

        return $id;
    }

    /** Varios a la vez (api_mantLote gs:3577): responsable, fecha o hechos. Devuelve cuántos se aplicaron. */
    public static function lote(array $ids, string $accion, array $o): int
    {
        $n = 0;
        foreach (Mantenimiento::query()->whereIn('INMA_ID', array_slice(array_map('intval', $ids), 0, 200) ?: [0])->whereNull('INMA_HECHA')->get() as $m) {
            try {
                match ($accion) {
                    'responsable' => self::editar($m, ['Responsable' => $o['responsable'] ?? null]),
                    'fecha' => self::editar($m, ['Programada' => $o['fecha'] ?? '']),
                    'hecho' => self::ejecutar($m, $o['fecha'] ?? null, (string) ($o['nota'] ?? ''), $o['minutos'] ?? null),
                };
                $n++;
            } catch (ValidationException $e) {
                if ($accion === 'fecha' || $accion === 'responsable') {
                    throw $e; // el mismo error aplicaría a todos
                }
            }
        }

        return $n;
    }

    public static function borrar(Mantenimiento $m): void
    {
        $acfi = (int) $m->ACFI_ID;
        $m->delete();
        DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $acfi)->update(['ACFI_FECHASIGUIENTEMTTO' => self::proximaFecha($acfi)]);
    }

    /** Ajustes de administración (mantAjustes html:4212). */
    public static function guardarAjustes(array $o): void
    {
        $u = auth()->user()->username ?? 'SYSTEM';
        ConfiguracionTiServicio::guardar('mant_aviso_usuario', ! empty($o['mant_aviso_usuario']) ? 'SI' : 'NO', $u);
        ConfiguracionTiServicio::guardar('mant_acta_usuario', ! empty($o['mant_acta_usuario']) ? 'SI' : 'NO', $u);
        ConfiguracionTiServicio::guardar('mant_aviso_dias', (string) max(0, min(3, (int) ($o['mant_aviso_dias'] ?? 1))), $u);
        ConfiguracionTiServicio::guardar('mant_min_equipo', (string) ReglasMantenimiento::minutos($o['mant_min_equipo'] ?? 45), $u);
        $f = array_filter(array_map('trim', explode(',', (string) ($o['mant_festivos'] ?? ''))), fn ($x) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $x));
        ConfiguracionTiServicio::guardar('mant_festivos', implode(',', $f), $u);
    }
}
