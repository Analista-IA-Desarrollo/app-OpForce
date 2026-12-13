<?php

namespace App\Modulos\Tic\Backend\Correos;

use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Envío de correos de la Plataforma TI (enviar_ gs:1373-1395, enviarCorreo_ gs:1348-1367), sin Gmail: Mail de Laravel.
 *  - Asunto siempre «[Plataforma TI] …»; remitente con nombre correo_nombre; responder a correo_responder_a.
 *  - Copia oculta a correo_copia si no es ya destinatario.
 *  - Destinatarios en minúsculas, sin duplicados y válidos.
 *  - Si notificaciones ≠ SI y el correo no es forzado: «Omitido: notificaciones desactivadas»; sin destinatarios:
 *    «Omitido: sin destinatario»; error: «Error: <msg>». Todo queda en TIC_NOTIFICACIONES.
 *  - Por defecto va a la cola (Mail::queue): un error de SMTP no corta la operación. $cola = false envía en el acto.
 */
class CorreoTiServicio
{
    public function __construct(protected ?array $cfg = null)
    {
        $this->cfg ??= ConfiguracionTiServicio::todo();
    }

    /** Destinatarios válidos, en minúsculas y sin duplicados. */
    public static function limpiar(array $para): array
    {
        $out = [];
        foreach ($para as $p) {
            foreach (preg_split('/[,;\s]+/', mb_strtolower(trim((string) $p))) ?: [] as $e) {
                if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) {
                    $out[$e] = true;
                }
            }
        }

        return array_keys($out);
    }

    /**
     * @return string resultado registrado (Enviado | En cola | Omitido: … | Error: …)
     */
    public function enviar(string $tipo, array $para, string $asunto, string $titulo, string $cuerpoHtml, bool $forzar = false, ?string $referencia = null,
        ?string $enlace = null, string $enlaceTexto = 'Abrir la plataforma', ?string $responderA = null, bool $cola = true): string
    {
        $para = self::limpiar($para);
        if (! $para) {
            return $this->registrar($tipo, [], $asunto, 'Omitido: sin destinatario', $referencia);
        }
        if (! $forzar && strtoupper(trim((string) ($this->cfg['notificaciones'] ?? 'SI'))) !== 'SI') {
            return $this->registrar($tipo, $para, $asunto, 'Omitido: notificaciones desactivadas', $referencia);
        }
        $copia = array_values(array_diff(self::limpiar([(string) ($this->cfg['correo_copia'] ?? '')]), $para));
        $resp = $responderA ?: (self::limpiar([(string) ($this->cfg['correo_responder_a'] ?? '')])[0] ?? null);
        $correo = new CorreoPlataformaTi($asunto, $titulo, $cuerpoHtml, $enlace ?? self::urlPlataforma(), $enlaceTexto, $resp,
            trim((string) ($this->cfg['correo_nombre'] ?? '')) ?: null);
        try {
            $m = Mail::to($para);
            if ($copia) {
                $m->bcc($copia);
            }
            $cola ? $m->queue($correo) : $m->send($correo);
            $res = $cola ? 'En cola' : 'Enviado';
        } catch (\Throwable $t) {
            report($t);
            $res = 'Error: '.mb_substr($t->getMessage(), 0, 480);
        }

        return $this->registrar($tipo, $para, $asunto, $res, $referencia);
    }

    public static function urlPlataforma(): ?string
    {
        try {
            return route('tic.pti.casos.index');
        } catch (\Throwable) {
            return null;
        }
    }

    protected function registrar(string $tipo, array $para, string $asunto, string $resultado, ?string $ref): string
    {
        try {
            DB::table('TIC_NOTIFICACIONES')->insert([
                'TINF_FECHA' => now(), 'TINF_TIPO' => mb_substr($tipo, 0, 40), 'TINF_PARA' => mb_substr(implode(', ', $para), 0, 1000),
                'TINF_ASUNTO' => mb_substr('[Plataforma TI] '.$asunto, 0, 300), 'TINF_RESULTADO' => mb_substr($resultado, 0, 500), 'TINF_REFERENCIA' => $ref ? mb_substr($ref, 0, 40) : null,
            ]);
        } catch (\Throwable) {
            // el registro nunca debe romper la operación
        }

        return $resultado;
    }

    /* ------------------------------------------------------------ piezas de HTML (fila_, tabla_, lista_) */

    public static function e(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    public static function fila(string $etq, ?string $val): string
    {
        return '<tr><td style="padding:3px 14px 3px 0;color:#8b95a5;vertical-align:top;white-space:nowrap">'.self::e($etq).'</td><td style="padding:3px 0;color:#ffffff">'.self::e($val).'</td></tr>';
    }

    public static function tabla(array $filas): string
    {
        return '<table style="border-collapse:collapse;font-size:14px;margin:6px 0">'.implode('', $filas).'</table>';
    }

    public static function lista(array $items): string
    {
        return '<ul style="margin:6px 0 10px;padding-left:18px">'.implode('', array_map(fn ($x) => '<li>'.self::e($x).'</li>', $items)).'</ul>';
    }

    public static function cita(string $texto, string $color = '#3E8EF7'): string
    {
        return '<blockquote style="margin:8px 0;padding:8px 12px;border-left:3px solid '.$color.';background:#10151c;color:#d7dde6">'.nl2br(self::e($texto)).'</blockquote>';
    }
}
