<?php

namespace App\Modulos\Indega\Backend\Servicios\Muelle;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Cita;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\ManifiestoPallet;
use App\Modulos\Indega\Backend\Modelos\MovimientoEnvase;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Placa;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Despacho\CamionesServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BloqueosServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\TiempoEsperadoServicio;
use App\Nucleo\Backend\Contratos\PlanCargueT2;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Citas de muelle y patio (tablero «Indega completo», piezas 2 y 3).
 *
 * Citas: agenda de puertas por franjas (las puertas son los andenes del Cargue T2). Nunca dos camiones en la
 * misma puerta y franja. Indega sugiere la cita de cada camión con su andén y orden en el Cargue T2 y con el
 * avance esperado de sus marbetes; se confirma con el transportador.
 *
 * Patio: el camión llega (cámara de portería o a mano). Si su puerta está libre y su carga casi lista
 * (cargaListaPct de los marbetes terminados) pasa directo; si no, queda en la fila del patio, ordenada
 * crítico → urgente → hora de cita → hora de llegada. El supervisor lo llama a puerta (ingreso en el Cargue T2).
 * Alerta si lleva más de patioAlertaMin esperando.
 */
class CitasServicio
{
    /** Estados que ocupan la puerta en su franja. */
    const OCUPAN = ['programada', 'confirmada', 'en_patio', 'en_puerta'];

    const ACTIVAS = ['programada', 'confirmada', 'en_patio', 'en_puerta', 'despachado'];

    const ESTADOS = ['programada' => 'Programada', 'confirmada' => 'Confirmada', 'en_patio' => 'En patio', 'en_puerta' => 'En puerta',
        'despachado' => 'Cargado', 'regreso' => 'De regreso', 'cancelada' => 'Cancelada', 'no_llego' => 'No llegó'];

    public function __construct(protected CamionesServicio $camiones) {}

    public static function hoy(): string
    {
        return now()->toDateString();
    }

    /** Puertas: los andenes del Cargue T2 del día (más las que tengan citas guardadas). */
    public function puertas(Bodega $b, ?string $fecha = null): array
    {
        $ctx = ColaT2Servicio::contexto();
        $p = $ctx['plan']['andenes'] ?? [];
        $guardadas = Cita::where('BODE_ID', $b->BODE_ID)->whereDate('CITA_FECHA', $fecha ?? self::hoy())->whereNotNull('CITA_PUERTA')->distinct()->pluck('CITA_PUERTA')->all();

        return array_values(array_unique(array_merge($p, $guardadas)));
    }

    /** ¿Choca con otra cita de la misma puerta? (solapamiento de [inicio, fin)). Pura: se prueba sin base de datos. */
    public static function solapa(int $ini, int $fin, int $otroIni, int $otroFin): bool
    {
        return $ini < $otroFin && $otroIni < $fin;
    }

    public function choque(Bodega $b, string $puerta, Carbon $ini, Carbon $fin, ?int $excepto = null): ?Cita
    {
        return Cita::where('BODE_ID', $b->BODE_ID)->where('CITA_PUERTA', $puerta)->whereIn('CITA_ESTADO', self::OCUPAN)
            ->whereNotNull('CITA_INICIO')->when($excepto, fn ($q) => $q->whereKeyNot($excepto))
            ->where('CITA_INICIO', '<', $fin)->where('CITA_FIN', '>', $ini)->first();
    }

    /**
     * Crea o cambia una cita. $d: fecha, puerta, inicio (HH:MM), fin (HH:MM, opcional = una franja), camion, placa, transportador, nota, estado.
     *
     * Lo que ya se sabe no se vuelve a pedir: una cita nueva de un camión del turno toma de sus marbetes la placa
     * y la ruta, del Cargue T2 la puerta (su andén) y la hora sugerida (primera franja libre cuando su carga esté
     * lista), y de la última visita de esa placa el transportador. Lo que llegue escrito manda sobre lo sugerido.
     */
    public function guardar(Bodega $b, array $d, ?Cita $c = null, ?Actor $actor = null): Cita
    {
        $actor ??= Actor::actual();
        $vacio = fn ($k) => trim((string) ($d[$k] ?? '')) === '';
        if (! $c && ! empty($d['camion']) && $vacio('transportador') && ! $vacio('puerta') && ! $vacio('inicio')) {
            // Puerta y hora ya elegidas (p. ej. al aceptar sugerencias): solo falta lo de la última visita.
            $info = $this->infoCamion($b, $d['camion']);
            $d['transportador'] = $this->ultimosDatos($b, [$d['placa'] ?? $info['placa'] ?? null])[Placa::normalizar($d['placa'] ?? $info['placa'] ?? '')]['transportador'] ?? null;
        } elseif (! $c && ! empty($d['camion']) && ($p = $this->propuestas($b)[$d['camion']] ?? null)) {
            if ($vacio('puerta') && $p['puerta']) {
                $d['puerta'] = $p['puerta'];
            }
            if ($vacio('inicio') && $p['inicio'] && ($d['puerta'] ?? null) === $p['puerta']) {
                [$d['inicio'], $d['fin']] = [$p['inicio'], $vacio('fin') ? $p['fin'] : $d['fin']];
            }
            if ($vacio('transportador') && $p['transportador']) {
                $d['transportador'] = $p['transportador'];
            }
        }
        $fecha = $d['fecha'] ?? self::hoy();
        $franja = (int) ConfiguracionServicio::param($b, 'citaFranjaMin') ?: 30;
        $ini = ! empty($d['inicio']) ? Carbon::parse($fecha.' '.$d['inicio']) : null;
        $fin = $ini ? (! empty($d['fin']) ? Carbon::parse($fecha.' '.$d['fin']) : $ini->copy()->addMinutes($franja)) : null;
        if ($ini && $fin->lte($ini)) {
            $fin->addDay();
        }
        $puerta = trim((string) ($d['puerta'] ?? '')) ?: null;
        if ($puerta && $ini && ($otra = $this->choque($b, $puerta, $ini, $fin, $c?->CITA_ID))) {
            throw new \DomainException("La puerta {$puerta} ya está ocupada de ".$otra->CITA_INICIO->format('H:i').' a '.$otra->CITA_FIN->format('H:i').' por '.($otra->CITA_ETIQUETA ?: 'otro camión').'.');
        }
        $clave = $d['camion'] ?? $c?->CITA_CAMION;
        $info = $clave ? $this->infoCamion($b, $clave) : null;
        $datos = [
            'BODE_ID' => $b->BODE_ID, 'CITA_FECHA' => $fecha, 'CITA_PUERTA' => $puerta, 'CITA_INICIO' => $ini, 'CITA_FIN' => $fin,
            'CITA_CAMION' => $clave, 'CITA_ETIQUETA' => $info['etiqueta'] ?? ($d['etiqueta'] ?? $c?->CITA_ETIQUETA ?? ($clave ? T2::etiquetaCamion($clave) : null)),
            'CITA_RUTA' => $info['ruta'] ?? $c?->CITA_RUTA, 'CITA_PLACA' => Placa::oNula($d['placa'] ?? null) ?? Placa::oNula($info['placa'] ?? $c?->CITA_PLACA),
            'CITA_TRANSPORTADOR' => $d['transportador'] ?? $c?->CITA_TRANSPORTADOR, 'CITA_NOTA' => $d['nota'] ?? $c?->CITA_NOTA,
        ];
        if (isset($d['estado']) && in_array($d['estado'], ['programada', 'confirmada', 'cancelada', 'no_llego'], true)) {
            $datos['CITA_ESTADO'] = $d['estado'];
        }
        $c ? $c->fill($datos)->save() : $c = Cita::create($datos + ['CITA_ESTADO' => $datos['CITA_ESTADO'] ?? 'programada']);
        BitacoraServicio::registrar($b->BODE_ID, 'cita', "{$actor->nombre}: cita de {$c->CITA_ETIQUETA}".($puerta ? " en {$puerta}" : '').($ini ? ' a las '.$ini->format('H:i') : '').' ('.self::ESTADOS[$c->CITA_ESTADO].')', [], $actor);
        TiempoReal::avisar($b->BODE_ID, 'cita', ['id' => $c->CITA_ID]);

        return $c;
    }

    protected function infoCamion(Bodega $b, string $clave): ?array
    {
        $ms = $this->camiones->marbetesDe($b, $clave);

        return $ms->isNotEmpty() ? $this->camiones->resumen($clave, $ms) : null;
    }

    /**
     * Sugerencias de cita para los camiones del turno que no la tienen: su puerta es el andén de su ruta en el
     * Cargue T2; dentro de cada puerta van en el orden del T2 (los críticos y urgentes primero), cada uno en la
     * primera franja libre que no sea antes de que su carga esté lista (trabajo restante ÷ armadores en sus familias).
     */
    public function sugerir(Bodega $b, ?array $lista = null): array
    {
        $fecha = self::hoy();
        $franja = (int) ConfiguracionServicio::param($b, 'citaFranjaMin') ?: 30;
        $conCita = Cita::where('BODE_ID', $b->BODE_ID)->whereDate('CITA_FECHA', $fecha)->whereIn('CITA_ESTADO', self::ACTIVAS)->pluck('CITA_CAMION')->filter()->flip();
        $ocupadas = Cita::where('BODE_ID', $b->BODE_ID)->whereDate('CITA_FECHA', $fecha)->whereIn('CITA_ESTADO', self::OCUPAN)->whereNotNull('CITA_INICIO')
            ->get(['CITA_PUERTA', 'CITA_INICIO', 'CITA_FIN'])->groupBy('CITA_PUERTA')
            ->map(fn ($g) => $g->map(fn ($c) => [$c->CITA_INICIO->getTimestamp(), $c->CITA_FIN->getTimestamp()])->all())->all();
        $regla = TiempoEsperadoServicio::deBodega($b);
        $gente = max(1, $b->personal()->where('PERS_ACTIVO', true)->where(fn ($q) => $q->whereNull('PERS_ROL')->orWhere('PERS_ROL', 'armador'))->count());
        $base = now();
        $origen = now()->startOfHour()->getTimestamp();   // las franjas se alinean a la hora en punto
        $porMarbetes = $this->camiones->marbetesPorCamion($b);

        $out = [];
        foreach ($lista ?? $this->camiones->lista($b) as $cam) {
            if (isset($conCita[$cam['clave']]) || ! $cam['puerta']) {
                continue;
            }
            $restante = $porMarbetes[$cam['clave']]->whereIn('MARB_ESTADO', ['pending', 'active'])
                ->sum(fn ($m) => $regla->minutosDe((int) $m->MARB_TOTALUNIDADES, $m->familia?->FAMI_CODIGO, $m->MARB_KITTIPO, $m->MARB_KITS) ?? 15);
            $listo = $base->copy()->addMinutes((int) ceil($restante / $gente));
            $ini = self::primeraFranjaLibre($ocupadas[$cam['puerta']] ?? [], max($base->getTimestamp(), $listo->getTimestamp()), $franja * 60, $origen);
            $ocupadas[$cam['puerta']][] = [$ini, $ini + $franja * 60];
            $out[] = $cam + ['sugerida' => ['puerta' => $cam['puerta'], 'inicio' => Carbon::createFromTimestamp($ini)->format('H:i'),
                'fin' => Carbon::createFromTimestamp($ini + $franja * 60)->format('H:i'), 'listaEstimada' => $listo->format('H:i'), 'restanteMin' => (int) round($restante)]];
        }

        return $out;
    }

    /**
     * Lo que se llena solo al programar la cita de cada camión del turno que aún no la tiene, con su origen para
     * mostrarlo: placa y rutas (del marbete), puerta y hora (del Cargue T2 y del avance de sus marbetes) y
     * transportador (de la última visita de esa placa). Clave del camión → propuesta.
     */
    public function propuestas(Bodega $b, ?array $lista = null): array
    {
        $lista ??= $this->camiones->lista($b);
        $sug = collect($this->sugerir($b, $lista))->keyBy('clave');
        $previos = $this->ultimosDatos($b, array_column($lista, 'placa'));
        $out = [];
        foreach ($lista as $cam) {
            if (! empty($cam['cita']) && in_array($cam['cita']['estado'], self::ACTIVAS, true)) {
                continue;
            }
            $s = $sug[$cam['clave']]['sugerida'] ?? null;
            $prev = $previos[$cam['placa'] ?? ''] ?? [];
            $out[$cam['clave']] = [
                'placa' => $cam['placa'], 'rutas' => $cam['rutas'] ?? [], 'marbetes' => $cam['marbetes'], 'unidades' => $cam['unidades'], 'avancePct' => $cam['avancePct'],
                'puerta' => $s['puerta'] ?? $cam['puerta'], 'puertaDe' => ($s['puerta'] ?? $cam['puerta']) ? ($cam['t2'] ? 't2' : 'cita') : null,
                'inicio' => $s['inicio'] ?? null, 'fin' => $s['fin'] ?? null, 'listaEstimada' => $s['listaEstimada'] ?? null,
                'transportador' => $prev['transportador'] ?? null,
            ];
        }

        return $out;
    }

    /**
     * Lo último que se escribió de cada placa en visitas y manifiestos anteriores (transportador y conductor),
     * para no volver a digitarlo. Placa normalizada → ['transportador', 'conductor'].
     */
    public function ultimosDatos(Bodega $b, array $placas): array
    {
        $placas = array_values(array_unique(array_filter(array_map(fn ($p) => Placa::oNula($p), $placas))));
        if (! $placas) {
            return [];
        }
        $out = [];
        Cita::where('BODE_ID', $b->BODE_ID)->whereIn('CITA_PLACA', $placas)->whereNotNull('CITA_TRANSPORTADOR')->where('CITA_TRANSPORTADOR', '!=', '')
            ->orderByDesc('CITA_ID')->get(['CITA_PLACA', 'CITA_TRANSPORTADOR'])->each(function ($c) use (&$out) {
                $out[$c->CITA_PLACA]['transportador'] ??= $c->CITA_TRANSPORTADOR;
            });
        Manifiesto::where('BODE_ID', $b->BODE_ID)->whereIn('MANI_PLACA', $placas)->whereNotNull('MANI_CONDUCTOR')->orderByDesc('MANI_ID')
            ->get(['MANI_PLACA', 'MANI_CONDUCTOR'])->each(function ($m) use (&$out) {
                $out[$m->MANI_PLACA]['conductor'] ??= $m->MANI_CONDUCTOR;
            });

        return $out;
    }

    /** Primera franja (alineada a $paso desde $origen) que empieza en $desde o después y no choca con $ocupadas [[ini, fin]] (segundos). */
    public static function primeraFranjaLibre(array $ocupadas, int $desde, int $paso, int $origen): int
    {
        $t = $origen + (int) ceil(max(0, $desde - $origen) / $paso) * $paso;
        for ($i = 0; $i < 200; $i++, $t += $paso) {
            $libre = true;
            foreach ($ocupadas as [$a, $z]) {
                if (self::solapa($t, $t + $paso, $a, $z)) {
                    $libre = false;
                    break;
                }
            }
            if ($libre) {
                return $t;
            }
        }

        return $t;
    }

    /** Agenda del día: puertas, citas y sugerencias. */
    public function agenda(Bodega $b, ?string $fecha = null): array
    {
        $fecha ??= self::hoy();
        $lista = $this->camiones->lista($b);

        return [
            'fecha' => $fecha,
            'franjaMin' => (int) ConfiguracionServicio::param($b, 'citaFranjaMin'),
            'toleranciaMin' => (int) ConfiguracionServicio::param($b, 'citaToleranciaMin'),
            'puertas' => $this->puertas($b, $fecha),
            'citas' => Cita::where('BODE_ID', $b->BODE_ID)->whereDate('CITA_FECHA', $fecha)->orderByRaw('"CITA_INICIO" IS NULL')->orderBy('CITA_INICIO')->orderBy('CITA_LLEGADAAT')
                ->get()->map(fn ($c) => $this->vista($c))->all(),
            'camiones' => $lista,
            'propuestas' => $fecha === self::hoy() ? $this->propuestas($b, $lista) : [],
            // Placas conocidas (marbetes del turno y citas del día) para escribirlas sin errores en la llegada a mano.
            'placas' => $this->placasConocidas($b, $lista),
        ];
    }

    /** Placas del turno (marbetes) y de las citas abiertas, con el camión al que pertenecen. */
    public function placasConocidas(Bodega $b, ?array $lista = null): array
    {
        $out = [];
        foreach ($lista ?? $this->camiones->lista($b) as $c) {
            if ($c['placa']) {
                $out[$c['placa']] = $c['etiqueta'];
            }
        }
        Cita::where('BODE_ID', $b->BODE_ID)->whereIn('CITA_ESTADO', self::ACTIVAS)->whereNotNull('CITA_PLACA')
            ->whereDate('CITA_FECHA', '>=', now()->subDay()->toDateString())->get(['CITA_PLACA', 'CITA_ETIQUETA'])
            ->each(function ($c) use (&$out) {
                $out[$c->CITA_PLACA] ??= $c->CITA_ETIQUETA;
            });
        ksort($out);

        return array_map(fn ($p, $e) => ['placa' => $p, 'etiqueta' => $e], array_keys($out), $out);
    }

    public function vista(Cita $c): array
    {
        $ahora = now();
        $esperaMin = $c->CITA_ESTADO === 'en_patio' && $c->CITA_LLEGADAAT ? (int) $c->CITA_LLEGADAAT->diffInMinutes($ahora) : null;
        $tol = null;
        if ($c->CITA_INICIO && $c->CITA_LLEGADAAT) {
            $tol = (int) round(($c->CITA_LLEGADAAT->getTimestamp() - $c->CITA_INICIO->getTimestamp()) / 60);
        }

        return [
            'id' => $c->CITA_ID, 'fecha' => $c->CITA_FECHA?->toDateString(), 'puerta' => $c->CITA_PUERTA,
            'inicio' => $c->CITA_INICIO?->format('H:i'), 'fin' => $c->CITA_FIN?->format('H:i'), 'inicioMs' => $c->ms('CITA_INICIO'),
            'camion' => $c->CITA_CAMION, 'etiqueta' => $c->CITA_ETIQUETA, 'ruta' => $c->CITA_RUTA, 'placa' => $c->CITA_PLACA,
            'transportador' => $c->CITA_TRANSPORTADOR, 'estado' => $c->CITA_ESTADO, 'estadoTexto' => self::ESTADOS[$c->CITA_ESTADO] ?? $c->CITA_ESTADO,
            'sinCita' => (bool) $c->CITA_SINCITA, 'llegadaAt' => $c->ms('CITA_LLEGADAAT'), 'puertaAt' => $c->ms('CITA_PUERTAAT'),
            'salidaAt' => $c->ms('CITA_SALIDAAT'), 'regresoAt' => $c->ms('CITA_REGRESOAT'), 'nota' => $c->CITA_NOTA,
            'esperaMin' => $esperaMin, 'desfaseMin' => $tol,
            'bloqueo' => BloqueosServicio::vista(BloqueosServicio::camionBloqueado((int) $c->BODE_ID, $c->CITA_CAMION)),
        ];
    }

    // ─── Patio ────────────────────────────────────────────────────────────

    /**
     * Llegada de un camión (cámara o a mano). Busca su cita del día por placa (o por camión); si no tiene,
     * crea la visita «sin cita». Pasa directo a puerta si está libre y la carga casi lista.
     * Devuelve [Cita, 'directo'|'patio'|'regreso', sinCita(bool)].
     */
    public function llegada(Bodega $b, ?string $placa, ?string $clave = null, ?Carbon $cuando = null, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        $cuando ??= now();
        $placa = Placa::oNula($placa);
        $clave ??= $placa ? $this->camiones->clavePorPlaca($b, $placa) : null;
        $q = Cita::where('BODE_ID', $b->BODE_ID)->whereDate('CITA_FECHA', '>=', $cuando->copy()->subDay()->toDateString());

        // ¿Vuelve de ruta? (salió hoy y no ha regresado)
        $salida = (clone $q)->where('CITA_ESTADO', 'despachado')->whereNotNull('CITA_SALIDAAT')->whereNull('CITA_REGRESOAT')
            ->where(fn ($w) => $w->when($placa, fn ($x) => $x->where('CITA_PLACA', $placa))->when($clave, fn ($x) => $x->orWhere('CITA_CAMION', $clave)))->latest('CITA_SALIDAAT')->first();
        if ($salida && ($placa || $clave)) {
            $salida->fill(['CITA_ESTADO' => 'regreso', 'CITA_REGRESOAT' => $cuando])->save();
            BitacoraServicio::registrar($b->BODE_ID, 'patio', "{$salida->CITA_ETIQUETA} volvió de ruta".($placa ? " ({$placa})" : ''), [], $actor);
            TiempoReal::avisar($b->BODE_ID, 'patio', ['id' => $salida->CITA_ID]);

            return [$salida, 'regreso', false];
        }

        $c = (clone $q)->whereIn('CITA_ESTADO', ['programada', 'confirmada'])
            ->where(fn ($w) => $w->when($placa, fn ($x) => $x->where('CITA_PLACA', $placa))->when($clave, fn ($x) => $x->orWhere('CITA_CAMION', $clave)))
            ->orderBy('CITA_INICIO')->first();
        $sinCita = false;
        if (! $c && ! $placa && ! $clave) {
            throw new \DomainException('Falta la placa o el camión.');
        }
        if (! $c) {
            $info = $clave ? $this->infoCamion($b, $clave) : null;
            $c = Cita::create(['BODE_ID' => $b->BODE_ID, 'CITA_FECHA' => $cuando->toDateString(), 'CITA_CAMION' => $clave,
                'CITA_ETIQUETA' => $info['etiqueta'] ?? ($clave ? T2::etiquetaCamion($clave) : 'Placa '.$placa), 'CITA_RUTA' => $info['ruta'] ?? null,
                'CITA_PUERTA' => $info['puerta'] ?? null, 'CITA_PLACA' => $placa ?? ($info['placa'] ?? null), 'CITA_ESTADO' => 'programada', 'CITA_SINCITA' => true]);
            $sinCita = true;
        }
        $c->fill(['CITA_LLEGADAAT' => $cuando, 'CITA_ESTADO' => 'en_patio', 'CITA_PLACA' => $c->CITA_PLACA ?: $placa])->save();

        $directo = false;
        if ($c->CITA_PUERTA && $this->puertaLibre($b, $c->CITA_PUERTA, $c->CITA_ID) && $this->cargaLista($b, $c)) {
            $this->pasarAPuerta($c, null, $actor, 'directo');
            $directo = true;
        } else {
            BitacoraServicio::registrar($b->BODE_ID, 'patio', "{$c->CITA_ETIQUETA} llegó y quedó en patio".($sinCita ? ' (sin cita)' : ''), [], $actor);
        }
        TiempoReal::avisar($b->BODE_ID, 'patio', ['id' => $c->CITA_ID]);

        return [$c->fresh(), $directo ? 'directo' : 'patio', $sinCita];
    }

    /** Mensaje de una llegada: qué camión se identificó con la placa, su puerta y su cita (para no tener que buscarlo). */
    public static function mensajeLlegada(Cita $c, string $como, bool $sinCita = false): string
    {
        $quien = trim(($c->CITA_PLACA ? $c->CITA_PLACA.' = ' : '').($c->CITA_ETIQUETA ?? ''));
        $de = ($c->CITA_PUERTA ? ' · puerta '.$c->CITA_PUERTA : '').($c->CITA_INICIO ? ' · cita '.$c->CITA_INICIO->format('H:i') : '');

        return match ($como) {
            'directo' => "{$quien}: pasó directo a puerta{$de}.",
            'regreso' => "{$quien}: regreso de ruta registrado.",
            default => "{$quien}: quedó en la fila del patio{$de}".($sinCita ? ' (llegó sin cita)' : '').'.',
        };
    }

    public function puertaLibre(Bodega $b, string $puerta, ?int $excepto = null): bool
    {
        return ! Cita::where('BODE_ID', $b->BODE_ID)->where('CITA_PUERTA', $puerta)->where('CITA_ESTADO', 'en_puerta')
            ->when($excepto, fn ($q) => $q->whereKeyNot($excepto))->exists();
    }

    /** «Carga casi lista»: % de marbetes terminados del camión ≥ cargaListaPct. */
    public function cargaLista(Bodega $b, Cita $c): bool
    {
        if (! $c->CITA_CAMION) {
            return false;
        }
        $info = $this->infoCamion($b, $c->CITA_CAMION);

        return $info && $info['avancePct'] >= (int) ConfiguracionServicio::param($b, 'cargaListaPct');
    }

    /** El supervisor llama el camión a puerta: queda «en puerta» y su ruta con ingreso en el Cargue T2. */
    public function pasarAPuerta(Cita $c, ?string $puerta = null, ?Actor $actor = null, string $como = 'llamado'): ?string
    {
        $actor ??= Actor::actual();
        $b = Bodega::findOrFail($c->BODE_ID);
        // La puerta es la de la cita; si no tiene, el andén de su ruta en el Cargue T2.
        $puerta = trim((string) $puerta) ?: $c->CITA_PUERTA ?: ($c->CITA_CAMION ? ($this->infoCamion($b, $c->CITA_CAMION)['puerta'] ?? null) : null);
        if (! $puerta) {
            throw new \DomainException('Elige la puerta.');
        }
        if (! $this->puertaLibre($b, $puerta, $c->CITA_ID)) {
            throw new \DomainException("La puerta {$puerta} está ocupada por otro camión.");
        }
        $c->fill(['CITA_PUERTA' => $puerta, 'CITA_ESTADO' => 'en_puerta', 'CITA_PUERTAAT' => now(), 'CITA_LLEGADAAT' => $c->CITA_LLEGADAAT ?? now()])->save();
        $aviso = $this->marcarT2($c, true);
        BitacoraServicio::registrar($b->BODE_ID, 'patio', "{$c->CITA_ETIQUETA} pasó a la puerta {$puerta}".($como === 'directo' ? ' (directo al llegar)' : " (llamado por {$actor->nombre})"), [], $actor);
        TiempoReal::avisar($b->BODE_ID, 'patio', ['id' => $c->CITA_ID]);

        return $aviso;
    }

    /** Marca ingreso (o salida) de la ruta del camión en el Cargue T2. Devuelve el aviso si no se pudo. */
    public function marcarT2(Cita|Manifiesto $x, bool $ingreso): ?string
    {
        if (! app()->bound(PlanCargueT2::class)) {
            return null;
        }
        $clave = $x instanceof Cita ? $x->CITA_CAMION : $x->MANI_CAMION;
        $b = Bodega::find($x->BODE_ID);
        $m = $clave && $b ? $this->camiones->marbetesDe($b, $clave)->first() : null;
        $r = $m ? CamionesServicio::rutaT2($m) : null;
        if (! $r) {
            return 'La ruta de este camión no está en el Cargue T2 de hoy.';
        }
        $ahora = (int) now()->getTimestampMs();
        $aviso = app(PlanCargueT2::class)->marcarRuta($r['codigo'], $ingreso ? $ahora : null, $ingreso ? null : $ahora);
        ColaT2Servicio::olvidar();

        return $aviso;
    }

    /** Fila del patio: crítico → urgente → hora de cita → hora de llegada. */
    public function fila(Bodega $b): Collection
    {
        $alerta = (int) ConfiguracionServicio::param($b, 'patioAlertaMin');
        $prio = ColaT2Servicio::prioridades($b->BODE_ID);

        return Cita::where('BODE_ID', $b->BODE_ID)->where('CITA_ESTADO', 'en_patio')->get()
            ->map(function ($c) use ($prio, $alerta, $b) {
                $p = $prio[$c->CITA_CAMION ?? ''] ?? null;
                $v = $this->vista($c);
                $info = $c->CITA_CAMION ? $this->infoCamion($b, $c->CITA_CAMION) : null;

                return $v + ['prioridad' => $p ? ['nivel' => $p['nivel'], 'label' => T2::NIVELES[$p['nivel']]['label'] ?? $p['nivel'], 'color' => T2::NIVELES[$p['nivel']]['color'] ?? null] : null,
                    '_orden' => $p ? (T2::NIVELES[$p['nivel']]['orden'] ?? 9) : 9, 'alerta' => $v['esperaMin'] !== null && $v['esperaMin'] > $alerta,
                    'avancePct' => $info['avancePct'] ?? null, 'puertaLibre' => $c->CITA_PUERTA ? $this->puertaLibre($b, $c->CITA_PUERTA, $c->CITA_ID) : null,
                    // Puerta a la que se llama: la de la cita o, si no tiene, el andén T2 de su ruta.
                    'puertaSugerida' => $c->CITA_PUERTA ?: ($info['puerta'] ?? null), 'puertaDe' => $c->CITA_PUERTA ? 'cita' : (($info['puerta'] ?? null) ? 't2' : null)];
            })
            ->sort(fn ($x, $y) => ($x['_orden'] <=> $y['_orden']) ?: (($x['inicioMs'] ?? PHP_INT_MAX) <=> ($y['inicioMs'] ?? PHP_INT_MAX)) ?: ($x['llegadaAt'] <=> $y['llegadaAt']))
            ->values();
    }

    /** Camiones en puerta ahora (para el cargue con manifiesto). */
    public function enPuerta(Bodega $b): Collection
    {
        return Cita::where('BODE_ID', $b->BODE_ID)->where('CITA_ESTADO', 'en_puerta')->orderBy('CITA_PUERTAAT')->get()->map(fn ($c) => $this->vista($c));
    }

    /**
     * Salida del camión (cámara o a mano). Devuelve los avisos que debe atender una persona: camión bloqueado,
     * sin manifiesto cerrado. La salida se registra igual (la cámara solo informa lo que pasó).
     */
    public function salida(Bodega $b, Cita $c, ?Carbon $cuando = null, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        $avisos = [];
        if ($bl = BloqueosServicio::camionBloqueado($b->BODE_ID, $c->CITA_CAMION)) {
            $avisos[] = "{$c->CITA_ETIQUETA} está BLOQUEADO ({$bl->BLOQ_MOTIVO}) y salió.";
        }
        $mani = $c->CITA_CAMION ? Manifiesto::where('BODE_ID', $b->BODE_ID)->where('MANI_CAMION', $c->CITA_CAMION)->where('MANI_ESTADO', '!=', 'anulado')
            ->where('MANI_FECHACREADO', '>=', now()->subDay())->latest('MANI_ID')->first() : null;
        if (! $mani || $mani->MANI_ESTADO !== 'cerrado') {
            $avisos[] = "{$c->CITA_ETIQUETA} salió sin manifiesto cerrado.";
        }
        $c->fill(['CITA_ESTADO' => 'despachado', 'CITA_SALIDAAT' => $cuando ?? now()])->save();
        BitacoraServicio::registrar($b->BODE_ID, 'patio', "{$c->CITA_ETIQUETA} salió de la bodega".($avisos ? ' · '.implode(' ', $avisos) : ''), [], $actor);
        TiempoReal::avisar($b->BODE_ID, 'patio', ['id' => $c->CITA_ID]);

        return $avisos;
    }

    /** Visita abierta (en patio, en puerta o cargada sin salida) de una placa: por la placa de la cita o por el camión de sus marbetes. */
    public function visitaAbierta(Bodega $b, ?string $placa): ?Cita
    {
        $placa = Placa::oNula($placa);
        $clave = $placa ? $this->camiones->clavePorPlaca($b, $placa) : null;
        if (! $placa && ! $clave) {
            return null;
        }

        return Cita::where('BODE_ID', $b->BODE_ID)->whereIn('CITA_ESTADO', ['en_puerta', 'en_patio', 'despachado'])->whereNull('CITA_SALIDAAT')
            ->where(fn ($w) => $w->when($placa, fn ($x) => $x->where('CITA_PLACA', $placa))->when($clave, fn ($x) => $x->orWhere('CITA_CAMION', $clave)))
            ->latest('CITA_LLEGADAAT')->first();
    }

    // ─── Regreso de ruta ──────────────────────────────────────────────────

    /**
     * Camiones que volvieron de ruta (últimas $horas), con lo que ya se sabe de su viaje para no volver a
     * digitarlo en devoluciones y envases: ruta, camión, placa, manifiesto y clientes (los del manifiesto).
     */
    public function regresos(Bodega $b, int $horas = 48): array
    {
        return Cita::where('BODE_ID', $b->BODE_ID)->where('CITA_ESTADO', 'regreso')->where('CITA_REGRESOAT', '>=', now()->subHours($horas))
            ->orderByDesc('CITA_REGRESOAT')->get()->map(fn ($c) => $this->vista($c) + $this->viaje($b, $c))->all();
    }

    /**
     * El viaje de un regreso, por la cita o por la placa (normalizada): cita, ruta, camión, manifiesto y clientes.
     * null si no se encuentra. Lo usan las devoluciones y los envases para completar lo que no se escribió.
     */
    public function regreso(Bodega $b, ?int $citaId = null, ?string $placa = null): ?array
    {
        $c = $citaId ? Cita::where('BODE_ID', $b->BODE_ID)->find($citaId) : null;
        if (! $c && ($placa = Placa::oNula($placa))) {
            $clave = $this->camiones->clavePorPlaca($b, $placa);
            $c = Cita::where('BODE_ID', $b->BODE_ID)->whereIn('CITA_ESTADO', ['regreso', 'despachado'])->where('CITA_FECHA', '>=', now()->subDays(3)->toDateString())
                ->where(fn ($w) => $w->where('CITA_PLACA', $placa)->when($clave, fn ($x) => $x->orWhere('CITA_CAMION', $clave)))
                ->orderByRaw('"CITA_REGRESOAT" IS NULL')->orderByDesc('CITA_REGRESOAT')->orderByDesc('CITA_SALIDAAT')->first();
        }

        return $c ? ['cita' => $c] + $this->viaje($b, $c) : null;
    }

    /** Ruta, manifiesto y clientes del viaje de una cita. */
    protected function viaje(Bodega $b, Cita $c): array
    {
        $m = Manifiesto::where('BODE_ID', $b->BODE_ID)->where('MANI_ESTADO', '!=', 'anulado')
            ->where(fn ($w) => $w->where('CITA_ID', $c->CITA_ID)->when($c->CITA_CAMION, fn ($x) => $x->orWhere(fn ($y) => $y->where('MANI_CAMION', $c->CITA_CAMION)
                ->where('MANI_FECHACREADO', '>=', ($c->CITA_SALIDAAT ?? $c->CITA_FECHA ?? now())->copy()->subDay()))))
            ->latest('MANI_ID')->first();
        $clientes = $m ? MovimientoEnvase::where('MANI_ID', $m->MANI_ID)->whereNotNull('ENVA_CLIENTE')->distinct()->pluck('ENVA_CLIENTE')
            ->merge(ManifiestoPallet::where('MANI_ID', $m->MANI_ID)->whereNotNull('MAPA_CLIENTE')->distinct()->pluck('MAPA_CLIENTE'))
            ->map(fn ($x) => trim($x))->filter()->unique()->values()->all() : [];

        return [
            'ruta' => $c->CITA_RUTA ?: $m?->MANI_RUTA, 'rutaNombre' => $m?->MANI_RUTANOMBRE, 'camion' => $c->CITA_CAMION ?: $m?->MANI_CAMION,
            'manifiestoId' => $m?->MANI_ID, 'manifiesto' => $m?->MANI_NUMERO, 'clientes' => $clientes,
            // Ruta con la que salieron sus envases (el saldo se lleva por esa ruta): el retorno debe usar la misma.
            'rutaEnvases' => $m ? MovimientoEnvase::where('MANI_ID', $m->MANI_ID)->where('ENVA_MOVIMIENTO', 'salida')->whereNotNull('ENVA_RUTA')->value('ENVA_RUTA') : null,
            // Un solo cliente en el manifiesto: se toma solo. Con varios, se elige de la lista.
            'cliente' => count($clientes) === 1 ? $clientes[0] : null,
        ];
    }
}
