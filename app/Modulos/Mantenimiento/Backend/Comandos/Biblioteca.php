<?php

namespace App\Modulos\Mantenimiento\Backend\Comandos;

use App\Modulos\Mantenimiento\Backend\Servicios\BibliotecaServicio as Servicio;
use Illuminate\Console\Command;

/**
 * Siembra la biblioteca de tipos de equipo y planes típicos de fabricante. Idempotente:
 * crea lo que falte por clave estable y nunca pisa lo que el usuario editó o borró.
 */
class Biblioteca extends Command
{
    protected $signature = 'mantenimiento:biblioteca {--actualizar : Refresca las plantillas que nadie ha editado con los valores del código}';

    protected $description = 'Mantenimiento: crea o completa la biblioteca de planes con valores típicos de fabricante';

    public function handle(): int
    {
        $r = Servicio::sembrar((bool) $this->option('actualizar'));
        $this->info("Tipos nuevos: {$r['tipos_nuevos']} · Plantillas nuevas: {$r['planes_nuevos']} · Actualizados: {$r['actualizados']}");

        return self::SUCCESS;
    }
}
