<?php

namespace App\Modulos\Indega\Backend\Servicios\Muelle;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\EventoPorteria;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Placa;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use Illuminate\Support\Carbon;

/**
 * Portería automática: la cámara lee la placa al entrar y al salir y la envía a una ruta de Indega protegida
 * con clave (no hay que abrir puertos en la bodega). Indega la empareja con la cita del día y con los marbetes
 * del camión (el PDF MBT trae la placa), y actualiza patio y Cargue T2 solo.
 *
 * Una persona atiende solo lo que la cámara no pudo resolver («excepcion»): lectura dudosa (confianza baja o
 * formato que no es de placa), placa sin cita ni marbetes, o una salida con alerta (camión bloqueado, sin
 * manifiesto cerrado). La corrige o la descarta con un toque.
 *
 * Datos personales: las fotos y placas son datos de videovigilancia (Ley 1581 de 2012). La bodega debe tener
 * el aviso de videovigilancia; aquí solo se guarda la URL de la foto que entrega la cámara.
 */
class PorteriaServicio
{
    public function __construct(protected CitasServicio $citas) {}

    /** ¿La clave que envía la cámara es la de esta bodega? (se guarda solo su huella). */
    public static function claveValida(Bodega $b, ?string $clave): bool
    {
        $h = $b->cfg('porteriaClave');

        return $h && $clave && hash_equals((string) $h, hash('sha256', $clave));
    }

    /**
     * Evento de la cámara. $e: placa, sentido (entrada|salida), fecha (ISO o ms, opcional), camara, confianza (0-100 o 0-1), foto (URL).
     * Devuelve el evento guardado.
     */
    public function recibir(Bodega $b, array $e, ?Actor $actor = null): EventoPorteria
    {
        $actor ??= new Actor(null, 'Cámara de portería');
        $original = mb_substr(trim((string) ($e['placa'] ?? '')), 0, 20);
        $placa = mb_substr(Placa::normalizar($original), 0, 12);
        $conf = isset($e['confianza']) && is_numeric($e['confianza']) ? (float) $e['confianza'] : null;
        if ($conf !== null && $conf <= 1) {
            $conf *= 100;
        }
        $f = $e['fecha'] ?? null;
        $cuando = is_numeric($f) ? Carbon::createFromTimestampMs((int) $f) : ($f ? Carbon::parse($f) : now());
        $ev = EventoPorteria::create([
            'BODE_ID' => $b->BODE_ID, 'PORT_PLACA' => $placa ?: '?', 'PORT_PLACAORIGINAL' => $original ?: null,
            'PORT_SENTIDO' => ($e['sentido'] ?? 'entrada') === 'salida' ? 'salida' : 'entrada', 'PORT_FECHA' => $cuando,
            'PORT_CAMARA' => isset($e['camara']) ? mb_substr((string) $e['camara'], 0, 60) : null, 'PORT_CONFIANZA' => $conf,
            'PORT_FOTO' => isset($e['foto']) && filter_var($e['foto'], FILTER_VALIDATE_URL) ? mb_substr($e['foto'], 0, 300) : null, 'PORT_ESTADO' => 'excepcion',
        ]);

        $min = (float) ConfiguracionServicio::param($b, 'porteriaConfianzaMin');
        if (! Placa::valida($placa)) {
            return $this->excepcion($ev, 'La lectura no tiene forma de placa.');
        }
        if ($conf !== null && $conf < $min) {
            return $this->excepcion($ev, 'Lectura dudosa ('.round($conf).' % de confianza).');
        }

        return $this->emparejar($b, $ev, $actor);
    }

    /** Empareja la lectura con la cita y mueve el patio. */
    protected function emparejar(Bodega $b, EventoPorteria $ev, Actor $actor, bool $corregido = false): EventoPorteria
    {
        $estado = $corregido ? 'corregido' : 'emparejado';
        try {
            if ($ev->PORT_SENTIDO === 'entrada') {
                [$c, $como, $sinCita] = $this->citas->llegada($b, $ev->PORT_PLACA, null, $ev->PORT_FECHA, $actor);
                $ev->fill(['CITA_ID' => $c->CITA_ID, 'PORT_ESTADO' => $sinCita && ! $corregido ? 'excepcion' : $estado,
                    'PORT_MOTIVO' => $sinCita && ! $corregido ? 'Llegó sin cita: confirma que es el camión correcto.' : null])->save();
            } else {
                $c = $this->citas->visitaAbierta($b, $ev->PORT_PLACA);
                if (! $c) {
                    return $this->excepcion($ev, 'Salió una placa sin visita abierta.');
                }
                $avisos = $this->citas->salida($b, $c, $ev->PORT_FECHA, $actor);
                $ev->fill(['CITA_ID' => $c->CITA_ID, 'PORT_ESTADO' => $avisos && ! $corregido ? 'excepcion' : $estado, 'PORT_MOTIVO' => $avisos ? implode(' ', $avisos) : null])->save();
            }
        } catch (\DomainException $e) {
            return $this->excepcion($ev, $e->getMessage());
        }
        TiempoReal::avisar($b->BODE_ID, 'porteria', ['id' => $ev->PORT_ID]);

        return $ev;
    }

    protected function excepcion(EventoPorteria $ev, string $motivo): EventoPorteria
    {
        $ev->fill(['PORT_ESTADO' => 'excepcion', 'PORT_MOTIVO' => mb_substr($motivo, 0, 200)])->save();
        BitacoraServicio::registrar($ev->BODE_ID, 'porteria', 'Portería: '.$ev->PORT_SENTIDO.' de '.($ev->PORT_PLACAORIGINAL ?: $ev->PORT_PLACA).' — '.$motivo, [], new Actor(null, 'Cámara de portería'));
        TiempoReal::avisar($ev->BODE_ID, 'porteria', ['id' => $ev->PORT_ID, 'excepcion' => true]);

        return $ev;
    }

    /** Una persona confirma o corrige la placa y la lectura se vuelve a emparejar. */
    public function corregir(EventoPorteria $ev, ?string $placa = null, ?Actor $actor = null): EventoPorteria
    {
        $actor ??= Actor::actual();
        $b = Bodega::findOrFail($ev->BODE_ID);
        $nueva = $placa ? Placa::normalizar($placa) : $ev->PORT_PLACA;
        if (! Placa::valida($nueva)) {
            throw new \DomainException('Esa placa no tiene un formato válido (ej. ABC123).');
        }
        // Una excepción que ya movió el patio (llegó sin cita, salió con alerta) solo se confirma.
        if ($ev->CITA_ID && $nueva === $ev->PORT_PLACA) {
            $ev->fill(['PORT_ESTADO' => 'corregido', 'PORT_CORREGIDOPOR' => $actor->nombre, 'PORT_CORREGIDOAT' => now()])->save();
        } else {
            $ev->fill(['PORT_PLACA' => $nueva, 'PORT_CORREGIDOPOR' => $actor->nombre, 'PORT_CORREGIDOAT' => now()])->save();
            $ev = $this->emparejar($b, $ev, $actor, true);
        }
        BitacoraServicio::registrar($b->BODE_ID, 'porteria', "{$actor->nombre} confirmó la lectura de portería {$nueva} ({$ev->PORT_SENTIDO})", [], $actor);

        return $ev;
    }

    public function descartar(EventoPorteria $ev, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        $ev->fill(['PORT_ESTADO' => 'descartado', 'PORT_CORREGIDOPOR' => $actor->nombre, 'PORT_CORREGIDOAT' => now()])->save();
        TiempoReal::avisar($ev->BODE_ID, 'porteria', ['id' => $ev->PORT_ID]);
    }

    public function vista(EventoPorteria $e): array
    {
        return ['id' => $e->PORT_ID, 'placa' => $e->PORT_PLACA, 'original' => $e->PORT_PLACAORIGINAL, 'sentido' => $e->PORT_SENTIDO, 'fecha' => $e->ms('PORT_FECHA'),
            'camara' => $e->PORT_CAMARA, 'confianza' => $e->PORT_CONFIANZA, 'foto' => $e->PORT_FOTO, 'citaId' => $e->CITA_ID, 'estado' => $e->PORT_ESTADO,
            'motivo' => $e->PORT_MOTIVO, 'corregidoPor' => $e->PORT_CORREGIDOPOR,
            // Lo que se identificó con la placa (la cita y el camión de los marbetes): no hay que buscarlo a mano.
            'camion' => $e->cita?->CITA_ETIQUETA, 'puerta' => $e->cita?->CITA_PUERTA, 'citaHora' => $e->cita?->CITA_INICIO?->format('H:i')];
    }

    /** Últimas lecturas y las excepciones abiertas. */
    public function tablero(Bodega $b, int $limite = 80): array
    {
        return [
            'excepciones' => EventoPorteria::where('BODE_ID', $b->BODE_ID)->where('PORT_ESTADO', 'excepcion')->where('PORT_FECHA', '>=', now()->subDays(2))
                ->with('cita')->orderByDesc('PORT_FECHA')->get()->map(fn ($e) => $this->vista($e))->all(),
            'eventos' => EventoPorteria::with('cita')->where('BODE_ID', $b->BODE_ID)->orderByDesc('PORT_FECHA')->limit($limite)->get()->map(fn ($e) => $this->vista($e))->all(),
        ];
    }
}
