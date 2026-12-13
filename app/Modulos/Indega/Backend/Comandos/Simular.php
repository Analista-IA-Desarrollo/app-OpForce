<?php

namespace App\Modulos\Indega\Backend\Comandos;

use App\Modulos\Indega\Backend\Modelos\Auditoria;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Cita;
use App\Modulos\Indega\Backend\Modelos\Conteo;
use App\Modulos\Indega\Backend\Modelos\Devolucion;
use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Jornada;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\ManifiestoPallet;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Modelos\ReabastoTarea;
use App\Modulos\Indega\Backend\Modelos\Sesion;
use App\Modulos\Indega\Backend\Modelos\TareaPiso;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Despacho\AuditoriaServicio;
use App\Modulos\Indega\Backend\Servicios\Despacho\CamionesServicio;
use App\Modulos\Indega\Backend\Servicios\Despacho\ManifiestosServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\ConteoServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\InventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\MaestrosInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\MarbetesInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\ReabastecimientoServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\TareasPisoServicio;
use App\Modulos\Indega\Backend\Servicios\Muelle\CitasServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ApoyoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\EstadisticasArmadorServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\JornadasServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\MarbetesServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\PersonalPisoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\RosterServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\TiempoEsperadoServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\DevolucionesServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\EnvasesServicio;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Simulador de un día de Indega para el entorno de SIMULACIÓN (docker-compose.simulacion.yml, base opforce_simulacion).
 *
 *   php artisan indega:simular preparar --avance=76   Arma el día: jornada al 76 %, armadores trabajando, camiones
 *                                                      despachados / en puerta / en patio, auditorías, retornos,
 *                                                      inventario, reabastecimiento, conteos y tareas de reubicar.
 *   php artisan indega:simular vivo --cada=20         Lo deja andando: cada paso los armadores avanzan (a ritmo real;
 *                                  [--velocidad=5]     --velocidad lo acelera), se auditan pallets, se cargan y despachan
 *                                                      camiones, se cuenta, se reabastece…
 *   php artisan indega:simular parar                  Detiene el modo vivo.
 *
 * Todo pasa por los servicios reales (mismas reglas que la app). Como los servicios marcan la hora actual, después del
 * armado se «reparten en el tiempo» las horas de cada marbete para que el día parezca de varias horas de trabajo.
 *
 * NUNCA corre fuera de la base opforce_simulacion: la base real no se toca.
 */
class Simular extends Command
{
    protected $signature = 'indega:simular {accion=preparar : preparar | vivo | parar}
        {--avance=76 : % de marbetes del turno ya armados}
        {--armadores=12 : armadores simulados}
        {--cada=20 : segundos entre pasos en modo vivo}
        {--velocidad=1 : en modo vivo, cuántas veces más rápido que la realidad arman (1 = tiempo real)}
        {--bodega=13}';

    protected $description = 'Simula un día de Indega en la base de simulación (nunca en la base real)';

    const BASE = 'opforce_simulacion';

    const PARAR = 'indega-simulacion-parar';

    /** Cédulas de los simulados: 99000001, 99000002… (el modo vivo solo mueve a estos armadores). */
    const CEDULA = 99000000;

    const NOMBRES = ['Andrea Gómez', 'Carlos Ruiz', 'Diana Torres', 'Esteban Mora', 'Fabiola Rincón', 'Gustavo Peña', 'Helena Castro',
        'Iván Salazar', 'Julieth Vargas', 'Kevin Ortiz', 'Laura Méndez', 'Mauricio León', 'Natalia Ríos', 'Óscar Duarte', 'Paola Herrera',
        'Ricardo Silva', 'Sandra Muñoz', 'Tomás Acosta'];

    const COLORES = ['#DC2626', '#2563EB', '#16A34A', '#D97706', '#7C3AED', '#DB2777', '#0891B2', '#65A30D', '#EA580C', '#4F46E5', '#0D9488', '#B45309',
        '#9333EA', '#E11D48', '#0284C7', '#15803D', '#C2410C', '#4338CA'];

    /** Puertas del muelle si la bodega no tiene Cargue T2 con andenes. */
    const PUERTAS = ['PUERTA 1', 'PUERTA 2', 'PUERTA 3', 'PUERTA 4', 'PUERTA 5', 'PUERTA 6'];

    protected Bodega $b;

    protected Carbon $inicio;

    /** @var array<string,Personal> apoyo por cargo */
    protected array $apoyo = [];

    /** Segundos de operación simulados por paso en modo vivo (cada × velocidad). */
    protected float $segPaso = 20;

    public function handle(): int
    {
        if (DB::selectOne('select current_database() as d')->d !== self::BASE) {
            $this->error('Este comando solo corre en la base de SIMULACIÓN ('.self::BASE.'). Úsalo en el contenedor «sim»: la base real no se toca.');

            return self::FAILURE;
        }
        $this->b = Bodega::findOrFail((int) $this->option('bodega'));
        // En consola se permite la carga perezosa (la app la prohíbe fuera de producción para detectar N+1 en pantallas).
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(false);
        mt_srand(crc32(now()->format('YmdH')));

        return match ($this->argument('accion')) {
            'preparar' => $this->preparar(),
            'vivo' => $this->vivo(),
            'parar' => $this->parar(),
            default => $this->fallo('Acción desconocida: usa preparar, vivo o parar.'),
        };
    }

    // ════════════════════════════════ PREPARAR ════════════════════════════════

    protected function preparar(): int
    {
        $avance = max(0, min(100, (int) $this->option('avance')));
        $this->info("Preparando un día al {$avance} % en la bodega {$this->b->BODE_NOMBRE}…");
        $this->reiniciar();
        $this->cargarApoyo();
        $armadores = $this->armadores((int) $this->option('armadores'));

        // Jornada: el turno de 8 h empezó hace el {avance} % (mínimo 30 min).
        $min = max(30, (int) round(480 * $avance / 100));
        $this->inicio = now()->subMinutes($min)->startOfMinute();
        $this->paso('Jornada', function () {
            app(JornadasServicio::class)->iniciar($this->b, ['inicio' => $this->inicio->format('H:i'), 'fin' => $this->inicio->copy()->addHours(8)->format('H:i')], $this->actor('supervisor'));
            $this->b->forceFill(['BODE_JORNADAINICIO' => $this->inicio])->save();
            Jornada::where('BODE_ID', $this->b->BODE_ID)->whereNull('JORN_FIN')->update(['JORN_INICIO' => $this->inicio]);

            return 'inició a las '.$this->inicio->format('H:i').' (turno de 8 h)';
        });

        $this->repartir($armadores);
        $this->armar($armadores, $avance);
        $this->enCurso($armadores);
        $this->repartirEnElTiempo($armadores);
        $this->paso('Revisiones y recogidas', fn () => $this->revisarYRecoger());
        $this->paso('Auditorías', fn () => $this->auditar());
        $this->paso('Inventario', fn () => $this->inventario());
        $this->paso('Consumo de los marbetes armados', fn () => json_encode(app(MarbetesInventarioServicio::class)->recalcular($this->b)));
        $this->paso('Camiones', fn () => $this->camiones());
        $this->paso('Retornos', fn () => $this->retornos());
        $this->paso('Reabastecimiento', fn () => $this->reabastecer());
        $this->paso('Conteos', fn () => $this->contar());
        $this->paso('Reubicar', fn () => $this->reubicar());
        $this->paso('Inventario de marbetes', fn () => json_encode(app(MarbetesInventarioServicio::class)->recalcular($this->b)));
        Auth::logout();

        $total = Marbete::where('BODE_ID', $this->b->BODE_ID)->delTurno()->where('MARB_ESTADO', '!=', 'cancelled')->count();
        $hechos = Marbete::where('BODE_ID', $this->b->BODE_ID)->delTurno()->where('MARB_ESTADO', 'completed')->count();
        $this->newLine();
        $this->info("Listo: {$hechos} de {$total} marbetes armados (".round($hechos * 100 / max(1, $total)).' %).');
        $this->line('Armadores simulados (cédula = entrada al celular): '.$armadores->map(fn ($p) => $p->cedula.' '.$p->nombre)->join(', '));
        $this->line('Para dejarlo andando: php artisan indega:simular vivo');

        return self::SUCCESS;
    }

    /** Deja el día en cero: marbetes del turno pendientes y sin muelle, retornos, conteos ni stock. */
    protected function reiniciar(): void
    {
        $bid = $this->b->BODE_ID;
        $this->paso('Reiniciar el día', function () use ($bid) {
            DB::transaction(function () use ($bid) {
                $ids = Marbete::where('BODE_ID', $bid)->delTurno()->where('MARB_ESTADO', '!=', 'cancelled')->pluck('MARB_ID');
                Marbete::whereIn('MARB_ID', $ids)->update(['MARB_ESTADO' => 'pending', 'PERS_ID' => null, 'MARB_ASIGNADOAT' => null, 'MARB_INICIOAT' => null,
                    'MARB_TOMADOAT' => null, 'MARB_FINAT' => null, 'MARB_DURACIONMS' => null, 'MARB_PAUSAMS' => 0, 'MARB_PAUSAS' => 0, 'MARB_PAUSADOAT' => null,
                    'MARB_PAUSAMOTIVO' => null, 'MARB_PAUSASDETALLE' => null, 'MARB_RECOGIDOAT' => null, 'MARB_RECOGIDOPOR' => null, 'MARB_REVISADOAT' => null,
                    'MARB_REVISADOPOR' => null, 'MARB_REVISIONNOTA' => null, 'MARB_AUDITAR' => false]);
                MarbeteProducto::whereIn('MARB_ID', $ids)->update(['MAPR_ESTADO' => 'pending', 'MAPR_COMPLETADOAT' => null, 'MAPR_INCIDENCIAAT' => null,
                    'MAPR_INCIDENCIANOTA' => null, 'MAPR_INCIDENCIARESUELTAAT' => null, 'MAPR_INCIDENCIARESUELTAPOR' => null, 'MAPR_INCIDENCIARESOLUCION' => null,
                    'MAPR_CANTIDADREAL' => null, 'MAPR_PARTES' => null]);
                // En orden de dependencias (hijos primero).
                foreach (['IDG_MANIFIESTOS_PALLETS', 'IDG_DEVOLUCIONES', 'IDG_ENVASES', 'IDG_MANIFIESTOS', 'IDG_AUDITORIAS', 'IDG_CITAS', 'IDG_SESIONES'] as $t) {
                    DB::table($t)->delete();
                }
                // El kardex es de solo agregar (un trigger impide UPDATE/DELETE): en la base de simulación se vacía con
                // TRUNCATE junto con todo lo que lo referencia.
                DB::statement('TRUNCATE siamotools."IDG_TAREAS_PISO", siamotools."IDG_CONTEOS", siamotools."IDG_REABASTO_TAREAS", siamotools."IDG_STOCK", siamotools."IDG_KARDEX"');
                DB::table('IDG_REABASTO_PUNTOS')->delete();
                Jornada::where('BODE_ID', $bid)->delete();
                Personal::where('BODE_ID', $bid)->update(['FAMI_ID' => null, 'PERS_ASISTENCIA' => null]);
                $this->b->forceFill(['BODE_JORNADAACTIVA' => false, 'BODE_JORNADAINICIO' => null, 'BODE_JORNADAPAUSA' => null])->save();
            });
            Cache::forget(self::PARAR);

            return 'marbetes en pendiente, sin muelle, retornos, conteos ni stock';
        });
    }

    /** Supervisor, patinador, contador, auditor, retornos y montacarguista: los de la base o uno simulado si falta. */
    protected function cargarApoyo(): void
    {
        $sim = ['supervisor' => 'Rosa Supervisora', 'patinador' => 'Pedro Patinador', 'contador' => 'Camila Contadora', 'auditor' => 'Álvaro Auditor',
            'retornos' => 'Luisa Retornos', 'montacarga' => 'Mario Montacargas'];
        $i = 50;
        foreach ($sim as $rol => $nombre) {
            $i++;
            $p = Personal::with('tercero', 'usuario')->where('BODE_ID', $this->b->BODE_ID)->where('PERS_ROL', $rol)->where('PERS_ACTIVO', true)->orderBy('PERS_ID')->first();
            $this->apoyo[$rol] = $p ?? $this->persona(self::CEDULA + $i, $nombre, $rol);
        }
        $this->line('  Apoyo: '.collect($this->apoyo)->map(fn ($p, $r) => Personal::CARGOS[$r].' '.$p->nombre)->join(' · '));
    }

    /** @return Collection<int,Personal> */
    protected function armadores(int $n): Collection
    {
        $n = max(1, min(count(self::NOMBRES), $n));
        $l = collect();
        for ($i = 1; $i <= $n; $i++) {
            $l->push($this->persona(self::CEDULA + $i, self::NOMBRES[$i - 1], 'armador', self::COLORES[$i - 1]));
        }
        $this->line("  {$n} armadores simulados (cédulas ".(self::CEDULA + 1).'…'.(self::CEDULA + $n).')');

        return $l;
    }

    protected function persona(int $cedula, string $nombre, string $rol, ?string $color = null): Personal
    {
        $p = Personal::with('tercero', 'usuario')->where('BODE_ID', $this->b->BODE_ID)->whereHas('tercero', fn ($q) => $q->where('TERC_IDENTIFICACION', (string) $cedula))->first();
        if ($p) {
            $p->forceFill(['PERS_ROL' => $rol, 'PERS_ACTIVO' => true])->save();

            return $p;
        }

        return app(PersonalPisoServicio::class)->registrar($this->b, ['cedula' => (string) $cedula, 'nombre' => $nombre, 'rol' => $rol,
            'color' => $color ?? self::COLORES[$cedula % count(self::COLORES)]])->load('tercero', 'usuario');
    }

    /** Armadores a las familias, en proporción a lo que cada una tiene por armar. */
    protected function repartir(Collection $armadores): void
    {
        $this->paso('Asignar familias', function () use ($armadores) {
            $carga = $this->pendientesPorFamilia();
            $total = max(1, $carga->sum());
            $cupos = $carga->map(fn ($n) => max(1, (int) round($n / $total * $armadores->count())));
            $lista = $cupos->flatMap(fn ($c, $f) => array_fill(0, $c, $f))->values();
            $sup = $this->actor('supervisor');
            foreach ($armadores->values() as $i => $a) {
                $fam = Familia::find($lista[$i % max(1, $lista->count())]);
                if ($fam) {
                    app(RosterServicio::class)->asignar($a, $fam, 'Simulación: inicio del turno', $sup);
                }
            }

            return $cupos->mapWithKeys(fn ($n, $f) => [Familia::find($f)?->FAMI_CODIGO => $n])->toJson();
        });
    }

    /** @return Collection<int,int> FAMI_ID => marbetes pendientes */
    protected function pendientesPorFamilia(): Collection
    {
        return Marbete::where('BODE_ID', $this->b->BODE_ID)->delTurno()->enCola()->whereNotNull('FAMI_ID')
            ->selectRaw('"FAMI_ID", count(*) n')->groupBy('FAMI_ID')->pluck('n', 'FAMI_ID')->map(fn ($n) => (int) $n);
    }

    /** Arma marbetes completos (con alguna incidencia resuelta) hasta llegar al avance pedido. */
    protected function armar(Collection $armadores, int $avance): void
    {
        $this->paso('Armado', function () use ($armadores, $avance) {
            $total = Marbete::where('BODE_ID', $this->b->BODE_ID)->delTurno()->where('MARB_ESTADO', '!=', 'cancelled')->count();
            $meta = (int) round($total * $avance / 100);
            $hechos = 0;
            $incid = 0;
            while ($hechos < $meta) {
                $avanzo = false;
                foreach ($armadores as $a) {
                    if ($hechos >= $meta) {
                        break;
                    }
                    $m = $this->tomar($a);
                    if (! $m) {
                        continue;
                    }
                    $incid += $this->completarLineas($m, 1.0, true);
                    $r = app(MarbetesServicio::class)->terminar($m->fresh());
                    if (! ($r['ok'] ?? false)) {
                        $this->warn('  No se pudo terminar '.$m->MARB_CODIGO.': '.($r['motivo'] ?? '?'));

                        continue;
                    }
                    $hechos++;
                    $avanzo = true;
                }
                if (! $avanzo) {
                    break;
                }
            }

            return "{$hechos} marbetes armados ({$incid} incidencias reportadas y resueltas)";
        });
    }

    /** El armador toma su siguiente marbete; si su familia ya no tiene, el supervisor lo pasa a la que más tiene. */
    protected function tomar(Personal $a): ?Marbete
    {
        $s = app(MarbetesServicio::class);
        $r = $s->tomar($a->fresh());
        if (! ($r['ok'] ?? false) && in_array($r['motivo'] ?? '', ['sin_disponibles', 'sin_familia'], true)) {
            $f = $this->pendientesPorFamilia()->sortDesc()->keys()->first();
            if (! $f) {
                return null;
            }
            app(RosterServicio::class)->asignar($a->fresh(), Familia::find($f), 'Su familia quedó lista: apoya la que más tiene', $this->actor('supervisor'));
            $r = $s->tomar($a->fresh());
        }

        return ($r['ok'] ?? false) ? $r['marbete'] : null;
    }

    /**
     * Marca la fracción $frac de las líneas del marbete como listas. Con $incidencias, a veces una línea tiene
     * incidencia (faltante) y el supervisor la resuelve. @return int incidencias reportadas
     */
    protected function completarLineas(Marbete $m, float $frac, bool $incidencias = false): int
    {
        $s = app(MarbetesServicio::class);
        $lineas = $m->productos()->get()->filter(fn ($p) => $p->MAPR_ESTADO === 'pending')->values();
        $n = (int) ceil($lineas->count() * $frac);
        $inc = 0;
        foreach ($lineas->take($n)->values() as $i => $p) {
            if ($incidencias && $i === 0 && mt_rand(1, 100) <= 6) {
                $s->marcarProducto($p, 'incident', 'Faltante en la posición: '.mt_rand(1, 3).' caja(s)');
                $s->resolverIncidencia($p->fresh(), 'Se completó desde la reserva', $this->actor('supervisor'));
                $inc++;

                continue;
            }
            $s->marcarProducto($p, 'completed');
        }

        return $inc;
    }

    /** Cada armador queda con un marbete a medias; uno en pausa y otro con una incidencia sin resolver. */
    protected function enCurso(Collection $armadores): void
    {
        $this->paso('Trabajo en curso', function () use ($armadores) {
            $s = app(MarbetesServicio::class);
            $activos = 0;
            foreach ($armadores->values() as $i => $a) {
                $m = $this->tomar($a);
                if (! $m) {
                    continue;
                }
                $activos++;
                $this->completarLineas($m, mt_rand(15, 85) / 100);
                if ($i === 1) {
                    $p = $m->productos()->get()->firstWhere('MAPR_ESTADO', 'pending');
                    if ($p) {
                        $s->marcarProducto($p, 'incident', 'Producto golpeado: no se puede despachar');
                    }
                }
            }
            $pausa = $armadores->get(3) ? Marbete::where('PERS_ID', $armadores->get(3)->PERS_ID)->where('MARB_ESTADO', 'active')->first() : null;
            if ($pausa) {
                $motivo = collect($this->b->motivosPausa())->first()['id'] ?? null;
                $r = $s->pausar($pausa, $motivo);
                if (! ($r['ok'] ?? true)) {
                    $this->warn('  Pausa: '.($r['motivo'] ?? '?'));
                }
            }

            return "{$activos} armadores con un marbete en curso (uno en pausa, uno con incidencia abierta)";
        });
    }

    /**
     * Los servicios marcaron todo «ahora»: aquí cada armador recibe su línea de tiempo desde el inicio de la jornada,
     * con duraciones según el tiempo esperado de la familia (±25 %), alguna pausa y respiros cortos entre marbetes.
     */
    protected function repartirEnElTiempo(Collection $armadores): void
    {
        $this->paso('Repartir en el tiempo', function () use ($armadores) {
            $regla = TiempoEsperadoServicio::deBodega($this->b);
            $n = 0;
            foreach ($armadores as $a) {
                $hechos = Marbete::with('productos', 'familia')->where('PERS_ID', $a->PERS_ID)->where('MARB_ESTADO', 'completed')->orderBy('MARB_FINAT')->orderBy('MARB_ID')->get();
                $activo = Marbete::with('productos')->where('PERS_ID', $a->PERS_ID)->where('MARB_ESTADO', 'active')->first();
                $inicioActivo = now()->subMinutes(mt_rand(4, 16))->subSeconds(mt_rand(0, 59));
                $desde = $this->inicio->copy()->addMinutes(mt_rand(3, 9));
                $hasta = ($activo ? $inicioActivo : now())->copy()->subMinutes(mt_rand(1, 3));
                $dur = $hechos->map(fn ($m) => max(6, ($regla->minutos((int) $m->productos->sum('MAPR_CANTIDAD'), $m->familia?->FAMI_CODIGO) ?? 20)) * mt_rand(80, 125) / 100)->values();
                $gap = $hechos->map(fn () => mt_rand(1, 4))->values();
                $disponible = abs($hasta->diffInSeconds($desde)) / 60;
                $escala = min(1.35, $disponible / max(1, $dur->sum() + $gap->sum()));
                // Si sobra tiempo, el armador llegó más tarde (o lo movieron de familia): su día empieza después.
                $t = $hasta->copy()->subSeconds((int) (($dur->sum() + $gap->sum()) * $escala * 60));
                $primero = null;
                foreach ($hechos->values() as $i => $m) {
                    $ini = $t->copy();
                    $fin = $ini->copy()->addSeconds((int) ($dur[$i] * $escala * 60));
                    $primero ??= $ini;
                    $pausaMs = mt_rand(1, 100) <= 15 ? mt_rand(3, 6) * 60000 : 0;
                    $this->fechasMarbete($m, $ini, $fin, $pausaMs);
                    $t = $fin->copy()->addSeconds((int) ($gap[$i] * $escala * 60));
                    $n++;
                }
                if ($activo) {
                    $this->fechasMarbete($activo, $inicioActivo, null, 0);
                    $primero ??= $inicioActivo;
                }
                if ($primero) {
                    $a->forceFill(['PERS_ASISTENCIA' => ['date' => now()->toDateString(), 'startedAt' => $primero->getTimestampMs(), 'familiaCode' => $a->fresh()->familia?->FAMI_CODIGO]])->save();
                }
                $this->intentar(fn () => app(EstadisticasArmadorServicio::class)->guardar($a->fresh()));
            }
            // Promedio de cada familia con las duraciones ya repartidas.
            Marbete::where('BODE_ID', $this->b->BODE_ID)->delTurno()->where('MARB_ESTADO', 'completed')->get(['FAMI_ID', 'MARB_DURACIONMS'])
                ->groupBy('FAMI_ID')->each(fn ($l, $f) => Familia::where('FAMI_ID', $f)->update(['FAMI_PROMEDIOMIN' => (int) round($l->avg('MARB_DURACIONMS') / 60000)]));

            return "{$n} marbetes repartidos entre las ".$this->inicio->format('H:i').' y ahora';
        });
    }

    protected function fechasMarbete(Marbete $m, Carbon $ini, ?Carbon $fin, int $pausaMs): void
    {
        $hasta = $fin ?? now();
        $m->forceFill(['MARB_ASIGNADOAT' => $ini, 'MARB_INICIOAT' => $ini, 'MARB_TOMADOAT' => $ini] + ($fin ? ['MARB_FINAT' => $fin,
            'MARB_DURACIONMS' => $fin->getTimestampMs() - $ini->getTimestampMs(), 'MARB_PAUSAMS' => $pausaMs, 'MARB_PAUSAS' => $pausaMs ? 1 : 0] : []))->save();
        if ($m->MARB_PAUSADOAT) {
            $m->forceFill(['MARB_PAUSADOAT' => now()->subMinutes(mt_rand(1, 3))])->save();
        }
        $l = $m->productos->values();
        $span = max(60, abs($hasta->diffInSeconds($ini)) - 60);
        foreach ($l as $i => $p) {
            $at = $ini->copy()->addSeconds((int) (60 + $span * ($i + 1) / max(1, $l->count())));
            $cambios = [];
            if ($p->MAPR_COMPLETADOAT) {
                $cambios['MAPR_COMPLETADOAT'] = $at;
            }
            if ($p->MAPR_INCIDENCIAAT) {
                $cambios['MAPR_INCIDENCIAAT'] = $at->copy()->subMinute();
                if ($p->MAPR_INCIDENCIARESUELTAAT) {
                    $cambios['MAPR_INCIDENCIARESUELTAAT'] = $at->copy()->addMinutes(2)->min($hasta);
                }
            }
            if ($cambios) {
                MarbeteProducto::where('MAPR_ID', $p->MAPR_ID)->update($cambios);
            }
        }
        Sesion::where('MARB_ID', $m->MARB_ID)->update(['SESI_INICIO' => $ini] + ($fin ? ['SESI_FIN' => $fin] : []));
    }

    protected function revisarYRecoger(): string
    {
        $sup = $this->apoyo['supervisor'];
        $rev = 0;
        Marbete::where('BODE_ID', $this->b->BODE_ID)->delTurno()->where('MARB_ESTADO', 'completed')->inRandomOrder()->limit(25)->get()->each(function ($m) use ($sup, &$rev) {
            if ((app(ApoyoServicio::class)->revisar($m, $sup, mt_rand(1, 5) === 1 ? 'Estiba bien, film reforzado' : null, $this->actor('supervisor'))['ok'] ?? false)) {
                Marbete::where('MARB_ID', $m->MARB_ID)->update(['MARB_REVISADOAT' => $m->MARB_FINAT->copy()->addMinutes(mt_rand(2, 12))->min(now())]);
                $rev++;
            }
        });
        $rec = 0;
        foreach ($this->b->familias()->get() as $f) {
            $r = app(ApoyoServicio::class)->recoger($f, $this->apoyo['patinador'], $this->actor('patinador'));
            if ($r['ok'] ?? false) {
                $ult = Marbete::where('FAMI_ID', $f->FAMI_ID)->delTurno()->max('MARB_FINAT');
                Marbete::where('FAMI_ID', $f->FAMI_ID)->delTurno()->where('MARB_RECOGIDOPOR', $this->apoyo['patinador']->PERS_ID)
                    ->update(['MARB_RECOGIDOAT' => Carbon::parse($ult)->addMinutes(mt_rand(3, 10))->min(now())]);
                $rec++;
            }
        }

        return "{$rev} pallets revisados por el supervisor, {$rec} familias recogidas por el patinador";
    }

    /** La muestra de auditoría: casi todo bien, un par con errores (uno ya corregido). De los camiones a medias quedan algunos sin auditar. */
    protected function auditar(): string
    {
        $aud = app(AuditoriaServicio::class);
        $quien = $this->apoyo['auditor'];
        $listos = $this->camionesListos();
        $muestra = Marbete::where('BODE_ID', $this->b->BODE_ID)->delTurno()->where('MARB_ESTADO', 'completed')->where('MARB_AUDITAR', true)
            ->whereNotIn('MARB_ID', Auditoria::pluck('MARB_ID'))->orderBy('MARB_FINAT')->get();
        $ok = $err = $pend = 0;
        foreach ($muestra as $m) {
            $listo = in_array(ColaT2Servicio::claveCamion($m), $listos, true);
            if (! $listo && mt_rand(1, 100) <= 30) {
                $pend++;

                continue; // queda por auditar
            }
            $errores = (! $listo && $err < 2 && mt_rand(1, 100) <= 12)
                ? [['tipo' => 'faltante', 'sku' => $m->productos()->value('MAPR_CODIGO'), 'cantidad' => 1, 'nota' => 'Falta una caja']] : [];
            $a = $aud->registrar($m, $errores, null, $quien, $this->actor('auditor'));
            $a->forceFill(['AUDI_FECHA' => $m->MARB_FINAT->copy()->addMinutes(mt_rand(4, 15))->min(now())])->save();
            if ($errores) {
                $err++;
                if ($err === 1) {
                    $aud->corregir($a, $this->actor('supervisor'));
                }
            } else {
                $ok++;
            }
        }

        return "{$ok} pallets bien, {$err} con errores (1 corregido), {$pend} por auditar";
    }

    /** @return list<string> claves de camiones con todos sus marbetes armados */
    protected function camionesListos(): array
    {
        return app(CamionesServicio::class)->marbetesPorCamion($this->b)
            ->filter(fn ($ms) => $ms->every(fn ($m) => $m->MARB_ESTADO === 'completed'))->keys()->all();
    }

    /**
     * Cada camión según cómo va: armado hace rato → despachado; recién armado → en puerta cargando;
     * avanzado → en patio; el resto con cita para más tarde.
     */
    protected function camiones(): string
    {
        $citas = app(CitasServicio::class);
        $manis = app(ManifiestosServicio::class);
        $puertas = $citas->puertas($this->b) ?: self::PUERTAS;
        $grupos = app(CamionesServicio::class)->marbetesPorCamion($this->b);
        $orden = $grupos->map(function ($ms, $clave) {
            $hechos = $ms->where('MARB_ESTADO', 'completed');

            return ['clave' => $clave, 'pct' => $hechos->count() / max(1, $ms->count()), 'fin' => $hechos->count() === $ms->count() ? $hechos->max('MARB_FINAT') : null,
                'placa' => $ms->pluck('MARB_PLACA')->filter()->first()];
        })->sortBy(fn ($c) => $c['fin'] ? Carbon::parse($c['fin'])->timestamp : PHP_INT_MAX - (int) ($c['pct'] * 1000))->values();
        $cuenta = ['despachados' => 0, 'en puerta' => 0, 'en patio' => 0, 'con cita' => 0];
        $ocupadas = [];
        $guarda = $this->actor('auditor');
        foreach ($orden as $slot => $c) {
            $puerta = $puertas[$slot % count($puertas)];
            $hora = $this->inicio->copy()->addMinutes(30 * intdiv($slot, count($puertas)) + 20);
            try {
                $cita = $citas->guardar($this->b, ['fecha' => CitasServicio::hoy(), 'puerta' => $puerta, 'inicio' => $hora->format('H:i'), 'fin' => $hora->copy()->addMinutes(30)->format('H:i'),
                    'camion' => $c['clave'], 'placa' => $c['placa'], 'transportador' => 'Transportes Simulados', 'estado' => 'confirmada'], null, $guarda);
            } catch (\Throwable $e) {
                $this->warn('  Cita '.$c['clave'].': '.$e->getMessage());

                continue;
            }
            $listo = $c['fin'] ? Carbon::parse($c['fin']) : null;
            if ($listo && $listo->lt(now()->subMinutes(45)) && $this->despachar($c, $listo, $ocupadas, false)) {
                $cuenta['despachados']++;
            } elseif ($listo && count($ocupadas) < count($puertas) - 1 && $this->despachar($c, $listo, $ocupadas, true)) {
                $cuenta['en puerta']++;
            } elseif ($c['pct'] >= 0.5 && $c['placa']) {
                try {
                    [$ci] = $citas->llegada($this->b, $c['placa'], $c['clave'], null, $guarda);
                    Cita::where('CITA_ID', $ci->CITA_ID)->update(['CITA_LLEGADAAT' => now()->subMinutes(mt_rand(5, 50))]);
                    if ($ci->CITA_ESTADO === 'en_puerta') {
                        $ocupadas[] = $ci->CITA_PUERTA;
                        $cuenta['en puerta']++;
                    } else {
                        $cuenta['en patio']++;
                    }
                } catch (\Throwable $e) {
                    $this->warn('  Llegada '.$c['clave'].': '.$e->getMessage());
                }
            } else {
                $cuenta['con cita']++;
            }
        }

        return collect($cuenta)->map(fn ($n, $e) => "$n $e")->join(', ');
    }

    /** Llegada → puerta → manifiesto → cargue → firma → cierre → salida. Con $aMedias queda cargando en la puerta. */
    protected function despachar(array $c, Carbon $listo, array &$ocupadas, bool $aMedias): bool
    {
        $citas = app(CitasServicio::class);
        $manis = app(ManifiestosServicio::class);
        $libres = array_values(array_diff($citas->puertas($this->b) ?: self::PUERTAS, $ocupadas));
        if (! $libres || ! $c['placa']) {
            return false;
        }
        $guarda = $this->actor('auditor');
        try {
            [$cita] = $citas->llegada($this->b, $c['placa'], $c['clave'], null, $guarda);
            if ($cita->fresh()->CITA_ESTADO !== 'en_puerta') {
                $citas->pasarAPuerta($cita->fresh(), $libres[0], $guarda);
            }
            $mani = $manis->generar($this->b, $c['clave'], [], $guarda);
        } catch (\Throwable $e) {
            $this->warn('  Despacho '.$c['clave'].': '.$e->getMessage());

            return false;
        }
        $pallets = $mani->pallets()->get();
        $base = $aMedias ? now()->subMinutes(mt_rand(10, 25)) : $listo->copy()->addMinutes(mt_rand(5, 25))->min(now()->subMinutes(40));
        $cita = $cita->fresh();
        Cita::where('CITA_ID', $cita->CITA_ID)->update(['CITA_LLEGADAAT' => $base->copy()->subMinutes(mt_rand(15, 40)), 'CITA_PUERTAAT' => $base->copy()->subMinutes(mt_rand(2, 6))]);
        Manifiesto::where('MANI_ID', $mani->MANI_ID)->update(['MANI_FECHACREADO' => $base]);
        $cargar = $aMedias ? $pallets->take((int) floor($pallets->count() * mt_rand(30, 70) / 100)) : $pallets;
        foreach ($cargar->values() as $i => $p) {
            $manis->marcarPallet($p, true, $this->actor('patinador'));
            ManifiestoPallet::where('MAPA_ID', $p->MAPA_ID)->update(['MAPA_CARGADOAT' => $base->copy()->addMinutes($i + 1)]);
        }
        if ($cargar->isNotEmpty()) {
            Manifiesto::where('MANI_ID', $mani->MANI_ID)->update(['MANI_CARGUEINICIO' => $base->copy()->addMinute()]);
        }
        if ($aMedias) {
            $ocupadas[] = $cita->CITA_PUERTA;

            return true;
        }
        $fin = $base->copy()->addMinutes($pallets->count() + 3);
        $manis->firmar($mani->fresh(), 'Conductor '.$c['placa'], 'S-'.mt_rand(10000, 99999));
        $r = $manis->cerrar($mani->fresh(), $guarda);
        if (! ($r['ok'] ?? true)) {
            $this->warn('  Cierre '.$c['clave'].': '.json_encode($r, JSON_UNESCAPED_UNICODE));
        }
        $citas->salida($this->b, $cita->fresh(), null, $guarda);
        Manifiesto::where('MANI_ID', $mani->MANI_ID)->update(['MANI_FIRMADOAT' => $fin, 'MANI_CARGUEFIN' => $fin]);
        Cita::where('CITA_ID', $cita->CITA_ID)->update(['CITA_SALIDAAT' => $fin->copy()->addMinutes(3)]);
        $tipo = ConfiguracionServicio::envases($this->b)[0]['id'] ?? null;
        if ($tipo) {
            $this->intentar(fn () => app(EnvasesServicio::class)->registrarConViaje($this->b, ['movimiento' => 'salida', 'envase' => $tipo, 'cantidad' => $pallets->count() * 8, 'placa' => $c['placa']], $guarda));
        }

        return true;
    }

    /** Los primeros camiones ya volvieron: devoluciones (algunas ya clasificadas) y envases de vuelta. */
    protected function retornos(): string
    {
        $citas = app(CitasServicio::class);
        $dev = app(DevolucionesServicio::class);
        $q = $this->actor('retornos');
        $volvieron = Cita::where('BODE_ID', $this->b->BODE_ID)->where('CITA_ESTADO', 'despachado')->where('CITA_SALIDAAT', '<', now()->subMinutes(150))->orderBy('CITA_SALIDAAT')->limit(3)->get();
        $lineas = 0;
        $clas = 0;
        foreach ($volvieron as $c) {
            try {
                $citas->llegada($this->b, $c->CITA_PLACA, null, null, $q);
            } catch (\Throwable $e) {
                $this->warn('  Regreso: '.$e->getMessage());

                continue;
            }
            $regreso = $c->CITA_SALIDAAT->copy()->addMinutes(mt_rand(120, 140))->min(now()->subMinutes(5));
            Cita::where('CITA_ID', $c->CITA_ID)->update(['CITA_REGRESOAT' => $regreso]);
            $skus = Marbete::whereIn('MARB_ID', ManifiestoPallet::whereIn('MANI_ID', Manifiesto::where('CITA_ID', $c->CITA_ID)->pluck('MANI_ID'))->pluck('MARB_ID'))
                ->with('productos')->get()->flatMap->productos->pluck('MAPR_CODIGO')->unique()->shuffle()->take(mt_rand(1, 3));
            $motivos = ['rechazo', 'danado', 'vencido'];
            $l = $skus->map(fn ($s) => ['sku' => $s, 'cantidad' => mt_rand(1, 6), 'motivo' => $motivos[array_rand($motivos)], 'nota' => 'Simulación'])->values()->all();
            if (! $l) {
                continue;
            }
            $hechas = $dev->registrar($this->b, ['cita' => $c->CITA_ID, 'placa' => $c->CITA_PLACA, 'cliente' => 'Tienda '.mt_rand(10, 99)], $l, $q);
            $lineas += count($hechas);
            foreach (array_values($hechas) as $i => $d) {
                Devolucion::where('DEVO_ID', $d->DEVO_ID)->update(['DEVO_FECHA' => $regreso]);
                if ($i % 2 === 0) {
                    $dev->clasificar($d->fresh(), $d->DEVO_MOTIVO === 'rechazo' ? 'apto' : 'danado', null, $q);
                    Devolucion::where('DEVO_ID', $d->DEVO_ID)->update(['DEVO_CLASIFICADOAT' => now()->subMinutes(mt_rand(3, 40))]);
                    $clas++;
                }
            }
            $tipo = ConfiguracionServicio::envases($this->b)[0]['id'] ?? null;
            if ($tipo) {
                $this->intentar(fn () => app(EnvasesServicio::class)->registrarConViaje($this->b, ['movimiento' => 'retorno', 'envase' => $tipo, 'cantidad' => mt_rand(10, 30), 'placa' => $c->CITA_PLACA], $q));
            }
        }

        return $volvieron->count()." camiones de regreso, {$lineas} devoluciones ({$clas} clasificadas)";
    }

    /** Reserva en racks y stock inicial: lo que más se pide hoy tiene pallets en la reserva y algo en su posición de picking. */
    protected function inventario(): string
    {
        $maestro = app(MaestrosInventarioServicio::class);
        $codigos = [];
        foreach (range(1, 4) as $pasillo) {
            foreach (range(1, 2) as $nivel) {
                foreach (range(1, 4) as $pos) {
                    $codigos[] = sprintf('R-%02d-%d-%02d', $pasillo, $nivel, $pos);
                }
            }
        }
        $existen = DB::table('IDG_UBICACIONES')->where('BODE_ID', $this->b->BODE_ID)->whereNull('UBIC_FECHAELIMINADO')->pluck('UBIC_CODIGO')->all();
        foreach (array_diff($codigos, $existen) as $c) {
            $this->intentar(fn () => $maestro->guardarUbicacion($this->b, ['codigo' => $c, 'tipo' => 'reserva', 'estado' => 'activa']));
        }
        $picking = DB::table('IDG_UBICACIONES')->where('BODE_ID', $this->b->BODE_ID)->whereNull('UBIC_FECHAELIMINADO')->where('UBIC_TIPO', 'picking')
            ->whereNotNull('FAMI_ID')->orderBy('UBIC_ID')->get()->unique('FAMI_ID')->pluck('UBIC_CODIGO', 'FAMI_ID');
        $pedido = DB::table('IDG_MARBETES_PRODUCTOS as p')->join('IDG_MARBETES as m', 'm.MARB_ID', '=', 'p.MARB_ID')
            ->where('m.BODE_ID', $this->b->BODE_ID)->where('m.MARB_ARCHIVADO', false)->where('m.MARB_ESTADO', '!=', 'cancelled')->whereNull('p.MAPR_QUITADOAT')
            ->selectRaw('p."MAPR_CODIGO" sku, m."FAMI_ID" fam, sum(p."MAPR_CANTIDAD") cajas')->groupBy('p.MAPR_CODIGO', 'm.FAMI_ID')->orderByDesc('cajas')->get();
        $maes = DB::table('IDG_MAESTRO_PRODUCTOS')->whereIn('MAPM_SKU', $pedido->pluck('sku'))->get()->keyBy('MAPM_SKU');
        $lineas = [];
        $fila = 1;
        foreach ($pedido->values() as $i => $p) {
            $m = $maes[$p->sku] ?? null;
            if (! $m || ! $m->MAPM_ACTIVO) {
                continue;
            }
            $und = max(1, (int) $m->MAPM_UNIDADES);
            $extra = ($m->MAPM_MANEJALOTE ? ['lote' => 'L'.now()->format('ymd')] : []) + ($m->MAPM_MANEJAVENCE ? ['vence' => now()->addDays(120)->toDateString()] : []);
            if ($i < 30) { // lo que más se pide tiene pallets en la reserva
                $lineas[] = ['fila' => $fila++, 'sku' => $p->sku, 'ubicacion' => $codigos[$i % count($codigos)], 'cantidad' => (int) (mt_rand(40, 90) * $und)] + $extra;
            }
            if ($pick = $picking[$p->fam] ?? null) {
                $lineas[] = ['fila' => $fila++, 'sku' => $p->sku, 'ubicacion' => $pick, 'cantidad' => (int) ceil($p->cajas * $und * mt_rand(110, 140) / 100)] + $extra;
            }
        }
        $r = $this->en($this->inicio->copy()->subMinutes(20), fn () => app(InventarioServicio::class)->cargaInicial($this->b, 'SIM-'.now()->format('YmdHis'), $lineas, 'simulacion.xlsx', $this->actor('contador')));

        return count($codigos).' posiciones de reserva, '.count($lineas).' líneas de stock inicial ('.(($r['ok'] ?? false) ? 'ok' : mb_substr(json_encode($r, JSON_UNESCAPED_UNICODE), 0, 300)).')';
    }

    protected function reabastecer(): string
    {
        $s = app(ReabastecimientoServicio::class);
        $puntos = 0;
        DB::table('IDG_STOCK as s')->join('IDG_UBICACIONES as u', 'u.UBIC_ID', '=', 's.UBIC_ID')->where('s.BODE_ID', $this->b->BODE_ID)->where('u.UBIC_TIPO', 'picking')
            ->whereIn('s.STOC_SKU', DB::table('IDG_STOCK as r')->join('IDG_UBICACIONES as ur', 'ur.UBIC_ID', '=', 'r.UBIC_ID')
                ->where('r.BODE_ID', $this->b->BODE_ID)->where('ur.UBIC_TIPO', 'reserva')->where('r.STOC_CANTIDAD', '>', 0)->select('r.STOC_SKU'))
            ->selectRaw('u."UBIC_CODIGO", s."STOC_SKU", sum(s."STOC_CANTIDAD") cant')->groupBy('u.UBIC_CODIGO', 's.STOC_SKU')->limit(14)->get()
            ->values()->each(function ($r, $i) use ($s, &$puntos) {
                // La mitad queda por debajo del mínimo (genera tarea); la otra mitad con holgura.
                $min = $i % 2 ? max(1, (int) floor($r->cant * 0.4)) : max(0, (int) $r->cant) + mt_rand(20, 60);
                if ($this->intentar(fn () => $s->guardarPunto($this->b, ['ubicacion' => $r->UBIC_CODIGO, 'sku' => $r->STOC_SKU, 'minimo' => $min, 'maximo' => $min * 3]))) {
                    $puntos++;
                }
            });
        $this->en(now()->subMinutes(200), fn () => $s->generar($this->b, true, $this->actor('montacarga')));
        $tareas = ReabastoTarea::where('BODE_ID', $this->b->BODE_ID)->where('RETA_ESTADO', 'pendiente')->orderBy('RETA_ID')->get();
        $hechas = 0;
        foreach ($tareas->take((int) ceil($tareas->count() * 0.6))->values() as $i => $t) {
            $quien = $i % 2 ? 'patinador' : 'montacarga';
            $cuando = now()->subMinutes(mt_rand(5, 190));
            $r = $this->en($cuando, fn () => $this->intentar(fn () => $s->completar($t, null, null, null, $this->actor($quien))));
            if ($r !== null) {
                $hechas++;
            }
        }

        return "{$puntos} puntos de mínimo/máximo, {$tareas->count()} tareas ({$hechas} hechas)";
    }

    protected function contar(): string
    {
        $s = app(ConteoServicio::class);
        $s->guardarPlan($this->b, true, 24, ['A' => 7, 'B' => 15, 'C' => 30]);
        $s->generar($this->b, true);
        $lista = Conteo::where('BODE_ID', $this->b->BODE_ID)->where('COCI_ESTADO', 'pendiente')->orderBy('COCI_ID')->get();
        $q = $this->actor('contador');
        $estados = [];
        foreach ($lista->take((int) floor($lista->count() * 0.65))->values() as $i => $c) {
            $dif = $i % 7 === 3 ? -mt_rand(1, 4) : ($i % 7 === 5 ? mt_rand(1, 3) : 0);
            $t = now()->subMinutes($i < 3 ? mt_rand(1, 8) : mt_rand(15, 240));
            $r = $this->en($t, fn () => $this->intentar(fn () => $s->contar($c, max(0, $this->esperado($s, $c) + $dif), null, $q)));
            if ($r && $r['estado'] === 'recontar' && $i % 2) {
                // Segundo conteo (otra persona): si sigue igual queda por aprobar.
                $r = $this->en($t->copy()->addMinutes(4), fn () => $this->intentar(fn () => $s->contar($c->fresh(), max(0, $this->esperado($s, $c) + $dif), null, $this->actor('supervisor'))));
            }
            if ($r) {
                $estados[$r['estado']] = ($estados[$r['estado']] ?? 0) + 1;
            }
        }

        return $lista->count().' líneas para hoy · '.collect($estados)->map(fn ($n, $e) => "$n $e")->join(', ');
    }

    /** Lo que el sistema espera en la línea (saldo + comprometido de marbetes vivos), con los métodos del propio servicio. */
    protected function esperado(ConteoServicio $s, Conteo $c): int
    {
        $b = $this->b;

        return (int) (fn () => $this->saldo($b->BODE_ID, $c->UBIC_ID, $c->COCI_SKU, (string) $c->COCI_LOTE) + $this->comprometidoLinea($b, $c))->call($s);
    }

    protected function reubicar(): string
    {
        $t = app(TareasPisoServicio::class);
        $res = DB::table('IDG_STOCK as s')->join('IDG_UBICACIONES as u', 'u.UBIC_ID', '=', 's.UBIC_ID')->where('s.BODE_ID', $this->b->BODE_ID)
            ->where('u.UBIC_TIPO', 'reserva')->where('s.STOC_CANTIDAD', '>', 24)->select('u.UBIC_CODIGO', 's.STOC_SKU')->limit(3)->get();
        $n = 0;
        foreach ($res->values() as $i => $r) {
            $x = $this->en(now()->subMinutes(mt_rand(15, 60)), fn () => $this->intentar(fn () => $t->reportar($this->b, $r->UBIC_CODIGO, $r->STOC_SKU, 12, null, 'Cajas sueltas en la reserva', $this->actor('contador'))));
            if (! $x) {
                continue;
            }
            $n++;
            if ($i === 0) {
                $this->en(now()->subMinutes(mt_rand(2, 9)), fn () => $this->intentar(fn () => $t->hacer($x, null, null, null, $this->actor('montacarga'))));
            }
        }

        return "{$n} productos fuera de su lugar reportados (1 ya llevado)";
    }

    // ════════════════════════════════ VIVO ════════════════════════════════

    protected function vivo(): int
    {
        $cada = max(3, (int) $this->option('cada'));
        $this->segPaso = $cada * max(0.1, (float) $this->option('velocidad'));
        Cache::forget(self::PARAR);
        $this->cargarApoyo();
        $armadores = Personal::with('tercero')->where('BODE_ID', $this->b->BODE_ID)->where('PERS_ROL', 'armador')->where('PERS_ACTIVO', true)->get()
            ->filter(fn ($p) => (int) $p->cedula > self::CEDULA && (int) $p->cedula < self::CEDULA + 50)->values();
        $this->info("Simulación en vivo cada {$cada} s (velocidad ×{$this->option('velocidad')}) con {$armadores->count()} armadores simulados. Para detener: php artisan indega:simular parar");
        mt_srand();
        while (! Cache::pull(self::PARAR)) {
            if (! $this->b->fresh()->BODE_JORNADAACTIVA || $this->b->fresh()->BODE_JORNADAPAUSA) {
                $this->log('La jornada no está activa (o está en pausa): espero.');
                sleep($cada);

                continue;
            }
            foreach ($armadores as $a) {
                $this->pasoArmador($a);
            }
            $this->pasoApoyo();
            Auth::logout();
            sleep($cada);
        }
        $this->info('Simulación en vivo detenida.');

        return self::SUCCESS;
    }

    protected function pasoArmador(Personal $a): void
    {
        $s = app(MarbetesServicio::class);
        $m = Marbete::where('PERS_ID', $a->PERS_ID)->where('MARB_ESTADO', 'active')->first();
        try {
            if (! $m) {
                if (mt_rand(1, 3) > 1 && ($nuevo = $this->tomar($a))) {
                    $this->log($a->nombre.' toma '.$nuevo->MARB_CODIGO);
                }

                return;
            }
            if ($m->MARB_PAUSADOAT) {
                if (mt_rand(1, 3) === 1) {
                    $s->reanudar($m);
                    $this->log($a->nombre.' vuelve de su pausa');
                }

                return;
            }
            if (mt_rand(1, 100) <= 2) {
                $r = $s->pausar($m, collect($this->b->motivosPausa())->random()['id'] ?? null);
                if ($r['ok'] ?? false) {
                    $this->log($a->nombre.' hace una pausa');

                    return;
                }
            }
            $lineas = $m->productos()->get();
            $pend = $lineas->where('MAPR_ESTADO', 'pending')->values();
            if ($pend->isEmpty()) {
                if ($lineas->every->cerrado()) {
                    $r = $s->terminar($m->fresh());
                    $this->log($a->nombre.' termina '.$m->MARB_CODIGO.(($r['ok'] ?? false) ? '' : ' ✗ '.($r['motivo'] ?? '')));
                }

                return;
            }
            // Ritmo real: el tiempo esperado del marbete (según su familia) repartido entre sus líneas.
            $min = TiempoEsperadoServicio::deBodega($this->b)->minutos((int) $lineas->sum('MAPR_CANTIDAD'), $m->familia?->FAMI_CODIGO) ?? 20;
            $segLinea = max(5, $min * 60 / max(1, $lineas->count()));
            if (mt_rand() / mt_getrandmax() > $this->segPaso / $segLinea) {
                return; // este paso no alcanzó para una línea entera
            }
            $p = $pend->first();
            if (mt_rand(1, 100) <= 2) {
                $s->marcarProducto($p, 'incident', 'Faltante: '.mt_rand(1, 3).' caja(s)');
                $this->log($a->nombre.' reporta una incidencia en '.$m->MARB_CODIGO);
            } else {
                $s->marcarProducto($p, 'completed');
            }
        } catch (\Throwable $e) {
            $this->log('⚠ '.$a->nombre.': '.$e->getMessage());
        }
    }

    /** Lo que hacen supervisor, patinador, auditor, contador, montacarguista y retornos en cada paso. */
    protected function pasoApoyo(): void
    {
        $acciones = [
            // Supervisor: resuelve incidencias abiertas.
            function () {
                $p = MarbeteProducto::where('MAPR_ESTADO', 'incident')->whereNull('MAPR_INCIDENCIARESUELTAAT')
                    ->whereIn('MARB_ID', Marbete::where('BODE_ID', $this->b->BODE_ID)->delTurno()->pluck('MARB_ID'))->first();
                if ($p && mt_rand(1, 3) === 1) {
                    app(MarbetesServicio::class)->resolverIncidencia($p, 'Se completó desde la reserva', $this->actor('supervisor'));
                    $this->log('Supervisor resuelve una incidencia');
                }
            },
            // Patinador: recoge familias en verde.
            function () {
                foreach ($this->b->familias()->get() as $f) {
                    if ((app(ApoyoServicio::class)->recoger($f, $this->apoyo['patinador'], $this->actor('patinador'))['ok'] ?? false)) {
                        $this->log('Patinador recoge la familia '.$f->FAMI_CODIGO);

                        return;
                    }
                }
            },
            // Auditor: audita un pallet de la muestra.
            function () {
                $m = Marbete::where('BODE_ID', $this->b->BODE_ID)->delTurno()->where('MARB_ESTADO', 'completed')->where('MARB_AUDITAR', true)
                    ->whereNotIn('MARB_ID', Auditoria::pluck('MARB_ID'))->orderBy('MARB_FINAT')->first();
                if ($m && mt_rand(1, 2) === 1) {
                    $err = mt_rand(1, 100) <= 8 ? [['tipo' => 'mal_estibado', 'nota' => 'Estiba inclinada']] : [];
                    $a = app(AuditoriaServicio::class)->registrar($m, $err, null, $this->apoyo['auditor'], $this->actor('auditor'));
                    $this->log('Auditor revisa '.$m->MARB_CODIGO.($err ? ': con error (el supervisor lo corrige)' : ': bien'));
                    if ($err) {
                        app(AuditoriaServicio::class)->corregir($a, $this->actor('supervisor'));
                    }
                }
            },
            fn () => $this->pasoMuelle(),
            // Contador: cuenta una línea pendiente.
            function () {
                $c = Conteo::where('BODE_ID', $this->b->BODE_ID)->whereIn('COCI_ESTADO', ['pendiente', 'recontar'])->orderBy('COCI_ID')->first();
                if ($c && mt_rand(1, 3) === 1) {
                    $q = $c->COCI_ESTADO === 'recontar' ? $this->actor('supervisor') : $this->actor('contador');
                    $r = app(ConteoServicio::class)->contar($c, max(0, $this->esperado(app(ConteoServicio::class), $c) + (mt_rand(1, 6) === 1 ? -1 : 0)), null, $q);
                    $this->log('Contador cuenta '.$c->COCI_SKU.' en '.$c->COCI_UBICACION.': '.$r['estado']);
                }
            },
            // Montacarguista: lleva una tarea de reubicar o reabastece.
            function () {
                $t = TareaPiso::where('BODE_ID', $this->b->BODE_ID)->where('TAPI_ESTADO', 'pendiente')->first();
                if ($t && mt_rand(1, 3) === 1) {
                    app(TareasPisoServicio::class)->hacer($t, null, null, null, $this->actor('montacarga'));
                    $this->log('Montacarguista lleva '.$t->TAPI_SKU.' de '.$t->TAPI_DESDE.' a '.$t->TAPI_HACIA);

                    return;
                }
                $r = ReabastoTarea::where('BODE_ID', $this->b->BODE_ID)->where('RETA_ESTADO', 'pendiente')->orderByRaw("\"RETA_PRIORIDAD\" = 'urgente' desc")->first();
                if ($r && mt_rand(1, 3) === 1) {
                    $x = app(ReabastecimientoServicio::class)->completar($r, null, null, null, $this->actor('montacarga'));
                    $this->log('Montacarguista reabastece '.$r->RETA_SKU.' en '.$r->RETA_HACIA.' ('.$x['cantidad'].')');
                } elseif (mt_rand(1, 12) === 1) {
                    app(ReabastecimientoServicio::class)->generar($this->b, true, $this->actor('montacarga'));
                }
            },
            // Retornos: clasifica lo que volvió.
            function () {
                $d = Devolucion::where('BODE_ID', $this->b->BODE_ID)->whereNull('DEVO_CLASIFICACION')->first();
                if ($d && mt_rand(1, 3) === 1) {
                    $clase = $d->DEVO_MOTIVO === 'rechazo' ? 'apto' : 'danado';
                    app(DevolucionesServicio::class)->clasificar($d, $clase, null, $this->actor('retornos'));
                    $this->log('Retornos clasifica '.$d->DEVO_SKU.' como '.$clase);
                }
            },
        ];
        foreach ($acciones as $f) {
            try {
                $f();
            } catch (\Throwable $e) {
                $this->log('⚠ '.$e->getMessage());
            }
        }
    }

    /** Un paso del muelle: se carga un pallet más, se despacha, o llega / pasa a puerta un camión listo. */
    protected function pasoMuelle(): void
    {
        $citas = app(CitasServicio::class);
        $manis = app(ManifiestosServicio::class);
        $q = $this->actor('auditor');
        $m = Manifiesto::where('BODE_ID', $this->b->BODE_ID)->whereIn('MANI_ESTADO', ['generado', 'cargando'])->orderBy('MANI_ID')->first();
        if ($m) {
            $p = $m->pallets()->whereNull('MAPA_CARGADOAT')->first();
            if ($p) {
                $manis->marcarPallet($p, true, $this->actor('patinador'));
                $this->log('Se carga un pallet del manifiesto '.$m->MANI_NUMERO);

                return;
            }
            $manis->firmar($m, 'Conductor', 'S-'.mt_rand(10000, 99999));
            $manis->cerrar($m->fresh(), $q);
            if ($m->CITA_ID && ($cita = Cita::find($m->CITA_ID))) {
                $citas->salida($this->b, $cita, null, $q);
            }
            $this->log('Sale el camión del manifiesto '.$m->MANI_NUMERO);

            return;
        }
        foreach ($this->camionesListos() as $clave) {
            $cita = Cita::where('BODE_ID', $this->b->BODE_ID)->where('CITA_CAMION', $clave)->whereIn('CITA_ESTADO', ['programada', 'confirmada', 'en_patio', 'en_puerta'])->first();
            if (! $cita) {
                continue;
            }
            try {
                if (in_array($cita->CITA_ESTADO, ['programada', 'confirmada'], true)) {
                    [$cita] = $citas->llegada($this->b, $cita->CITA_PLACA, $clave, null, $q);
                    $this->log('Llega el camión '.$cita->CITA_PLACA.' ('.$cita->CITA_ESTADO.')');

                    return;
                }
                if ($cita->CITA_ESTADO === 'en_patio') {
                    $citas->pasarAPuerta($cita, null, $q);
                }
                $mani = $manis->generar($this->b, $clave, [], $q);
                $this->log('Camión '.$cita->CITA_PLACA.' en puerta: manifiesto '.$mani->MANI_NUMERO);

                return;
            } catch (\Throwable $e) {
                continue;
            }
        }
    }

    protected function parar(): int
    {
        Cache::put(self::PARAR, true, now()->addHour());
        $this->info('Listo: la simulación en vivo se detiene en el siguiente paso.');

        return self::SUCCESS;
    }

    // ════════════════════════════════ APOYO ════════════════════════════════

    /** Actor de un cargo; lo deja como usuario autenticado (el kardex guarda quién fue). */
    protected function actor(string $rol): Actor
    {
        $p = $this->apoyo[$rol] ?? null;
        if (! $p) {
            return Actor::sistema();
        }
        if ($p->usuario) {
            Auth::setUser($p->usuario);
        }

        return new Actor($p->usuario?->username, $p->nombre);
    }

    /** Ejecuta $f; si falla lo avisa (sin detener la simulación) y devuelve null. */
    protected function intentar(callable $f): mixed
    {
        try {
            return $f();
        } catch (\Throwable $e) {
            $this->warn('  ⚠ '.$e->getMessage());

            return null;
        }
    }

    /** Ejecuta $f con el reloj de Laravel en $t (now() y las fechas que guardan los servicios quedan en esa hora). */
    protected function en(Carbon $t, callable $f): mixed
    {
        Carbon::setTestNow($t);
        try {
            return $f();
        } finally {
            Carbon::setTestNow();
        }
    }

    protected function paso(string $que, callable $f): void
    {
        try {
            $r = $f();
            $this->line('  ✓ '.$que.($r ? ': '.$r : ''));
        } catch (\Throwable $e) {
            $this->error('  ✗ '.$que.': '.$e->getMessage().' ('.basename($e->getFile()).':'.$e->getLine().')');
        }
    }

    protected function log(string $t): void
    {
        $this->line(now()->format('H:i:s').'  '.$t);
    }

    protected function fallo(string $t): int
    {
        $this->error($t);

        return self::FAILURE;
    }
}
