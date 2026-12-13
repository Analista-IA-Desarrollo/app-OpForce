<?php

/*
| Rutas del módulo Clientes · Portal
| Se cargan con el grupo «web» desde App\Providers\ModulosServiceProvider.
*/

use App\Modulos\Portal\Backend\Controladores\ClientesControlador;
use App\Modulos\Portal\Backend\Controladores\PortalModulosControlador;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // Portales de clientes
    Route::get('clientes/{cliente}', [ClientesControlador::class, 'show'])->name('eco.clientes.show')->where('cliente', '[a-z0-9-]+');
    Route::get('clientes/{cliente}/app/{app}', [ClientesControlador::class, 'app'])->name('eco.clientes.app');

    // Módulos que el administrador agrega a cada portal (config/portal_modulos.php)
    Route::get('clientes/{cliente}/portal/{modulo}', [PortalModulosControlador::class, 'show'])->name('eco.clientes.modulo')
        ->where(['cliente' => '[a-z0-9-]+', 'modulo' => '[a-z0-9-]+']);
    Route::get('clientes/{cliente}/portal/prefacturas/{id}/{tipo}', [PortalModulosControlador::class, 'documento'])->name('eco.clientes.documento')
        ->where(['cliente' => '[a-z0-9-]+', 'id' => '[0-9]+', 'tipo' => 'pdf|excel']);
    Route::get('clientes/{cliente}/configurar', [PortalModulosControlador::class, 'configurar'])->name('eco.clientes.configurar')->where('cliente', '[a-z0-9-]+');
});
