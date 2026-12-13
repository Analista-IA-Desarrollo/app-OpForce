<?php

namespace App\Modulos\Indicadores\Backend\Comandos;

use App\Modulos\Indicadores\Backend\Servicios\Metas\ReporteProgramado;
use App\Modulos\Indicadores\Backend\Servicios\PeriodoServicio;
use Illuminate\Console\Command;

/**
 * Reporte periódico del Cuadro de mando en Excel. Lo programa app/Console/Kernel.php (lunes 06:30 con 7 días y el día 1
 * a las 07:00 con 30 días). También se puede correr a mano:
 *
 *   php artisan indicadores:reporte --periodo=30d --correo=gerencia@empresa.com
 */
class ReporteCuadroComando extends Command
{
    protected $signature = 'indicadores:reporte {--periodo=7d : 7d, 30d, mes, 90d o 12m} {--correo=* : destinatario (se puede repetir)}';

    protected $description = 'Analítica: genera el Excel del Cuadro de mando, lo guarda y lo envía a los destinatarios configurados';

    public function handle(): int
    {
        $periodo = (string) $this->option('periodo');
        if (! array_key_exists($periodo, PeriodoServicio::OPCIONES)) {
            $this->error('Periodo no válido. Usa: '.implode(', ', array_keys(PeriodoServicio::OPCIONES)));

            return self::INVALID;
        }
        $r = ReporteProgramado::generar($periodo, (array) $this->option('correo'));
        $this->info("Reporte {$r['archivo']} (".number_format($r['bytes'] / 1024, 0).' KB) · índice '.($r['indice'] ?? 'sin dato').", {$r['rojos']} indicadores fuera de meta.");
        $this->line($r['enviadoA'] ? 'Enviado a '.count($r['enviadoA']).' destinatario(s).' : 'Sin destinatarios: quedó guardado en storage/'.ReporteProgramado::CARPETA.'.');

        return self::SUCCESS;
    }
}
