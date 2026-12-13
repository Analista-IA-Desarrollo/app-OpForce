<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Group;
use Tests\BaseRouteTest;

class IndexRouteTest extends BaseRouteTest
{
    #[Group('route')]
    public function test_routes_index()
    {
        $this->withoutAuthorization();
        $this->auth();

        // Ejecutar pruebas para rutas GET (index y create)
        $this->runTestsWithProgressBar($this->routes['GET'], 'Analizando rutas index y create');
    }
}
