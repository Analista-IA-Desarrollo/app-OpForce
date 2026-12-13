<?php

namespace App\Modulos\Agricola\Backend\Comandos;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Auditoría 2026-12 (M12): las fotos de apuntamientos estaban en public/fotos/apuntamientos, con nombre
 * predecible y visibles sin sesión. Las nuevas ya se guardan en storage/app/fotos/apuntamientos y se
 * sirven por la ruta «gestion-negocio.apuntamientos.foto» (con permiso). Este comando mueve las antiguas.
 * La ruta busca primero en storage y luego en public/, así que se puede correr en cualquier momento;
 * en la base de datos solo está el nombre del archivo, que no cambia.
 *
 * Uso:  php artisan agricola:mover-fotos             (solo muestra qué movería)
 *       php artisan agricola:mover-fotos --ejecutar  (las mueve)
 */
class MoverFotosApuntamientos extends Command
{
    protected $signature = 'agricola:mover-fotos {--ejecutar : Mueve los archivos (sin esta opción solo simula)}';

    protected $description = 'Mueve las fotos antiguas de apuntamientos de public/ a storage/ (fuera del alcance público)';

    /** Solo imágenes: lo que el formulario permitía subir. */
    private const EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public function handle(): int
    {
        $origen = public_path('fotos/apuntamientos');
        $destino = storage_path('app/fotos/apuntamientos');
        if (! File::isDirectory($origen)) {
            $this->info('No hay carpeta pública de fotos de apuntamientos: nada que mover.');

            return self::SUCCESS;
        }

        $ejecutar = (bool) $this->option('ejecutar');
        if ($ejecutar) {
            File::ensureDirectoryExists($destino);
        }

        $movidas = $omitidas = 0;
        foreach (File::files($origen) as $archivo) {
            $nombre = $archivo->getFilename();
            if (! in_array(strtolower($archivo->getExtension()), self::EXTENSIONES, true)) {
                $this->warn("Se deja (no es imagen): {$nombre}");
                $omitidas++;

                continue;
            }
            if (File::exists($destino.DIRECTORY_SEPARATOR.$nombre)) {
                $this->warn("Se deja (ya existe en storage): {$nombre}");
                $omitidas++;

                continue;
            }
            if ($ejecutar) {
                File::move($archivo->getPathname(), $destino.DIRECTORY_SEPARATOR.$nombre);
            }
            $movidas++;
        }

        $this->info(($ejecutar ? 'Movidas' : 'Se moverían').": {$movidas}. Omitidas: {$omitidas}.");
        if (! $ejecutar && $movidas) {
            $this->line('Para moverlas: php artisan agricola:mover-fotos --ejecutar');
        }

        return self::SUCCESS;
    }
}
