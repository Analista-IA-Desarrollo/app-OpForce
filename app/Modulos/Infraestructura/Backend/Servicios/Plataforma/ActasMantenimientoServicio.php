<?php

namespace App\Modulos\Infraestructura\Backend\Servicios\Plataforma;

use App\Modulos\Infraestructura\Backend\Modelos\Mantenimiento;
use App\Modulos\Infraestructura\Backend\Modelos\MantenimientoArchivo;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\Eventos\ActaEnviada;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Acta FOR-TI-002, fotos y acta firmada de un mantenimiento (§3.7.1, D10, D11). Sin Google Drive: el PDF se arma con
 * Blade + dompdf y todo se guarda en el disco local, en infraestructura/actas/{INMA_ID}/ (INFRA_MANT_ARCHIVOS).
 * Ciclo de INMA_ACTAESTADO: sin acta → «Por revisar» → «Enviada» → «Firmada».
 */
class ActasMantenimientoServicio
{
    public const MAX_BYTES = 12 * 1024 * 1024;

    public const MAX_FOTOS = 5;

    /** Tipos permitidos para el documento de fotos (FOTOS_TIPOS gs:6327). */
    public const FOTOS_EXT = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];

    public const FIRMADA_EXT = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

    protected static function falla(string $msg, string $campo = 'acta'): never
    {
        throw ValidationException::withMessages([$campo => $msg]);
    }

    public static function carpeta(Mantenimiento $m): string
    {
        return 'infraestructura/actas/'.$m->INMA_ID;
    }

    /** Equipo del mantenimiento con los nombres de la Plataforma TI; exige que el mantenimiento esté hecho (actaFilaOk_). */
    public static function equipoDe(Mantenimiento $m, bool $exigirHecho = true): array
    {
        if ($exigirHecho && ! $m->INMA_HECHA) {
            self::falla('Primero registra el mantenimiento como hecho.');
        }
        $e = InventarioTiServicio::fila((int) $m->ACFI_ID);
        if (! $e) {
            self::falla('No encontré el equipo.');
        }

        return $e;
    }

    public static function fecha(Mantenimiento $m): string
    {
        return $m->INMA_HECHA ? $m->INMA_HECHA->format('Y-m-d') : '';
    }

    /** Archivos vigentes por tipo. */
    public static function archivos(Mantenimiento $m): array
    {
        $a = MantenimientoArchivo::query()->where('INMA_ID', $m->INMA_ID)->orderBy('INMR_ID')->get();

        return [
            'acta' => $a->where('INMR_TIPO', 'acta')->where('INMR_VIGENTE', true)->last(),
            'anteriores' => $a->where('INMR_TIPO', 'acta')->where('INMR_VIGENTE', false)->values(),
            'firmada' => $a->where('INMR_TIPO', 'acta-firmada')->where('INMR_VIGENTE', true)->last(),
            'fotos' => $a->where('INMR_TIPO', 'fotos')->values(),
        ];
    }

    /** Datos del usuario y del software para revisar antes de generar (api_mantDatosActa gs:6252): lo ya corregido o lo de la hoja de vida. */
    public static function datosActa(Mantenimiento $m, ?array $e = null): array
    {
        $e ??= self::equipoDe($m, false);
        $d = (array) (($m->INMA_ACTADATOS ?? [])['datos'] ?? []);
        $out = [];
        foreach (ActaFor002::DATOS as $k) {
            $out[$k] = array_key_exists($k, $d) ? (string) $d[$k] : match ($k) {
                'Correo' => MantenimientosTiServicio::correoUsuario($e),
                'WinRAR' => '',
                default => (string) ($e[$k] ?? ''),
            };
        }

        return $out;
    }

    /** Lista de chequeo, observaciones y cuenta de Google con que se generó la última vez (o por defecto). */
    public static function guardado(Mantenimiento $m): array
    {
        $a = (array) ($m->INMA_ACTADATOS ?? []);

        return ['chk' => ActaFor002::normalizarChequeo($a['chk'] ?? null), 'obs' => (string) ($a['obs'] ?? ''), 'cg' => (bool) ($a['cg'] ?? false)];
    }

    /**
     * Arma el contenido del acta (sin guardar nada). Los datos corregidos reemplazan a los del equipo solo en el acta.
     *
     * @return array{0: array, 1: array, 2: array} [contenido, equipo para el acta, datos normalizados]
     */
    public static function preparar(Mantenimiento $m, array $e, ?array $chequeo, string $obs, bool $cuentaGoogle, array $datos): array
    {
        $dat = [];
        foreach (ActaFor002::DATOS as $k) {
            if (array_key_exists($k, $datos)) {
                $dat[$k] = mb_substr(trim((string) $datos[$k]), 0, 120);
            }
        }
        if (isset($dat['Correo'])) {
            $dat['Correo'] = mb_strtolower($dat['Correo']);
            if ($dat['Correo'] !== '' && Texto::correo($dat['Correo']) === '') {
                self::falla('El correo del usuario no es válido.', 'Correo');
            }
        }
        foreach (['Antivirus', 'WinRAR'] as $k) {
            if (isset($dat[$k]) && ! in_array($dat[$k], ['Sí', 'No'], true)) {
                $dat[$k] = '';
            }
        }
        $eActa = $e;
        foreach ($dat as $k => $v) {
            if ($k !== 'WinRAR' && $v !== '') {
                $eActa[$k] = $v;
            }
        }
        $correo = Texto::correo($eActa['Correo'] ?? '') ?: MantenimientosTiServicio::correoUsuario($e);
        $chk = ActaFor002::normalizarChequeo($chequeo);
        $cfg = ConfiguracionTiServicio::todo();
        $c = ActaFor002::contenido($eActa, self::fecha($m), $chk, mb_substr(trim($obs), 0, 600), [
            'correo' => $correo, 'cuentaGoogle' => $cuentaGoogle, 'recomendaciones' => ActaFor002::recomendaciones($eActa, $cfg, (int) date('Y')), 'winrar' => $dat['WinRAR'] ?? '',
        ]);
        $c['codigo'] = (string) ($cfg['acta_codigo'] ?? 'FOR-TI-002') ?: 'FOR-TI-002';
        $c['version'] = (string) ($cfg['acta_version'] ?? '01') ?: '01';
        $c['equipoId'] = $e['ID'];
        $c['tecnico'] = (string) ($m->responsable->name ?? '');

        return [$c, $eActa, $dat, $chk];
    }

    /** PDF del acta (dompdf, carta horizontal como la hoja FOR-TI-002). */
    public static function pdf(array $contenido)
    {
        return Pdf::loadView('infraestructura::plataforma.actas.for002', ['a' => $contenido])->setPaper('letter', 'landscape')->setOption('isFontSubsettingEnabled', true);
    }

    /**
     * Genera (o vuelve a generar) el acta (api_mantActa gs:6255). Lo que el técnico completó en «Datos del acta» va al acta
     * y, si la hoja de vida lo tenía vacío, se guarda allí. El PDF anterior se borra salvo que ya se hubiera enviado.
     */
    public static function generar(Mantenimiento $m, ?array $chequeo, string $obs, bool $cuentaGoogle, array $datos, array $perm): MantenimientoArchivo
    {
        $e = self::equipoDe($m);
        if (! ReglasMantenimiento::llevaActa($e['Tipo'])) {
            self::falla('El acta FOR-TI-002 aplica a equipos de usuario (portátil o equipo de mesa).');
        }
        if ($m->INMA_ACTAESTADO === 'Firmada') {
            self::falla('El acta ya está firmada. Si necesitas rehacerla, sube la nueva firmada.');
        }
        [$c, , $dat, $chk] = self::preparar($m, $e, $chequeo, $obs, $cuentaGoogle, $datos);

        // completar la hoja de vida con lo que estaba vacío
        $completar = [];
        foreach (['Correo', 'Cargo', 'Proceso', 'Etiqueta', 'Modelo', 'SO', 'Office', 'Antivirus'] as $k) {
            if (($dat[$k] ?? '') !== '' && trim((string) ($e[$k] ?? '')) === '') {
                $completar[$k] = $dat[$k];
            }
        }

        $nombre = ActaFor002::nombreArchivo($c['codigo'], $e, self::fecha($m)).'.pdf';
        $binario = self::pdf($c)->output();

        return DB::transaction(function () use ($m, $completar, $perm, $nombre, $binario, $chk, $obs, $cuentaGoogle, $dat) {
            if ($completar) {
                InventarioTiServicio::guardar($completar, (int) $m->ACFI_ID, $perm + ['sensibles' => false, 'costos' => false], 'Datos completados desde el acta de mantenimiento', false);
            }
            $enviada = $m->INMA_ACTAESTADO === 'Enviada';
            foreach (MantenimientoArchivo::query()->where('INMA_ID', $m->INMA_ID)->where('INMR_TIPO', 'acta')->where('INMR_VIGENTE', true)->get() as $viejo) {
                if ($enviada || ! $viejo->INMR_ARCHIVO) {
                    $viejo->update(['INMR_VIGENTE' => false]); // la versión enviada se conserva
                } else {
                    disco_archivos()->delete($viejo->INMR_ARCHIVO);
                    $viejo->delete();
                }
            }
            $ruta = self::guardarBinario($m, $nombre, $binario);
            $a = MantenimientoArchivo::create(['INMA_ID' => $m->INMA_ID, 'INMR_TIPO' => 'acta', 'INMR_ARCHIVO' => $ruta, 'INMR_ARCHIVONOMBRE' => $nombre,
                'INMR_MIME' => 'application/pdf', 'INMR_TAMANO' => strlen($binario), 'INMR_VIGENTE' => true]);
            $m->forceFill(['INMA_ACTAESTADO' => 'Por revisar', 'INMA_ACTADATOS' => ['chk' => $chk, 'obs' => mb_substr(trim($obs), 0, 600), 'cg' => $cuentaGoogle, 'datos' => $dat]])->save();

            return $a;
        });
    }

    /** Ruta libre en la carpeta del mantenimiento (si el nombre existe, agrega « (2)», « (3)»…). */
    protected static function rutaLibre(Mantenimiento $m, string $nombre): string
    {
        $dir = self::carpeta($m);
        $base = pathinfo($nombre, PATHINFO_FILENAME);
        $ext = pathinfo($nombre, PATHINFO_EXTENSION);
        $ruta = "$dir/$nombre";
        for ($i = 2; disco_archivos()->exists($ruta); $i++) {
            $ruta = "$dir/$base ($i)".($ext !== '' ? ".$ext" : '');
        }

        return $ruta;
    }

    protected static function guardarBinario(Mantenimiento $m, string $nombre, string $binario): string
    {
        $ruta = self::rutaLibre($m, $nombre);
        disco_archivos()->put($ruta, $binario);

        return $ruta;
    }

    /** Extensión y tipo de un archivo subido contra una lista permitida (por tipo real o, si no, por extensión). */
    protected static function tipoDe(UploadedFile $f, array $permitidos): ?array
    {
        $ext = mb_strtolower($f->getClientOriginalExtension());
        $mime = mb_strtolower((string) $f->getMimeType());
        $porMime = array_search($mime, $permitidos, true);
        if ($porMime !== false && (! isset($permitidos[$ext]) || $permitidos[$ext] !== $mime)) {
            $ext = $porMime;
        }
        if (! isset($permitidos[$ext])) {
            return null;
        }
        // un .docx es un zip: su tipo real puede salir como application/zip u octet-stream
        if ($porMime === false && ! in_array($ext, ['doc', 'docx'], true) && ! in_array($mime, ['application/octet-stream', ''], true)) {
            return null;
        }

        return [$ext === 'jpeg' ? 'jpg' : $ext, $permitidos[$ext]];
    }

    /** Sube el documento de fotos (api_mantFotos gs:6330): PDF, JPG, PNG, DOC o DOCX; máximo 5 y 12 MB cada uno. */
    public static function subirFotos(Mantenimiento $m, ?UploadedFile $f): MantenimientoArchivo
    {
        $e = self::equipoDe($m);
        if (! $f || ! $f->isValid()) {
            self::falla('Elige el archivo de fotos.', 'archivo');
        }
        $t = self::tipoDe($f, self::FOTOS_EXT);
        if (! $t) {
            self::falla('Sube el documento de fotos como Word, PDF, JPG o PNG.', 'archivo');
        }
        $n = MantenimientoArchivo::query()->where('INMA_ID', $m->INMA_ID)->where('INMR_TIPO', 'fotos')->count();
        if ($n >= self::MAX_FOTOS) {
            self::falla('Ya hay 5 archivos de fotos en este mantenimiento. Quita alguno para subir otro.', 'archivo');
        }
        if ($f->getSize() <= 0) {
            self::falla('El archivo está vacío.', 'archivo');
        }
        if ($f->getSize() > self::MAX_BYTES) {
            self::falla('El archivo pesa más de 12 MB. Redúcelo (por ejemplo, exporta el Word a PDF) e inténtalo de nuevo.', 'archivo');
        }
        $nombre = ActaFor002::nombreArchivo('FOTOS', $e, self::fecha($m)).($n ? ' ('.($n + 1).')' : '').'.'.$t[0];
        $ruta = self::rutaLibre($m, $nombre);
        disco_archivos()->putFileAs(dirname($ruta), $f, basename($ruta));

        return MantenimientoArchivo::create(['INMA_ID' => $m->INMA_ID, 'INMR_TIPO' => 'fotos', 'INMR_ARCHIVO' => $ruta, 'INMR_ARCHIVONOMBRE' => $nombre,
            'INMR_MIME' => $t[1], 'INMR_TAMANO' => (int) $f->getSize(), 'INMR_VIGENTE' => true]);
    }

    /** Quita un archivo de fotos (api_mantFotosQuitar). */
    public static function quitarFoto(Mantenimiento $m, MantenimientoArchivo $a): void
    {
        if ((int) $a->INMA_ID !== (int) $m->INMA_ID || $a->INMR_TIPO !== 'fotos') {
            self::falla('No encontré ese archivo.', 'archivo');
        }
        if ($a->INMR_ARCHIVO) {
            disco_archivos()->delete($a->INMR_ARCHIVO);
        }
        $a->delete();
    }

    /** Sube el acta firmada que devolvió el usuario (api_mantActaFirmada gs:6358): PDF, JPG o PNG de hasta 12 MB. */
    public static function subirFirmada(Mantenimiento $m, ?UploadedFile $f): MantenimientoArchivo
    {
        $e = self::equipoDe($m);
        if (! $f || ! $f->isValid()) {
            self::falla('Elige el archivo del acta firmada.', 'archivo');
        }
        $t = self::tipoDe($f, self::FIRMADA_EXT);
        if (! $t) {
            self::falla('Sube el acta firmada como PDF, JPG o PNG.', 'archivo');
        }
        if ($f->getSize() <= 0) {
            self::falla('El archivo está vacío.', 'archivo');
        }
        if ($f->getSize() > self::MAX_BYTES) {
            self::falla('El archivo pesa más de 12 MB. Redúcelo e inténtalo de nuevo.', 'archivo');
        }
        $codigo = (string) (ConfiguracionTiServicio::get('acta_codigo', 'FOR-TI-002') ?: 'FOR-TI-002');
        $nombre = ActaFor002::nombreArchivo('FIRMADA '.$codigo, $e, self::fecha($m)).'.'.$t[0];
        $ruta = self::rutaLibre($m, $nombre);
        disco_archivos()->putFileAs(dirname($ruta), $f, basename($ruta));

        return DB::transaction(function () use ($m, $ruta, $nombre, $t, $f) {
            MantenimientoArchivo::query()->where('INMA_ID', $m->INMA_ID)->where('INMR_TIPO', 'acta-firmada')->update(['INMR_VIGENTE' => false]);
            $a = MantenimientoArchivo::create(['INMA_ID' => $m->INMA_ID, 'INMR_TIPO' => 'acta-firmada', 'INMR_ARCHIVO' => $ruta, 'INMR_ARCHIVONOMBRE' => $nombre,
                'INMR_MIME' => $t[1], 'INMR_TAMANO' => (int) $f->getSize(), 'INMR_VIGENTE' => true]);
            $m->forceFill(['INMA_ACTAESTADO' => 'Firmada'])->save();

            return $a;
        });
    }

    /**
     * Envía el acta al usuario para que la firme (api_mantActaEnviar gs:6305): el técnico va en copia y las respuestas le
     * llegan a él. Adjunta el PDF y, si se pide, las fotos. Queda «Enviada» con la fecha.
     */
    public static function enviar(Mantenimiento $m, ?string $correo, bool $conFotos = true): string
    {
        $e = self::equipoDe($m);
        $arch = self::archivos($m);
        if (! $arch['acta'] || ! $arch['acta']->INMR_ARCHIVO || ! disco_archivos()->exists($arch['acta']->INMR_ARCHIVO)) {
            self::falla('Primero genera el acta.');
        }
        if ($m->INMA_ACTAESTADO === 'Firmada') {
            self::falla('El acta ya está firmada.');
        }
        $para = Texto::correo($correo ?: '') ?: Texto::correo(self::datosActa($m, $e)['Correo'] ?? '');
        if ($para === '') {
            self::falla('No conozco el correo de '.($e['Usuario'] ?: 'el usuario').'. Escríbelo para enviarle el acta.', 'correo');
        }
        $tec = auth()->user();
        $tecCorreo = Texto::correo($tec->email ?? '');
        $fecha = self::fecha($m);
        $disco = disco_archivos();
        $adjuntos = [[archivo_local($arch['acta']->INMR_ARCHIVO), 'Acta mantenimiento '.(($e['Etiqueta'] ?: $e['ID'])).' '.$fecha.'.pdf', 'application/pdf']];
        if ($conFotos) {
            foreach ($arch['fotos'] as $f) {
                if ($f->INMR_ARCHIVO && $disco->exists($f->INMR_ARCHIVO)) {
                    $adjuntos[] = [archivo_local($f->INMR_ARCHIVO), $f->INMR_ARCHIVONOMBRE, $f->INMR_MIME];
                }
            }
        }
        $html = view('infraestructura::plataforma.actas.correo', [
            'nombre' => explode(' ', trim((string) $e['Usuario']))[0] ?? '', 'fecha' => date('d/m/Y', strtotime($fecha)),
            'equipo' => implode(' · ', array_filter([$e['Etiqueta'], $e['Tipo'], $e['Marca']])), 'conFotos' => count($adjuntos) > 1,
        ])->render();
        $asunto = 'Acta de mantenimiento preventivo de tu equipo '.($e['Etiqueta'] ?: $e['ID']);
        try {
            Mail::html($html, function ($msg) use ($para, $tecCorreo, $asunto, $adjuntos, $tec) {
                $msg->to($para)->subject($asunto);
                if ($tecCorreo !== '' && $tecCorreo !== $para) {
                    $msg->cc($tecCorreo)->replyTo($tecCorreo, (string) ($tec->name ?? ''));
                }
                foreach ($adjuntos as [$ruta, $nombre, $mime]) {
                    $msg->attach($ruta, ['as' => $nombre, 'mime' => $mime]);
                }
            });
        } catch (\Throwable $ex) {
            report($ex);
            self::falla('No se pudo enviar el correo: '.mb_substr($ex->getMessage(), 0, 200));
        }
        $m->forceFill(['INMA_ACTAESTADO' => 'Enviada', 'INMA_ACTAENVIADA' => now()])->save();
        ActaEnviada::dispatch((int) $m->INMA_ID, $para, auth()->id());

        return $para;
    }

    /** Respuesta para ver o descargar un archivo; lo importado sin archivo local va a su enlace original. */
    public static function respuesta(MantenimientoArchivo $a, bool $descargar = false)
    {
        if ($a->INMR_ARCHIVO && disco_archivos()->exists($a->INMR_ARCHIVO)) {
            $nombre = $a->INMR_ARCHIVONOMBRE ?: basename($a->INMR_ARCHIVO);
            $headers = ['Content-Type' => $a->INMR_MIME ?: 'application/octet-stream'];

            return $descargar || ! in_array($a->INMR_MIME, ['application/pdf', 'image/jpeg', 'image/png'], true)
                ? disco_archivos()->download($a->INMR_ARCHIVO, $nombre, $headers)
                : disco_archivos()->response($a->INMR_ARCHIVO, $nombre, $headers, 'inline');
        }
        abort_unless($a->INMR_URLEXTERNA, 404, 'El archivo ya no está.');

        return redirect()->away($a->INMR_URLEXTERNA);
    }

    /** Días desde que se envió (para «Enviada hace N d», roja si N ≥ 5). */
    public static function diasEnviada(?string $fecha): ?int
    {
        if (! $fecha) {
            return null;
        }

        return (int) floor((strtotime(InventarioTiServicio::hoy()) - strtotime(substr($fecha, 0, 10))) / 86400);
    }
}
