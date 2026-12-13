<?php

/*
| Rutas web de Gestión Humana. Las carga App\Providers\ModulosServiceProvider con el grupo «web».
| Solicitudes de usuario a TI (gh-solicitudes-ti-crear): cada una es un caso de la mesa de ayuda de TI; el detalle es el
| del caso (tic.pti.casos.show) y TI la atiende en «Casos de soporte».
*/

use App\Modulos\GestionHumana\Backend\Controladores\SolicitudesTiControlador as C;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'permission:gh-solicitudes-ti-crear'])->prefix('gestion-humana/solicitudes-ti')->name('gesthum.solicitudes-ti.')->group(function () {
    Route::get('/', [C::class, 'lista'])->name('index');
    Route::get('/ingreso', [C::class, 'ingreso'])->name('ingreso');
    Route::post('/ingreso', [C::class, 'guardarIngreso'])->name('ingreso.guardar');
    Route::get('/retiro', [C::class, 'retiro'])->name('retiro');
    Route::post('/retiro', [C::class, 'guardarRetiro'])->name('retiro.guardar');
    Route::get('/personas', [C::class, 'personas'])->name('personas');
});
