<?php

namespace App\Nucleo\Backend\Comandos;

use App\Nucleo\Backend\Servicios\DatosPropios\ExportadorDatosPropios;
use Illuminate\Console\Command;
use Throwable;

/**
 * Empaqueta los datos que solo existen en OpForce (Plataforma TI, Indega, menú, Mi correo, usuarios livianos…)
 * para llevarlos a otra base que ya tenga las migraciones. Solo lee. Qué tablas y cómo: CatalogoDatosPropios.
 *
 * Uso: php artisan opforce:exportar-datos-propios /ruta/opforce-datos-propios-2026-12-11.zip
 * El .zip trae datos personales y tokens cifrados: guárdalo fuera de git y bórralo cuando ya no sirva.
 */
class ExportarDatosPropios extends Command
{
    protected $signature = 'opforce:exportar-datos-propios
        {archivo : Ruta del .zip que se va a crear}
        {--owner=* : Usuarios a los que se les lleva el rol owner (por defecto cgarcia)}';

    protected $description = 'Exporta a un .zip los datos propios de OpForce (Plataforma TI, Indega, menú, Mi correo…) con referencias por clave natural';

    public function handle(): int
    {
        $archivo = $this->argument('archivo');
        if (! str_ends_with(strtolower($archivo), '.zip')) {
            $this->error('El archivo debe terminar en .zip');

            return self::FAILURE;
        }
        $owners = $this->option('owner') ?: ['cgarcia'];

        try {
            $r = (new ExportadorDatosPropios($owners))->exportar($archivo);
        } catch (Throwable $e) {
            $this->error('No se pudo exportar: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Paquete: '.$archivo.' ('.number_format(filesize($archivo) / 1048576, 1).' MB)');
        $this->table(['Tabla', 'Filas'], collect($r['tablas'])->map(fn ($n, $t) => [$t, $n])->values()->all());
        $this->line("Archivos adjuntos: {$r['archivos']}");
        foreach ($r['archivosFaltan'] as $a) {
            $this->warn("  falta en el disco: {$a}");
        }
        foreach ($r['avisos'] as $a) {
            $this->warn("  {$a}");
        }
        $this->comment('Contiene datos personales y tokens: no lo subas a git ni lo envíes por correo.');

        return self::SUCCESS;
    }
}
