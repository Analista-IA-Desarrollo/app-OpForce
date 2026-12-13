<?php

namespace App\Integraciones\Google;

use App\Modulos\Correo\Backend\Modelos\CorreoAsistente;
use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Gmail API (REST) en nombre de UNA persona, con su propio permiso de Google.
 * Lee, etiqueta («Mi Asistente/…»), archiva, responde y reenvía. Nunca usa la cuenta de otra persona.
 */
class Gmail
{
    const API = 'https://gmail.googleapis.com/gmail/v1/users/me';

    protected ?array $etiquetas = null;

    public function __construct(protected CorreoAsistente $asistente) {}

    protected function http()
    {
        return Http::withToken(GoogleOAuth::tokenAcceso($this->asistente))->acceptJson()->timeout(30);
    }

    protected function ok(Response $r, string $que): array
    {
        if ($r->status() === 401) {
            throw new GoogleException('Google rechazó el acceso a tu Gmail. Vuelve a conectarlo.', 401);
        }
        if ($r->status() === 403 && str_contains((string) $r->body(), 'insufficient')) {
            throw new GoogleException('Falta un permiso de Gmail. Vuelve a conectar tu cuenta y acepta todos los permisos.', 401);
        }
        if (! $r->successful()) {
            throw new GoogleException("Gmail no pudo $que: ".($r->json('error.message') ?? $r->status()));
        }

        return $r->json() ?? [];
    }

    public function perfil(): array
    {
        return $this->ok($this->http()->get(self::API.'/profile'), 'leer tu perfil');
    }

    // ───────────────────────── Leer ─────────────────────────

    /** Mensajes normalizados (el formato que usa el motor del asistente). */
    public function listar(string $consulta, int $max = 60): array
    {
        $lista = $this->ok($this->http()->get(self::API.'/messages', ['q' => $consulta, 'maxResults' => min(100, $max)]), 'listar tus correos');
        $ids = array_column($lista['messages'] ?? [], 'id');
        if (! $ids) {
            return [];
        }
        $token = GoogleOAuth::tokenAcceso($this->asistente);
        $respuestas = [];
        foreach (array_chunk($ids, 15) as $grupo) {
            $rs = Http::pool(fn (Pool $p) => array_map(
                fn ($id) => $p->as($id)->withToken($token)->acceptJson()->timeout(30)->get(self::API.'/messages/'.$id, ['format' => 'full']),
                $grupo
            ));
            foreach ($grupo as $id) {
                $r = $rs[$id] ?? null;
                if ($r instanceof Response && $r->successful()) {
                    $respuestas[] = $r->json();
                }
            }
        }
        $nombres = $this->nombresEtiquetasApp();

        return array_map(fn ($m) => $this->normalizar($m, $nombres, false), $respuestas);
    }

    /** Conversación completa, con el HTML original de cada mensaje (para leerla tal cual). */
    public function hilo(string $hiloId): array
    {
        $t = $this->ok($this->http()->get(self::API.'/threads/'.rawurlencode($hiloId), ['format' => 'full']), 'abrir la conversación');
        $nombres = $this->nombresEtiquetasApp();

        return array_map(fn ($m) => $this->normalizar($m, $nombres, true), $t['messages'] ?? []);
    }

    /**
     * Novedades livianas para los avisos (solo remitente, asunto y fecha; sin cuerpo).
     * Se usa en la campana de EcoGestion para avisar de correos nuevos.
     */
    public function novedades(string $consulta, int $max = 8): array
    {
        $lista = $this->ok($this->http()->get(self::API.'/messages', ['q' => $consulta, 'maxResults' => min(20, $max)]), 'revisar tus correos nuevos');
        $ids = array_column($lista['messages'] ?? [], 'id');
        if (! $ids) {
            return [];
        }
        $token = GoogleOAuth::tokenAcceso($this->asistente);
        $rs = Http::pool(fn (Pool $p) => array_map(
            fn ($id) => $p->as($id)->withToken($token)->acceptJson()->timeout(15)
                ->get(self::API.'/messages/'.$id.'?format=metadata&metadataHeaders=From&metadataHeaders=Subject'),
            $ids
        ));
        $out = [];
        foreach ($ids as $id) {
            $r = $rs[$id] ?? null;
            if (! ($r instanceof Response) || ! $r->successful()) {
                continue;
            }
            $m = $r->json();
            $h = [];
            foreach ($m['payload']['headers'] ?? [] as $x) {
                $h[strtolower($x['name'])] = $x['value'];
            }
            $out[] = [
                'id' => $m['id'], 'hiloId' => $m['threadId'] ?? $m['id'],
                'de' => (string) ($h['from'] ?? ''), 'asunto' => (string) ($h['subject'] ?? '(sin asunto)'),
                'fecha' => isset($m['internalDate']) ? \Illuminate\Support\Carbon::createFromTimestampMs((int) $m['internalDate'])->toIso8601String() : null,
                'etiquetas' => $m['labelIds'] ?? [],
            ];
        }

        return $out;
    }

    public function adjunto(string $mensajeId, string $adjuntoId): string
    {
        $r = $this->ok($this->http()->get(self::API.'/messages/'.rawurlencode($mensajeId).'/attachments/'.rawurlencode($adjuntoId)), 'descargar el adjunto');

        return self::b64($r['data'] ?? '');
    }

    /** Del formato de Gmail al del asistente (mismos campos que usaba el Gestor de correos). */
    protected function normalizar(array $m, array $nombresApp, bool $conHtml): array
    {
        $h = [];
        foreach ($m['payload']['headers'] ?? [] as $x) {
            $h[strtolower($x['name'])] = $x['value'];
        }
        $partes = ['texto' => '', 'html' => '', 'adjuntos' => []];
        $this->recorrer($m['payload'] ?? [], $partes, $m['id']);
        $texto = $partes['texto'] !== '' ? $partes['texto'] : self::htmlATexto($partes['html']);
        $etiquetas = $m['labelIds'] ?? [];

        $out = [
            'id' => $m['id'],
            'hiloId' => $m['threadId'] ?? $m['id'],
            'remitente' => $h['from'] ?? '',
            'destinatarios' => self::direcciones($h['to'] ?? ''),
            'cc' => self::direcciones($h['cc'] ?? ''),
            'asunto' => trim($h['subject'] ?? '') ?: '(sin asunto)',
            'fecha' => isset($m['internalDate']) ? date(DATE_ATOM, intdiv((int) $m['internalDate'], 1000)) : ($h['date'] ?? now()->toAtomString()),
            'cuerpo' => Str::limit(trim($texto), $conHtml ? 60000 : 8000, '…'),
            'extracto' => html_entity_decode((string) ($m['snippet'] ?? ''), ENT_QUOTES | ENT_HTML5),
            'etiquetas' => $etiquetas,
            'etiquetasApp' => array_values(array_filter(array_map(fn ($id) => $nombresApp[$id] ?? null, $etiquetas))),
            'adjuntos' => array_column($partes['adjuntos'], 'nombre'),
            'messageId' => $h['message-id'] ?? null,
        ];
        if ($conHtml) {
            $out['html'] = $partes['html'];
            $out['adjuntosDetalle'] = $partes['adjuntos'];
            $out['referencias'] = $h['references'] ?? null;
            $out['responderA'] = $h['reply-to'] ?? null;
        }

        return $out;
    }

    protected function recorrer(array $parte, array &$out, string $mensajeId): void
    {
        $tipo = strtolower($parte['mimeType'] ?? '');
        $nombre = $parte['filename'] ?? '';
        $cuerpo = $parte['body'] ?? [];
        if ($nombre !== '' && ! empty($cuerpo['attachmentId'])) {
            $out['adjuntos'][] = ['nombre' => $nombre, 'tipo' => $tipo, 'tamano' => (int) ($cuerpo['size'] ?? 0), 'id' => $cuerpo['attachmentId'], 'mensajeId' => $mensajeId];

            return;
        }
        if ($tipo === 'text/plain' && $out['texto'] === '' && isset($cuerpo['data'])) {
            $out['texto'] = self::utf8(self::b64($cuerpo['data']), $parte);
        } elseif ($tipo === 'text/html' && $out['html'] === '' && isset($cuerpo['data'])) {
            $out['html'] = self::utf8(self::b64($cuerpo['data']), $parte);
        }
        foreach ($parte['parts'] ?? [] as $p) {
            $this->recorrer($p, $out, $mensajeId);
        }
    }

    // ───────────────────────── Etiquetas y archivo ─────────────────────────

    public function etiquetas(): array
    {
        if ($this->etiquetas === null) {
            $this->etiquetas = $this->ok($this->http()->get(self::API.'/labels'), 'leer tus etiquetas')['labels'] ?? [];
        }

        return $this->etiquetas;
    }

    /** id => «Hecho», «Esperando»… (solo las del asistente). */
    public function nombresEtiquetasApp(): array
    {
        $pre = config('correo.prefijo');
        $out = [];
        foreach ($this->etiquetas() as $l) {
            if (str_starts_with((string) $l['name'], $pre)) {
                $out[$l['id']] = substr($l['name'], strlen($pre));
            }
        }

        return $out;
    }

    /** Id de «Mi Asistente/<nombre>»; la crea si no existe. */
    public function etiqueta(string $nombre, bool $crear = true): ?string
    {
        $full = config('correo.prefijo').$nombre;
        foreach ($this->etiquetas() as $l) {
            if (mb_strtolower($l['name']) === mb_strtolower($full)) {
                return $l['id'];
            }
        }
        if (! $crear) {
            return null;
        }
        $nueva = $this->ok($this->http()->post(self::API.'/labels', [
            'name' => $full, 'labelListVisibility' => 'labelShow', 'messageListVisibility' => 'show',
        ]), 'crear la etiqueta «'.$full.'»');
        $this->etiquetas[] = $nueva;

        return $nueva['id'] ?? null;
    }

    /**
     * Organiza varios mensajes de una vez: pone/quita etiquetas del asistente, archiva (saca de
     * la bandeja) o restaura. Es lo que hace que lo decidido en EcoGestion se vea igual en Gmail.
     */
    public function organizar(array $ids, array $poner = [], array $quitar = [], bool $archivar = true, bool $restaurar = false): int
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $ids))));
        if (! $ids) {
            return 0;
        }
        $add = array_values(array_filter(array_map(fn ($n) => $this->etiqueta($n), $poner)));
        $rem = array_values(array_filter(array_map(fn ($n) => $this->etiqueta($n, false), $quitar)));
        if ($restaurar) {
            $add[] = 'INBOX';
        } elseif ($archivar) {
            array_push($rem, 'INBOX', 'UNREAD');
        }
        if (! $add && ! $rem) {
            return 0;
        }
        foreach (array_chunk($ids, 900) as $grupo) {
            $this->ok($this->http()->post(self::API.'/messages/batchModify', array_filter([
                'ids' => $grupo, 'addLabelIds' => $add ?: null, 'removeLabelIds' => $rem ?: null,
            ])), 'organizar tus correos');
        }

        return count($ids);
    }

    public function marcarLeido(array $ids, bool $leido = true): void
    {
        $ids = array_values(array_filter($ids));
        if ($ids) {
            $this->ok($this->http()->post(self::API.'/messages/batchModify', $leido ? ['ids' => $ids, 'removeLabelIds' => ['UNREAD']] : ['ids' => $ids, 'addLabelIds' => ['UNREAD']]), 'marcar como leído');
        }
    }

    // ───────────────────────── Enviar ─────────────────────────

    /** Responder en la misma conversación (o escribir uno nuevo si no hay hilo). */
    public function responder(array $para, array $cc, string $asunto, string $texto, ?string $hiloId = null, ?string $responderAMensaje = null): array
    {
        $e = $this->nuevoCorreo($para, $cc, $asunto)->text($texto);
        if ($hiloId && $responderAMensaje) {
            // (Gmail pide metadataHeaders repetido, no como arreglo con índices)
            $orig = $this->ok($this->http()->get(self::API.'/messages/'.rawurlencode($responderAMensaje).'?format=metadata&metadataHeaders=Message-ID&metadataHeaders=References'), 'leer el correo original');
            $h = collect($orig['payload']['headers'] ?? [])->mapWithKeys(fn ($x) => [strtolower($x['name']) => $x['value']]);
            if ($mid = $h->get('message-id')) {
                try {
                    $e->getHeaders()->addIdHeader('In-Reply-To', trim($mid, '<> '));
                    $refs = array_filter(preg_split('/\s+/', trim(($h->get('references') ?? '').' '.$mid)));
                    $e->getHeaders()->addIdHeader('References', array_map(fn ($x) => trim($x, '<> '), $refs));
                } catch (\Throwable $x) {
                    // Un Message-ID raro no impide responder: Gmail igual lo une por threadId.
                }
            }
        }

        return $this->enviarMime($e->toString(), $hiloId);
    }

    /** Reenviar como Gmail: tu nota, el encabezado «Mensaje reenviado», el original con formato y TODOS sus adjuntos. */
    public function reenviar(string $mensajeId, array $para, array $cc, string $nota): array
    {
        $msgs = collect($this->hilo($this->ok($this->http()->get(self::API.'/messages/'.rawurlencode($mensajeId), ['format' => 'minimal']), 'leer el correo')['threadId']));
        $o = $msgs->firstWhere('id', $mensajeId);
        if (! $o) {
            throw new GoogleException('No encontré el correo a reenviar.');
        }
        $asunto = preg_match('/^(fwd?|rv)\s*:/i', $o['asunto']) ? $o['asunto'] : 'Fwd: '.$o['asunto'];
        $fecha = Carbon::parse($o['fecha'])->locale('es')->timezone('America/Bogota')->isoFormat('ddd, D MMM YYYY, h:mm a');
        $encab = "---------- Mensaje reenviado ---------\nDe: {$o['remitente']}\nFecha: $fecha\nAsunto: {$o['asunto']}\nPara: ".implode(', ', $o['destinatarios']).($o['cc'] ? "\nCc: ".implode(', ', $o['cc']) : '');
        $esc = fn ($t) => nl2br(e($t));
        $cuerpoHtml = $o['html'] !== '' ? (preg_match('/<body[^>]*>(.*)<\/body>/is', $o['html'], $mm) ? $mm[1] : $o['html']) : $esc($o['cuerpo']);

        $e = $this->nuevoCorreo($para, $cc, $asunto)
            ->text(trim($nota)."\n\n".$encab."\n\n".$o['cuerpo'])
            ->html('<div dir="ltr">'.$esc(trim($nota)).'</div><br><div class="gmail_quote"><div class="gmail_attr">'.$esc($encab).'</div><br>'.$cuerpoHtml.'</div>');
        foreach ($o['adjuntosDetalle'] ?? [] as $a) {
            $e->attach($this->adjunto($a['mensajeId'], $a['id']), $a['nombre'], $a['tipo'] ?: 'application/octet-stream');
        }
        if ($o['messageId']) {
            try {
                $e->getHeaders()->addIdHeader('References', [trim($o['messageId'], '<> ')]);
            } catch (\Throwable $x) {
            }
        }
        $mime = $e->toString();
        if (strlen($mime) > 30 * 1024 * 1024) {
            throw new GoogleException('El correo con sus adjuntos pasa de 30 MB; Gmail no permite reenviarlo así.');
        }

        return $this->enviarMime($mime, $o['hiloId']) + ['adjuntos' => count($o['adjuntosDetalle'] ?? [])];
    }

    protected function nuevoCorreo(array $para, array $cc, string $asunto): Email
    {
        $limpiar = fn ($s) => trim(preg_replace('/[\r\n]+/', ' ', (string) $s));
        $de = $this->asistente->CRAS_NOMBRE ? new Address($this->asistente->CRAS_EMAIL, $limpiar($this->asistente->CRAS_NOMBRE)) : new Address($this->asistente->CRAS_EMAIL);
        $e = (new Email)->from($de)->subject($limpiar($asunto));
        foreach ($para as $x) {
            $e->addTo(new Address(self::soloDireccion($x)));
        }
        foreach ($cc as $x) {
            $e->addCc(new Address(self::soloDireccion($x)));
        }

        return $e;
    }

    protected function enviarMime(string $mime, ?string $hiloId): array
    {
        $cuerpo = ['raw' => rtrim(strtr(base64_encode($mime), '+/', '-_'), '=')];
        if ($hiloId) {
            $cuerpo['threadId'] = $hiloId;
        }
        $r = $this->ok($this->http()->timeout(90)->post(self::API.'/messages/send', $cuerpo), 'enviar el correo');
        if (empty($r['id'])) {
            throw new GoogleException('Gmail no confirmó el envío.');
        }

        return ['id' => $r['id'], 'hiloId' => $r['threadId'] ?? $hiloId];
    }

    // ───────────────────────── Utilidades ─────────────────────────

    public static function b64(string $d): string
    {
        return (string) base64_decode(strtr($d, '-_', '+/'));
    }

    protected static function utf8(string $s, array $parte): string
    {
        $charset = null;
        foreach ($parte['headers'] ?? [] as $h) {
            if (strtolower($h['name']) === 'content-type' && preg_match('/charset="?([\w-]+)/i', $h['value'], $m)) {
                $charset = strtoupper($m[1]);
            }
        }
        if ($charset && ! in_array($charset, ['UTF-8', 'US-ASCII'], true)) {
            $c = @mb_convert_encoding($s, 'UTF-8', $charset);
            if ($c !== false) {
                return $c;
            }
        }

        return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
    }

    public static function htmlATexto(string $html): string
    {
        if ($html === '') {
            return '';
        }
        $html = preg_replace('#<(style|script|head)[^>]*>.*?</\1>#is', '', $html);
        $html = preg_replace('#<br\s*/?>|</(p|div|tr|li|h\d)>#i', "\n", $html);
        $t = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", preg_replace('/[ \t]+/', ' ', $t)));
    }

    /** «Ana <ana@x.com>, b@y.com» → ['Ana <ana@x.com>', 'b@y.com'] (respeta comas dentro de comillas). */
    public static function direcciones(string $v): array
    {
        if (trim($v) === '') {
            return [];
        }
        $out = [];
        foreach (str_getcsv($v, ',', '"', '\\') as $p) {
            if (trim($p) !== '') {
                $out[] = trim($p);
            }
        }

        return $out;
    }

    public static function soloDireccion(string $t): string
    {
        if (preg_match('/<\s*([^<>\s]+@[^<>\s]+)\s*>/', $t, $m)) {
            return strtolower($m[1]);
        }
        if (preg_match('/[\w.+\'-]+@[\w-]+(\.[\w-]+)+/', $t, $m)) {
            return strtolower($m[0]);
        }

        throw new GoogleException('Correo inválido: '.Str::limit($t, 60));
    }
}
