<?php

namespace Tests;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\ConsoleOutput;

abstract class BaseRouteTest extends TestCase
{
    protected $routes = [];

    private $blacklist = [
        '_dusk/login/{userId}/{guard?}',
        '_dusk/logout/{guard?}',
        '_dusk/user/{guard?}',
        'livewire-dusk/{component}',
        'livewire/update',
        'app/logs/{view?}',
        '{fallbackPlaceholder}',
        'login',
        'employee',
        'employees/login',
        'auth/email/verify/{id}/{hash}',
        'sanctum/csrf-cookie',
        'laravel-websockets',
        'broadcasting/auth',
        'app/employers/testPdf/{empleador}', // download
        'app/downloads/{down}/cancel',
        'app/downloads/{down}',
        'reportes/viewForm/{nameForm}',
        'reportes/getData/{REPO_NAME}',
        'cnfg-activosfijos/activosfichas/ordenestrabajos/{ordentrabajo}/documentos/{documento}/edit',
        'cnfg-activosfijos/activosfichas/{activosficha}/documentos/{documento}/edit',
        'cnfg-activosfijos/activosfichas/ordenestrabajos/{ordentrabajo}/mantenimientosinsumos/{mantenimientosinsumo}/edit',
        'cnfg-organizacionales/tarifasterceros/getTarifas/{fecha}/{clienteId}/{contratoId?}',
        'gestion-operativa/tiemposservicios/readData/{filter}',
        'gestion-operativa/tiemposfluviales/readData/{filter}',
        'gestion-negocio/ordenesanotaciones/{ordenAnotacion}/downloadFile', // download pero debe ser cargado previamente
        'cnfg-activosfijos/activosfichas/ordenestrabajos/{ordentrabajo}/documentos/{documento}/download', // download
        'workflows/tramitesdatos/{dato}/file', // download pero debe ser cargado previamente
        'prefacturacion/prefacturas/{id}/prefacturar',
        'prefacturacion/prefacturas/{id}/sendEmailCliente',
        'workflows/tramitesautorizadores/{tramitesautorizador}/edit',
        'cnfg-dotacion/salidas/{salida}/edit',
        'cnfg-dotacion/salidas/soportes/{salida}',
    ];

    private $addToUri = [
        'gestion-negocio/buscaOrdenesServicio' => '?id=1',
        'prefacturacion/lotes/search' => '?PFLO_FECHADESDE=2025-01-01&PFLO_FECHAHASTA=2025-01-31&clientes%5B%5D=1&clientes%5B%5D=2',
        'prefacturacion/lotes/{id}/search' => '?_method=PUT&PFLO_FECHADESDE=2024-12-01&PFLO_FECHAHASTA=2024-12-31&clientes%5B%5D=1',
        'reportes/viewForm/{nameForm}' => '/LogsAuditorias', // No sirve porque reemplaza la variable por 1
        'reportes/getData/{REPO_NAME}' => '/LogsAuditorias', // No sirve porque reemplaza la variable por 1
        'cnfg-organizacionales/tarifasterceros/getTarifas/' => '2025-01-01/1/1',
        'gestion-operativa/tiemposservicios/readData/' => '2025-01-01',
        'gestion-operativa/tiemposfluviales/readData/' => '2025-01-01',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        ini_set('memory_limit', '512M');
        \URL::forceRootUrl('http://localhost');
        $this->setRoutes();
    }

    protected function setRoutes(): void
    {
        $routeCollection = Route::getRoutes();
        $dynamicReg = '/{\\S*}/'; // Expresión regular para omitir URLs dinámicas

        foreach ($routeCollection as $route) {
            $uri = $route->uri();
            if (isset($route->action['middleware'])
                && in_array('web', (array) $route->action['middleware'])
                && ! in_array($uri, $this->blacklist) // Excluir rutas en la lista negra
            ) {

                if (Arr::has($this->addToUri, $uri)) {
                    $uri .= $this->addToUri[$uri];
                }
                switch ($route->methods) {
                    case in_array('GET', $route->methods):

                        if (str_ends_with($uri, '/edit')) {
                            $this->routes['GET_EDIT'][] = $uri;
                        } else {
                            $this->routes[preg_match($dynamicReg, $uri) ? 'GETV' : 'GET'][] = $uri;
                        }
                        break;
                    case in_array('POST', $route->methods):
                        $this->routes['POST'][] = $uri;
                        break;
                }
            }
        }
    }

    protected function withoutAuthorization()
    {
        \Gate::before(function () {
            return true;
        });

        return $this;
    }

    protected function runTestsWithProgressBar(array $routes, string $message)
    {
        $count = count($routes);
        fwrite(STDOUT, print_r("\n*** $message $count rutas...\n", true));

        // Crear una instancia de ConsoleOutput
        $output = new ConsoleOutput;

        // Crear una barra de progreso
        $progressBar = new ProgressBar($output, $count);
        $progressBar->setFormat(' %current%/%max% [%bar%] %percent:3s%%');
        $progressBar->start();

        foreach ($routes as $uri) {
            $this->test_route($uri, $progressBar);
            $progressBar->advance(); // Avanzar la barra de progreso
        }

        $progressBar->finish();
    }

    protected function test_route($uri, $progressBar)
    {
        $start = $this->microtimeFloat();

        // Reemplazar todos los parámetros dinámicos con un valor fijo (por ejemplo, 1)
        $uri_fix = preg_replace('/{[^}]+}/', '1', $uri);

        // Capturar la salida para evitar que se imprima en la consola
        ob_start();
        $response = $this->call('GET', $uri_fix);
        ob_end_clean();

        $end = $this->microtimeFloat();
        $temps = round($end - $start, 3);

        if ($response->getStatusCode() == 302) {
            // Verificamos que no se redirija al home
            $this->assertNotEquals(route('app.home'), $response->headers->get('Location'), "\n$uri_fix\n$uri\n !! Está redirigiendo al home. Revisar.");
            // Si la respuesta es una redirección, seguimos la redirección
            $redirectResponse = $this->followRedirects($response);

            // Verificamos que la redirección sea exitosa (código 200)
            $this->assertEquals(200, $redirectResponse->getStatusCode(), "\n$uri_fix\n$uri\n !! Error al cargar después de redirección");
        } else {
            // Si no es una redirección, verificamos que el código de estado sea 200
            $this->assertEquals(200, $response->getStatusCode(), "\n$uri_fix\n$uri\n !! Error al cargar");
        }

        $this->assertLessThan(15, $temps, ' !! Tiempo de espera alto para '.$uri.' ('.$temps.' ms)');
    }

    protected function followRedirects($response)
    {
        while ($response->getStatusCode() == 302) {
            // Capturar la salida para evitar que se imprima en la consola
            ob_start();
            $response = $this->call('GET', $response->headers->get('Location'));
            ob_end_clean();
        }

        return $response;
    }

    protected function microtimeFloat()
    {
        [$usec, $asec] = explode(' ', microtime());

        return (float) $usec + (float) $asec;
    }
}
