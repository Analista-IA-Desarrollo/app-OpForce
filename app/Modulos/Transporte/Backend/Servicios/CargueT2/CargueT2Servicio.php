<?php

namespace App\Modulos\Transporte\Backend\Servicios\CargueT2;

use App\Modulos\Transporte\Backend\Modelos\TransporteSecundario;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Cargue T2 (transporte secundario): tablero de andenes y rutas en orden de salida.
 * Traducción de Indega `src/frontend/services/cargue-t2.ts` y `cargue-t2-db.ts` (Documentos/CARGUE-T2.md).
 *
 *  - Configuración base (T2_CONFIGURACION): el tablero que se repite cada día (versión N).
 *  - Día (T2_DIAS + TRANSPORTES_SECUNDARIOS): copia de la base que se crea sola el primer día que se abre;
 *    cada ruta del día es una fila de TRANSPORTES_SECUNDARIOS (TRSE_ANDENID, TRSE_ORDEN = # en el andén,
 *    TRSE_FECHA_INICIO = ingreso, TRSE_FECHA_FIN = salida). Así el Dashboard T2 y los indicadores de
 *    siempre siguen leyendo la misma tabla.
 *  - Historial (T2_HISTORIAL): cada cambio, con quién y a qué hora. No se borra.
 *
 * Tablero: ['andenes' => [['id','nombre','orden'], …], 'rutas' => [andenId => [códigos en orden], …]]
 * Las horas viajan en milisegundos (epoch), como en Indega.
 */
class CargueT2Servicio
{
    public const MAX_RUTA = 10;

    public const MAX_ANDEN = 10;

    public const MAX_ANDENES = 20;

    public const MAX_RUTAS_ANDEN = 200;

    public const TITULO_EXCEL = 'SECUENCIACIÓN DE RUTAS POR ANDEN';

    public const ZONA = 'America/Bogota';

    public const OPCIONES_DEFECTO = [
        'ordenarCola' => true,
        'despachadas' => 'final',
        'turnoInicio' => '22:00',
        'turnoFin' => '06:00',
        'modoFecha' => 'calendario',
        'supervisorGuardaBase' => true,
        'metaMinutos' => 60,
    ];

    public const ACCIONES = [
        'crear_dia' => 'Abrió el día', 'cargar_excel' => 'Cargó Excel', 'editar' => 'Editó el tablero',
        'guardar_base' => 'Guardó configuración base', 'iniciar_con_base' => 'Reinició con la última configuración',
        'ingreso' => 'Marcó ingreso', 'salida' => 'Marcó salida', 'limpiar' => 'Limpió ruta',
        'reiniciar' => 'Reinició la operación', 'opciones' => 'Cambió opciones', 'deshacer' => 'Deshizo una marca',
        'copiar_dia' => 'Copió el orden de otro día',
    ];

    // ── Utilidades ─────────────────────────────────────────────────────────

    /** Math.round de JS a 1 decimal (los .5 hacia arriba). */
    public static function r1(float $x): float
    {
        return floor($x * 10 + 0.5) / 10;
    }

    public static function ms($fecha): ?int
    {
        return $fecha ? (int) Carbon::parse($fecha, static::ZONA)->getTimestampMs() : null;
    }

    public static function desdeMs(?int $ms): ?Carbon
    {
        return $ms ? Carbon::createFromTimestampMs($ms, static::ZONA) : null;
    }

    public static function hora(?int $ms): string
    {
        return $ms ? static::desdeMs($ms)->format('H:i') : '';
    }

    public static function minutosDeHora(string $h): int
    {
        return preg_match('/^(\d{1,2}):(\d{2})$/', trim($h), $m) ? min(23, (int) $m[1]) * 60 + min(59, (int) $m[2]) : 0;
    }

    public static function opciones(?array $o): array
    {
        $o = array_merge(static::OPCIONES_DEFECTO, array_filter((array) $o, fn ($v) => $v !== null));
        if (! in_array($o['despachadas'], ['final', 'excluir', 'normal'], true)) {
            $o['despachadas'] = 'final';
        }
        if (! in_array($o['modoFecha'], ['calendario', 'turnoDiaSiguiente'], true)) {
            $o['modoFecha'] = 'calendario';
        }
        foreach (['turnoInicio', 'turnoFin'] as $k) {
            if (! preg_match('/^\d{1,2}:\d{2}$/', (string) $o[$k])) {
                $o[$k] = static::OPCIONES_DEFECTO[$k];
            }
        }
        $o['metaMinutos'] = (float) $o['metaMinutos'] > 0 ? (float) $o['metaMinutos'] : 60;
        $o['ordenarCola'] = (bool) $o['ordenarCola'];
        $o['supervisorGuardaBase'] = (bool) $o['supervisorGuardaBase'];

        return $o;
    }

    /** Día del tablero «de hoy»: calendario de Bogotá o, si se eligió, desde el inicio del turno ya es el día siguiente. */
    public static function fechaOperativa(?Carbon $ahora = null, ?array $op = null): string
    {
        $o = static::opciones($op ?? (static::config()['opciones'] ?? []));
        $ahora = ($ahora ?? now())->copy()->setTimezone(static::ZONA);
        if ($o['modoFecha'] === 'turnoDiaSiguiente' && ($ahora->hour * 60 + $ahora->minute) >= static::minutosDeHora($o['turnoInicio'])) {
            return $ahora->copy()->addDay()->format('Y-m-d');
        }

        return $ahora->format('Y-m-d');
    }

    public static function quien(): array
    {
        $u = auth()->user();

        return ['id' => $u?->getKey(), 'nombre' => $u ? ($u->name ?: $u->username) : 'Sistema'];
    }

    // ── Tablero ────────────────────────────────────────────────────────────

    public static function idNuevoAnden(string $nombre, array $existentes): string
    {
        $base = substr(preg_replace('/[^A-Z0-9]+/', '', T2::limpio($nombre)), 0, 12) ?: 'ANDEN';
        $ids = array_flip($existentes);
        $id = $base;
        for ($i = 2; isset($ids[$id]); $i++) {
            $id = $base.'_'.$i;
        }

        return $id;
    }

    public static function normalizarTablero(array $t): array
    {
        $andenes = array_values($t['andenes'] ?? []);
        usort($andenes, fn ($a, $b) => ($a['orden'] ?? 0) <=> ($b['orden'] ?? 0));
        $rutas = [];
        foreach ($andenes as $i => &$a) {
            $a = ['id' => (string) $a['id'], 'nombre' => (string) $a['nombre'], 'orden' => $i + 1];
            $rutas[$a['id']] = array_values(array_map('strval', $t['rutas'][$a['id']] ?? []));
        }
        unset($a);

        return ['andenes' => $andenes, 'rutas' => $rutas];
    }

    /** Tablero con los códigos de ruta normalizados («p91 2» → P91-2), después de validar. */
    public static function conCodigosNormalizados(array $t): array
    {
        $t = static::normalizarTablero($t);
        foreach ($t['rutas'] as $id => $lista) {
            $t['rutas'][$id] = array_map(fn ($r) => T2::normalizarCodigo($r)['codigo'] ?? $r, $lista);
        }

        return $t;
    }

    public static function totalRutas(array $t): int
    {
        return array_sum(array_map('count', $t['rutas'] ?? []));
    }

    public static function mismoTablero(array $a, array $b): bool
    {
        $f = function ($t) {
            $t = static::normalizarTablero($t);

            return json_encode(array_map(fn ($n) => [$n['id'], $n['nombre'], $t['rutas'][$n['id']]], $t['andenes']));
        };

        return $f($a) === $f($b);
    }

    /** Todos los errores del tablero (el editor no deja guardar si hay alguno). */
    public static function validarTablero(array $t): array
    {
        $t = static::normalizarTablero($t);
        $errs = [];
        $nombres = [];
        foreach ($t['andenes'] as $a) {
            $n = T2::limpio($a['nombre']);
            if ($n === '') {
                $errs[] = 'Hay un andén sin nombre.';
            } elseif (mb_strlen($n) > static::MAX_ANDEN) {
                $errs[] = "El andén «{$a['nombre']}» tiene más de ".static::MAX_ANDEN.' caracteres.';
            } elseif (isset($nombres[$n])) {
                $errs[] = "El andén {$n} está repetido.";
            }
            $nombres[$n] = true;
        }
        $vistas = [];
        foreach ($t['andenes'] as $a) {
            foreach ($t['rutas'][$a['id']] as $r) {
                $n = T2::normalizarCodigo($r);
                if (! $n) {
                    $errs[] = "Hay una ruta vacía en {$a['nombre']}.";

                    continue;
                }
                if (mb_strlen($n['codigo']) > static::MAX_RUTA) {
                    $errs[] = "La ruta «{$r}» tiene más de ".static::MAX_RUTA.' caracteres.';
                }
                if (isset($vistas[$n['codigo']])) {
                    $errs[] = "La ruta {$n['codigo']} está repetida ({$vistas[$n['codigo']]} y {$a['nombre']}).";
                }
                $vistas[$n['codigo']] = $a['nombre'];
            }
        }

        return $errs;
    }

    /** Frases para el historial con lo que cambió entre dos tableros. */
    public static function diferencias(?array $antes, array $despues): string
    {
        $a = static::normalizarTablero($antes ?? []);
        $d = static::normalizarTablero($despues);
        $fr = [];
        $nomA = array_column($a['andenes'], 'nombre', 'id');
        $nomD = array_column($d['andenes'], 'nombre', 'id');
        foreach ($nomD as $id => $n) {
            if (! isset($nomA[$id])) {
                $fr[] = "Agregó el andén {$n}";
            } elseif ($nomA[$id] !== $n) {
                $fr[] = "Renombró {$nomA[$id]} → {$n}";
            }
        }
        foreach ($nomA as $id => $n) {
            if (! isset($nomD[$id])) {
                $fr[] = "Quitó el andén {$n}";
            }
        }
        $comunes = fn ($lista, $otra) => array_values(array_filter($lista, fn ($x) => in_array($x, $otra, true)));
        if ($comunes(array_keys($nomA), array_keys($nomD)) !== $comunes(array_keys($nomD), array_keys($nomA))) {
            $fr[] = 'Cambió el orden de los andenes: '.implode(', ', $nomD);
        }
        $donde = function ($t) {
            $x = [];
            foreach ($t['rutas'] as $id => $lista) {
                foreach ($lista as $r) {
                    $x[$r] = $id;
                }
            }

            return $x;
        };
        $ra = $donde($a);
        $rd = $donde($d);
        $agregadas = array_diff_key($rd, $ra);
        $quitadas = array_diff_key($ra, $rd);
        if ($agregadas) {
            $fr[] = (count($agregadas) > 1 ? 'Agregó las rutas ' : 'Agregó la ruta ').implode(', ', array_map(fn ($r, $id) => "{$r} (".($nomD[$id] ?? $id).')', array_keys($agregadas), $agregadas));
        }
        if ($quitadas) {
            $fr[] = (count($quitadas) > 1 ? 'Quitó las rutas ' : 'Quitó la ruta ').implode(', ', array_keys($quitadas));
        }
        $movidas = [];
        foreach ($rd as $r => $id) {
            if (isset($ra[$r]) && $ra[$r] !== $id) {
                $movidas[] = "{$r}: ".($nomA[$ra[$r]] ?? $ra[$r]).' → '.($nomD[$id] ?? $id);
            }
        }
        if ($movidas) {
            $fr[] = 'Movió '.implode('; ', $movidas);
        }
        $reord = [];
        foreach ($d['rutas'] as $id => $lista) {
            $antesL = $a['rutas'][$id] ?? [];
            if ($comunes($lista, $antesL) !== $comunes($antesL, $lista)) {
                $reord[] = $nomD[$id];
            }
        }
        if ($reord) {
            $fr[] = 'Reordenó '.implode(', ', $reord);
        }

        return implode('. ', $fr);
    }

    // ── Configuración base ─────────────────────────────────────────────────

    public static function config(): ?array
    {
        $c = DB::table('T2_CONFIGURACION')->orderBy('T2CO_ID')->first();
        if (! $c) {
            return null;
        }

        return [
            'id' => $c->T2CO_ID,
            'andenes' => json_decode($c->T2CO_ANDENES ?? '[]', true) ?: [],
            'rutas' => json_decode($c->T2CO_RUTAS ?? '{}', true) ?: [],
            'version' => (int) $c->T2CO_VERSION,
            'origen' => $c->T2CO_ORIGEN,
            'opciones' => static::opciones(json_decode($c->T2CO_OPCIONES ?? '{}', true) ?: []),
            'actualizadoPor' => $c->T2CO_ACTUALIZADOPOR,
            'actualizadoAt' => static::ms($c->T2CO_FECHAACTUALIZADO),
        ];
    }

    public static function tableroDeConfig(?array $c): array
    {
        return static::normalizarTablero($c ? ['andenes' => $c['andenes'], 'rutas' => $c['rutas']] : []);
    }

    protected static function guardarConfig(array $tablero, string $origen): array
    {
        $previa = static::config();
        $t = static::normalizarTablero($tablero);
        $fila = [
            'T2CO_ANDENES' => json_encode($t['andenes'], JSON_UNESCAPED_UNICODE),
            'T2CO_RUTAS' => json_encode((object) $t['rutas'], JSON_UNESCAPED_UNICODE),
            'T2CO_VERSION' => ($previa['version'] ?? 0) + 1,
            'T2CO_ORIGEN' => $origen,
            'T2CO_OPCIONES' => json_encode($previa['opciones'] ?? static::OPCIONES_DEFECTO),
            'T2CO_ACTUALIZADOPOR' => static::quien()['nombre'],
            'T2CO_FECHAACTUALIZADO' => now(),
        ];
        $previa ? DB::table('T2_CONFIGURACION')->where('T2CO_ID', $previa['id'])->update($fila) : DB::table('T2_CONFIGURACION')->insert($fila);

        return static::config();
    }

    // ── Día ────────────────────────────────────────────────────────────────

    public static function dia(string $fecha): ?array
    {
        $d = DB::table('T2_DIAS')->where('T2DI_FECHA', $fecha)->first();
        $filas = TransporteSecundario::whereDate('TRSE_FECHA_CARGUE', $fecha)->orderBy('TRSE_ORDEN')->orderBy('TRSE_ID')->get();
        if (! $d && $filas->isEmpty()) {
            return null;
        }
        $andenes = $d ? (json_decode($d->T2DI_ANDENES ?? '[]', true) ?: []) : [];
        // Rutas cargadas por el módulo anterior (sin andén del día): se ubican por el nombre del andén.
        foreach ($filas as $f) {
            if (! $f->TRSE_ANDENID || ! collect($andenes)->firstWhere('id', $f->TRSE_ANDENID)) {
                $nombre = mb_substr(T2::limpio($f->TRSE_ANDEN), 0, static::MAX_ANDEN) ?: 'ANDEN';
                $id = collect($andenes)->firstWhere('nombre', $nombre)['id'] ?? null;
                if (! $id) {
                    $id = static::idNuevoAnden($nombre, array_column($andenes, 'id'));
                    $andenes[] = ['id' => $id, 'nombre' => $nombre, 'orden' => count($andenes) + 1];
                }
                $f->TRSE_ANDENID = $id;
            }
        }
        $orden = [];
        $rutas = [];
        foreach ($filas as $f) {
            $orden[$f->TRSE_ANDENID] = ($orden[$f->TRSE_ANDENID] ?? 0) + 1;
            $rutas[] = [
                'id' => $f->TRSE_ID, 'codigo' => $f->TRSE_RUTA, 'andenId' => $f->TRSE_ANDENID,
                'orden' => (int) ($f->TRSE_ORDEN ?: $orden[$f->TRSE_ANDENID]),
                'inicio' => static::ms($f->TRSE_FECHA_INICIO), 'fin' => static::ms($f->TRSE_FECHA_FIN),
                'inicioPor' => $f->TRSE_INICIOPOR, 'finPor' => $f->TRSE_FINPOR,
            ];
        }

        return [
            'fecha' => $fecha,
            'andenes' => static::normalizarTablero(['andenes' => $andenes])['andenes'],
            'rutas' => $rutas,
            'version' => (int) ($d->T2DI_VERSION ?? 1),
            'basadoEnVersion' => $d->T2DI_BASADOENVERSION ?? null,
            'creadoPor' => $d->T2DI_CREADOPOR ?? null,
            'actualizadoPor' => $d->T2DI_ACTUALIZADOPOR ?? null,
            'actualizadoAt' => static::ms($d->T2DI_FECHAACTUALIZADO ?? null),
        ];
    }

    public static function tableroDeDia(?array $dia): array
    {
        if (! $dia) {
            return static::normalizarTablero([]);
        }
        $ord = $dia['rutas'];
        usort($ord, fn ($a, $b) => $a['orden'] <=> $b['orden']);
        $rutas = [];
        foreach ($dia['andenes'] as $a) {
            $rutas[$a['id']] = array_values(array_map(fn ($r) => $r['codigo'], array_filter($ord, fn ($r) => $r['andenId'] === $a['id'])));
        }

        return static::normalizarTablero(['andenes' => $dia['andenes'], 'rutas' => $rutas]);
    }

    /** Escribe el tablero del día: conserva las horas de las rutas que siguen (aunque cambien de andén o de #). */
    protected static function escribirDia(string $fecha, array $t, ?int $basadoEn, bool $nuevo): void
    {
        $t = static::normalizarTablero($t);
        $q = static::quien();
        $existentes = TransporteSecundario::withTrashed()->whereDate('TRSE_FECHA_CARGUE', $fecha)->get()
            ->keyBy(fn ($f) => T2::normalizarCodigo($f->TRSE_RUTA)['codigo'] ?? $f->TRSE_RUTA);
        $quedan = [];
        $nombres = array_column($t['andenes'], 'nombre', 'id');
        foreach ($t['andenes'] as $a) {
            foreach ($t['rutas'][$a['id']] as $i => $codigo) {
                $codigo = T2::normalizarCodigo($codigo)['codigo'];
                $quedan[$codigo] = true;
                $f = $existentes[$codigo] ?? new TransporteSecundario(['TRSE_FECHA_CARGUE' => $fecha]);
                if ($f->exists && $f->trashed()) {
                    $f->restore();
                }
                $f->TRSE_RUTA = $codigo;
                $f->TRSE_ANDEN = $nombres[$a['id']];
                $f->TRSE_ANDENID = $a['id'];
                $f->TRSE_ORDEN = $i + 1;
                $f->save();
            }
        }
        foreach ($existentes as $codigo => $f) {
            if (! isset($quedan[$codigo])) {
                $f->forceDelete();
            }
        }
        $fila = ['T2DI_ANDENES' => json_encode($t['andenes'], JSON_UNESCAPED_UNICODE), 'T2DI_ACTUALIZADOPOR' => $q['nombre'], 'T2DI_FECHAACTUALIZADO' => now()];
        if ($nuevo) {
            DB::table('T2_DIAS')->insert($fila + ['T2DI_FECHA' => $fecha, 'T2DI_VERSION' => 1, 'T2DI_BASADOENVERSION' => $basadoEn,
                'T2DI_CREADOPOR' => $q['nombre'], 'T2DI_FECHACREADO' => now()]);
        } else {
            $upd = $fila + ['T2DI_VERSION' => DB::raw('"T2DI_VERSION" + 1')];
            if ($basadoEn !== null) {
                $upd['T2DI_BASADOENVERSION'] = $basadoEn;
            }
            DB::table('T2_DIAS')->where('T2DI_FECHA', $fecha)->update($upd);
        }
    }

    protected static function bloquearDia(string $fecha): bool
    {
        return (bool) DB::table('T2_DIAS')->where('T2DI_FECHA', $fecha)->lockForUpdate()->first();
    }

    /** El primer día que se abre (hoy) se crea solo copiando la base. 'existia' | 'creado' | 'sin_base'. */
    public static function asegurarDia(string $fecha): string
    {
        return DB::transaction(function () use ($fecha) {
            if (static::bloquearDia($fecha) || TransporteSecundario::whereDate('TRSE_FECHA_CARGUE', $fecha)->exists()) {
                return 'existia';
            }
            $c = static::config();
            $t = static::tableroDeConfig($c);
            if (! $c || static::totalRutas($t) === 0) {
                return 'sin_base';
            }
            static::escribirDia($fecha, $t, $c['version'], true);
            static::historial($fecha, 'crear_dia', "Día creado con la configuración base v{$c['version']} (".static::totalRutas($t).' rutas en '.count($t['andenes']).' andenes).');

            return 'creado';
        });
    }

    /** Pone en el día el tablero de la base (botón «Iniciar con la última configuración»). */
    public static function iniciarConBase(string $fecha): void
    {
        DB::transaction(function () use ($fecha) {
            $c = static::config();
            if (! $c || static::totalRutas(static::tableroDeConfig($c)) === 0) {
                throw new ErrorT2('Todavía no hay configuración base guardada.');
            }
            $existe = static::bloquearDia($fecha);
            $antes = static::tableroDeDia(static::dia($fecha));
            $t = static::tableroDeConfig($c);
            static::escribirDia($fecha, $t, $c['version'], ! $existe);
            $cambios = static::diferencias($antes, $t);
            static::historial($fecha, 'iniciar_con_base', "Tablero tomado de la configuración base v{$c['version']}.".($cambios ? ' '.$cambios.'.' : ''));
        });
    }

    /** Guarda el tablero editado (o cargado de Excel) en el día y, si se pide, también como base. */
    public static function guardarTableroDia(string $fecha, array $tablero, bool $tambienBase = false, string $origen = 'editor', ?string $archivo = null): ?array
    {
        $errs = static::validarTablero($tablero);
        if ($errs) {
            throw new ErrorT2($errs[0]);
        }

        $tablero = static::conCodigosNormalizados($tablero);

        return DB::transaction(function () use ($fecha, $tablero, $tambienBase, $origen, $archivo) {
            $existe = static::bloquearDia($fecha);
            $antes = static::dia($fecha);
            $cambios = static::diferencias($antes ? static::tableroDeDia($antes) : null, $tablero);
            $cfg = $tambienBase ? static::guardarConfig($tablero, $origen === 'excel' ? 'excel' : 'editor') : null;
            static::escribirDia($fecha, $tablero, $cfg['version'] ?? null, ! $existe);
            $t = static::normalizarTablero($tablero);
            if ($origen === 'excel') {
                static::historial($fecha, 'cargar_excel', 'Excel «'.($archivo ?: 'archivo').'»: '.static::totalRutas($t).' rutas en '.count($t['andenes']).' andenes.'.($cambios ? ' '.$cambios.'.' : ''));
            } else {
                static::historial($fecha, 'editar', $cambios ? $cambios.'.' : 'Sin cambios.');
            }
            if ($cfg) {
                static::historial($fecha, 'guardar_base', "Configuración base v{$cfg['version']}: ".static::totalRutas($t).' rutas en '.count($t['andenes'])." andenes (desde el día {$fecha}).");
            }

            return static::dia($fecha);
        });
    }

    /** Guarda solo la configuración base (el día no cambia). */
    public static function guardarConfigBase(string $fecha, array $tablero, string $origen = 'editor'): array
    {
        $errs = static::validarTablero($tablero);
        if ($errs) {
            throw new ErrorT2($errs[0]);
        }

        $tablero = static::conCodigosNormalizados($tablero);

        return DB::transaction(function () use ($fecha, $tablero, $origen) {
            $previa = static::config();
            $cfg = static::guardarConfig($tablero, $origen);
            $cambios = static::diferencias(static::tableroDeConfig($previa), $tablero);
            static::historial($fecha, 'guardar_base', "Configuración base v{$cfg['version']} (".static::totalRutas(static::normalizarTablero($tablero)).' rutas).'.($cambios ? ' Respecto a la anterior: '.$cambios.'.' : ''));

            return $cfg;
        });
    }

    protected static function filaRuta(string $fecha, string $codigo): ?TransporteSecundario
    {
        $codigo = T2::normalizarCodigo($codigo)['codigo'] ?? $codigo;

        return TransporteSecundario::whereDate('TRSE_FECHA_CARGUE', $fecha)->get()
            ->first(fn ($f) => (T2::normalizarCodigo($f->TRSE_RUTA)['codigo'] ?? null) === $codigo);
    }

    /** Ingreso y/o salida de una ruta. El ingreso no se cambia; la salida no puede ser antes del ingreso. */
    public static function marcarHoras(string $fecha, string $codigo, ?int $inicio, ?int $fin): void
    {
        DB::transaction(function () use ($fecha, $codigo, $inicio, $fin) {
            $r = static::filaRuta($fecha, $codigo);
            if (! $r) {
                throw new ErrorT2("La ruta {$codigo} no está en el tablero de este día.");
            }
            $r = TransporteSecundario::whereKey($r->TRSE_ID)->lockForUpdate()->first();
            $q = static::quien();
            $ini = static::ms($r->TRSE_FECHA_INICIO);
            $cambios = [];
            if ($inicio && ! $ini) {
                $ini = $inicio;
                $r->TRSE_FECHA_INICIO = static::desdeMs($inicio);
                $r->TRSE_INICIOPOR = $q['nombre'];
                $cambios[] = ['ingreso', "Ruta {$r->TRSE_RUTA}: ingreso ".static::hora($inicio).'.'];
            }
            if ($fin) {
                if ($r->TRSE_FECHA_FIN) {
                    throw new ErrorT2("La ruta {$r->TRSE_RUTA} ya tiene salida. Límpiela para volver a marcarla.");
                }
                if (! $ini) {
                    throw new ErrorT2('Primero marque el ingreso.');
                }
                if ($fin < $ini) {
                    throw new ErrorT2('La salida no puede ser antes del ingreso.');
                }
                $r->TRSE_FECHA_FIN = static::desdeMs($fin);
                $r->TRSE_FINPOR = $q['nombre'];
                $cambios[] = ['salida', "Ruta {$r->TRSE_RUTA}: salida ".static::hora($fin).'.'];
            }
            if (! $cambios) {
                return;
            }
            $r->save();
            static::tocarDia($fecha);
            foreach ($cambios as [$accion, $texto]) {
                static::historial($fecha, $accion, $texto, $r->TRSE_RUTA);
            }
        });
    }

    public static function limpiarRuta(string $fecha, string $codigo): void
    {
        DB::transaction(function () use ($fecha, $codigo) {
            $r = static::filaRuta($fecha, $codigo);
            if (! $r) {
                return;
            }
            $texto = "Ruta {$r->TRSE_RUTA}: se borraron ingreso (".($r->TRSE_FECHA_INICIO?->format('H:i') ?: '—').') y salida ('.($r->TRSE_FECHA_FIN?->format('H:i') ?: '—').').';
            TransporteSecundario::whereKey($r->TRSE_ID)->update(['TRSE_FECHA_INICIO' => null, 'TRSE_FECHA_FIN' => null, 'TRSE_TIEMPO' => null, 'TRSE_INICIOPOR' => null, 'TRSE_FINPOR' => null]);
            static::tocarDia($fecha);
            static::historial($fecha, 'limpiar', $texto, $r->TRSE_RUTA);
        });
    }

    /**
     * Deshace la última marca de una ruta (botón «Deshacer» del toque rápido):
     * 'salida' quita solo la salida (queda en proceso); 'ingreso' quita el ingreso si todavía no tiene salida.
     */
    public static function deshacerMarca(string $fecha, string $codigo, string $que): void
    {
        DB::transaction(function () use ($fecha, $codigo, $que) {
            $r = static::filaRuta($fecha, $codigo);
            if (! $r) {
                throw new ErrorT2("La ruta {$codigo} no está en el tablero de este día.");
            }
            $r = TransporteSecundario::whereKey($r->TRSE_ID)->lockForUpdate()->first();
            if ($que === 'salida') {
                if (! $r->TRSE_FECHA_FIN) {
                    return;
                }
                $texto = "Ruta {$r->TRSE_RUTA}: se quitó la salida (".$r->TRSE_FECHA_FIN->format('H:i').').';
                $cambio = ['TRSE_FECHA_FIN' => null, 'TRSE_TIEMPO' => null, 'TRSE_FINPOR' => null];
            } elseif ($que === 'ingreso') {
                if ($r->TRSE_FECHA_FIN) {
                    throw new ErrorT2("La ruta {$r->TRSE_RUTA} ya tiene salida: deshaga primero la salida.");
                }
                if (! $r->TRSE_FECHA_INICIO) {
                    return;
                }
                $texto = "Ruta {$r->TRSE_RUTA}: se quitó el ingreso (".$r->TRSE_FECHA_INICIO->format('H:i').').';
                $cambio = ['TRSE_FECHA_INICIO' => null, 'TRSE_INICIOPOR' => null, 'TRSE_TIEMPO' => null];
            } else {
                throw new ErrorT2('No se sabe qué deshacer.');
            }
            TransporteSecundario::whereKey($r->TRSE_ID)->update($cambio);
            static::tocarDia($fecha);
            static::historial($fecha, 'deshacer', $texto, $r->TRSE_RUTA);
        });
    }

    /** Tablero (andenes y rutas en orden) de un día ya armado, para copiarlo a otro día en el editor. */
    public static function tableroDeFecha(string $fecha): ?array
    {
        $dia = static::dia($fecha);

        return $dia && $dia['rutas'] ? static::tableroDeDia($dia) : null;
    }

    /**
     * Códigos que no parecen rutas (p. ej. «ANDEN2», «A», «1», «PISO» o «CO6» con O en vez de cero).
     * Una ruta se ve como C06, P91-1, A25-2, 3C06 o 1A55: un dígito opcional, una o dos letras, dos dígitos
     * y, si acaso, el viaje. Solo avisa; quitarlos o corregirlos lo decide el usuario en el editor.
     *
     * @return array<int, array{codigo:string, anden:string, sugerencia:?string, motivo:string}>
     */
    public static function codigosSospechosos(array $t): array
    {
        $t = static::normalizarTablero($t);
        $patron = '/^\d?[A-Z]{1,2}\d{2}(-\d{1,2})?$/';
        $nombres = array_map(fn ($a) => T2::limpio($a['nombre']), $t['andenes']);
        $out = [];
        foreach ($t['andenes'] as $a) {
            foreach ($t['rutas'][$a['id']] as $codigo) {
                $c = T2::normalizarCodigo($codigo)['codigo'] ?? T2::limpio($codigo);
                if (preg_match($patron, $c)) {
                    continue;
                }
                $sug = mb_substr($c, 0, 1).str_replace('O', '0', mb_substr($c, 1));
                $sug = preg_match($patron, $sug) && $sug !== $c ? $sug : null;
                $motivo = in_array($c, $nombres, true) || preg_match('/^(ANDEN|SUPER|PISO)/', $c) ? 'Parece el nombre de un andén o un rótulo, no una ruta.'
                    : (preg_match('/^\d+$/', $c) ? 'Es solo un número.'
                    : (mb_strlen($c) < 3 ? 'Es demasiado corto para ser una ruta.'
                    : ($sug ? 'Parece que tiene la letra O en vez del cero.' : 'No tiene la forma de una ruta (ej. C06, P91-1, 3C06).')));
                $out[] = ['codigo' => $c, 'anden' => $a['nombre'], 'sugerencia' => $sug, 'motivo' => $motivo];
            }
        }

        return $out;
    }

    public static function reiniciar(string $fecha): int
    {
        return DB::transaction(function () use ($fecha) {
            $q = TransporteSecundario::whereDate('TRSE_FECHA_CARGUE', $fecha);
            $k = (clone $q)->where(fn ($w) => $w->whereNotNull('TRSE_FECHA_INICIO')->orWhereNotNull('TRSE_FECHA_FIN'))->count();
            (clone $q)->update(['TRSE_FECHA_INICIO' => null, 'TRSE_FECHA_FIN' => null, 'TRSE_TIEMPO' => null, 'TRSE_INICIOPOR' => null, 'TRSE_FINPOR' => null]);
            static::tocarDia($fecha);
            static::historial($fecha, 'reiniciar', "Se limpiaron las horas de {$k} ruta(s); las rutas siguen cargadas.");

            return $k;
        });
    }

    protected static function tocarDia(string $fecha): void
    {
        DB::table('T2_DIAS')->where('T2DI_FECHA', $fecha)->update(['T2DI_VERSION' => DB::raw('"T2DI_VERSION" + 1'),
            'T2DI_ACTUALIZADOPOR' => static::quien()['nombre'], 'T2DI_FECHAACTUALIZADO' => now()]);
    }

    public static function guardarOpciones(array $op, string $fecha): array
    {
        $o = static::opciones($op);
        DB::transaction(function () use ($o, $fecha) {
            $c = static::config();
            if ($c) {
                DB::table('T2_CONFIGURACION')->where('T2CO_ID', $c['id'])->update(['T2CO_OPCIONES' => json_encode($o)]);
            } else {
                DB::table('T2_CONFIGURACION')->insert(['T2CO_ANDENES' => '[]', 'T2CO_RUTAS' => '{}', 'T2CO_VERSION' => 0, 'T2CO_ORIGEN' => 'editor', 'T2CO_OPCIONES' => json_encode($o)]);
            }
            $si = fn ($b) => $b ? 'sí' : 'no';
            static::historial($fecha, 'opciones', "Cambió opciones: ordenar cola {$si($o['ordenarCola'])}, despachadas «{$o['despachadas']}», turno {$o['turnoInicio']}–{$o['turnoFin']}, fecha {$o['modoFecha']}, supervisor guarda base {$si($o['supervisorGuardaBase'])}, meta {$o['metaMinutos']} min.");
        });

        return $o;
    }

    // ── Historial ──────────────────────────────────────────────────────────

    public static function historial(string $fecha, string $accion, string $detalle, ?string $ruta = null): void
    {
        $q = static::quien();
        DB::table('T2_HISTORIAL')->insert([
            'T2HI_FECHA' => $fecha, 'T2HI_AT' => now(), 'USER_ID' => $q['id'], 'T2HI_NOMBRE' => $q['nombre'],
            'T2HI_ACCION' => $accion, 'T2HI_DETALLE' => mb_substr($detalle, 0, 1500), 'T2HI_RUTA' => $ruta,
        ]);
    }

    public static function leerHistorial(string $fecha): array
    {
        return DB::table('T2_HISTORIAL')->where('T2HI_FECHA', $fecha)->orderByDesc('T2HI_AT')->orderByDesc('T2HI_ID')->get()
            ->map(fn ($h) => ['hora' => Carbon::parse($h->T2HI_AT)->format('H:i'), 'nombre' => $h->T2HI_NOMBRE, 'accion' => $h->T2HI_ACCION,
                'etiqueta' => static::ACCIONES[$h->T2HI_ACCION] ?? $h->T2HI_ACCION, 'detalle' => $h->T2HI_DETALLE, 'ruta' => $h->T2HI_RUTA])->all();
    }

    // ── Plan para la cola de marbetes (lo usa Indega a través del Núcleo) ──

    public static function planDesdeDia(array $dia): array
    {
        $andenes = $dia['andenes'];
        $nombre = array_column($andenes, 'nombre', 'id');
        $rutas = [];
        foreach ($dia['rutas'] as $r) {
            if (! isset($nombre[$r['andenId']])) {
                continue;
            }
            $n = T2::normalizarCodigo($r['codigo']);
            $rutas[] = ['codigo' => $n['codigo'] ?? $r['codigo'], 'base' => $n['base'] ?? $r['codigo'], 'viaje' => $n['viaje'] ?? null,
                'anden' => $nombre[$r['andenId']], 'andenId' => $r['andenId'], 'orden' => (int) $r['orden'], 'estado' => T2::estadoRuta($r['inicio'], $r['fin'])];
        }

        return T2::conIndice(['fecha' => $dia['fecha'], 'version' => 'd'.$dia['version'], 'desdeBase' => false,
            'andenes' => array_values(array_column($andenes, 'nombre')), 'rutas' => T2::conPosicionGlobal($rutas, array_column($andenes, 'nombre'))]);
    }

    /** Plan del día; si el día no existe, el de la base (todas las rutas sin iniciar). */
    public static function planEfectivo(string $fecha): ?array
    {
        $dia = static::dia($fecha);
        if ($dia) {
            return static::planDesdeDia($dia);
        }
        $c = static::config();
        $t = static::tableroDeConfig($c);
        if (! $c || ! static::totalRutas($t)) {
            return null;
        }
        $rutas = [];
        foreach ($t['andenes'] as $a) {
            foreach ($t['rutas'][$a['id']] as $i => $codigo) {
                $rutas[] = ['codigo' => $codigo, 'andenId' => $a['id'], 'orden' => $i + 1, 'inicio' => null, 'fin' => null];
            }
        }

        return ['version' => 'b'.$c['version'], 'desdeBase' => true]
            + static::planDesdeDia(['fecha' => $fecha, 'version' => 0, 'andenes' => $t['andenes'], 'rutas' => $rutas]);
    }

    // ── Monitor ────────────────────────────────────────────────────────────

    public static function statsAndenes(?array $dia): array
    {
        $out = ['andenes' => [], 'maxFilas' => 0];
        foreach ($dia['andenes'] ?? [] as $a) {
            $rs = array_filter($dia['rutas'], fn ($r) => $r['andenId'] === $a['id']);
            $total = count($rs);
            $desp = count(array_filter($rs, fn ($r) => $r['inicio'] && $r['fin']));
            $proc = count(array_filter($rs, fn ($r) => $r['inicio'] && ! $r['fin']));
            $out['andenes'][$a['id']] = ['total' => $total, 'despachadas' => $desp, 'enProceso' => $proc, 'ptg' => $total ? $desp / $total * 100 : 0];
            $out['maxFilas'] = max($out['maxFilas'], $total);
        }

        return $out;
    }

    public static function monitor(?array $dia): array
    {
        $rs = $dia['rutas'] ?? [];
        $total = count($rs);
        $desp = count(array_filter($rs, fn ($r) => $r['inicio'] && $r['fin']));
        $proc = count(array_filter($rs, fn ($r) => $r['inicio'] && ! $r['fin']));
        $sin = count(array_filter($rs, fn ($r) => ! $r['inicio']));
        $p = fn ($n) => $total ? static::r1($n / $total * 100) : 0;

        return ['total' => $total, 'despachadas' => $desp, 'proceso' => $proc, 'sinIniciar' => $sin,
            'ptgDespachadas' => $p($desp), 'ptgProceso' => $p($proc), 'ptgSinIniciar' => $p($sin)];
    }

    /** Avance esperado lineal dentro del turno (fórmula de Tools; turno 22:00 → 06:00 por defecto). */
    public static function avanceEsperado(Carbon $ahora, int $total, array $op): array
    {
        $o = static::opciones($op);
        $mi = static::minutosDeHora($o['turnoInicio']);
        $mf = static::minutosDeHora($o['turnoFin']);
        $cruza = $mf <= $mi;
        $dur = ($cruza ? $mf + 1440 - $mi : $mf - $mi) * 60000;
        $local = $ahora->copy()->setTimezone(static::ZONA);
        $inicio = $local->copy()->startOfDay()->addMinutes($mi)->getTimestampMs();
        if ($cruza && ($local->hour * 60 + $local->minute) < $mf) {
            $inicio -= 86400000;
        }
        $now = $local->getTimestampMs();
        $fin = $inicio + $dur;
        $pct = $now <= $inicio ? 0 : ($now >= $fin ? 100 : ($now - $inicio) / $dur * 100);

        return ['porcentaje' => static::r1($pct), 'rutasEsperadas' => static::r1($pct / 100 * $total), 'inicio' => $inicio, 'fin' => $fin];
    }

    public static function avanceEsperadoDia(string $fecha, Carbon $ahora, int $total, array $op): array
    {
        $hoy = static::fechaOperativa($ahora, $op);
        if ($fecha !== $hoy) {
            $pct = $fecha < $hoy ? 100 : 0;

            return ['porcentaje' => $pct, 'rutasEsperadas' => static::r1($pct / 100 * $total)];
        }

        return static::avanceEsperado($ahora, $total, $op);
    }

    // ── Excel con el formato de Tools ──────────────────────────────────────

    /** Lee la matriz de la primera hoja. Devuelve ['tablero' => …, 'avisos' => [...]]. */
    public static function tableroDesdeExcel(array $filas, ?array $previo = null): array
    {
        $avisos = [];
        $cel = fn ($v) => T2::limpio(is_scalar($v) ? (string) $v : '');
        $h = -1;
        foreach (array_slice($filas, 0, 10) as $i => $f) {
            $vals = array_values(array_filter(array_map($cel, (array) $f), fn ($x) => $x !== ''));
            if (count($vals) >= 2 && preg_grep('/ANDEN|SUPER/', $vals)) {
                $h = $i;
                break;
            }
        }
        if ($h < 0) {
            $h = count($filas) > 1 ? 1 : -1;
        }
        $vacio = ['tablero' => static::normalizarTablero([]), 'avisos' => ['No se encontró la fila de andenes (fila 2: #, ANDEN1, ANDEN2…).']];
        if ($h < 0) {
            return $vacio;
        }
        $cols = [];
        $andenes = [];
        $usados = [];
        foreach ((array) $filas[$h] as $j => $v) {
            $n = $cel($v);
            if ($n === '' || in_array($n, ['#', 'N°', 'NO', 'NO.'], true)) {
                continue;
            }
            $nom = mb_substr($n, 0, static::MAX_ANDEN);
            if ($nom !== $n) {
                $avisos[] = "El andén «{$n}» se recortó a {$nom}.";
            }
            if (in_array($nom, array_column($andenes, 'nombre'), true)) {
                $avisos[] = "El andén {$nom} está repetido: se dejó la primera columna.";

                continue;
            }
            $id = null;
            foreach ($previo['andenes'] ?? [] as $pa) {
                if (T2::limpio($pa['nombre']) === $nom && ! isset($usados[$pa['id']])) {
                    $id = $pa['id'];
                    break;
                }
            }
            $id ??= static::idNuevoAnden($nom, array_merge(array_column($andenes, 'id'), array_column($previo['andenes'] ?? [], 'id')));
            $usados[$id] = true;
            $andenes[] = ['id' => $id, 'nombre' => $nom, 'orden' => count($andenes) + 1];
            $cols[$j] = $id;
        }
        if (! $andenes) {
            return $vacio;
        }
        $rutas = array_fill_keys(array_column($andenes, 'id'), []);
        $vistas = [];
        for ($i = $h + 1; $i < count($filas); $i++) {
            foreach ($cols as $j => $id) {
                $n = T2::normalizarCodigo(is_scalar($filas[$i][$j] ?? null) ? (string) $filas[$i][$j] : '');
                if (! $n) {
                    continue;
                }
                if (mb_strlen($n['codigo']) > static::MAX_RUTA) {
                    $avisos[] = 'Fila '.($i + 1).": la ruta {$n['codigo']} tiene más de ".static::MAX_RUTA.' caracteres, no se cargó.';

                    continue;
                }
                if (isset($vistas[$n['codigo']])) {
                    $avisos[] = 'Fila '.($i + 1).": la ruta {$n['codigo']} está repetida, se dejó la primera.";

                    continue;
                }
                $vistas[$n['codigo']] = true;
                $rutas[$id][] = $n['codigo'];
            }
        }
        if (! $vistas) {
            $avisos[] = 'El archivo no trae rutas debajo de los andenes.';
        }

        return ['tablero' => static::normalizarTablero(['andenes' => $andenes, 'rutas' => $rutas]), 'avisos' => $avisos];
    }

    /** Filas para descargar el tablero en el formato de Tools. */
    public static function filasExcel(array $t): array
    {
        $t = static::normalizarTablero($t);
        $filas = [[static::TITULO_EXCEL], array_merge(['#'], array_column($t['andenes'], 'nombre'))];
        $max = max(array_merge([0], array_map('count', $t['rutas'])));
        for ($i = 0; $i < $max; $i++) {
            $fila = [$i + 1];
            foreach ($t['andenes'] as $a) {
                $fila[] = $t['rutas'][$a['id']][$i] ?? '';
            }
            $filas[] = $fila;
        }

        return $filas;
    }

    // ── Indicadores (lo del Dashboard T2 de Tools) ─────────────────────────

    public static function indicadores(string $desde, string $hasta, ?float $meta = null): array
    {
        $meta ??= static::config()['opciones']['metaMinutos'] ?? 60;
        $filas = TransporteSecundario::whereBetween('TRSE_FECHA_CARGUE', [$desde, $hasta])
            ->orderBy('TRSE_FECHA_CARGUE')->orderBy('TRSE_ANDEN')->orderBy('TRSE_ORDEN')->orderBy('TRSE_ID')->get();
        $mediana = function (array $xs) {
            if (! $xs) {
                return null;
            }
            sort($xs);
            $m = intdiv(count($xs), 2);

            return count($xs) % 2 ? $xs[$m] : (int) floor(($xs[$m - 1] + $xs[$m]) / 2 + 0.5);
        };
        $estad = fn ($clave, $xs) => ['clave' => $clave, 'count' => count($xs), 'min' => min($xs), 'avg' => round(array_sum($xs) / count($xs), 2),
            'mediana' => $mediana($xs), 'max' => max($xs)];
        $andenes = [];
        $porAnden = $porRuta = $porDia = [];
        $todos = [];
        $registros = $aTiempo = 0;
        foreach ($filas->groupBy(fn ($f) => $f->TRSE_FECHA_CARGUE->format('Y-m-d')) as $fecha => $rs) {
            $dia = ['total' => 0, 'despachadas' => 0, 'tiempos' => [], 'cumple' => 0, 'med' => [], 'avance' => []];
            foreach ($rs as $r) {
                $an = T2::limpio($r->TRSE_ANDEN);
                $andenes[$an] = true;
                $registros++;
                $dia['total']++;
                $dia['avance'][$an] ??= ['terminadas' => 0, 'total' => 0];
                $dia['avance'][$an]['total']++;
                if ($r->TRSE_FECHA_FIN) {
                    $dia['despachadas']++;
                    $dia['avance'][$an]['terminadas']++;
                }
                if (! $r->TRSE_FECHA_INICIO || ! $r->TRSE_FECHA_FIN) {
                    continue;
                }
                $t = (int) floor(abs($r->TRSE_FECHA_FIN->getTimestampMs() - $r->TRSE_FECHA_INICIO->getTimestampMs()) / 60000);
                $dia['tiempos'][] = $t;
                $todos[] = $t;
                $porAnden[$an][] = $t;
                $porRuta[$r->TRSE_RUTA][] = $t;
                $dia['med'][$an][] = $t;
                if ($t <= $meta) {
                    $aTiempo++;
                    $dia['cumple']++;
                }
            }
            $porDia[] = ['fecha' => $fecha, 'total' => $dia['total'], 'despachadas' => $dia['despachadas'],
                'ptg' => $dia['total'] ? static::r1($dia['despachadas'] / $dia['total'] * 100) : 0,
                'tiempoProm' => $dia['tiempos'] ? static::r1(array_sum($dia['tiempos']) / count($dia['tiempos'])) : null,
                'cumplimiento' => $dia['total'] ? static::r1($dia['cumple'] / $dia['total'] * 100) : 0,
                'medianaPorAnden' => array_map($mediana, $dia['med']), 'avancePorAnden' => $dia['avance']];
        }
        $rutas = array_map(fn ($k, $xs) => $estad($k, $xs), array_keys($porRuta), $porRuta);
        usort($rutas, fn ($a, $b) => ($b['avg'] <=> $a['avg']) ?: strcmp((string) $a['clave'], (string) $b['clave']));

        return [
            'meta' => $meta, 'rutasDistintas' => $filas->pluck('TRSE_RUTA')->unique()->count(), 'totalRegistros' => $registros,
            'cumplimiento' => $registros ? static::r1($aTiempo / $registros * 100) : 0,
            'tiempoProm' => $todos ? static::r1(array_sum($todos) / count($todos)) : null,
            'andenes' => array_keys($andenes),
            'porAnden' => array_values(array_map(fn ($an) => $estad($an, $porAnden[$an]), array_values(array_filter(array_keys($andenes), fn ($an) => ! empty($porAnden[$an]))))),
            'porRuta' => $rutas, 'porDia' => $porDia,
        ];
    }
}
