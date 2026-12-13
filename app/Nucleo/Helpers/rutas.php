<?php

/*
| Funciones globales · Rutas
| Se cargan siempre (composer.json → autoload.files). Antes estaban en app/Http/Helpers/helpers.php.
*/

if (! function_exists('route_resource')) {
    /**
     * Crea rutas para controladores
     *
     * @param  string  $name
     * @param  string  $controller
     * @return void
     */
    function route_resource($name, $controller, array $opt = [], array $parameters = [])
    {
        Route::resource($name, $controller, $parameters + (isset($opt['show']) && $opt['show'] ? ['parameters' => [$name => 'id']] : ['except' => ['show']]));
        // La papelera es el listado (index) con los eliminados: solo existe si el recurso tiene listado.
        $conListado = (! isset($parameters['only']) || in_array('index', $parameters['only'], true))
            && ! in_array('index', $parameters['except'] ?? [], true);
        Route::group(['prefix' => $name, 'as' => $name], function () use ($controller, $opt, $conListado) {
            if (isset($opt['datatable']) && $opt['datatable']) {
                Route::match(['get', 'post'], 'getData', $controller.'@getData')->name('.getData'); // Datatables
            }
            if (isset($opt['deleteMult']) && $opt['deleteMult']) {
                Route::post('{id}/delete', $controller.'@destroyModelAjax')->name('.deleteMult');
            }

            if (isset($opt['trash']) && $opt['trash']) {
                Route::group(['middleware' => ['permission:app-trash']], function () use ($controller, $conListado) {
                    if ($conListado) {
                        Route::get('trash', $controller.'@index')->defaults('trash', true)->name('.trash');
                    }
                    Route::put('restore/{id}', $controller.'@restore')->name('.restore');
                    Route::delete('forceDelete/{id}', $controller.'@forceDelete')->name('.forceDelete');
                });
            }
        });
    }
}

if (! function_exists('current_route_action')) {
    /**
     * @return string
     */
    function current_route_action()
    {
        return explode('@', Route::currentRouteAction())[1];
    }
}
