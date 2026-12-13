<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Red de seguridad para TODAS las subidas de archivos (además de las reglas de cada formulario):
 *  - Bloquea archivos ejecutables o que el navegador interpreta como página (php, phtml, phar, exe, sh,
 *    html, svg, js…), también con doble extensión («foto.php.jpg») o nombres especiales (.htaccess).
 *  - Bloquea archivos cuyo contenido trae código PHP aunque digan ser imagen o PDF.
 *  - Tamaño máximo por archivo: config('seguridad.subidas.max_mb').
 * Lo bloqueado queda en el registro de seguridad (storage/logs/seguridad-*.log).
 */
class ValidarArchivosSubidos
{
    public const EXTENSIONES_PROHIBIDAS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phps', 'phar', 'inc', 'cgi', 'pl', 'py', 'rb', 'sh', 'bash',
        'exe', 'dll', 'bat', 'cmd', 'com', 'msi', 'scr', 'vbs', 'ps1', 'jar', 'js', 'mjs', 'html', 'htm', 'xhtml', 'shtml', 'svg', 'svgz',
        'hta', 'asp', 'aspx', 'jsp', 'swf',
    ];

    public const MIME_PROHIBIDOS = [
        'application/x-php', 'text/x-php', 'application/x-httpd-php', 'application/x-sh', 'application/x-msdownload',
        'application/x-executable', 'application/x-dosexec', 'text/html', 'image/svg+xml', 'application/javascript', 'text/javascript',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $archivos = $request->allFiles();
        if (! $archivos) {
            return $next($request);
        }
        $maxBytes = (int) config('seguridad.subidas.max_mb', 32) * 1048576;
        foreach ($this->aplanar($archivos) as $campo => $f) {
            if ($motivo = $this->motivoRechazo($f, $maxBytes)) {
                Log::channel('seguridad')->warning('Subida bloqueada', [
                    'motivo' => $motivo, 'campo' => $campo, 'nombre' => mb_substr((string) $f->getClientOriginalName(), 0, 120),
                    'usuario' => optional($request->user())->username, 'ip' => $request->ip(), 'ruta' => $request->path(),
                ]);
                $mensaje = 'El archivo «'.mb_substr((string) $f->getClientOriginalName(), 0, 80).'» no se permite: '.$motivo.'.';
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['message' => $mensaje, 'errors' => [$campo => [$mensaje]]], 422);
                }

                return back()->withInput($request->except(array_keys($archivos)))->withErrors([$campo => $mensaje]);
            }
        }

        return $next($request);
    }

    /** null si el archivo está bien; si no, el motivo en palabras. */
    public function motivoRechazo(UploadedFile $f, int $maxBytes): ?string
    {
        if (! $f->isValid()) {
            return 'no llegó completo';
        }
        if ($f->getSize() > $maxBytes) {
            return 'pesa más de '.intdiv($maxBytes, 1048576).' MB';
        }
        $nombre = mb_strtolower(basename(str_replace('\\', '/', (string) $f->getClientOriginalName())));
        if ($nombre === '' || str_starts_with($nombre, '.') || in_array($nombre, ['.htaccess', '.user.ini', 'web.config'], true)) {
            return 'nombre de archivo no permitido';
        }
        // Todas las extensiones del nombre («a.php.jpg» → php, jpg)
        $partes = array_slice(explode('.', $nombre), 1);
        foreach ($partes as $ext) {
            if (in_array(trim($ext), self::EXTENSIONES_PROHIBIDAS, true)) {
                return 'tipo de archivo no permitido (.'.trim($ext).')';
            }
        }
        $mime = (string) $f->getMimeType();
        if (in_array($mime, self::MIME_PROHIBIDOS, true)) {
            return 'tipo de archivo no permitido ('.$mime.')';
        }
        // Código PHP escondido (p. ej. una «imagen» con <?php adentro)
        $h = @fopen($f->getRealPath(), 'rb');
        if ($h) {
            $inicio = (string) fread($h, 262144);
            fclose($h);
            // «<?php» en cualquier archivo; «<?=» solo en archivos de texto (en binarios aparece por azar)
            $texto = str_starts_with($mime, 'text/') || in_array($mime, ['application/json', 'application/xml'], true);
            if (preg_match('/<\?php[\s\/]/i', $inicio) || ($texto && str_contains($inicio, '<?='))) {
                return 'el contenido trae código ejecutable';
            }
        }

        return null;
    }

    /**
     * Extensión para guardar un archivo según su CONTENIDO real (no el nombre que trae) y solo si está en
     * la lista permitida. Úsese siempre que un archivo se guarde dentro de public/.
     */
    public static function extensionSegura(UploadedFile $f, array $permitidas): string
    {
        $ext = strtolower((string) $f->guessExtension());
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        $permitidas = array_map(fn ($e) => $e === 'jpeg' ? 'jpg' : strtolower($e), $permitidas);
        if (! in_array($ext, $permitidas, true)) {
            throw ValidationException::withMessages([
                'archivo' => 'El archivo debe ser de tipo: '.implode(', ', array_unique($permitidas)).'.',
            ]);
        }

        return $ext;
    }

    private function aplanar(array $archivos, string $prefijo = ''): iterable
    {
        foreach ($archivos as $k => $v) {
            $clave = $prefijo === '' ? (string) $k : $prefijo.'.'.$k;
            if ($v instanceof UploadedFile) {
                yield $clave => $v;
            } elseif (is_array($v)) {
                yield from $this->aplanar($v, $clave);
            }
        }
    }
}
