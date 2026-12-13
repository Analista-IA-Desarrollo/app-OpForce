<?php

namespace App\Modulos\Indega\Backend\Servicios\Despacho;

use App\Modulos\Indega\Backend\Modelos\Auditoria;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Cita;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\ManifiestoPallet;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Muelle\CitasServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BloqueosServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\EnvasesServicio;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Documentos y cargue con manifiesto (piezas 7 y 8).
 *
 *  - Generar: todos los marbetes del camión listos y auditados (o despacho parcial aprobado por el supervisor),
 *    ninguno bloqueado. Arma el manifiesto con pallets, productos, cantidades, placa (de la cámara de portería si
 *    ya llegó), ruta y puerta. Número consecutivo por bodega. Puede incluir los envases que salen por cliente.
 *  - Cargar: con el camión en puerta aparece la lista en el orden de cargue por los costados (PosicionPallet:
 *    bahía 1→5 de la cabina hacia atrás, lado A y luego C, abajo antes que arriba, sueltos al final); el cargador
 *    o patinador marca cada pallet con un toque. Cross-dock: pallets que llegan armados y pasan de la
 *    puerta de llegada al camión sin entrar a ninguna familia.
 *  - Cerrar: el manifiesto cerrado es el documento final, así que solo cierra si el papel dice lo que se hizo
 *    (revision()): todo cargado, firma del conductor después del último pallet, marbetes aún terminados, sin bloqueos,
 *    sin auditorías abiertas y sin marbetes del camión por fuera (salvo despacho parcial). Al cerrar deja las unidades
 *    armadas de cada pallet y registra la salida de la ruta en el Cargue T2.
 *  - El PDF (documentos/manifiesto) sale de vista($m, true): borrador mientras está abierto, final al cerrar, con las
 *    diferencias contra lo planeado.
 */
class ManifiestosServicio
{
    const ESTADOS = ['generado' => 'Generado', 'cargando' => 'Cargando', 'cerrado' => 'Cerrado', 'anulado' => 'Anulado'];

    public function __construct(protected CamionesServicio $camiones, protected CitasServicio $citas) {}

    /** Manifiesto vigente (no anulado) del camión en el turno. */
    public function vigente(Bodega $b, string $clave): ?Manifiesto
    {
        return Manifiesto::where('BODE_ID', $b->BODE_ID)->where('MANI_CAMION', $clave)->where('MANI_ESTADO', '!=', 'anulado')
            ->where('MANI_FECHACREADO', '>=', now()->subHours(36))->latest('MANI_ID')->first();
    }

    /**
     * Lo que impide generar el manifiesto del camión (vacío = se puede). Con $parcial solo exige que lo que
     * va esté listo y auditado (lo pendiente se queda). $ms: sus marbetes, si ya se leyeron (tableros).
     */
    public function impedimentos(Bodega $b, string $clave, bool $parcial = false, ?Collection $ms = null): array
    {
        $ms ??= $this->camiones->marbetesDe($b, $clave);
        $out = [];
        if ($ms->isEmpty()) {
            return ['Ese camión no tiene marbetes en el turno.'];
        }
        if ($bl = BloqueosServicio::camionBloqueado($b->BODE_ID, $clave)) {
            $out[] = "El camión está bloqueado: {$bl->BLOQ_MOTIVO}.";
        }
        $pend = $ms->whereIn('MARB_ESTADO', ['pending', 'active'])->count();
        if ($pend && ! $parcial) {
            $out[] = "Faltan {$pend} marbete(s) por terminar (o pide despacho parcial al supervisor).";
        }
        $listos = $ms->where('MARB_ESTADO', 'completed');
        if ($listos->isEmpty()) {
            $out[] = 'No hay pallets listos.';
        }
        $bloq = $ms->filter(fn ($m) => BloqueosServicio::de($m))->count();
        if ($bloq) {
            $out[] = "{$bloq} marbete(s) del camión están bloqueados.";
        }
        $ult = Auditoria::whereIn('MARB_ID', $listos->pluck('MARB_ID'))->orderBy('AUDI_FECHA')->get()->keyBy('MARB_ID');
        $porAuditar = $listos->filter(fn ($m) => AuditoriaServicio::estado($m, $ult[$m->MARB_ID] ?? null) === 'pendiente')->count();
        $conError = $listos->filter(fn ($m) => AuditoriaServicio::estado($m, $ult[$m->MARB_ID] ?? null) === 'error')->count();
        if ($porAuditar) {
            $out[] = "{$porAuditar} pallet(s) de la muestra sin auditar.";
        }
        if ($conError) {
            $out[] = "{$conError} pallet(s) auditados con error sin corregir.";
        }

        return $out;
    }

    /**
     * Genera el manifiesto del camión. $d: parcial (bool), motivoParcial, sellos, envases[{envase, cantidad, cliente}].
     * El despacho parcial lo aprueba el supervisor (quien lo pide queda registrado).
     */
    public function generar(Bodega $b, string $clave, array $d = [], ?Actor $actor = null): Manifiesto
    {
        $actor ??= Actor::actual();
        if ($ya = $this->vigente($b, $clave)) {
            throw new \DomainException("Ese camión ya tiene el manifiesto N.º {$ya->MANI_NUMERO} (".self::ESTADOS[$ya->MANI_ESTADO].'). Anúlalo para generar otro.');
        }
        $parcial = ! empty($d['parcial']);
        // «Parcial» sin nada pendiente no es parcial: el papel no debe decir que algo se quedó si todo va.
        if ($parcial && ! $this->camiones->marbetesDe($b, $clave)->whereIn('MARB_ESTADO', ['pending', 'active'])->count()) {
            $parcial = false;
        }
        if ($parcial && trim((string) ($d['motivoParcial'] ?? '')) === '') {
            throw new \DomainException('El despacho parcial necesita el motivo.');
        }
        if ($imp = $this->impedimentos($b, $clave, $parcial)) {
            throw new \DomainException(implode(' ', $imp));
        }
        $ms = $this->camiones->marbetesDe($b, $clave);
        $res = $this->camiones->resumen($clave, $ms);
        $cita = Cita::where('BODE_ID', $b->BODE_ID)->where('CITA_CAMION', $clave)->whereIn('CITA_ESTADO', CitasServicio::ACTIVAS)->latest('CITA_ID')->first();

        $mani = DB::transaction(function () use ($b, $clave, $d, $actor, $ms, $res, $cita, $parcial) {
            Bodega::whereKey($b->BODE_ID)->lockForUpdate()->first();   // consecutivo sin choques
            $numero = (int) Manifiesto::withTrashed()->where('BODE_ID', $b->BODE_ID)->max('MANI_NUMERO') + 1;
            $mani = Manifiesto::create([
                'BODE_ID' => $b->BODE_ID, 'MANI_NUMERO' => $numero, 'MANI_CAMION' => $clave, 'MANI_ETIQUETA' => $res['etiqueta'],
                'MANI_PLACA' => $cita?->CITA_PLACA ?: $res['placa'], 'MANI_RUTA' => $res['ruta'], 'MANI_RUTANOMBRE' => $res['rutaNombre'],
                'MANI_PUERTA' => $cita?->CITA_PUERTA ?: $res['puerta'], 'CITA_ID' => $cita?->CITA_ID, 'MANI_ESTADO' => 'generado',
                'MANI_PARCIAL' => $parcial, 'MANI_PARCIALPOR' => $parcial ? $actor->nombre : null, 'MANI_PARCIALMOTIVO' => $parcial ? mb_substr($d['motivoParcial'], 0, 300) : null,
                'MANI_SELLOS' => isset($d['sellos']) ? mb_substr((string) $d['sellos'], 0, 200) : null,
            ]);
            // Orden de cargue por los costados (PosicionPallet): MARB_PALLET es la posición en el camión (A1..C5, -I/-S,
            // SUELTOS), no un número. Los marbetes de la misma posición son un mismo pallet físico y comparten el número.
            $listos = $ms->where('MARB_ESTADO', 'completed')->values();
            $orden = array_column(PosicionPallet::plano($listos->map(fn ($m) => ['posicion' => $m->MARB_PALLET])->all())['posiciones'], 'orden', 'codigo');
            foreach ($listos->sortBy(fn ($m) => [$orden[PosicionPallet::normalizar($m->MARB_PALLET)] ?? 999, $m->MARB_CODIGO]) as $m) {
                $pos = PosicionPallet::leer($m->MARB_PALLET);
                $mani->pallets()->create(['MARB_ID' => $m->MARB_ID, 'MAPA_ORIGEN' => 'marbete', 'MAPA_ORDEN' => $orden[$pos['codigo']] ?? 0, 'MAPA_UNIDADES' => (int) $m->MARB_TOTALUNIDADES,
                    'MAPA_DESCRIPCION' => $m->MARB_CODIGO.' · '.($m->familia?->FAMI_CODIGO ?? '').($pos['codigo'] !== '' ? ' · '.$pos['codigo'].($m->MARB_PALLETTOTAL ? ' (de '.$m->MARB_PALLETTOTAL.')' : '') : '')]);
            }
            foreach ($d['envases'] ?? [] as $e) {
                if ((int) ($e['cantidad'] ?? 0) > 0 && ! empty($e['envase'])) {
                    app(EnvasesServicio::class)->registrar($b, 'salida', (string) $e['envase'], (int) $e['cantidad'], $e['cliente'] ?? null, $res['rutaCorta'] ?? $res['ruta'], $mani->MANI_ID, $cita?->CITA_ID, null, $actor);
                }
            }

            return $mani;
        });
        BitacoraServicio::registrar($b->BODE_ID, 'manifiesto', "{$actor->nombre} generó el manifiesto N.º {$mani->MANI_NUMERO} de {$mani->MANI_ETIQUETA}".($parcial ? ' (despacho parcial: '.$mani->MANI_PARCIALMOTIVO.')' : ''),
            ['cantidad' => $mani->pallets()->count()], $actor);
        TiempoReal::avisar($b->BODE_ID, 'manifiesto', ['id' => $mani->MANI_ID]);

        return $mani;
    }

    /** Pallet cross-dock: llega armado para la ruta y va directo al camión, sin familia. */
    public function agregarCrossdock(Manifiesto $mani, string $descripcion, int $unidades = 0, ?string $cliente = null, ?Actor $actor = null): ManifiestoPallet
    {
        $actor ??= Actor::actual();
        $this->abierto($mani);
        if (trim($descripcion) === '') {
            throw new \DomainException('Escribe qué es el pallet cross-dock (lo que dirá el manifiesto).');
        }
        if ($unidades <= 0) {
            throw new \DomainException('Escribe cuántas unidades trae el pallet cross-dock: el manifiesto debe decir cuánto sale.');
        }
        $p = $mani->pallets()->create(['MAPA_ORIGEN' => 'crossdock', 'MAPA_DESCRIPCION' => mb_substr($descripcion, 0, 200), 'MAPA_UNIDADES' => max(0, $unidades),
            'MAPA_CLIENTE' => $cliente ? mb_substr($cliente, 0, 150) : null, 'MAPA_ORDEN' => (int) $mani->pallets()->max('MAPA_ORDEN') + 1]);   // después de lo del camión
        BitacoraServicio::registrar($mani->BODE_ID, 'manifiesto', "{$actor->nombre} agregó un pallet cross-dock al manifiesto N.º {$mani->MANI_NUMERO}: {$descripcion}", [], $actor);
        TiempoReal::avisar($mani->BODE_ID, 'manifiesto', ['id' => $mani->MANI_ID]);

        return $p;
    }

    /** Marca (o desmarca) un pallet como cargado. El primero arranca el cargue. */
    public function marcarPallet(ManifiestoPallet $p, bool $cargado, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        $mani = $p->manifiesto;
        $this->abierto($mani);
        $p->fill(['MAPA_CARGADOAT' => $cargado ? now() : null, 'MAPA_CARGADOPOR' => $cargado ? $actor->nombre : null])->save();
        if ($cargado && $mani->MANI_ESTADO === 'generado') {
            $mani->fill(['MANI_ESTADO' => 'cargando', 'MANI_CARGUEINICIO' => now()])->save();
        }
        TiempoReal::avisar($mani->BODE_ID, 'manifiesto', ['id' => $mani->MANI_ID]);
    }

    /** Firma en el celular: nombre del conductor y sellos. */
    public function firmar(Manifiesto $mani, string $conductor, ?string $sellos = null): void
    {
        $this->abierto($mani);   // un manifiesto cerrado ya es el documento final: no se le cambia la firma ni los sellos
        if (trim($conductor) === '') {
            throw new \DomainException('Escribe el nombre del conductor que firma.');
        }
        $mani->fill(['MANI_CONDUCTOR' => mb_substr(trim($conductor), 0, 150), 'MANI_FIRMADOAT' => now(), 'MANI_SELLOS' => $sellos !== null ? mb_substr($sellos, 0, 200) : $mani->MANI_SELLOS])->save();
        TiempoReal::avisar($mani->BODE_ID, 'manifiesto', ['id' => $mani->MANI_ID]);
    }

    /**
     * Cierra el cargue: el manifiesto pasa a ser el documento final. Solo cierra si el papel dice lo que se hizo
     * (ver revision(): todo cargado, firma del conductor posterior al último pallet, marbetes terminados, sin bloqueos
     * ni auditorías abiertas y sin marbetes del camión por fuera). Deja las unidades de cada pallet como quedaron
     * armadas y anota quién cerró y lo que se quedó en bodega. Registra la salida en T2.
     */
    public function cerrar(Manifiesto $mani, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        $this->abierto($mani);
        $ps = $this->palletsConDetalle($mani);
        $r = $this->revision($mani, $ps);
        if ($r['bloqueos']) {
            throw new \DomainException('Aún no se puede cerrar: '.implode(' ', $r['bloqueos']));
        }
        DB::transaction(function () use ($mani, $ps, $r, $actor) {
            $corregidas = [];
            foreach ($ps as $p) {
                $real = $r['unidades'][$p->MAPA_ID] ?? null;
                if ($real !== null && $real !== (int) $p->MAPA_UNIDADES) {
                    $corregidas[] = ($p->marbete?->MARB_CODIGO ?? $p->MAPA_DESCRIPCION)." {$p->MAPA_UNIDADES}→{$real}";
                    $p->fill(['MAPA_UNIDADES' => $real])->save();
                }
            }
            $nota = "Cerró el cargue {$actor->nombre}.";
            if ($r['seQuedan']) {
                $nota .= ' Se quedaron en bodega '.count($r['seQuedan']).' marbete(s): '.implode(', ', array_column($r['seQuedan'], 'codigo')).'.';
            }
            if ($corregidas) {
                $nota .= ' Unidades según lo armado: '.implode(', ', $corregidas).'.';
            }
            $mani->fill(['MANI_ESTADO' => 'cerrado', 'MANI_CARGUEFIN' => now(), 'MANI_CARGUEINICIO' => $mani->MANI_CARGUEINICIO ?? now(),
                'MANI_NOTA' => mb_substr($nota, 0, 300)])->save();
        });
        $ids = $ps->pluck('MARB_ID')->filter();
        $aviso = $this->citas->marcarT2($mani, false);
        if ($mani->CITA_ID && ($c = Cita::find($mani->CITA_ID)) && $c->CITA_ESTADO === 'en_puerta') {
            $c->fill(['CITA_ESTADO' => 'despachado'])->save();   // la puerta queda libre; la cámara registra la salida
        }
        BitacoraServicio::registrar($mani->BODE_ID, 'manifiesto', "{$actor->nombre} cerró el cargue del manifiesto N.º {$mani->MANI_NUMERO} ({$mani->MANI_ETIQUETA})", ['cantidad' => $ids->count()], $actor);
        TiempoReal::avisar($mani->BODE_ID, 'manifiesto', ['id' => $mani->MANI_ID]);

        return ['avisoT2' => $aviso];
    }

    /** Pallets del manifiesto con su marbete (aunque lo hayan borrado), productos (también los quitados), familia y armador. */
    protected function palletsConDetalle(Manifiesto $mani): Collection
    {
        return $mani->pallets()->with(['marbete' => fn ($q) => $q->withTrashed(), 'marbete.todosLosProductos', 'marbete.familia', 'marbete.armador.tercero'])->get();
    }

    /**
     * El manifiesto contra lo que pasó de verdad: lo cargado, la firma, cómo están hoy sus marbetes y el camión, y las
     * auditorías. Devuelve:
     *  - bloqueos: lo que impide cerrarlo (un manifiesto final no puede tener ninguno). Solo si está abierto.
     *  - diferencias: lo que cambió contra lo planeado (SAP): productos que faltaron, se quitaron o se agregaron,
     *    unidades distintas a las del momento de generarlo, auditorías con error ya corregidas. Se imprimen.
     *  - seQuedan: marbetes del camión que no van en este manifiesto (despacho parcial).
     *  - unidades: [MAPA_ID => unidades realmente armadas] de los pallets de marbete con productos.
     *  - auditoria: [MARB_ID => ok | corregido | error | pendiente | null].
     */
    public function revision(Manifiesto $mani, ?Collection $ps = null): array
    {
        $ps ??= $this->palletsConDetalle($mani);
        $abierto = in_array($mani->MANI_ESTADO, ['generado', 'cargando'], true);
        $bloqueos = $diferencias = $seQuedan = $unidades = $auditoria = [];
        $cod = fn ($p) => $p->marbete?->MARB_CODIGO ?? $p->MAPA_DESCRIPCION;
        $lista = fn (Collection $xs) => $xs->take(6)->implode(', ').($xs->count() > 6 ? ' y '.($xs->count() - 6).' más' : '');

        $conMarbete = $ps->filter(fn ($p) => $p->marbete);
        $ult = $conMarbete->isEmpty() ? collect() : Auditoria::whereIn('MARB_ID', $conMarbete->pluck('MARB_ID'))->orderBy('AUDI_FECHA')->get()->keyBy('MARB_ID');
        foreach ($conMarbete as $p) {
            $m = $p->marbete;
            $a = $ult[$m->MARB_ID] ?? null;
            $auditoria[$m->MARB_ID] = $a ? ($a->AUDI_RESULTADO === 'ok' ? 'ok' : ($a->AUDI_CORREGIDOAT ? 'corregido' : 'error'))
                : ($m->MARB_AUDITAR && $m->MARB_ESTADO === 'completed' ? 'pendiente' : null);
            if ($auditoria[$m->MARB_ID] === 'corregido') {
                $diferencias[] = "Pallet {$m->MARB_CODIGO}: la auditoría encontró error y se corrigió".($a->AUDI_CORREGIDOPOR ? " ({$a->AUDI_CORREGIDOPOR})" : '').'.';
            }
            // Lo pedido (SAP) contra lo armado, producto por producto.
            $prods = $m->todosLosProductos;
            if ($prods->isNotEmpty()) {
                $unidades[$p->MAPA_ID] = (int) $prods->filter(fn ($x) => ! $x->MAPR_QUITADOAT)->sum(fn ($x) => $x->unidadesArmadas());
                if ($unidades[$p->MAPA_ID] !== (int) $p->MAPA_UNIDADES && $abierto) {
                    $diferencias[] = "Pallet {$m->MARB_CODIGO}: al generar el manifiesto decía {$p->MAPA_UNIDADES} unidades; armadas hay {$unidades[$p->MAPA_ID]}.";
                }
            }
            foreach ($prods as $x) {
                $va = $x->MAPR_QUITADOAT ? 0 : $x->unidadesArmadas();
                $sku = "{$x->MAPR_CODIGO} ".mb_strimwidth((string) $x->MAPR_DESCRIPCION, 0, 40, '…')." (pallet {$m->MARB_CODIGO})";
                if ($x->MAPR_AGREGADOAT && ! $x->MAPR_QUITADOAT) {
                    $diferencias[] = "{$sku}: se agregó al pallet, no venía en lo planeado; van {$va}.";
                } elseif ($x->MAPR_QUITADOAT && ! $x->MAPR_AGREGADOAT) {
                    $diferencias[] = "{$sku}: se quitó del pallet; pedido {$x->MAPR_CANTIDAD}, no va.";
                } elseif (! $x->MAPR_QUITADOAT && $va !== (int) $x->MAPR_CANTIDAD) {
                    $diferencias[] = "{$sku}: pedido {$x->MAPR_CANTIDAD}, van {$va}".($x->MAPR_INCIDENCIANOTA ? " — {$x->MAPR_INCIDENCIANOTA}" : '').'.';
                }
            }
        }

        if ($abierto) {
            if ($bl = BloqueosServicio::camionBloqueado($mani->BODE_ID, $mani->MANI_CAMION)) {
                $bloqueos[] = "El camión está bloqueado: {$bl->BLOQ_MOTIVO}.";
            }
            $sinCargar = $ps->whereNull('MAPA_CARGADOAT');
            if ($sinCargar->isNotEmpty()) {
                $bloqueos[] = "Faltan {$sinCargar->count()} pallet(s) por subir al camión: ".$lista($sinCargar->map($cod)).'.';
            }
            $noTerminados = $conMarbete->filter(fn ($p) => $p->marbete->trashed() || $p->marbete->MARB_ESTADO !== 'completed');
            if ($noTerminados->isNotEmpty()) {
                $bloqueos[] = 'Estos marbetes ya no están terminados (los volvieron a armar, los cancelaron o los borraron): '.$lista($noTerminados->map($cod))
                    .'. Anula el manifiesto y genéralo de nuevo.';
            }
            if ($ps->contains(fn ($p) => $p->MARB_ID && ! $p->marbete)) {
                $bloqueos[] = 'Hay pallets cuyo marbete ya no existe. Anula el manifiesto y genéralo de nuevo.';
            }
            $bloq = $conMarbete->filter(fn ($p) => ! $p->marbete->trashed() && BloqueosServicio::de($p->marbete));
            if ($bloq->isNotEmpty()) {
                $bloqueos[] = 'Pallets bloqueados: '.$lista($bloq->map($cod)).'.';
            }
            $err = $conMarbete->filter(fn ($p) => $auditoria[$p->MARB_ID] === 'error');
            if ($err->isNotEmpty()) {
                $bloqueos[] = 'Pallets auditados con error sin corregir: '.$lista($err->map($cod)).'.';
            }
            $pend = $conMarbete->filter(fn ($p) => $auditoria[$p->MARB_ID] === 'pendiente');
            if ($pend->isNotEmpty()) {
                $bloqueos[] = 'Pallets de la muestra sin auditar: '.$lista($pend->map($cod)).'.';
            }
            // Marbetes del camión que no están en el manifiesto (llegaron después de generarlo, o se quedan si es parcial).
            $b = Bodega::find($mani->BODE_ID);
            $fuera = $this->camiones->marbetesDe($b, $mani->MANI_CAMION)->where('MARB_ESTADO', '!=', 'cancelled')
                ->whereNotIn('MARB_ID', $ps->pluck('MARB_ID')->filter()->all())->values();
            $seQuedan = $fuera->map(fn ($m) => ['codigo' => $m->MARB_CODIGO, 'posicion' => $m->MARB_PALLET, 'familia' => $m->familia?->FAMI_CODIGO,
                'estado' => ['pending' => 'en cola', 'active' => 'armando', 'completed' => 'listo'][$m->MARB_ESTADO] ?? $m->MARB_ESTADO,
                'unidades' => (int) $m->MARB_TOTALUNIDADES])->all();
            if ($fuera->isNotEmpty() && ! $mani->MANI_PARCIAL) {
                $bloqueos[] = "El camión tiene {$fuera->count()} marbete(s) que no están en el manifiesto (".$lista($fuera->pluck('MARB_CODIGO'))
                    .'): anula el manifiesto y genéralo de nuevo (con despacho parcial si no van).';
            }
            // La firma vale por lo que había en el camión cuando el conductor firmó. Basta la hora de cargue: un
            // cross-dock agregado después también hay que marcarlo cargado, y eso ya es después de la firma.
            $ultimo = $ps->max('MAPA_CARGADOAT');
            if (! $mani->MANI_FIRMADOAT || trim((string) $mani->MANI_CONDUCTOR) === '') {
                $bloqueos[] = 'Falta la firma del conductor.';
            } elseif ($ultimo && $mani->MANI_FIRMADOAT->lt($ultimo)) {
                $bloqueos[] = 'El conductor firmó a las '.$mani->MANI_FIRMADOAT->format('H:i').' y después se cargaron o agregaron pallets: que vuelva a firmar.';
            }
        }

        return ['bloqueos' => $bloqueos, 'diferencias' => $diferencias, 'seQuedan' => $seQuedan, 'unidades' => $unidades, 'auditoria' => $auditoria];
    }

    public function anular(Manifiesto $mani, string $motivo, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        if ($mani->MANI_ESTADO === 'cerrado') {
            throw new \DomainException('Un manifiesto cerrado no se anula.');
        }
        $mani->fill(['MANI_ESTADO' => 'anulado', 'MANI_NOTA' => mb_substr('Anulado: '.$motivo, 0, 300)])->save();
        BitacoraServicio::registrar($mani->BODE_ID, 'manifiesto', "{$actor->nombre} anuló el manifiesto N.º {$mani->MANI_NUMERO}: {$motivo}", [], $actor);
        TiempoReal::avisar($mani->BODE_ID, 'manifiesto', ['id' => $mani->MANI_ID]);
    }

    protected function abierto(Manifiesto $mani): void
    {
        if (in_array($mani->MANI_ESTADO, ['cerrado', 'anulado'], true)) {
            throw new \DomainException('El manifiesto N.º '.$mani->MANI_NUMERO.' está '.mb_strtolower(self::ESTADOS[$mani->MANI_ESTADO]).'.');
        }
    }

    public function vista(Manifiesto $mani, bool $detalle = false): array
    {
        $ps = $detalle ? $this->palletsConDetalle($mani) : $mani->pallets()->with(['marbete:MARB_ID,MARB_PALLET,MARB_CODIGO,FAMI_ID', 'marbete.familia:FAMI_ID,FAMI_CODIGO'])->get();
        $rev = $detalle ? $this->revision($mani, $ps) : null;
        // Abierto: las unidades son las armadas hoy. Cerrado: las que quedaron al cerrar (MAPA_UNIDADES).
        $und = fn ($p) => $rev && in_array($mani->MANI_ESTADO, ['generado', 'cargando'], true) ? ($rev['unidades'][$p->MAPA_ID] ?? (int) $p->MAPA_UNIDADES) : (int) $p->MAPA_UNIDADES;
        // El orden y la posición salen siempre de la posición del marbete (así los manifiestos viejos, que se ordenaban
        // por un número que no existe, también se ven en el orden correcto). El cross-dock va al final.
        $plano = self::planoDe($ps);
        $porPallet = [];
        foreach ($plano['posiciones'] as $g) {
            foreach ($g['marbetes'] as $x) {
                $porPallet[$x['mapa']] = $g;
            }
        }
        $ps = $ps->sortBy(fn ($p) => [$porPallet[$p->MAPA_ID]['orden'] ?? 999, $p->MAPA_ID])->values();
        $v = [
            'id' => $mani->MANI_ID, 'numero' => $mani->MANI_NUMERO, 'camion' => $mani->MANI_CAMION, 'etiqueta' => $mani->MANI_ETIQUETA, 'placa' => $mani->MANI_PLACA,
            'ruta' => $mani->MANI_RUTA, 'rutaNombre' => $mani->MANI_RUTANOMBRE, 'puerta' => $mani->MANI_PUERTA, 'citaId' => $mani->CITA_ID, 'estado' => $mani->MANI_ESTADO,
            'estadoTexto' => self::ESTADOS[$mani->MANI_ESTADO] ?? $mani->MANI_ESTADO, 'parcial' => (bool) $mani->MANI_PARCIAL, 'parcialPor' => $mani->MANI_PARCIALPOR,
            'parcialMotivo' => $mani->MANI_PARCIALMOTIVO, 'sellos' => $mani->MANI_SELLOS, 'conductor' => $mani->MANI_CONDUCTOR, 'firmadoAt' => $mani->ms('MANI_FIRMADOAT'),
            'cargueInicio' => $mani->ms('MANI_CARGUEINICIO'), 'cargueFin' => $mani->ms('MANI_CARGUEFIN'), 'creado' => $mani->ms('MANI_FECHACREADO'),
            'creadoPor' => $mani->MANI_CREADOPOR, 'nota' => $mani->MANI_NOTA,
            'pallets' => $ps->map(fn ($p) => ['id' => $p->MAPA_ID, 'marbeteId' => $p->MARB_ID, 'origen' => $p->MAPA_ORIGEN, 'descripcion' => $p->MAPA_DESCRIPCION,
                'cliente' => $p->MAPA_CLIENTE, 'unidades' => $und($p), 'orden' => $porPallet[$p->MAPA_ID]['orden'] ?? (int) $p->MAPA_ORDEN,
                'posicion' => isset($porPallet[$p->MAPA_ID]) ? array_intersect_key($porPallet[$p->MAPA_ID], array_flip(['codigo', 'etiqueta', 'corta', 'lado', 'bahia', 'nivel', 'suelto', 'valido'])) : null, 'cargadoAt' => $p->ms('MAPA_CARGADOAT'), 'cargadoPor' => $p->MAPA_CARGADOPOR,
                // pedido = lo planeado (SAP); cantidad = lo que va en el pallet (armado; 0 si se quitó o no se completó).
                'productos' => $detalle && $p->marbete ? $p->marbete->todosLosProductos->map(fn ($x) => ['codigo' => $x->MAPR_CODIGO, 'descripcion' => $x->MAPR_DESCRIPCION,
                    'pedido' => $x->MAPR_AGREGADOAT ? 0 : (int) $x->MAPR_CANTIDAD, 'cantidad' => $x->MAPR_QUITADOAT ? 0 : $x->unidadesArmadas(),
                    'quitado' => (bool) $x->MAPR_QUITADOAT, 'agregado' => (bool) $x->MAPR_AGREGADOAT, 'estado' => $x->MAPR_ESTADO])->values()->all() : null,
                'ruta' => $p->marbete ? $p->marbete->rutaCorta() : null,
                'familia' => $p->marbete?->familia?->FAMI_CODIGO,
                'auditoria' => $rev && $p->MARB_ID ? ($rev['auditoria'][$p->MARB_ID] ?? null) : null,
                'armador' => $detalle ? $p->marbete?->armador?->nombre : null])->values()->all(),
        ];
        $v['cargados'] = count(array_filter($v['pallets'], fn ($p) => $p['cargadoAt']));
        $v['plano'] = $plano;
        $v['siguiente'] = $plano['siguiente'];
        $v['unidades'] = array_sum(array_column($v['pallets'], 'unidades'));
        if ($detalle) {
            $v['revision'] = array_intersect_key($rev, array_flip(['bloqueos', 'diferencias', 'seQuedan']));
            $v['final'] = $mani->MANI_ESTADO === 'cerrado';
            // Totales por ruta / cliente (el cross-dock va por su cliente) y por SKU (pedido contra lo que va).
            $porRuta = [];
            foreach ($v['pallets'] as $p) {
                $k = $p['origen'] === 'crossdock' ? ($p['cliente'] ?: 'Cross-dock sin cliente') : ($p['ruta'] ?: ($v['rutaNombre'] ?: ($v['ruta'] ?: '—')));
                $porRuta[$k] ??= ['ruta' => $k, 'marbetes' => 0, 'pallets' => [], 'unidades' => 0];
                $porRuta[$k]['marbetes']++;
                $porRuta[$k]['pallets'][$p['posicion']['codigo'] ?? 'x'.$p['id']] = 1;
                $porRuta[$k]['unidades'] += $p['unidades'];
            }
            $v['porRuta'] = array_values(array_map(fn ($r) => ['pallets' => count($r['pallets'])] + $r, $porRuta));
            $porSku = [];
            foreach ($v['pallets'] as $p) {
                foreach ($p['productos'] ?? [] as $x) {
                    $porSku[$x['codigo']] ??= ['codigo' => $x['codigo'], 'descripcion' => $x['descripcion'], 'pedido' => 0, 'cantidad' => 0];
                    $porSku[$x['codigo']]['pedido'] += $x['pedido'];
                    $porSku[$x['codigo']]['cantidad'] += $x['cantidad'];
                }
            }
            ksort($porSku);
            $v['porSku'] = array_values($porSku);
            $v['envases'] = app(EnvasesServicio::class)->deManifiesto($mani);
            // Conductor de la última vez que salió esta placa: la firma viene llena y se corrige si cambió.
            $v['conductorSugerido'] = $mani->MANI_CONDUCTOR ? null : ($this->citas->ultimosDatos(Bodega::find($mani->BODE_ID), [$mani->MANI_PLACA])[$mani->MANI_PLACA ?? '']['conductor'] ?? null);
        }

        return $v;
    }

    /** Manifiestos del turno (los no cerrados primero). */
    public function lista(Bodega $b, int $horas = 36): array
    {
        return Manifiesto::where('BODE_ID', $b->BODE_ID)->where('MANI_FECHACREADO', '>=', now()->subHours($horas))
            ->orderByRaw("CASE \"MANI_ESTADO\" WHEN 'cargando' THEN 0 WHEN 'generado' THEN 1 WHEN 'cerrado' THEN 2 ELSE 3 END")->orderByDesc('MANI_NUMERO')->get()
            ->map(fn ($m) => $this->vista($m))->all();
    }

    /** Manifiestos abiertos de los camiones que están en puerta (lo que ve el cargador / patinador). */
    public function paraCargue(Bodega $b): array
    {
        $enPuerta = $this->citas->enPuerta($b)->keyBy('camion');
        $ms = Manifiesto::where('BODE_ID', $b->BODE_ID)->whereIn('MANI_ESTADO', ['generado', 'cargando'])->where('MANI_FECHACREADO', '>=', now()->subHours(36))
            ->orderBy('MANI_NUMERO')->get();
        $previos = $this->citas->ultimosDatos($b, $ms->pluck('MANI_PLACA')->all());

        return $ms->map(fn ($m) => $this->vista($m) + ['enPuerta' => isset($enPuerta[$m->MANI_CAMION]), 'cita' => $enPuerta[$m->MANI_CAMION] ?? null,
            'conductorSugerido' => $m->MANI_CONDUCTOR ? null : ($previos[$m->MANI_PLACA ?? '']['conductor'] ?? null)])
            ->sortByDesc('enPuerta')->values()->all();
    }

    /** Plano del cargue con los pallets del manifiesto (todos armados: listos o ya cargados). */
    protected static function planoDe(Collection $pallets): array
    {
        return PosicionPallet::plano($pallets->map(fn ($p) => [
            'mapa' => $p->MAPA_ID, 'id' => $p->MARB_ID ?? $p->MAPA_ID, 'crossdock' => $p->MAPA_ORIGEN === 'crossdock', 'posicion' => $p->marbete?->MARB_PALLET,
            'codigo' => $p->marbete?->MARB_CODIGO ?? $p->MAPA_DESCRIPCION, 'familia' => $p->marbete?->familia?->FAMI_CODIGO, 'estado' => 'completed',
            'cargado' => (bool) $p->MAPA_CARGADOAT, 'unidades' => (int) $p->MAPA_UNIDADES,
        ])->all());
    }

    /**
     * El camión por dentro (Despacho y Operación en vivo): todos sus marbetes del turno en su posición, con su estado
     * (en cola, armando, listo o ya cargado en el manifiesto vigente), en el orden de cargue y con el que sigue.
     */
    public function planoCamion(Bodega $b, string $clave): array
    {
        $ms = $this->camiones->marbetesDe($b, $clave);
        $mani = $this->vigente($b, $clave);
        $cargados = $mani ? $mani->pallets()->whereNotNull('MARB_ID')->whereNotNull('MAPA_CARGADOAT')->pluck('MAPA_CARGADOAT', 'MARB_ID') : collect();
        $plano = PosicionPallet::plano($ms->map(fn ($m) => [
            'id' => $m->MARB_ID, 'codigo' => $m->MARB_CODIGO, 'posicion' => $m->MARB_PALLET, 'familia' => $m->familia?->FAMI_CODIGO, 'estado' => $m->MARB_ESTADO,
            'cargado' => isset($cargados[$m->MARB_ID]), 'unidades' => (int) $m->MARB_TOTALUNIDADES, 'armador' => $m->armador?->nombre, 'palletTotal' => $m->MARB_PALLETTOTAL,
        ])->all());
        $res = $ms->isNotEmpty() ? $this->camiones->resumen($clave, $ms) : ['clave' => $clave, 'etiqueta' => T2::etiquetaCamion($clave)];

        return array_intersect_key($res, array_flip(['clave', 'etiqueta', 'placa', 'rutas', 'puerta', 'prioridad', 'avancePct'])) + [
            'palletTotal' => $ms->pluck('MARB_PALLETTOTAL')->filter()->map(fn ($x) => (int) $x)->max(),
            'manifiesto' => $mani ? ['id' => $mani->MANI_ID, 'numero' => $mani->MANI_NUMERO, 'estado' => $mani->MANI_ESTADO, 'estadoTexto' => self::ESTADOS[$mani->MANI_ESTADO] ?? $mani->MANI_ESTADO] : null,
            'plano' => $plano,
        ];
    }

    /** ¿El pallet es de un marbete con este camión? (para buscar el marbete por código al registrar devoluciones). */
    public static function marbetePorCodigo(Bodega $b, string $codigo): ?Marbete
    {
        return Marbete::where('BODE_ID', $b->BODE_ID)->where('MARB_CODIGO', mb_strtoupper(trim($codigo)))->latest('MARB_ID')->first();
    }
}
