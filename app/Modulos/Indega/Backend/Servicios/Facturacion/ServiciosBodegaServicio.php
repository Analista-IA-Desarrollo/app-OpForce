<?php

namespace App\Modulos\Indega\Backend\Servicios\Facturacion;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Jornada;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\TarifaLogistica;
use App\Modulos\Indega\Backend\Servicios\Operacion\JornadasServicio;
use App\Nucleo\Backend\Contratos\ServiciosFacturables;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Servicios de la bodega que se cobran al cliente (pieza 11 del día completo).
 *
 * Indega ya no tiene prefactura propia: los servicios entran a la prefactura de OpForce (Administrativa ›
 * Facturación › Lotes de prefactura), junto con los apuntamientos, por el contrato del Núcleo ServiciosFacturables.
 * Aquí quedan:
 *  1. La tarifa de cada servicio por cliente de OpForce y bodega, con vigencia (pantalla INDEGA › Tarifas de bodega).
 *  2. El conteo de servicios con los datos de Indega, día por día:
 *       caja       = unidades armadas de los marbetes terminados (cajas movidas)
 *       pallet     = marbetes normales terminados (pallets armados)
 *       kit        = kits de los marbetes kit terminados
 *       cargue     = manifiestos cerrados (camiones cargados)
 *       hora_extra = horas-persona trabajadas después del fin del turno (por marbete, dentro de su jornada)
 *  3. porFacturar(): cada día y servicio con la tarifa vigente ese día, para la prefactura de OpForce.
 */
class ServiciosBodegaServicio implements ServiciosFacturables
{
    const SERVICIOS = ['caja' => 'Caja movida', 'pallet' => 'Pallet armado', 'kit' => 'Kit armado', 'cargue' => 'Cargue de camión', 'hora_extra' => 'Hora extra'];

    const UNIDADES = ['caja' => 'Caja', 'pallet' => 'Pallet', 'kit' => 'Kit', 'cargue' => 'Camión', 'hora_extra' => 'Hora'];

    // ─── Tarifas ──────────────────────────────────────────────────────────

    public function tarifas(Bodega $b): array
    {
        return TarifaLogistica::where('BODE_ID', $b->BODE_ID)->orderBy('IDTA_CLIENTE')->orderBy('IDTA_SERVICIO')->orderByDesc('IDTA_DESDE')->get()
            ->map(fn ($t) => static::tarifa($t))->all();
    }

    protected static function tarifa(TarifaLogistica $t): array
    {
        return ['id' => $t->IDTA_ID, 'clienteId' => $t->CLIE_ID ? (int) $t->CLIE_ID : null, 'cliente' => $t->IDTA_CLIENTE, 'servicio' => $t->IDTA_SERVICIO,
            'servicioTexto' => self::SERVICIOS[$t->IDTA_SERVICIO] ?? $t->IDTA_SERVICIO, 'valor' => $t->IDTA_VALOR, 'desde' => $t->IDTA_DESDE?->toDateString(),
            'hasta' => $t->IDTA_HASTA?->toDateString(), 'nota' => $t->IDTA_NOTA, 'vigente' => $t->IDTA_DESDE->lte(today()) && (! $t->IDTA_HASTA || $t->IDTA_HASTA->gte(today()))];
    }

    /** Clientes de OpForce para elegir en la tarifa. */
    public function clientes(): array
    {
        return DB::table('CLIENTES')->whereNull('CLIE_FECHAELIMINADO')->orderBy('CLIE_NOMBRECOMERCIAL')->limit(500)
            ->get(['CLIE_ID', 'CLIE_NOMBRECOMERCIAL'])->map(fn ($c) => ['id' => (int) $c->CLIE_ID, 'nombre' => $c->CLIE_NOMBRECOMERCIAL])->all();
    }

    /** La tarifa siempre es de un cliente de OpForce: la prefactura se hace por cliente. */
    public function guardarTarifa(Bodega $b, array $d, ?TarifaLogistica $t = null): TarifaLogistica
    {
        $nombre = DB::table('CLIENTES')->where('CLIE_ID', $d['clienteId'])->value('CLIE_NOMBRECOMERCIAL');
        $datos = ['BODE_ID' => $b->BODE_ID, 'CLIE_ID' => $d['clienteId'], 'IDTA_CLIENTE' => mb_substr((string) $nombre, 0, 150),
            'IDTA_SERVICIO' => $d['servicio'], 'IDTA_VALOR' => $d['valor'], 'IDTA_DESDE' => $d['desde'], 'IDTA_HASTA' => $d['hasta'] ?? null, 'IDTA_NOTA' => $d['nota'] ?? null];
        $t ? $t->fill($datos)->save() : $t = TarifaLogistica::create($datos);

        return $t;
    }

    /** Tarifa vigente de un servicio en una fecha (la más reciente que la cubra). */
    public static function vigente(iterable $tarifas, string $servicio, string $fecha): ?float
    {
        $mejor = null;
        foreach ($tarifas as $t) {
            if ($t['servicio'] === $servicio && $t['desde'] <= $fecha && (! $t['hasta'] || $t['hasta'] >= $fecha) && (! $mejor || $t['desde'] > $mejor['desde'])) {
                $mejor = $t;
            }
        }

        return $mejor ? (float) $mejor['valor'] : null;
    }

    // ─── Conteo de servicios ──────────────────────────────────────────────

    /** Servicios por día del periodo: ['Y-m-d' => ['caja' => n, 'pallet' => n, 'kit' => n, 'cargue' => n, 'hora_extra' => h]]. */
    public function contar(Bodega $b, Carbon $desde, Carbon $hasta): array
    {
        $dias = [];
        $sumar = function (string $dia, string $k, float $v) use (&$dias) {
            $dias[$dia] ??= array_fill_keys(array_keys(self::SERVICIOS), 0);
            $dias[$dia][$k] += $v;
        };
        $ms = Marbete::where('BODE_ID', $b->BODE_ID)->where('MARB_ESTADO', 'completed')->whereBetween('MARB_FINAT', [$desde, $hasta])
            ->get(['MARB_ID', 'MARB_TIPO', 'MARB_KITS', 'MARB_TOTALUNIDADES', 'MARB_INICIOAT', 'MARB_FINAT', 'MARB_PAUSAMS']);
        foreach ($ms as $m) {
            $dia = $m->MARB_FINAT->toDateString();
            $sumar($dia, 'caja', (int) $m->MARB_TOTALUNIDADES);
            $m->MARB_TIPO === 'kit' ? $sumar($dia, 'kit', (int) $m->MARB_KITS) : $sumar($dia, 'pallet', 1);
        }
        foreach (Manifiesto::where('BODE_ID', $b->BODE_ID)->where('MANI_ESTADO', 'cerrado')->whereBetween('MANI_CARGUEFIN', [$desde, $hasta])->get(['MANI_CARGUEFIN']) as $x) {
            $sumar($x->MANI_CARGUEFIN->toDateString(), 'cargue', 1);
        }
        // Horas extra: lo trabajado en cada marbete después del fin del turno de su jornada.
        $jornadas = Jornada::where('BODE_ID', $b->BODE_ID)->where('JORN_INICIO', '<=', $hasta)->where(fn ($q) => $q->whereNull('JORN_FIN')->orWhere('JORN_FIN', '>=', $desde))
            ->whereNotNull('JORN_TURNOINICIO')->whereNotNull('JORN_TURNOFIN')->get();
        foreach ($jornadas as $j) {
            $finTurno = JornadasServicio::finDeTurno($j->JORN_INICIO, $j->JORN_TURNOINICIO, $j->JORN_TURNOFIN);
            foreach ($ms as $m) {
                if ($m->MARB_INICIOAT && $m->MARB_INICIOAT->gte($j->JORN_INICIO) && (! $j->JORN_FIN || $m->MARB_INICIOAT->lte($j->JORN_FIN)) && $m->MARB_FINAT->gt($finTurno)) {
                    $extra = $m->MARB_FINAT->getTimestamp() - max($finTurno->getTimestamp(), $m->MARB_INICIOAT->getTimestamp());
                    $sumar($m->MARB_FINAT->toDateString(), 'hora_extra', round($extra / 3600, 2));
                }
            }
        }
        ksort($dias);

        return $dias;
    }

    /** Resumen por servicio y tarifa (cantidad, valor, días) de los servicios contados. Pura. */
    public static function lineas(array $dias, array $tarifas): array
    {
        $l = [];
        foreach ($dias as $dia => $cuenta) {
            foreach ($cuenta as $serv => $cant) {
                if (! $cant) {
                    continue;
                }
                $t = self::vigente($tarifas, $serv, $dia);
                $k = $serv.'|'.($t ?? 'sin');
                $l[$k] ??= ['servicio' => $serv, 'descripcion' => self::SERVICIOS[$serv] ?? $serv, 'cantidad' => 0, 'tarifa' => $t, 'valor' => 0, 'dias' => 0, 'sinTarifa' => $t === null];
                $l[$k]['cantidad'] = round($l[$k]['cantidad'] + $cant, 2);
                $l[$k]['valor'] = round($l[$k]['valor'] + ($t ?? 0) * $cant, 2);
                $l[$k]['dias']++;
            }
        }

        return array_values($l);
    }

    // ─── Para la prefactura de OpForce (contrato ServiciosFacturables) ───

    public function fuente(): string
    {
        return 'INDEGA';
    }

    /**
     * Cada día y servicio de las bodegas donde esos clientes tienen tarifa, con la tarifa vigente ese día.
     * Si en una bodega dos clientes tienen tarifa vigente del mismo servicio el mismo día, no se sabe a quién cobrar:
     * esa línea no sale y se avisa. Lo que no tiene tarifa tampoco sale (aviso con cuántos días).
     */
    public function porFacturar(array $clienteIds, string $desde, string $hasta): array
    {
        $pedidos = array_map('intval', $clienteIds);
        $lineas = [];
        $avisos = [];
        if (! $pedidos) {
            return compact('lineas', 'avisos');
        }
        $bodegas = TarifaLogistica::whereIn('CLIE_ID', $pedidos)->distinct()->pluck('BODE_ID')->all();
        foreach (Bodega::whereIn('BODE_ID', $bodegas)->orderBy('BODE_NOMBRE')->get() as $b) {
            // Todas las tarifas de la bodega (también de otros clientes), para no cobrar lo mismo a dos clientes.
            $porCliente = TarifaLogistica::where('BODE_ID', $b->BODE_ID)->whereNotNull('CLIE_ID')->get()
                ->map(fn ($t) => static::tarifa($t))->groupBy('clienteId');
            $sinTarifa = [];
            foreach ($this->contar($b, Carbon::parse($desde)->startOfDay(), Carbon::parse($hasta)->endOfDay()) as $dia => $cuenta) {
                foreach ($cuenta as $serv => $cant) {
                    if (! $cant) {
                        continue;
                    }
                    $con = [];
                    foreach ($porCliente as $clie => $ts) {
                        if (($v = self::vigente($ts, $serv, $dia)) !== null) {
                            $con[(int) $clie] = $v;
                        }
                    }
                    if (! $con) {
                        $sinTarifa[$serv] = ($sinTarifa[$serv] ?? 0) + 1;

                        continue;
                    }
                    if (! array_intersect(array_keys($con), $pedidos)) {
                        continue;
                    }
                    if (count($con) > 1) {
                        $avisos[] = "{$b->BODE_NOMBRE}: el {$dia} «".self::SERVICIOS[$serv].'» tiene tarifa vigente de '.count($con).' clientes; no se cobra hasta dejar una sola en INDEGA › Tarifas de bodega.';

                        continue;
                    }
                    $clie = array_key_first($con);
                    $lineas[] = ['clienteId' => $clie, 'referencia' => 'bodega:'.$b->BODE_ID, 'referenciaTexto' => $b->BODE_NOMBRE, 'fecha' => $dia,
                        'servicio' => $serv, 'descripcion' => self::SERVICIOS[$serv], 'unidad' => self::UNIDADES[$serv], 'cantidad' => round((float) $cant, 2),
                        'tarifa' => $con[$clie], 'valor' => round($con[$clie] * $cant, 2)];
                }
            }
            foreach ($sinTarifa as $serv => $n) {
                $avisos[] = "{$b->BODE_NOMBRE}: {$n} día(s) de «".self::SERVICIOS[$serv].'» sin tarifa vigente; no se cobran.';
            }
        }

        return compact('lineas', 'avisos');
    }
}
