<?php

namespace App\Modulos\Indicadores\Backend\Servicios\Metas;

use App\Modulos\Indicadores\Backend\Servicios\PeriodoServicio;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;

/**
 * Reporte periódico del Cuadro de mando: genera el Excel (con todas las áreas), lo guarda en
 * storage/app/reportes/indicadores/ y, si hay destinatarios, lo envía por correo.
 *
 * Lo corre `php artisan indicadores:reporte` (app/Console/Kernel.php: semanal los lunes con 7 días y mensual el día 1
 * con 30 días). Destinatarios: config('indicadores.reporte.correos') (variable INDICADORES_REPORTE_CORREOS, separados
 * por coma) o la opción --correo del comando.
 */
class ReporteProgramado
{
    const CARPETA = 'app/reportes/indicadores';

    /** Archivos que se conservan (los más viejos se borran). */
    const CONSERVAR = 60;

    public static function carpeta(): string
    {
        return storage_path(self::CARPETA);
    }

    /** @return array{archivo: string, ruta: string, bytes: int, indice: ?int, rojos: int, enviadoA: array} */
    public static function generar(string $periodo = '7d', array $correos = []): array
    {
        $p = PeriodoServicio::make($periodo);
        $svc = new TableroMetasServicio(null);
        $bytes = $svc->excel($p);
        $t = $svc->tablero($p, false);

        File::ensureDirectoryExists(self::carpeta());
        $archivo = 'cuadro-de-mando-'.$p->id.'-'.now()->format('Y-m-d-His').'.xlsx';
        $ruta = self::carpeta().DIRECTORY_SEPARATOR.$archivo;
        File::put($ruta, $bytes);
        self::podar();

        $rojos = count(array_filter($t['kpis'], fn ($k) => $k['semaforo'] === 'rojo'));
        $correos = array_values(array_filter(array_map('trim', $correos ?: explode(',', (string) config('indicadores.reporte.correos', ''))),
            fn ($c) => filter_var($c, FILTER_VALIDATE_EMAIL)));
        if ($correos) {
            $texto = self::texto($t);
            Mail::raw($texto, function ($m) use ($correos, $archivo, $bytes, $p) {
                $m->to($correos)->subject('Cuadro de mando · '.$p->label().' · '.now()->format('d/m/Y'))
                    ->attachData($bytes, $archivo, ['mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
            });
        }

        return ['archivo' => $archivo, 'ruta' => $ruta, 'bytes' => strlen($bytes), 'indice' => $t['indice'], 'rojos' => $rojos, 'enviadoA' => $correos];
    }

    /** Cuerpo del correo: índice, perspectivas y lo que hay que decidir. */
    public static function texto(array $t): string
    {
        $l = ['Cuadro de mando · '.$t['periodo'].' ('.$t['desde'].' a '.$t['hasta'].')', '',
            'Índice de la empresa: '.($t['indice'] ?? 'sin dato').' / 100', ''];
        foreach ($t['perspectivas'] as $e) {
            $l[] = '· '.$e['nombre'].': '.($e['puntaje'] ?? 'sin dato').' (en meta '.$e['verde'].', alerta '.$e['amarillo'].', fuera '.$e['rojo'].')';
        }
        $l[] = '';
        $l[] = 'Para decidir:';
        foreach (array_slice($t['decisiones'], 0, 10) as $d) {
            $l[] = '· ['.ReglasMetas::NIVELES[$d['nivel']].'] '.$d['titulo'].' → '.$d['accion'].' ('.$d['responsable'].')';
        }
        if (! $t['decisiones']) {
            $l[] = '· Nada fuera de meta ni en alerta.';
        }
        $l[] = '';
        $l[] = 'El detalle va en el Excel adjunto y en Analítica › Centro de Indicadores › Cuadro de mando: '.url('indicadores/cuadro');

        return implode("\n", $l);
    }

    /** Los últimos reportes generados: [{archivo, fecha, bytes}]. */
    public static function lista(int $n = 10): array
    {
        if (! is_dir(self::carpeta())) {
            return [];
        }

        return collect(File::files(self::carpeta()))
            ->filter(fn ($f) => preg_match('/^cuadro-de-mando-[a-z0-9]+-[0-9-]+\.xlsx$/', $f->getFilename()))
            ->sortByDesc(fn ($f) => $f->getMTime())->take($n)
            ->map(fn ($f) => ['archivo' => $f->getFilename(), 'fecha' => date('d/m/Y H:i', $f->getMTime()), 'bytes' => $f->getSize()])
            ->values()->all();
    }

    /** Ruta de un reporte por su nombre (solo nombres generados aquí; nada de rutas relativas). */
    public static function ruta(string $archivo): ?string
    {
        if (! preg_match('/^cuadro-de-mando-[a-z0-9]+-[0-9-]+\.xlsx$/', $archivo)) {
            return null;
        }
        $ruta = self::carpeta().DIRECTORY_SEPARATOR.$archivo;

        return is_file($ruta) ? $ruta : null;
    }

    protected static function podar(): void
    {
        $viejos = collect(File::files(self::carpeta()))->sortByDesc(fn ($f) => $f->getMTime())->slice(self::CONSERVAR);
        foreach ($viejos as $f) {
            File::delete($f->getPathname());
        }
    }
}
