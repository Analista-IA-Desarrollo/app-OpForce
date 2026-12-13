<?php

namespace App\Modulos\Mantenimiento\Backend\Comandos;

use App\Modulos\Mantenimiento\Backend\Servicios\AlertasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use Illuminate\Console\Command;

/**
 * Corazón automático del mantenimiento. Diario (06:00): recalcula el estado de todas las
 * rutinas, crea las OT preventivas de lo vencido o próximo y envía el correo diario.
 * Cada hora con --solo-recalcular: solo actualiza el semáforo.
 */
class Programar extends Command
{
    protected $signature = 'mantenimiento:programar {--solo-recalcular : Solo recalcula el estado, sin crear OT ni enviar correo}
        {--equipo= : ACFI_ID de un solo equipo} {--sin-correo : Crea las OT pero no envía el correo}';

    protected $description = 'Mantenimiento: recalcula el plan de cada equipo, crea las OT preventivas y envía el correo diario';

    public function handle(): int
    {
        $equipo = $this->option('equipo') !== null ? (int) $this->option('equipo') : null;
        $r = ProgramadorServicio::recalcular($equipo);
        $this->info("Recalculado: {$r['equipos']} equipos, {$r['programaciones']} rutinas.");
        $this->table(['Estado', 'Rutinas'], collect($r['estados'])->map(fn ($n, $e) => [$e, $n])->values()->all());
        if ($this->option('solo-recalcular')) {
            return self::SUCCESS;
        }

        $ots = ProgramadorServicio::generarOts();
        $this->info('OT preventivas creadas: '.count($ots['creadas']).' (ya tenían OT abierta: '.$ots['omitidas'].').');
        foreach ($ots['creadas'] as $o) {
            $this->line("  OT {$o['ortr_id']} · {$o['codigo']} · {$o['plan']} · {$o['falta']}");
        }
        if (! $this->option('sin-correo') && $equipo === null) {
            $m = AlertasServicio::enviarDiario($ots['creadas']);
            $this->info("Correos enviados: {$m['enviados']}".($m['errores'] ? " (errores: {$m['errores']})" : '').($m['destinatarios'] ? ' → '.implode(', ', $m['destinatarios']) : ''));
        }

        return self::SUCCESS;
    }
}
