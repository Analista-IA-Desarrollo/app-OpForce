<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Group;
use Tests\BaseRouteTest;

class ShowRouteTest extends BaseRouteTest
{
    #[Group('route')]
    public function test_routes_show()
    {
        $this->withoutAuthorization();
        $this->auth();

        // Ejecutar pruebas para rutas GET (show y otros)
        $this->runTestsWithProgressBar($this->routes['GETV'], 'Analizando rutas show');
    }
}
