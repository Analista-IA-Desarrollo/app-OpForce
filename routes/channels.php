<?php

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Auditoría 2026-12: solo quien ve los tableros de tiempos (ya exigen tiemposervicio-index en readData).
Broadcast::channel('tiemposservicios', function ($user) {
    return $user->can('tiemposervicio-index');
});
