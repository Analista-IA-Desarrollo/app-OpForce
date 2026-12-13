<?php

namespace App\Modulos\Tic\Backend\Servicios\Encuesta;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\Encuesta;
use App\Modulos\Tic\Backend\Modelos\EncuestaRespuesta;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\EncuestaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Encuesta trimestral de sistemas (§3.12, §4.10): rondas, destinatarios del directorio, envío con enlace personal
 * (TIER_TOKEN aleatorio de 40 caracteres, sin vencimiento: depende de que la ronda esté abierta y sin responder),
 * recordatorio, cierre, programación y resultados. La página pública responde con responder().
 * El envío automático de las programadas y el recordatorio a los N días son de la fase 3 (tic:encuestas).
 */
class EncuestaAdminServicio
{
    public static function hoy(): string
    {
        return now()->format('Y-m-d');
    }

    /** encAbierta_: Abierta y sin pasar la fecha de cierre. */
    public static function abierta(Encuesta $r): bool
    {
        $c = $r->TIEN_CIERRA ? substr((string) $r->TIEN_CIERRA, 0, 10) : '';

        return $r->TIEN_ESTADO === 'Abierta' && ($c === '' || self::hoy() <= $c);
    }

    public static function sistemas(Encuesta $r): array
    {
        return EncuestaServicio::sistemas($r->TIEN_SISTEMAS ?: ConfiguracionTiServicio::get('encuesta_sistemas'));
    }

    /** encEmpresaDe_: la primera compañía de la plataforma cuya primera palabra aparece en el texto. */
    public static function empresaDe(?string $txt): string
    {
        $t = mb_strtolower(Texto::sinTildes((string) $txt));
        foreach (PlataformaTiCatalogo::EMPRESAS as $e) {
            if (str_contains($t, mb_strtolower(Texto::sinTildes(Str::before($e, ' '))))) {
                return $e;
            }
        }

        return '';
    }

    public function hayDirectorio(): bool
    {
        return DB::table('TIC_DIRECTORIO')->whereNull('TIDI_FECHAELIMINADO')->exists();
    }

    /** encDestinatarios_: directorio activo de las compañías de encuesta_empresas, sin repetir correo. null = sin directorio. */
    public function destinatarios(): ?array
    {
        if (! $this->hayDirectorio()) {
            return null;
        }
        $toks = array_values(array_filter(array_map(fn ($x) => mb_strtolower(Texto::sinTildes(trim($x))), preg_split('/[;,]+/', (string) ConfiguracionTiServicio::get('encuesta_empresas', 'Proservis;Siamo;Affine')))));
        $out = [];
        foreach (DB::table('TIC_DIRECTORIO')->whereNull('TIDI_FECHAELIMINADO')->where('TIDI_ACTIVO', true)->orderBy('TIDI_NOMBRE')->get() as $p) {
            $e = mb_strtolower(Texto::sinTildes((string) $p->TIDI_EMPRESA));
            if ($toks && ! array_filter($toks, fn ($t) => str_contains($e, $t))) {
                continue;
            }
            $c = mb_strtolower($p->TIDI_CORREO);
            $out[$c] ??= ['correo' => $c, 'nombre' => $p->TIDI_NOMBRE, 'empresa' => self::empresaDe($p->TIDI_EMPRESA) ?: (string) $p->TIDI_EMPRESA];
        }
        $out = array_values($out);
        usort($out, fn ($a, $b) => strcmp($a['empresa'], $b['empresa']) ?: strcmp($a['nombre'], $b['nombre']));

        return $out;
    }

    /** Datos de la pantalla de administración. */
    public function pantalla(): array
    {
        $per = EncuestaServicio::periodo(self::hoy());
        $dest = $this->destinatarios();
        $rondas = Encuesta::whereIn('TIEN_ESTADO', ['Abierta', 'Cerrada'])->orderByDesc('TIEN_CREADA')->orderByDesc('TIEN_ID')->get();
        $resp = EncuestaRespuesta::whereIn('TIEN_ID', $rondas->pluck('TIEN_ID'))->get(['TIEN_ID', 'TIER_RESPONDIO', 'TIER_CALIFICACIONES'])->groupBy('TIEN_ID');
        $lista = $rondas->map(function (Encuesta $r) use ($resp) {
            $rs = EncuestaServicio::resumen(($resp[$r->TIEN_ID] ?? collect())->map(fn ($x) => ['Respondio' => $x->TIER_RESPONDIO, 'Calificaciones' => $x->TIER_CALIFICACIONES])->all(), self::sistemas($r));

            return ['r' => $r, 'estado' => self::abierta($r) ? 'Abierta' : 'Cerrada', 'resumen' => $rs];
        });

        return [
            'periodo' => $per['periodo'], 'sistemas' => EncuestaServicio::sistemas(ConfiguracionTiServicio::get('encuesta_sistemas')),
            'empresasCfg' => (string) ConfiguracionTiServicio::get('encuesta_empresas'), 'dias' => max(1, (int) ConfiguracionTiServicio::get('encuesta_dias_cierre', 21)),
            'enlazada' => $dest !== null, 'destinatarios' => $dest === null ? null : count($dest), 'rondas' => $lista,
            'programadas' => Encuesta::where('TIEN_ESTADO', 'Programada')->orderBy('TIEN_ENVIO')->get(),
            'hayEsteTrimestre' => Encuesta::where('TIEN_TIPO', 'Normal')->where('TIEN_YM', $per['ym'])->whereIn('TIEN_ESTADO', ['Abierta', 'Cerrada'])->exists(),
            'meta' => (float) ConfiguracionTiServicio::get('kpi_meta_22', 4.5), 'directorio' => DB::table('TIC_DIRECTORIO')->whereNull('TIDI_FECHAELIMINADO')->where('TIDI_ACTIVO', true)->count(),
            'hoy' => self::hoy(),
        ];
    }

    /** Envío a todos (ronda Normal; una sola por trimestre). */
    public function enviarTodos(string $creador): array
    {
        $per = EncuestaServicio::periodo(self::hoy());
        $ya = Encuesta::where('TIEN_TIPO', 'Normal')->where('TIEN_YM', $per['ym'])->whereIn('TIEN_ESTADO', ['Abierta', 'Cerrada'])->first();
        if ($ya) {
            throw ValidationException::withMessages(['encuesta' => 'Ya se envió la encuesta de '.$per['periodo'].' ('.$ya->TIEN_NOMBRE.'). Usa «Recordar a quienes faltan» en esa encuesta.']);
        }
        $dest = $this->destinatarios();
        if ($dest === null) {
            throw ValidationException::withMessages(['encuesta' => 'Primero carga el directorio de correos corporativos.']);
        }

        return $this->crearRonda('Normal', $dest, false, $creador);
    }

    /** Envío de prueba a una persona (no cuenta en el indicador). */
    public function enviarUno(string $correo, ?string $nombre, string $creador): array
    {
        $correo = Texto::correo($correo);
        if (! $correo) {
            throw ValidationException::withMessages(['correo' => 'Escribe un correo válido.']);
        }
        $p = DB::table('TIC_DIRECTORIO')->where('TIDI_CORREO', $correo)->first();
        $r = $this->crearRonda('Prueba', [['correo' => $correo, 'nombre' => mb_substr(trim((string) $nombre), 0, 80) ?: ($p->TIDI_NOMBRE ?? ''), 'empresa' => $p ? self::empresaDe($p->TIDI_EMPRESA) : '']], false, $creador);
        if (! $r['enviados']) {
            throw ValidationException::withMessages(['correo' => 'No pude enviar el correo. Revisa el último error en «Últimas notificaciones» (Administración).']);
        }

        return $r;
    }

    /** encCrearRonda_: crea la ronda, una invitación con enlace personal por persona y envía los correos. */
    public function crearRonda(string $tipo, array $destinatarios, bool $auto, string $creador, ?string $cierre = null, ?Encuesta $programada = null): array
    {
        if (! $destinatarios) {
            throw ValidationException::withMessages(['encuesta' => 'No hay a quién enviarle la encuesta.']);
        }
        $hoy = self::hoy();
        $per = EncuestaServicio::periodo($hoy);
        $dias = max(1, (int) ConfiguracionTiServicio::get('encuesta_dias_cierre', 21));
        $r = DB::transaction(function () use ($tipo, $destinatarios, $auto, $creador, $cierre, $programada, $per, $hoy, $dias) {
            $r = $programada ?? new Encuesta;
            $r->fill([
                'TIEN_PERIODO' => $per['periodo'], 'TIEN_YM' => $per['ym'], 'TIEN_NOMBRE' => 'Encuesta de sistemas '.$per['periodo'].($tipo === 'Prueba' ? ' (prueba)' : ''),
                'TIEN_TIPO' => $tipo, 'TIEN_ESTADO' => 'Abierta', 'TIEN_CREADA' => now(), 'TIEN_CIERRA' => $cierre ?: date('Y-m-d', strtotime($hoy.' +'.$dias.' days')),
                'TIEN_SISTEMAS' => EncuestaServicio::sistemas(ConfiguracionTiServicio::get('encuesta_sistemas')), 'TIEN_CREADOR' => $creador, 'TIEN_AUTO' => $auto,
            ])->save();
            foreach ($destinatarios as $d) {
                EncuestaRespuesta::create([
                    'TIEN_ID' => $r->TIEN_ID, 'TIER_CORREO' => mb_substr($d['correo'], 0, 150), 'TIER_NOMBRE' => mb_substr((string) ($d['nombre'] ?? ''), 0, 150) ?: null,
                    'TIER_EMPRESA' => mb_substr((string) ($d['empresa'] ?? ''), 0, 80) ?: null, 'EMPL_ID' => ConfiguracionTiServicio::emplId($d['empresa'] ?? null),
                    'TIER_ENVIADA' => now(), 'TIER_TOKEN' => Str::random(40),
                ]);
            }

            return $r;
        });
        $ok = $mal = 0;
        foreach (EncuestaRespuesta::where('TIEN_ID', $r->TIEN_ID)->get() as $x) {
            $this->correo($x, $r, false) ? $ok++ : $mal++;
        }

        return ['ronda' => $r, 'invitados' => count($destinatarios), 'enviados' => $ok, 'fallidos' => $mal];
    }

    /** encRecordar_: reenvía el enlace a quienes no han respondido. */
    public function recordar(Encuesta $r): int
    {
        if (! self::abierta($r)) {
            throw ValidationException::withMessages(['encuesta' => 'Esa encuesta ya está cerrada.']);
        }
        $n = 0;
        foreach (EncuestaRespuesta::where('TIEN_ID', $r->TIEN_ID)->whereNull('TIER_RESPONDIO')->get() as $x) {
            $n += $this->correo($x, $r, true) ? 1 : 0;
        }
        $r->update(['TIEN_RECORDADA' => now()]);

        return $n;
    }

    public function cerrar(Encuesta $r): void
    {
        $r->update(['TIEN_ESTADO' => 'Cerrada']);
    }

    /** api_encuestaProgramar (gs:7013). */
    public function programar(array $d, string $creador): Encuesta
    {
        $envio = substr((string) ($d['envio'] ?? ''), 0, 10);
        $cierre = substr((string) ($d['cierre'] ?? ''), 0, 10);
        $fecha = fn ($x) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $x) && strtotime($x);
        if (! $fecha($envio) || ! $fecha($cierre)) {
            throw ValidationException::withMessages(['envio' => 'Elige la fecha de envío y la de cierre.']);
        }
        if ($envio < self::hoy()) {
            throw ValidationException::withMessages(['envio' => 'La fecha de envío no puede ser anterior a hoy.']);
        }
        if ($cierre <= $envio) {
            throw ValidationException::withMessages(['cierre' => 'El cierre debe ser después del envío.']);
        }
        if ((strtotime($cierre) - strtotime($envio)) / 86400 > 90) {
            throw ValidationException::withMessages(['cierre' => 'La encuesta no puede quedar abierta más de 90 días.']);
        }
        if (! $this->hayDirectorio()) {
            throw ValidationException::withMessages(['envio' => 'Primero carga el directorio de correos corporativos.']);
        }
        if (Encuesta::where('TIEN_ESTADO', 'Programada')->whereDate('TIEN_ENVIO', $envio)->exists()) {
            throw ValidationException::withMessages(['envio' => 'Ya hay un envío programado para ese día.']);
        }
        $per = EncuestaServicio::periodo($envio);

        return Encuesta::create(['TIEN_PERIODO' => $per['periodo'], 'TIEN_YM' => $per['ym'], 'TIEN_NOMBRE' => 'Envío programado', 'TIEN_TIPO' => 'Normal', 'TIEN_ESTADO' => 'Programada',
            'TIEN_ENVIO' => $envio, 'TIEN_CIERRA' => $cierre, 'TIEN_REPETIR' => in_array($d['repetir'] ?? '', ['SI', '1', 1, true], true), 'TIEN_CREADOR' => $creador, 'TIEN_AUTO' => true]);
    }

    public function quitar(Encuesta $r): void
    {
        if ($r->TIEN_ESTADO !== 'Programada') {
            throw ValidationException::withMessages(['encuesta' => 'Ese envío ya no está programado.']);
        }
        $r->update(['TIEN_ESTADO' => 'Cancelada']);
    }

    /** api_encuestaResultados (gs:6949). */
    public function resultados(Encuesta $r): array
    {
        $sis = self::sistemas($r);
        $resp = EncuestaRespuesta::where('TIEN_ID', $r->TIEN_ID)->orderBy('TIER_NOMBRE')->get();
        $rs = EncuestaServicio::resumen($resp->map(fn ($x) => ['Respondio' => $x->TIER_RESPONDIO, 'Calificaciones' => $x->TIER_CALIFICACIONES])->all(), $sis);
        $detalle = array_fill_keys($sis, []);
        $pendientes = [];
        $comentarios = [];
        foreach ($resp as $x) {
            if (! $x->TIER_RESPONDIO) {
                $pendientes[] = ['nombre' => $x->TIER_NOMBRE ?: $x->TIER_CORREO, 'correo' => $x->TIER_CORREO];

                continue;
            }
            $cal = EncuestaServicio::json($x->TIER_CALIFICACIONES);
            $com = EncuestaServicio::json($x->TIER_COMENTARIOS);
            foreach ($sis as $s) {
                if (! array_key_exists($s, $cal)) {
                    continue;
                }
                $item = ['quien' => $x->TIER_NOMBRE ?: $x->TIER_CORREO, 'correo' => $x->TIER_CORREO, 'empresa' => $x->TIER_EMPRESA, 'nota' => $cal[$s] === 'NA' ? null : (float) $cal[$s], 'texto' => (string) ($com[$s] ?? '')];
                $detalle[$s][] = $item;
                if ($item['texto'] !== '') {
                    $comentarios[] = $item + ['sistema' => $s];
                }
            }
        }
        foreach ($detalle as &$l) {
            usort($l, fn ($a, $b) => ($a['nota'] ?? 9) <=> ($b['nota'] ?? 9) ?: strcmp($a['quien'], $b['quien']));
        }
        unset($l);

        return ['ronda' => $r, 'estado' => self::abierta($r) ? 'Abierta' : 'Cerrada', 'resumen' => $rs, 'detalle' => $detalle, 'comentarios' => $comentarios,
            'pendientes' => $pendientes, 'meta' => (float) ConfiguracionTiServicio::get('kpi_meta_22', 4.5), 'sistemas' => $sis];
    }

    /* ======================================================== página pública */

    /** Estado del enlace: [respuesta, ronda, estado: ok|respondida|cerrada|invalida]. */
    public function porToken(string $token): array
    {
        $x = strlen($token) === 40 ? EncuestaRespuesta::where('TIER_TOKEN', $token)->first() : null;
        $r = $x ? Encuesta::find($x->TIEN_ID) : null;
        if (! $x || ! $r) {
            return [null, null, 'invalida'];
        }
        if ($x->TIER_RESPONDIO) {
            return [$x, $r, 'respondida'];
        }

        return [$x, $r, self::abierta($r) ? 'ok' : 'cerrada'];
    }

    /** api_encuestaResponder (gs:6885). La identidad la da el enlace. */
    public function responder(string $token, array $calif, array $coment): void
    {
        DB::transaction(function () use ($token, $calif, $coment) {
            [$x, $r, $estado] = $this->porToken($token);
            if ($estado === 'invalida') {
                throw ValidationException::withMessages(['encuesta' => 'No encontré esta encuesta.']);
            }
            $x = EncuestaRespuesta::whereKey($x->TIER_ID)->lockForUpdate()->first();
            if ($estado === 'respondida' || $x->TIER_RESPONDIO) {
                throw ValidationException::withMessages(['encuesta' => 'Ya respondiste esta encuesta. ¡Gracias!']);
            }
            if ($estado === 'cerrada') {
                throw ValidationException::withMessages(['encuesta' => 'La encuesta ya cerró.']);
            }
            $cal = $com = [];
            $alguna = false;
            foreach (self::sistemas($r) as $i => $s) {
                $v = mb_strtoupper(trim((string) ($calif[$i] ?? '')));
                if ($v !== 'NA' && ! preg_match('/^[1-5]$/', $v)) {
                    throw ValidationException::withMessages(['encuesta' => 'Falta calificar «'.$s.'» (o marcar No aplica).']);
                }
                $cal[$s] = $v === 'NA' ? 'NA' : (int) $v;
                $alguna = $alguna || $v !== 'NA';
                $t = mb_substr(trim((string) ($coment[$i] ?? '')), 0, 500);
                if ($t !== '') {
                    $com[$s] = $t;
                }
            }
            if (! $alguna) {
                throw ValidationException::withMessages(['encuesta' => 'Califica al menos un sistema: si no usas ninguno, no necesitas responder.']);
            }
            $x->update(['TIER_RESPONDIO' => now(), 'TIER_CALIFICACIONES' => $cal, 'TIER_COMENTARIOS' => $com ?: null]);
        });
    }

    /* ================================================================ correo */

    /** Correo de invitación o recordatorio (forzado: sale aunque notificaciones = NO, §0 hallazgo 12). */
    protected function correo(EncuestaRespuesta $x, Encuesta $r, bool $recordatorio): bool
    {
        $prim = Str::ucfirst(mb_strtolower(Str::before(trim((string) $x->TIER_NOMBRE).' ', ' ')));
        $link = route('tic.encuesta.publica', $x->TIER_TOKEN);
        $cierre = $r->TIEN_CIERRA ? date('d/m/Y', strtotime((string) $r->TIEN_CIERRA)) : '';
        $n = count(self::sistemas($r));
        $html = ($recordatorio ? '<p>Te recordamos la encuesta de sistemas, que todavía no has respondido.</p>' : '')
            .'<p>Hola'.($prim ? ' '.e($prim) : '').',</p>'
            .'<p>Cada tres meses el área de TI le pregunta a los usuarios cómo les va con los sistemas que usan en la compañía. Son <b>'.$n.' sistemas en una sola lista</b> y toma unos 2 minutos: califica de 1 a 5, o marca «No aplica» en los que no uses.</p>'
            .'<p style="margin:18px 0"><a href="'.e($link).'" style="background:#18509E;color:#fff;text-decoration:none;font-weight:bold;padding:11px 18px;border-radius:6px">Responder la encuesta</a></p>'
            .'<p style="color:#8b95a5;font-size:12px">'.($cierre ? 'Está abierta hasta el '.$cierre.'. ' : '').'El enlace es personal. Tus comentarios los lee el equipo de TI para mejorar.</p>';
        $asunto = $recordatorio ? 'Recordatorio: encuesta de sistemas '.$r->TIEN_PERIODO : 'Encuesta de sistemas '.$r->TIEN_PERIODO.': tu opinión cuenta';

        return self::enviar('Encuesta de sistemas', $x->TIER_CORREO, $asunto, $html, 'ER-'.$r->TIEN_ID);
    }

    /** Envía un correo HTML y lo deja en TIC_NOTIFICACIONES (Enviado / Error). */
    public static function enviar(string $tipo, string $para, string $asunto, string $html, ?string $referencia = null): bool
    {
        $resultado = 'Enviado';
        try {
            $nombre = (string) ConfiguracionTiServicio::get('correo_nombre', 'Plataforma TI');
            $responder = (string) ConfiguracionTiServicio::get('correo_responder_a', '');
            Mail::html($html, function ($m) use ($para, $asunto, $nombre, $responder) {
                $m->to($para)->subject($asunto);
                if (config('mail.from.address')) {
                    $m->from(config('mail.from.address'), $nombre ?: 'Plataforma TI');
                }
                if ($responder !== '') {
                    $m->replyTo($responder);
                }
            });
        } catch (Throwable $e) {
            $resultado = 'Error: '.mb_substr($e->getMessage(), 0, 480);
        }
        DB::table('TIC_NOTIFICACIONES')->insert(['TINF_FECHA' => now(), 'TINF_TIPO' => mb_substr($tipo, 0, 40), 'TINF_PARA' => mb_substr($para, 0, 1000),
            'TINF_ASUNTO' => mb_substr($asunto, 0, 300), 'TINF_RESULTADO' => $resultado, 'TINF_REFERENCIA' => $referencia ? mb_substr($referencia, 0, 40) : null]);

        return $resultado === 'Enviado';
    }
}
