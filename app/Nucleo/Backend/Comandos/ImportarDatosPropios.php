<?php

namespace App\Nucleo\Backend\Comandos;

use App\Nucleo\Backend\Servicios\DatosPropios\ImportadorDatosPropios;
use App\Nucleo\Backend\Servicios\DatosPropios\PaqueteDatosPropios;
use Illuminate\Console\Command;
use Throwable;

/**
 * Carga en la base actual un paquete de opforce:exportar-datos-propios. Se corre DESPUÉS de `migrate`.
 * Crea lo que falta y actualiza por clave natural, en una sola transacción; se puede repetir sin duplicar.
 * No borra datos de producción; el menú (NAVEGACION) queda igual al del paquete salvo con --conservar-menu.
 *
 * Uso: php artisan opforce:importar-datos-propios paquete.zip --dry-run   (muestra qué haría y no guarda)
 *      php artisan opforce:importar-datos-propios paquete.zip             (guarda)
 */
class ImportarDatosPropios extends Command
{
    protected $signature = 'opforce:importar-datos-propios
        {archivo : Paquete .zip creado con opforce:exportar-datos-propios}
        {--dry-run : Hace todo dentro de una transacción y la deshace al final: muestra el resultado sin guardar}
        {--sin-indega : No carga las tablas de Indega (bodega, familias, marbetes de prueba…)}
        {--conservar-menu : No reemplaza el menú (NAVEGACION) del destino}';

    protected $description = 'Importa los datos propios de OpForce desde un paquete .zip (después de migrar; idempotente)';

    public function handle(): int
    {
        $simular = (bool) $this->option('dry-run');
        try {
            $paquete = PaqueteDatosPropios::abrir($this->argument('archivo'));
            $m = $paquete->manifiesto();
            $this->line("Paquete del {$m['creado']} · base de origen {$m['origen']['base']}");
            $r = (new ImportadorDatosPropios($paquete, $simular, (bool) $this->option('sin-indega'), (bool) $this->option('conservar-menu')))->importar();
        } catch (Throwable $e) {
            $this->error('No se importó nada: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Tabla', 'Paquete', 'Creadas', 'Actualizadas', 'Iguales', 'Omitidas / nota'], collect($r['tablas'])->map(fn ($c, $t) => [
            $t, $c['paquete'] ?? 0, $c['creadas'] ?? '', $c['actualizadas'] ?? '', $c['iguales'] ?? '',
            $c['omitida'] ?? $c['reemplazada'] ?? (($c['omitidas'] ?? 0) ?: ''),
        ])->values()->all());
        $a = $r['archivos'];
        $this->line("Archivos: {$a['creados']} nuevos, {$a['actualizados']} actualizados, {$a['iguales']} iguales");
        foreach ($r['avisos'] as $texto => $veces) {
            $this->warn('  '.$texto.($veces > 1 ? " (×{$veces})" : ''));
        }
        $simular
            ? $this->comment('Simulación (--dry-run): no se guardó nada.')
            : $this->info('Listo: datos propios importados.');

        return self::SUCCESS;
    }
}
