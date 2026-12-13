<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        // Vacío: cada módulo registra sus comandos (ver ModulosServiceProvider).
    ];

    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('proximos:finalizar')->weekly()->mondays()->at('17:00');
        $schedule->command('inventario:send-batch-emails')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        // Mantenimiento: OT preventivas + correo diario a las 06:00; semáforo cada hora.
        $schedule->command('mantenimiento:programar')->dailyAt('06:00')->timezone('America/Bogota')->withoutOverlapping();
        $schedule->command('mantenimiento:programar --solo-recalcular')->hourlyAt(15)->withoutOverlapping();

        // Mesa de ayuda de TI: cierra los casos resueltos que el solicitante no confirmó (días en la configuración de la mesa).
        $schedule->command('tic:cerrar-resueltos')->dailyAt('07:00')->timezone('America/Bogota')->withoutOverlapping();

        // Analítica: reporte del Cuadro de mando en Excel (semanal los lunes y mensual el día 1).
        $schedule->command('indicadores:reporte --periodo=7d')->weeklyOn(1, '06:30')->timezone('America/Bogota')->withoutOverlapping();
        $schedule->command('indicadores:reporte --periodo=30d')->monthlyOn(1, '07:00')->timezone('America/Bogota')->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        // Los comandos de cada módulo viven en app/Modulos/<Proceso>/<Módulo>/Commands
        // y los registra App\Providers\ModulosServiceProvider.

        require base_path('routes/console.php');
    }
}
