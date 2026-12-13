<?php

namespace App\Modulos\Tic\Backend\Comandos;

use App\Modulos\Tic\Backend\Servicios\Importacion\ImportadorArchivosServicio;
use Illuminate\Console\Command;

/**
 * Copia a OpForce (disco local) los adjuntos de casos, actas, actas firmadas, fotos de mantenimiento y documentos que
 * estaban en Google Drive, desde la carpeta de la descarga de Drive ya descomprimida. Se corre una sola vez, después
 * de tic:importar-plataforma (que deja los registros con su enlace original). Idempotente.
 */
class ImportarArchivosPlataformaTiComando extends Command
{
    protected $signature = 'tic:importar-archivos
        {carpeta : carpeta con los archivos descargados de Drive (el .zip ya descomprimido)}
        {--disco=local : disco de Laravel donde se guardan}
        {--dry-run : solo muestra qué archivo se asociaría a qué registro}';

    protected $description = 'Plataforma TI: asocia y copia a OpForce los archivos descargados de Drive (adjuntos, actas, fotos, documentos)';

    public function handle(): int
    {
        try {
            $srv = new ImportadorArchivosServicio($this->argument('carpeta'), (string) $this->option('disco'));
            $r = $srv->ejecutar((bool) $this->option('dry-run'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $bloque = function (string $titulo, array $items, string $metodo = 'line') {
            $this->{$metodo === 'warn' ? 'warn' : 'info'}($titulo.' ('.count($items).')');
            foreach (array_slice($items, 0, 100) as $i) {
                $this->line('  · '.$i);
            }
            count($items) > 100 && $this->line('  … y '.(count($items) - 100).' más');
        };
        $bloque($this->option('dry-run') ? 'Se asociarían' : 'Asociados y copiados', $r['asociados']);
        $this->line('Ya tenían su archivo: '.$r['yaEstaban']);
        $r['sinArchivo'] && $bloque('Registros sin archivo en la carpeta (siguen con su enlace original)', $r['sinArchivo'], 'warn');
        $r['sobrantes'] && $bloque('Archivos de la carpeta que no corresponden a ningún registro', $r['sobrantes'], 'warn');

        return self::SUCCESS;
    }
}
