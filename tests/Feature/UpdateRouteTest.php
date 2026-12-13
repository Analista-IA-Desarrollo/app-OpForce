<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Group;
use Tests\BaseRouteTest;

class UpdateRouteTest extends BaseRouteTest
{
    #[Group('route')]
    public function test_routes_update()
    {
        $this->withoutAuthorization();
        $this->auth();

        // Ejecutar pruebas para rutas GET (update)
        $this->runTestsWithProgressBar($this->routes['GET_EDIT'], 'Analizando rutas update');
    }
}
