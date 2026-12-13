<?php

namespace App\Modulos\Tic\Backend\Servicios\Importacion;

use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Importación única de los archivos que vivían en Drive (D11: sin Google Drive). Recorre la carpeta de la descarga
 * de Drive (el .zip ya descomprimido) y copia cada archivo al disco local de OpForce, asociándolo a su registro:
 *
 *   TIC_ADJUNTOS        «<CasoID>_<nombre>» (carpeta «Plataforma TI - Adjuntos»)   → tic/solicitudes/{TISO_ID}/
 *   INFRA_MANT_ARCHIVOS «FOR-TI-002 <Etiqueta|EQ> <fecha> …», «FIRMADA FOR-TI-002 …», «FOTOS …» → infraestructura/actas/{INMA_ID}/
 *   TIC_DOCUMENTOS      nombre o código del documento (carpetas «Publicados <compañía>») → tic/documentos/{TIDO_ID}/
 *
 * Orden de búsqueda de cada registro: 1) manifiesto (CSV «id;ruta» o «id,ruta» llamado manifiesto*.csv dentro de la
 * carpeta, si se armó uno con los ID de Drive); 2) el ID de Drive (guardado en la hoja: DriveID o el enlace) dentro del
 * nombre del archivo; 3) el nombre que tenía en Drive; 4) el patrón de nombre de la Plataforma TI.
 * Idempotente: lo que ya tiene archivo copiado no se vuelve a tocar.
 */
class ImportadorArchivosServicio
{
    /** @var array<string,string> ruta relativa → ruta absoluta */
    protected array $archivos = [];

    /** @var array<string,list<string>> nombre (minúsculas, sin tildes) → rutas relativas */
    protected array $porNombre = [];

    /** @var array<string,string> ID de Drive → ruta relativa */
    protected array $manifiesto = [];

    protected array $usados = [];

    public array $reporte = ['asociados' => [], 'sinArchivo' => [], 'sobrantes' => [], 'yaEstaban' => 0];

    public function __construct(protected string $carpeta, protected ?string $disco = null)
    {
        $this->carpeta = rtrim(str_replace('\\', '/', $carpeta), '/');
        $this->disco ??= config('filesystems.archivos', 'local');
        if (! is_dir($this->carpeta)) {
            throw new RuntimeException("No encontré la carpeta {$carpeta}.");
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->carpeta, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (! $f->isFile()) {
                continue;
            }
            $abs = str_replace('\\', '/', $f->getPathname());
            $rel = ltrim(substr($abs, strlen($this->carpeta)), '/');
            $base = $f->getFilename();
            if (preg_match('/^manifiesto.*\.csv$/i', $base)) {
                $this->leerManifiesto($abs);

                continue;
            }
            if (str_starts_with($base, '~$') || str_starts_with($base, '.')) {
                continue;
            }
            $this->archivos[$rel] = $abs;
            $this->porNombre[self::clave($base)][] = $rel;
            $sinExt = pathinfo($base, PATHINFO_FILENAME);
            if ($sinExt !== $base) {
                $this->porNombre[self::clave($sinExt)][] = $rel;
            }
        }
    }

    public static function clave(string $nombre): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtolower(Texto::sinTildes(\Normalizer::normalize($nombre) ?: $nombre))));
    }

    protected function leerManifiesto(string $ruta): void
    {
        foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
            $p = str_getcsv($l, str_contains($l, ';') ? ';' : ',');
            if (count($p) >= 2 && preg_match('/^[A-Za-z0-9_-]{10,}$/', trim($p[0]))) {
                $this->manifiesto[trim($p[0])] = ltrim(str_replace('\\', '/', trim($p[1])), '/');
            }
        }
    }

    /** Busca un archivo: manifiesto → ID de Drive en el nombre → nombres exactos. */
    protected function buscar(?string $driveId, array $nombres): ?string
    {
        if ($driveId && isset($this->manifiesto[$driveId], $this->archivos[$this->manifiesto[$driveId]])) {
            return $this->manifiesto[$driveId];
        }
        if ($driveId) {
            foreach (array_keys($this->archivos) as $rel) {
                if (str_contains(basename($rel), $driveId)) {
                    return $rel;
                }
            }
        }
        foreach ($nombres as $n) {
            $c = $n ? ($this->porNombre[self::clave($n)] ?? []) : [];
            $libres = array_values(array_filter($c, fn ($r) => ! isset($this->usados[$r])));
            if (count($libres) === 1 || (count($libres) > 1 && count(array_unique(array_map('basename', $libres))) === 1)) {
                return $libres[0];
            }
        }

        return null;
    }

    /** Primer archivo libre cuyo nombre empieza por $prefijo y contiene $contiene. */
    protected function buscarPatron(string $prefijo, string $contiene): ?string
    {
        $p = self::clave($prefijo);
        $c = self::clave($contiene);
        foreach (array_keys($this->archivos) as $rel) {
            $b = self::clave(basename($rel));
            if (! isset($this->usados[$rel]) && str_starts_with($b, $p) && ($c === '' || str_contains($b, $c))) {
                return $rel;
            }
        }

        return null;
    }

    /** Registro que ya tiene su archivo: se cuenta y el de la carpeta queda como usado (no es sobrante). */
    protected function yaEsta(string $ruta): void
    {
        $this->reporte['yaEstaban']++;
        foreach ($this->porNombre[self::clave(basename($ruta))] ?? [] as $rel) {
            $this->usados[$rel] = true;
        }
    }

    protected function copiar(string $rel, string $destinoDir, bool $simular): array
    {
        $this->usados[$rel] = true;
        $abs = $this->archivos[$rel];
        $nombre = basename($rel);
        $ruta = $destinoDir.'/'.$nombre;
        if (! $simular) {
            Storage::disk($this->disco)->putFileAs($destinoDir, new File($abs), $nombre);
        }

        return ['ruta' => $ruta, 'nombre' => $nombre, 'mime' => mime_content_type($abs) ?: 'application/octet-stream', 'tamano' => filesize($abs)];
    }

    public function ejecutar(bool $simular = false): array
    {
        $this->adjuntos($simular);
        $this->mantenimientos($simular);
        $this->documentos($simular);
        $this->reporte['sobrantes'] = array_values(array_diff(array_keys($this->archivos), array_keys($this->usados)));

        return $this->reporte;
    }

    protected function adjuntos(bool $simular): void
    {
        $filas = DB::table('TIC_ADJUNTOS as a')->join('TIC_SOLICITUDES as s', 's.TISO_ID', '=', 'a.TISO_ID')->whereNull('a.TIAJ_FECHAELIMINADO')
            ->get(['a.TIAJ_ID', 'a.TIAJ_NOMBRE', 'a.TIAJ_ARCHIVO', 'a.TIAJ_URLEXTERNA', 's.TISO_ID', 's.TISO_CODIGOPTI']);
        foreach ($filas as $a) {
            $etq = "Adjunto {$a->TISO_CODIGOPTI} «{$a->TIAJ_NOMBRE}»";
            if ($a->TIAJ_ARCHIVO && Storage::disk($this->disco)->exists($a->TIAJ_ARCHIVO)) {
                $this->yaEsta($a->TIAJ_ARCHIVO);

                continue;
            }
            $rel = $this->buscar(ConversionTi::driveId($a->TIAJ_URLEXTERNA), [$a->TISO_CODIGOPTI.'_'.$a->TIAJ_NOMBRE]);
            if (! $rel) {
                $this->reporte['sinArchivo'][] = $etq;

                continue;
            }
            $c = $this->copiar($rel, 'tic/solicitudes/'.$a->TISO_ID, $simular);
            $simular || DB::table('TIC_ADJUNTOS')->where('TIAJ_ID', $a->TIAJ_ID)->update(['TIAJ_ARCHIVO' => $c['ruta'], 'TIAJ_MIME' => mb_substr($c['mime'], 0, 100), 'TIAJ_TAMANO' => $c['tamano'], 'TIAJ_MODIFICADOPOR' => 'PLATAFORMA-TI', 'TIAJ_FECHAMODIFICADO' => now()]);
            $this->reporte['asociados'][] = "$etq ← $rel";
        }
    }

    protected function mantenimientos(bool $simular): void
    {
        $filas = DB::table('INFRA_MANT_ARCHIVOS as r')->join('INFRA_MANTENIMIENTOS as m', 'm.INMA_ID', '=', 'r.INMA_ID')
            ->join('INFRA_ESPECIFICACIONES as e', 'e.ACFI_ID', '=', 'm.ACFI_ID')->whereNull('r.INMR_FECHAELIMINADO')
            ->get(['r.INMR_ID', 'r.INMR_TIPO', 'r.INMR_ARCHIVO', 'r.INMR_ARCHIVONOMBRE', 'r.INMR_DRIVEID', 'm.INMA_ID', 'm.INMA_CODIGOPTI', 'm.INMA_HECHA', 'e.INES_ETIQUETA', 'e.INES_CODIGOPTI']);
        foreach ($filas as $r) {
            $etq = "Mantenimiento {$r->INMA_CODIGOPTI} ({$r->INMR_TIPO})";
            if ($r->INMR_ARCHIVO && Storage::disk($this->disco)->exists($r->INMR_ARCHIVO)) {
                $this->yaEsta($r->INMR_ARCHIVO);

                continue;
            }
            $rel = $this->buscar($r->INMR_DRIVEID, [$r->INMR_ARCHIVONOMBRE]);
            $equipo = $r->INES_ETIQUETA ?: $r->INES_CODIGOPTI;
            $fecha = substr((string) $r->INMA_HECHA, 0, 10);
            if (! $rel && $equipo) {
                $rel = match ($r->INMR_TIPO) {
                    'acta' => $this->buscarPatron("FOR-TI-002 $equipo $fecha", ''),
                    'acta-firmada' => $this->buscarPatron("FIRMADA FOR-TI-002 $equipo $fecha", ''),
                    'fotos' => $this->buscarPatron("FOTOS $equipo $fecha", ''),
                    default => null,
                };
            }
            if (! $rel) {
                $this->reporte['sinArchivo'][] = $etq;

                continue;
            }
            $c = $this->copiar($rel, 'infraestructura/actas/'.$r->INMA_ID, $simular);
            $simular || DB::table('INFRA_MANT_ARCHIVOS')->where('INMR_ID', $r->INMR_ID)->update(['INMR_ARCHIVO' => $c['ruta'], 'INMR_ARCHIVONOMBRE' => $c['nombre'], 'INMR_MIME' => mb_substr($c['mime'], 0, 100), 'INMR_TAMANO' => $c['tamano'], 'INMR_MODIFICADOPOR' => 'PLATAFORMA-TI', 'INMR_FECHAMODIFICADO' => now()]);
            $this->reporte['asociados'][] = "$etq ← $rel";
        }
    }

    protected function documentos(bool $simular): void
    {
        $filas = DB::table('TIC_DOCUMENTOS')->whereNull('TIDO_FECHAELIMINADO')->get(['TIDO_ID', 'TIDO_CODIGOPTI', 'TIDO_CODIGO', 'TIDO_NOMBRE', 'TIDO_VERSION', 'TIDO_ARCHIVO', 'TIDO_DRIVEID', 'TIDO_RUTA']);
        foreach ($filas as $d) {
            $etq = "Documento {$d->TIDO_CODIGOPTI} «{$d->TIDO_NOMBRE}»";
            if ($d->TIDO_ARCHIVO && Storage::disk($this->disco)->exists($d->TIDO_ARCHIVO)) {
                $this->yaEsta($d->TIDO_ARCHIVO);

                continue;
            }
            $rel = $this->buscar($d->TIDO_DRIVEID, [$d->TIDO_NOMBRE, trim($d->TIDO_CODIGO.' '.$d->TIDO_NOMBRE), trim($d->TIDO_CODIGO.' '.$d->TIDO_NOMBRE.' v'.$d->TIDO_VERSION)]);
            if (! $rel && $d->TIDO_CODIGO) {
                // por código, prefiriendo la carpeta de su ruta (proceso / tipo)
                $cands = array_values(array_filter(array_keys($this->archivos), fn ($r) => ! isset($this->usados[$r]) && str_starts_with(self::clave(basename($r)), self::clave($d->TIDO_CODIGO.' '))));
                $ruta = array_filter(array_map(fn ($x) => self::clave(trim($x)), explode('/', (string) $d->TIDO_RUTA)));
                usort($cands, fn ($a, $b) => count(array_filter($ruta, fn ($x) => str_contains(self::clave($b), $x))) <=> count(array_filter($ruta, fn ($x) => str_contains(self::clave($a), $x))));
                $rel = $cands[0] ?? null;
            }
            if (! $rel) {
                $this->reporte['sinArchivo'][] = $etq;

                continue;
            }
            $c = $this->copiar($rel, 'tic/documentos/'.$d->TIDO_ID, $simular);
            $simular || DB::table('TIC_DOCUMENTOS')->where('TIDO_ID', $d->TIDO_ID)->update(['TIDO_ARCHIVO' => $c['ruta'], 'TIDO_ARCHIVONOMBRE' => $c['nombre'], 'TIDO_MODIFICADOPOR' => 'PLATAFORMA-TI', 'TIDO_FECHAMODIFICADO' => now()]);
            $this->reporte['asociados'][] = "$etq ← $rel";
        }
    }
}
