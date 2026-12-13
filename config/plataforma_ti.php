<?php

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;

/*
| Plataforma TI reconstruida en OpForce (módulo Tic, pantallas /tic/pti/*; docs/modulos/plataforma-ti-especificacion.md).
| La versión de Google Apps Script ya no se muestra dentro de OpForce: /tecnologia/plataforma-ti/{vista} solo redirige
| a la pantalla nativa (app/Modulos/Tic/Rutas/web.php).
*/

return [
    // Compañía (texto de la Plataforma TI) → EMPLEADORES.EMPL_ID (§1.0 y §8 D5). null = no es empleador: se guarda solo el texto.
    'empresas' => PlataformaTiCatalogo::EQUIVALENCIAS,
    // Valores por defecto de la configuración (CFG_DEFAULTS); TIC_CONFIGURACION los reemplaza.
    'defaults' => ConfiguracionPorDefecto::VALORES,
];
