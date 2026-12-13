<?php

namespace App\Modulos\Indega\Backend\Servicios\Equipos;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Equipo;
use App\Modulos\Indega\Backend\Modelos\EquipoUso;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Nucleo\Backend\Contratos\EquiposMantenimiento;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

/**
 * Equipos de la bodega: quién usa cada montacargas, patinador o batería en el turno, horas de uso y fallas.
 * El equipo en sí (código, tipo, plan, lecturas, estado operativo) vive SOLO en Mantenimiento (ACTIVOS_FICHAS),
 * por el contrato del Núcleo EquiposMantenimiento; IDG_EQUIPOS es solo «este equipo trabaja en esta bodega»:
 *
 *  - Registrar un equipo en la bodega lo busca en Mantenimiento por la placa o el número interno; si no está,
 *    lo crea allá (con el plan de su tipo) y lo enlaza. Se ve en Administrativa › Mantenimiento › Equipos.
 *  - Un equipo EN MANTENIMIENTO o FUERA DE SERVICIO no se puede asignar.
 *  - Al entregarlo, el horómetro se registra como lectura en Mantenimiento (origen INDEGA).
 *  - Una falla se reporta como incidencia del turno y abre la OT correctiva en Mantenimiento.
 *  - Celulares y escáneres no van aquí: son del Inventario TI (Tecnología › Infraestructura).
 */
class EquiposBodegaServicio
{
    /** Uso del equipo en la bodega (EQUI_TIPO) según su tipo en Mantenimiento: lo usan Capacidad y los indicadores. */
    public static function usoEnBodega(?string $tipoMantenimiento): string
    {
        $t = (string) $tipoMantenimiento;

        return match (true) {
            str_starts_with($t, 'montacargas') => 'montacargas',
            str_starts_with($t, 'patinador') => 'patinador',
            str_starts_with($t, 'bateria') => 'bateria',
            default => 'otro',
        };
    }

    protected function mtto(): EquiposMantenimiento
    {
        if (! app()->bound(EquiposMantenimiento::class)) {
            throw new \DomainException('El módulo Mantenimiento no está disponible: los equipos se registran allá.');
        }

        return app(EquiposMantenimiento::class);
    }

    /** Tipos de equipo de bodega de la biblioteca de Mantenimiento [clave => nombre]. */
    public function tipos(): array
    {
        return app()->bound(EquiposMantenimiento::class) ? app(EquiposMantenimiento::class)->tiposBodega() : [];
    }

    public static function reglas(): array
    {
        return [
            'codigo' => ['required', 'string', 'max:40'],
            'nombre' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'string', 'max:60'],
        ];
    }

    /** La placa se guarda en mayúsculas: se normaliza antes de validar para que «abc1» y «ABC1» sean el mismo equipo. */
    public static function normalizar(Request $request): void
    {
        if (is_string($request->input('codigo'))) {
            $request->merge(['codigo' => mb_strtoupper(trim($request->input('codigo')))]);
        }
    }

    /**
     * Pone un equipo a trabajar en la bodega: si ya está en Mantenimiento (por placa o código) se enlaza;
     * si no, se registra allá con el tipo elegido. Un equipo trabaja en una sola bodega a la vez.
     */
    public function agregar(Bodega $b, array $d): Equipo
    {
        $placa = mb_strtoupper(trim($d['codigo']));
        $m = $this->mtto()->buscar($placa);
        if (! $m) {
            if (empty($d['tipo'])) {
                throw new \DomainException("{$placa} no está en Mantenimiento: elija el tipo para registrarlo.");
            }
            $m = $this->mtto()->registrar($d['tipo'], $placa, $d['nombre'] ?? null);
        }
        $otra = Equipo::where('ACFI_ID', $m['id'])->where('BODE_ID', '<>', $b->BODE_ID)->with('bodega')->first();
        if ($otra) {
            throw new \DomainException("{$m['codigo']} ya trabaja en la bodega ".($otra->bodega?->BODE_NOMBRE ?? $otra->BODE_ID).'. Quítelo de allá primero.');
        }
        if ($ya = Equipo::where('BODE_ID', $b->BODE_ID)->where(fn ($q) => $q->where('ACFI_ID', $m['id'])->orWhere('EQUI_CODIGO', $placa))->first()) {
            $ya->fill(['ACFI_ID' => $m['id'], 'EQUI_ACTIVO' => true])->save();

            return $ya;
        }
        try {
            $e = Equipo::create(['BODE_ID' => $b->BODE_ID, 'EQUI_CODIGO' => $placa, 'EQUI_TIPO' => self::usoEnBodega($m['tipo'] ?? null), 'ACFI_ID' => $m['id'], 'EQUI_ACTIVO' => true]);
        } catch (UniqueConstraintViolationException) {
            // Dos guardados casi al mismo tiempo con la misma placa: el segundo no duplica.
            throw new \DomainException("Ya hay un equipo {$placa} en esta bodega.");
        }
        TiempoReal::avisar($b->BODE_ID, 'equipo');

        return $e;
    }

    /** Activa o retira un equipo de la bodega (sigue en Mantenimiento con su historia). */
    public function activar(Equipo $e, bool $activo): void
    {
        if (! $activo && $e->usoAbierto()) {
            throw new \DomainException("{$e->EQUI_CODIGO} está en uso: que lo entreguen primero.");
        }
        $e->fill(['EQUI_ACTIVO' => $activo])->save();
        TiempoReal::avisar($e->BODE_ID, 'equipo');
    }

    /** Equipos de la bodega con su uso abierto y su ficha de Mantenimiento (nombre, tipo, estado, plan). */
    public function lista(Bodega $b): array
    {
        $eqs = Equipo::with(['usos' => fn ($q) => $q->whereNull('EQUS_FIN')->with('persona.tercero')])->where('BODE_ID', $b->BODE_ID)->orderBy('EQUI_TIPO')->orderBy('EQUI_CODIGO')->get();
        $estados = app()->bound(EquiposMantenimiento::class) ? app(EquiposMantenimiento::class)->estados($eqs->pluck('ACFI_ID')->filter()->all()) : [];
        $horas = EquipoUso::whereIn('EQUI_ID', $eqs->pluck('EQUI_ID'))->where('EQUS_INICIO', '>=', now()->subDays(30))
            ->selectRaw('"EQUI_ID", SUM(COALESCE("EQUS_HORAS", 0)) as h, COUNT("EQUS_FALLA") as f')->groupBy('EQUI_ID')->get()->keyBy('EQUI_ID');

        return $eqs->map(function (Equipo $e) use ($estados, $horas) {
            $u = $e->usos->first();
            $m = $e->ACFI_ID ? ($estados[$e->ACFI_ID] ?? null) : null;

            return ['id' => $e->EQUI_ID, 'codigo' => $e->EQUI_CODIGO, 'nombre' => $m['nombre'] ?? null, 'tipo' => $e->EQUI_TIPO, 'tipoTexto' => $m['tipoNombre'] ?? ucfirst($e->EQUI_TIPO),
                'activo' => (bool) $e->EQUI_ACTIVO, 'enlazado' => (bool) $m, 'mantenimiento' => $m,
                'disponible' => $e->EQUI_ACTIVO && $m && $m['disponible'] && ! $u,
                'uso' => $u ? ['id' => $u->EQUS_ID, 'persona' => $u->persona?->nombre, 'personaId' => $u->PERS_ID, 'inicio' => $u->ms('EQUS_INICIO'),
                    'horometroInicio' => $u->EQUS_HOROMETROINICIO, 'falla' => $u->EQUS_FALLA] : null,
                'horas30d' => round((float) ($horas[$e->EQUI_ID]->h ?? 0), 1), 'fallas30d' => (int) ($horas[$e->EQUI_ID]->f ?? 0)];
        })->all();
    }

    /** Al iniciar el turno se asigna a una persona (el equipo debe estar libre y operativo). */
    public function asignar(Equipo $e, Personal $p, ?float $horometro = null, ?Actor $actor = null): EquipoUso
    {
        $actor ??= Actor::actual();
        if (! $e->EQUI_ACTIVO) {
            throw new \DomainException("{$e->EQUI_CODIGO} está inactivo.");
        }
        if ($u = $e->usoAbierto()) {
            throw new \DomainException("{$e->EQUI_CODIGO} ya lo tiene ".($u->persona?->nombre ?? 'otra persona').'. Que lo entregue primero.');
        }
        $m = $e->ACFI_ID ? ($this->mtto()->estados([$e->ACFI_ID])[$e->ACFI_ID] ?? null) : null;
        if (! $m) {
            throw new \DomainException("{$e->EQUI_CODIGO} no está en Mantenimiento: regístrelo de nuevo en Equipos.");
        }
        if (! $m['disponible']) {
            throw new \DomainException("{$e->EQUI_CODIGO} está {$m['estado']} en Mantenimiento: no se puede asignar.");
        }
        $u = EquipoUso::create(['EQUI_ID' => $e->EQUI_ID, 'PERS_ID' => $p->PERS_ID, 'EQUS_INICIO' => now(), 'EQUS_HOROMETROINICIO' => $horometro, 'EQUS_ASIGNADOPOR' => $actor->nombre]);
        BitacoraServicio::registrar($e->BODE_ID, 'equipo', "{$actor->nombre} le asignó {$e->EQUI_CODIGO} a {$p->nombre}", ['persona' => $p->PERS_ID, 'personaNombre' => $p->nombre], $actor);
        TiempoReal::avisar($e->BODE_ID, 'equipo');

        return $u;
    }

    /** Entrega: cierra el uso, calcula las horas y manda el horómetro a Mantenimiento. Devuelve el aviso de la lectura, si lo hay. */
    public function entregar(EquipoUso $u, ?float $horometro = null, ?Actor $actor = null): ?string
    {
        $actor ??= Actor::actual();
        if ($u->EQUS_FIN) {
            return null;
        }
        $e = $u->equipo;
        $horas = $horometro !== null && $u->EQUS_HOROMETROINICIO !== null && $horometro >= $u->EQUS_HOROMETROINICIO
            ? $horometro - $u->EQUS_HOROMETROINICIO : $u->EQUS_INICIO->diffInMinutes(now()) / 60;
        $u->fill(['EQUS_FIN' => now(), 'EQUS_HOROMETROFIN' => $horometro, 'EQUS_HORAS' => round($horas, 2)])->save();
        $aviso = ($horometro !== null && $e->ACFI_ID) ? $this->mtto()->registrarLectura($e->ACFI_ID, $horometro, 'INDEGA', $u->EQUS_ID) : null;
        BitacoraServicio::registrar($e->BODE_ID, 'equipo', "{$actor->nombre}: entrega de {$e->EQUI_CODIGO} (".round($horas, 1).' h)', ['persona' => $u->PERS_ID], $actor);
        TiempoReal::avisar($e->BODE_ID, 'equipo');

        return $aviso;
    }

    /** Falla de un equipo: incidencia de equipo y OT correctiva en Mantenimiento (si está enlazado). */
    public function falla(Equipo $e, string $descripcion, bool $grave = false, ?Actor $actor = null): ?int
    {
        $actor ??= Actor::actual();
        $u = $e->usoAbierto() ?? EquipoUso::create(['EQUI_ID' => $e->EQUI_ID, 'EQUS_INICIO' => now(), 'EQUS_FIN' => now(), 'EQUS_ASIGNADOPOR' => $actor->nombre]);
        $u->fill(['EQUS_FALLA' => mb_substr(trim($descripcion), 0, 300), 'EQUS_FALLAAT' => now()])->save();
        $ot = $e->ACFI_ID ? $this->mtto()->reportarFalla($e->ACFI_ID, "{$descripcion} (reportó {$actor->nombre})", 'INDEGA', $u->EQUS_ID, $grave) : null;
        if ($ot) {
            $u->fill(['EQUS_OT' => $ot])->save();
        }
        BitacoraServicio::registrar($e->BODE_ID, 'equipo_falla', "Falla de {$e->EQUI_CODIGO}: {$descripcion}".($ot ? " · OT #{$ot} en Mantenimiento" : ''), ['persona' => $u->PERS_ID], $actor);
        TiempoReal::avisar($e->BODE_ID, 'equipo');

        return $ot;
    }

    /** Usos recientes (historial del equipo o de la bodega). */
    public function usos(Bodega $b, ?int $equipo = null, int $limite = 100): array
    {
        return EquipoUso::with(['equipo', 'persona.tercero'])->whereHas('equipo', fn ($q) => $q->where('BODE_ID', $b->BODE_ID))
            ->when($equipo, fn ($q) => $q->where('EQUI_ID', $equipo))->orderByDesc('EQUS_INICIO')->limit($limite)->get()
            ->map(fn ($u) => ['id' => $u->EQUS_ID, 'equipo' => $u->equipo?->EQUI_CODIGO, 'persona' => $u->persona?->nombre, 'inicio' => $u->ms('EQUS_INICIO'),
                'fin' => $u->ms('EQUS_FIN'), 'horas' => $u->EQUS_HORAS, 'falla' => $u->EQUS_FALLA, 'ot' => $u->EQUS_OT])->all();
    }
}
