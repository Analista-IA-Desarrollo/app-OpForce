<?php

namespace App\Modulos\Tesoreria\Backend\Comandos;

use App\Models\User;
use App\Modulos\Tesoreria\Backend\Servicios\ConstructorConsultaServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ReportesHojasServicio;
use Illuminate\Console\Command;

/** Crea o actualiza un reporte por cada pestaña del libro de Tesorería (config/tesoreria-hojas.php). */
class CrearReportesHojas extends Command
{
    protected $signature = 'tesoreria:hojas {--usuario= : usuario dueño de los reportes (por defecto, el primer owner)}';

    protected $description = 'Crea los reportes de Tesorería que reemplazan las pestañas del libro «Ingresos vs costo»';

    public function handle(ConstructorConsultaServicio $consulta): int
    {
        $u = $this->option('usuario')
            ? User::where('username', $this->option('usuario'))->orWhere('email', $this->option('usuario'))->first()
            : User::role('owner')->orderBy('id')->first();
        if (! $u) {
            $this->error('No encontré el usuario dueño de los reportes.');

            return self::FAILURE;
        }
        [$c, $a] = ReportesHojasServicio::crearPara($u->id, $consulta);
        $this->info("Reportes de las hojas: $c nuevos, $a actualizados (dueño: {$u->username}).");

        return self::SUCCESS;
    }
}
