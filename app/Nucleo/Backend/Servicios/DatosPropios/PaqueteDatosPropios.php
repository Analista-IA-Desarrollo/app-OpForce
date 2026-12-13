<?php

namespace App\Nucleo\Backend\Servicios\DatosPropios;

use RuntimeException;
use ZipArchive;

/**
 * Paquete .zip de datos propios de OpForce:
 *   manifiesto.json        formato, fecha, base de origen, filas por tabla, huella de APP_KEY
 *   tablas/<TABLA>.json    filas con las referencias ya convertidas a claves naturales
 *   archivos/<ruta>        archivos de disco_archivos() que las filas mencionan
 *
 * Trae datos personales y tokens cifrados: no va a git ni por correo.
 */
class PaqueteDatosPropios
{
    protected ZipArchive $zip;

    protected function __construct(protected string $ruta) {}

    public static function crear(string $ruta): static
    {
        $p = new static($ruta);
        $p->zip = new ZipArchive;
        if ($p->zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("No se pudo crear el paquete {$ruta}");
        }

        return $p;
    }

    public static function abrir(string $ruta): static
    {
        if (! is_file($ruta)) {
            throw new RuntimeException("No existe el paquete {$ruta}");
        }
        $p = new static($ruta);
        $p->zip = new ZipArchive;
        if ($p->zip->open($ruta, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException("{$ruta} no es un .zip válido");
        }

        return $p;
    }

    public function escribirTabla(string $tabla, array $filas): void
    {
        $this->zip->addFromString("tablas/{$tabla}.json", static::json($filas));
    }

    public function escribirArchivo(string $ruta, string $contenido): void
    {
        $this->zip->addFromString('archivos/'.ltrim($ruta, '/'), $contenido);
    }

    public function escribirManifiesto(array $manifiesto): void
    {
        $this->zip->addFromString('manifiesto.json', static::json($manifiesto));
    }

    public function cerrar(): void
    {
        $this->zip->close();
    }

    public function manifiesto(): array
    {
        $m = $this->leerJson('manifiesto.json');
        if (($m['formato'] ?? null) !== CatalogoDatosPropios::FORMATO) {
            throw new RuntimeException('Formato de paquete no reconocido (se esperaba '.CatalogoDatosPropios::FORMATO.').');
        }

        return $m;
    }

    public function tiene(string $tabla): bool
    {
        return $this->zip->locateName("tablas/{$tabla}.json") !== false;
    }

    public function filas(string $tabla): array
    {
        return $this->tiene($tabla) ? $this->leerJson("tablas/{$tabla}.json") : [];
    }

    /** Rutas de los archivos que trae el paquete (sin el prefijo archivos/). */
    public function archivos(): array
    {
        $lista = [];
        for ($i = 0; $i < $this->zip->numFiles; $i++) {
            $n = $this->zip->getNameIndex($i);
            if (str_starts_with($n, 'archivos/') && ! str_ends_with($n, '/')) {
                $lista[] = substr($n, 9);
            }
        }

        return $lista;
    }

    public function contenidoArchivo(string $ruta): string
    {
        $c = $this->zip->getFromName('archivos/'.$ruta);
        if ($c === false) {
            throw new RuntimeException("El paquete no trae el archivo {$ruta}");
        }

        return $c;
    }

    protected function leerJson(string $nombre): array
    {
        $c = $this->zip->getFromName($nombre);
        if ($c === false) {
            throw new RuntimeException("El paquete no trae {$nombre}");
        }

        return json_decode($c, true, 512, JSON_THROW_ON_ERROR);
    }

    protected static function json(mixed $v): string
    {
        return json_encode($v, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
    }
}
