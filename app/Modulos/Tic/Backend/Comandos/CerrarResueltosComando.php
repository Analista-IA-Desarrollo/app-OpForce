<?php

namespace App\Modulos\Tic\Backend\Comandos;

use App\Modulos\Tic\Backend\Servicios\Soporte\CasosServicio;
use Illuminate\Console\Command;

/**
 * Mesa de ayuda: cierra los casos Resueltos que el solicitante no confirmó ni reabrió en «cierre_auto_dias» días
 * (configuración de la mesa; 0 = nunca). Lo programa app/Console/Kernel.php cada día.
 */
class CerrarResueltosComando extends Command
{
    protected $signature = 'tic:cerrar-resueltos';

    protected $description = 'Mesa de ayuda: cierra los casos resueltos sin confirmar del solicitante tras los días configurados';

    public function handle(): int
    {
        $n = (new CasosServicio)->cerrarSinConfirmar();
        $this->info($n ? "Cerré $n caso(s) resuelto(s) sin confirmar." : 'No hay casos resueltos por cerrar.');

        return self::SUCCESS;
    }
}
