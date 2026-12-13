<?php

namespace App\Modulos\Infraestructura\Backend\Servicios\Plataforma\Eventos;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Se programaron (o se pidió avisar) mantenimientos preventivos. La fase 3 cuelga aquí los correos de §4.6:
 * agenda del técnico, aviso a los usuarios y cronograma al jefe. Sin oyentes no se envía nada.
 */
class MantenimientosProgramados
{
    use Dispatchable;

    /**
     * @param  list<int>  $mantenimientos  INMA_ID
     * @param  list<string>  $jefes  correos a los que va el cronograma
     */
    public function __construct(
        public array $mantenimientos,
        public bool $avisarUsuarios = false,
        public bool $avisarResponsable = false,
        public array $jefes = [],
        public ?int $porUsuario = null,
    ) {}
}
