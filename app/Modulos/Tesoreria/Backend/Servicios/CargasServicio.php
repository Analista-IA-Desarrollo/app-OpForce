<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Modelos\Fuente;
use App\Modulos\Tesoreria\Backend\Trabajos\ProcesarCarga;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Ciclo de vida de una carga: subir (borrador) → revisar mapeo → importar (en cola si es grande) → activa.
 * Restaurar vuelve a activar una carga reemplazada; eliminar borra sus movimientos y el archivo.
 * Cada acción queda en la auditoría del modelo (owen-it) y en el log.
 */
class CargasServicio
{
    public const BORRADOR = 'borrador';

    /** Archivos de más de este tamaño se importan en la cola (con barra de avance). */
    public const UMBRAL_COLA_BYTES = 3 * 1024 * 1024;

    public function __construct(protected ImportadorServicio $importador) {}

    /** Tamaño máximo configurado (FIN_MAX_MB, 30 MB por defecto). */
    public static function maxMb(): int
    {
        return (int) env('FIN_MAX_MB', 30);
    }

    /** Lo que de verdad acepta el servidor: el menor entre FIN_MAX_MB, upload_max_filesize y post_max_size de PHP. */
    public static function maxMbEfectivo(): int
    {
        $mb = function (string $v): int {
            $n = (float) $v;

            return (int) match (strtoupper(substr(trim($v), -1))) {
                'G' => $n * 1024, 'M' => $n, 'K' => max(1, $n / 1024), default => max(1, $n / 1048576)
            };
        };

        return max(1, min(self::maxMb(), $mb((string) ini_get('upload_max_filesize')), $mb((string) ini_get('post_max_size'))));
    }

    /** Guarda el archivo en el disco privado y crea la carga en borrador con el análisis de columnas. */
    public function subir(UploadedFile $archivo, Fuente $fuente, int $anio, ?string $compania): Carga
    {
        $ext = strtolower($archivo->getClientOriginalExtension());
        $hash = hash_file('sha256', $archivo->getRealPath());
        $nombre = now()->format('Ymd_His').'_'.substr($hash, 0, 10).'.'.$ext;
        $ruta = $archivo->storeAs('financiera/cargas/'.$anio, $nombre, config('filesystems.archivos'));

        $carga = Carga::create([
            'FIFU_ID' => $fuente->FIFU_ID, 'FICA_ANIO' => $anio, 'FICA_COMPANIA' => $compania ? mb_strtoupper(trim($compania)) : null,
            'FICA_ARCHIVO' => $ruta, 'FICA_NOMBREORIGINAL' => mb_substr($archivo->getClientOriginalName(), 0, 255), 'FICA_HASH' => $hash,
            'FICA_ESTADO' => self::BORRADOR, 'FICA_ACTIVA' => false, 'FICA_PROGRESO' => 0,
        ]);
        try {
            $a = $this->importador->analizar($carga);
            $carga->forceFill(['FICA_HOJA' => $a['hoja'], 'FICA_FILAENCABEZADO' => $a['fila'], 'FICA_MAPEO' => $a['mapeo']])->save();
        } catch (\Throwable $e) {
            // Auditoría 2026-12: FICA_ERROR se muestra al usuario → solo mensajes propios (RuntimeException exacta); el resto al log.
            $propio = get_class($e) === RuntimeException::class;
            if (! $propio) {
                Log::warning('Tesorería: no se pudo analizar la carga '.$carga->FICA_ID, ['error' => $e->getMessage()]);
            }
            $carga->forceFill(['FICA_ESTADO' => Carga::ERROR, 'FICA_ERROR' => 'No se pudo leer el archivo'.($propio ? ': '.$e->getMessage() : '. Verifique que sea un Excel o CSV válido.')])->save();
        }
        Log::info('Tesorería: archivo subido', ['carga' => $carga->FICA_ID, 'archivo' => $carga->FICA_NOMBREORIGINAL, 'usuario' => auth()->user()->username ?? null]);

        return $carga;
    }

    /** Importa ya (archivos pequeños) o en la cola (grandes). Devuelve true si quedó en cola. */
    public function procesar(Carga $carga, bool $forzarCola = false): bool
    {
        $carga->forceFill(['FICA_ESTADO' => in_array($carga->FICA_ESTADO, [Carga::ACTIVA, Carga::REEMPLAZADA], true) ? $carga->FICA_ESTADO : Carga::PROCESANDO, // un reproceso no cambia cuál es la vigente
            'FICA_PROGRESO' => 1, 'FICA_ERROR' => null])->save();
        $tam = (int) (ImportadorServicio::disco()->size($carga->FICA_ARCHIVO) ?: 0);
        $cola = $forzarCola || ($tam > self::UMBRAL_COLA_BYTES && config('queue.default') !== 'sync');
        if ($cola) {
            ProcesarCarga::dispatch($carga->FICA_ID);

            return true;
        }
        @set_time_limit(600);
        $this->importador->importar($carga);

        return false;
    }

    /** Vuelve a activar una carga reemplazada (la vigente pasa a reemplazada). */
    public function restaurar(Carga $carga): void
    {
        if ($carga->FICA_ESTADO !== Carga::REEMPLAZADA) {
            throw new RuntimeException('Solo se puede restaurar una carga reemplazada.');
        }
        DB::transaction(function () use ($carga) {
            $this->importador->desactivarOtras($carga);
            $carga->forceFill(['FICA_ESTADO' => Carga::ACTIVA, 'FICA_ACTIVA' => true])->save();
        });
        Log::info('Tesorería: carga restaurada', ['carga' => $carga->FICA_ID, 'usuario' => auth()->user()->username ?? null]);
    }

    /** Borra la carga (movimientos y archivo). Si era la vigente, se activa la anterior. Devuelve la reactivada, si hubo. */
    public function eliminar(Carga $carga): ?Carga
    {
        $reactivada = null;
        DB::transaction(function () use ($carga, &$reactivada) {
            $eraActiva = $carga->FICA_ACTIVA;
            DB::table('FIN_MOVIMIENTOS')->where('FICA_ID', $carga->FICA_ID)->delete();
            $carga->forceFill(['FICA_ACTIVA' => false])->save();
            $carga->delete();
            if ($eraActiva && ($prev = $carga->anterior())) {
                $prev->forceFill(['FICA_ESTADO' => Carga::ACTIVA, 'FICA_ACTIVA' => true])->save();
                $reactivada = $prev;
            }
        });
        if ($carga->FICA_ARCHIVO) {
            ImportadorServicio::disco()->delete($carga->FICA_ARCHIVO);
        }
        Log::warning('Tesorería: carga eliminada', ['carga' => $carga->FICA_ID, 'archivo' => $carga->FICA_NOMBREORIGINAL, 'usuario' => auth()->user()->username ?? null]);

        return $reactivada;
    }
}
