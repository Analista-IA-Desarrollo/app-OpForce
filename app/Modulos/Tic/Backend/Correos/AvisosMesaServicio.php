<?php

namespace App\Modulos\Tic\Backend\Correos;

use App\Modulos\Tic\Backend\Modelos\Nota;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use App\Modulos\Tic\Backend\Servicios\Soporte\EquipoTiServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo;
use Illuminate\Support\Facades\DB;

/**
 * Plantillas de correo de la mesa de ayuda (§4.1, notif*_ gs:1397-1544 y bloqueTiempos_ gs:2791): caso nuevo,
 * confirmación, asignado, resuelto, cerrado, reabierto, cambio de estado, adjunto y comentario público.
 * Los botones de acción firmados del original (tomar, asignar, resolver, calificar…) son de la fase 3 (§4.11): aquí
 * cada correo lleva el enlace «Abrir el caso» en OpForce. Cada método atrapa sus errores y los deja en TIC_NOTIFICACIONES.
 */
class AvisosMesaServicio
{
    protected array $cfg;

    public function __construct(protected ?CorreoTiServicio $correo = null, ?array $cfg = null)
    {
        $this->cfg = $cfg ?? ConfiguracionTiServicio::todo();
        $this->correo ??= new CorreoTiServicio($this->cfg);
    }

    /* ------------------------------------------------------------ eventos */

    public function casoCreado(Solicitud $c): void
    {
        $this->intentar('Caso nuevo', $c, function () use ($c) {
            $d = $this->datos($c);
            $cuerpo = '<p>Se registró un caso ('.CorreoTiServicio::e($d['origen']).').</p>'.$this->detalle($c)
                .($c->TISO_DESCRIPCION ? '<p style="color:#aab3c0">'.nl2br(CorreoTiServicio::e($c->TISO_DESCRIPCION)).'</p>' : '');
            if (! $c->TISO_ASIGNADO && ! $c->TISO_RESPONSABLECORREO) { // si nació asignado, el aviso de asignación cubre al equipo
                $tomar = strtoupper((string) ($this->cfg['caso_tomar'] ?? 'SI')) !== 'NO';
                foreach (EquipoTiServicio::correos($tomar ? ['Admin', 'Equipo'] : ['Admin']) as $a) { // uno por persona, como el original
                    $this->enviar('Caso nuevo', [$a], 'Nuevo caso '.$d['id'].' · '.$d['prioridad'].' · '.$c->TISO_EMPRESA, 'Nuevo caso de soporte',
                        $cuerpo.$this->tiempos($c, true), $c, $tomar ? 'Tomar el caso' : 'Asignar el caso');
                }
            }
            if ($d['correoSol']) {
                $this->enviar('Confirmación', [$d['correoSol']], 'Recibimos tu solicitud '.$d['id'], 'Recibimos tu solicitud',
                    '<p>Hola '.CorreoTiServicio::e($c->TISO_SOLICITANTENOMBRE).', registramos tu caso y el equipo de TI lo atenderá según su prioridad.</p>'.$this->tiempos($c, false).$this->detalle($c), $c);
            }
        });
    }

    public function casoAsignado(Solicitud $c, ?string $autoMotivo = null): void
    {
        $this->intentar('Caso asignado', $c, function () use ($c, $autoMotivo) {
            $d = $this->datos($c);
            $nombre = $d['responsable'];
            if ($d['correoResp']) {
                $this->enviar('Caso asignado', [$d['correoResp']], 'Te asignaron el caso '.$d['id'].' · '.$d['prioridad'], 'Tienes un caso asignado',
                    '<p>Te asignaron este caso de soporte.</p>'.$this->tiempos($c, true).$this->detalle($c), $c, 'Atender el caso');
            }
            if ($d['correoSol']) {
                $this->enviar('Caso asignado', [$d['correoSol']], 'Tu caso '.$d['id'].' ya tiene responsable', 'Asignamos tu caso',
                    '<p>Hola '.CorreoTiServicio::e($c->TISO_SOLICITANTENOMBRE).', <b>'.CorreoTiServicio::e($nombre).'</b> es el técnico a cargo de tu caso'
                    .($d['correoResp'] ? ' ('.CorreoTiServicio::e($d['correoResp']).')' : '').' y te contactará si necesita más información.</p>'.$this->tiempos($c, false).$this->detalle($c), $c);
            }
            $tomar = strtoupper((string) ($this->cfg['caso_tomar'] ?? 'SI')) !== 'NO';
            $equipo = array_diff(EquipoTiServicio::correos($tomar ? ['Admin', 'Equipo'] : ['Admin']), [$d['correoResp']]);
            $this->enviar('Movimiento', $equipo, 'Caso '.$d['id'].' asignado a '.$nombre, 'Caso asignado',
                '<p>El caso fue asignado a <b>'.CorreoTiServicio::e($nombre).'</b>'.($autoMotivo ? ' automáticamente ('.CorreoTiServicio::e($autoMotivo).')' : '').'.</p>'.$this->detalle($c), $c);
        });
    }

    public function casoResuelto(Solicitud $c): void
    {
        $this->intentar('Caso resuelto', $c, function () use ($c) {
            $d = $this->datos($c);
            // «Responder y marcar resuelto»: la respuesta va en el mismo correo como la solución.
            $solucion = (string) DB::table('TIC_SOLICITUDES_NOTAS')->where('TISO_ID', $c->TISO_ID)->where('TISN_EVENTO', 'solucion')
                ->whereNull('TISN_FECHAELIMINADO')->orderByDesc('TISN_ID')->value('TISN_TEXTO');
            $cita = $solucion !== '' ? '<p><b>Solución:</b></p>'.CorreoTiServicio::cita($solucion) : '';
            if ($d['correoSol']) {
                $this->enviar('Caso resuelto', [$d['correoSol']], 'Tu caso '.$d['id'].' fue resuelto: confirma el cierre', 'Tu caso fue resuelto',
                    '<p>Hola '.CorreoTiServicio::e($c->TISO_SOLICITANTENOMBRE).', el equipo de TI marcó tu caso como resuelto el '.CorreoTiServicio::e($this->fmt($c->TISO_FECHARESOLUCION)).'.</p>'.$cita
                    .'<p>Por favor <b>confirma el cierre</b> y califica la atención. Si el problema continúa, pulsa <b>No quedó resuelto</b> y cuéntanos qué pasa.</p>'.$this->detalle($c), $c, 'Confirmar o reabrir');
            }
            $this->enviar('Movimiento', $this->equipoCaso($c), 'Caso '.$d['id'].' resuelto, pendiente de confirmación', 'Caso resuelto',
                '<p>El caso quedó <b>Resuelto</b> y está pendiente de que el solicitante confirme el cierre.</p>'.$this->detalle($c), $c);
        });
    }

    public function casoCerrado(Solicitud $c, string $quien = ''): void
    {
        $this->intentar('Caso cerrado', $c, function () use ($c, $quien) {
            $this->enviar('Caso cerrado', $this->equipoCaso($c), 'Caso '.$c->codigo.' cerrado', 'Caso cerrado',
                '<p>El caso fue cerrado'.($quien ? ' por <b>'.CorreoTiServicio::e($quien).'</b>' : '').'.</p>'.$this->detalle($c), $c);
        });
    }

    public function casoReabierto(Solicitud $c, string $motivo, int $veces = 1): void
    {
        $this->intentar('Caso reabierto', $c, function () use ($c, $motivo, $veces) {
            $d = $this->datos($c);
            $cita = CorreoTiServicio::cita($motivo, '#E8457A');
            $tec = $d['responsable'] ?: 'nadie';
            $admins = EquipoTiServicio::correos(['Admin']);
            $rep = $veces >= 2;
            foreach ($admins as $a) {
                $this->enviar('Caso reabierto', [$a], 'Caso '.$d['id'].($rep ? ' reabierto por segunda vez' : ' reabierto: no quedó resuelto'), 'El solicitante rechazó la solución',
                    '<p><b>'.CorreoTiServicio::e($c->TISO_SOLICITANTENOMBRE).'</b> indica que el problema <b>no quedó resuelto</b>'.($rep ? ' (es la vez número '.$veces.')' : '').'. El caso sigue a cargo de <b>'
                    .CorreoTiServicio::e($tec).'</b>'.($rep ? ', pero ya falló más de una vez: si quieres, cámbialo de técnico.' : ', que ya recibió el motivo.').'</p>'.$cita.$this->tiempos($c, true).$this->detalle($c),
                    $c, $rep ? 'Reasignar el caso' : 'Abrir el caso');
            }
            $otros = array_diff($this->equipoCaso($c), $admins);
            if ($otros) {
                $this->enviar('Caso reabierto', $otros, 'Caso '.$d['id'].' reabierto por el solicitante', 'El solicitante reabrió el caso',
                    '<p>El solicitante indica que el problema <b>no quedó resuelto</b>:</p>'.$cita.$this->tiempos($c, true).$this->detalle($c), $c);
            }
        });
    }

    public function cambioEstado(Solicitud $c, string $antes): void
    {
        $this->intentar('Cambio de estado', $c, function () use ($c, $antes) {
            $d = $this->datos($c);
            if ($d['correoSol']) {
                $this->enviar('Cambio de estado', [$d['correoSol']], 'Tu caso '.$d['id'].' ahora está '.$d['estado'], 'Actualizamos tu caso',
                    '<p>Hola '.CorreoTiServicio::e($c->TISO_SOLICITANTENOMBRE).', tu caso pasó de <b>'.CorreoTiServicio::e($antes).'</b> a <b>'.CorreoTiServicio::e($d['estado']).'</b>.</p>'.$this->detalle($c), $c);
            }
            $this->enviar('Movimiento', $this->equipoCaso($c), 'Caso '.$d['id'].': '.$antes.' → '.$d['estado'], 'Cambio de estado',
                '<p>El estado pasó de <b>'.CorreoTiServicio::e($antes).'</b> a <b>'.CorreoTiServicio::e($d['estado']).'</b>.</p>'.$this->detalle($c), $c);
        });
    }

    public function adjuntos(Solicitud $c, array $nombres, string $autor, bool $esSolicitante): void
    {
        $this->intentar('Adjunto', $c, function () use ($c, $nombres, $autor, $esSolicitante) {
            $d = $this->datos($c);
            $dest = $this->equipoCaso($c);
            if (! $esSolicitante && $d['correoSol']) {
                $dest[] = $d['correoSol'];
            }
            $this->enviar('Adjunto', $dest, 'Nuevo adjunto en '.$d['id'], 'Nuevo archivo adjunto',
                '<p><b>'.CorreoTiServicio::e($autor).'</b> adjuntó '.count($nombres).' archivo(s) al caso '.CorreoTiServicio::e($d['id']).':</p>'.CorreoTiServicio::lista($nombres).$this->detalle($c), $c);
        });
    }

    public function comentario(Solicitud $c, Nota $n, bool $esSolicitante): void
    {
        if ($n->TISN_TIPO !== 'comentario') {
            return; // solo los públicos
        }
        $this->intentar('Comentario', $c, function () use ($c, $n, $esSolicitante) {
            $d = $this->datos($c);
            $autor = (string) ($n->TISN_AUTORNOMBRE ?: 'Usuario');
            $cuerpo = '<p><b>'.CorreoTiServicio::e($autor).'</b> comentó en el caso '.CorreoTiServicio::e($d['id']).' ('.CorreoTiServicio::e($c->TISO_TITULO).'):</p>'.CorreoTiServicio::cita((string) $n->TISN_TEXTO);
            if ($esSolicitante) {
                $this->enviar('Comentario', $this->equipoCaso($c), 'Respuesta del solicitante en '.$d['id'], 'El solicitante respondió', $cuerpo, $c);

                return;
            }
            if ($d['correoSol']) {
                $this->enviar('Comentario', [$d['correoSol']], 'Novedad en tu caso '.$d['id'], 'Hay una novedad en tu caso', $cuerpo, $c);
            }
            $autorCorreo = $n->USER_ID ? mb_strtolower((string) DB::table('users')->where('id', $n->USER_ID)->value('email')) : '';
            $copia = array_diff(EquipoTiServicio::correos(['Admin']), [$autorCorreo]);
            if ($copia) {
                $this->enviar('Movimiento', $copia, 'Comentario en '.$d['id'].' de '.$autor, 'Comentario en un caso', $cuerpo, $c);
            }
        });
    }

    /* ------------------------------------------------------------ piezas */

    protected function datos(Solicitud $c): array
    {
        $correoResp = $c->TISO_ASIGNADO ? mb_strtolower((string) DB::table('users')->where('id', $c->TISO_ASIGNADO)->value('email')) : mb_strtolower((string) $c->TISO_RESPONSABLECORREO);
        $correoSol = mb_strtolower(trim((string) ($c->TISO_SOLICITANTECORREO ?: ($c->USER_ID ? DB::table('users')->where('id', $c->USER_ID)->value('email') : ''))));

        return [
            'id' => $c->codigo, 'prioridad' => MesaCatalogo::prioridad($c->TISO_PRIORIDAD), 'estado' => MesaCatalogo::estado($c->TISO_ESTADO),
            'origen' => match ($c->TISO_ORIGEN) {
                'formulario' => 'Formulario', 'correo-qr' => 'QR del equipo', default => 'Manual'
            },
            'responsable' => ($c->TISO_ASIGNADO || $c->TISO_RESPONSABLECORREO) ? EquipoTiServicio::nombre($c->TISO_ASIGNADO, $c->TISO_RESPONSABLECORREO) : '',
            'correoResp' => filter_var($correoResp, FILTER_VALIDATE_EMAIL) ? $correoResp : '', 'correoSol' => filter_var($correoSol, FILTER_VALIDATE_EMAIL) ? $correoSol : '',
        ];
    }

    /** Responsable del caso + administradores (reciben copia de todos los movimientos). */
    protected function equipoCaso(Solicitud $c): array
    {
        $d = EquipoTiServicio::correos(['Admin']);
        if ($r = $this->datos($c)['correoResp']) {
            $d[] = $r;
        }

        return array_values(array_unique($d));
    }

    /** detalleCaso_ (gs:1397). */
    public function detalle(Solicitud $c): string
    {
        $d = $this->datos($c);

        return CorreoTiServicio::tabla([
            CorreoTiServicio::fila('Caso', $d['id']), CorreoTiServicio::fila('Asunto', $c->TISO_TITULO), CorreoTiServicio::fila('Compañía', $c->TISO_EMPRESA),
            CorreoTiServicio::fila('Línea', $c->TISO_LINEA), CorreoTiServicio::fila('Prioridad', $d['prioridad']), CorreoTiServicio::fila('Estado', $d['estado']),
            CorreoTiServicio::fila('Solicitante', $c->TISO_SOLICITANTENOMBRE), CorreoTiServicio::fila('Técnico a cargo', $d['responsable'] ?: 'Sin asignar'),
            CorreoTiServicio::fila('Respuesta antes de', $this->fmt($c->TISO_VENCERESPUESTA)), CorreoTiServicio::fila('Solución antes de', $this->fmt($c->TISO_VENCESOLUCION)),
        ]);
    }

    /** bloqueTiempos_ (gs:2791): tiempos totales para quien pidió; lo que le queda al equipo desde ahora. */
    public function tiempos(Solicitud $c, bool $paraTecnico): string
    {
        $cre = MesaCatalogo::f($c->TISO_FECHACREADO);
        $lr = MesaCatalogo::f($c->TISO_VENCERESPUESTA);
        $ls = MesaCatalogo::f($c->TISO_VENCESOLUCION);
        if (! $cre || ! $lr || ! $ls) {
            return '';
        }
        $cal = new CalendarioLaboralServicio($this->cfg);
        $ahora = Fecha::ahora();
        $prio = CorreoTiServicio::e(MesaCatalogo::prioridad($c->TISO_PRIORIDAD));
        $caja = fn ($in) => '<div style="margin:14px 0 6px;padding:10px 14px;border-left:3px solid #3E8EF7;background:#10151c;color:#d7dde6">'.$in
            .'<br><span style="color:#8b95a5;font-size:12px">'.CorreoTiServicio::e($this->jornada()).'</span></div>';
        if (! $paraTecnico) {
            return $caja('<b>Tiempos para atender tu caso</b> (prioridad '.$prio.')<br>'
                .'• Primera respuesta: máximo <b>'.$this->dura($cal->horasLaborales($cre, $lr)).'</b> (antes del '.$this->fmt($c->TISO_VENCERESPUESTA).')<br>'
                .'• Solución: máximo <b>'.$this->dura($cal->horasLaborales($cre, $ls)).'</b> (antes del '.$this->fmt($c->TISO_VENCESOLUCION).')');
        }
        $resp = $c->TISO_FECHAPRIMERARESPUESTA ? 'ya respondido' : ($ahora > $lr ? '<b>vencida</b> desde el '.$this->fmt($c->TISO_VENCERESPUESTA)
            : 'quedan <b>'.$this->dura($cal->horasLaborales($ahora, $lr)).'</b> (antes del '.$this->fmt($c->TISO_VENCERESPUESTA).')');
        $sol = $ahora > $ls ? '<b>vencida</b> desde el '.$this->fmt($c->TISO_VENCESOLUCION)
            : 'quedan <b>'.$this->dura($cal->horasLaborales($ahora, $ls)).'</b> (antes del '.$this->fmt($c->TISO_VENCESOLUCION).')';

        return $caja('<b>Con qué tiempo cuentas</b> (prioridad '.$prio.')<br>• Primera respuesta: '.$resp.'<br>• Solución: '.$sol);
    }

    /** duraTxt_ (gs:2768). */
    public function dura(float $h): string
    {
        $h = max(0, round($h, 1));
        $dia = ((float) $this->cfg['jor_m_fin'] - (float) $this->cfg['jor_m_ini']) + ((float) $this->cfg['jor_t_fin'] - (float) $this->cfg['jor_t_ini']);
        $t = Texto::num($h, 1).($h == 1 ? ' hora laboral' : ' horas laborales');
        if ($dia > 0 && $h >= $dia) {
            $d = round($h / $dia, 1);
            $t .= ' (unos '.Texto::num($d, 1).($d == 1 ? ' día hábil)' : ' días hábiles)');
        }

        return $t;
    }

    /** jornadaTxt_ (gs:2784). */
    public function jornada(): string
    {
        $h = function ($x) {
            $m = (int) round((float) $x * 60);

            return intdiv($m, 60).':'.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT);
        };

        return 'Las horas se cuentan solo en la jornada laboral (lunes a viernes, '.$h($this->cfg['jor_m_ini']).' a '.$h($this->cfg['jor_m_fin'])
            .' y '.$h($this->cfg['jor_t_ini']).' a '.$h($this->cfg['jor_t_fin']).').';
    }

    protected function fmt(mixed $v): string
    {
        $d = MesaCatalogo::f($v);

        return $d ? $d->format('d/m/Y H:i') : '';
    }

    protected function enviar(string $tipo, array $para, string $asunto, string $titulo, string $cuerpo, Solicitud $c, string $boton = 'Abrir el caso'): void
    {
        $url = null;
        try {
            $url = route('tic.pti.casos.show', $c->TISO_ID);
        } catch (\Throwable) {
        }
        $this->correo->enviar($tipo, $para, $asunto, $titulo, $cuerpo, false, $c->codigo, $url, $boton);
    }

    protected function intentar(string $tipo, Solicitud $c, callable $fn): void
    {
        try {
            $fn();
        } catch (\Throwable $t) {
            report($t);
            try {
                DB::table('TIC_NOTIFICACIONES')->insert(['TINF_FECHA' => now(), 'TINF_TIPO' => $tipo, 'TINF_REFERENCIA' => $c->codigo, 'TINF_RESULTADO' => mb_substr('Error: '.$t->getMessage(), 0, 500)]);
            } catch (\Throwable) {
            }
        }
    }
}
