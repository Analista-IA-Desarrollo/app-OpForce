/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */

import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allows your team to easily build robust real-time web applications.
 */

import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

if(import.meta.env.VITE_REVERB_ENABLE!=='false'){
    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'reverb',
        authEndpoint: import.meta.env.VITE_REVERB_APP_URL+'/broadcasting/auth',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        cluster: import.meta.env.VITE_REVERB_APP_CLUSTER,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT,
        wssPort: import.meta.env.VITE_REVERB_PORT,
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
        wsPath: import.meta.env.VITE_REVERB_PATH ?? '/',
        enabledTransports: ['ws', 'wss'],
    });

    window.Echo.connector.pusher.connection.bind('error', function(err) {
        console.error('Error de conexión con WebSocket:', err);
        toastr['error']('La conexión al WebSocket ha fallado. Por favor, verifica tu red o comunícate con el administrador.', 'WebSocket no disponible');
    });

    window.Echo.connector.pusher.connection.bind('disconnected', function() {
        console.error('Desconectado de WebSocket.');
        toastr['error']('Desconectado del servidor en tiempo real.', 'WebSocket no disponible');
    });

    window.Echo.connector.pusher.connection.bind('failed', function() {
        console.error('Error: no se pudo reconectar al WebSocket.');
        toastr['error']('Reconexión fallida al WebSocket.', 'WebSocket no disponible');
    });

    window.Echo.connector.pusher.connection.bind('unavailable', function() {
        console.error('WebSocket no disponible.');
        toastr['error']('El servidor de WebSocket no está disponible.', 'WebSocket no disponible');
    });

    if(import.meta.env.VITE_DEBUG==='true'){
        window.Echo.connector.pusher.connection.bind('connecting', (payload) => {
            console.log('Websocket connecting...', payload);
        });
        window.Echo.connector.pusher.connection.bind('connected', (payload) => {
            console.log('Websocket connected.', payload);
        });
        window.Echo.connector.pusher.connection.bind('message', (payload) => {
            console.log('Message received.', payload);
        });
    }
}