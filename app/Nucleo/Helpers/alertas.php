<?php

/*
| Funciones globales · Alertas para el usuario
| Se cargan siempre (composer.json → autoload.files). Antes estaban en app/Http/Helpers/helpers.php.
*/

use Illuminate\Support\Arr;

if (! function_exists('flash_alert')) {
    /**
     * Almacena un mensaje para ser presentado como alerta flotante en la vista.
     *
     * @param  string  $msg  Mensaje a presentar.
     * @param  string  $type  Tipo de alerta. Puede ser: info, success, warning o danger.
     * @return void
     */
    function flash_alert($msg, $type = 'info')
    {
        // if(session()->has('alert-'.$type)){
        //    $msg = session()->get('alert-'.$type) + [$msg];
        // } else {
        // $msg = ['type'=>$type, 'msg'=>$msg];
        // }
        $icon = Config::get('enums.alerts.icons.'.$type);
        session()->put('alerts', [compact('type', 'msg', 'icon')]);
        // if(check_so()!='WIN')
        //    session()->save();
    }
}

if (! function_exists('flash_modal')) {
    /**
     * Almacena un mensaje para ser presentado como ventana modal en la vista.
     *
     * @param  string  $msg  Mensaje a presentar.
     * @param  string  $type  Tipo de modal. Puede ser: info, success, warning o danger.
     * @return void
     */
    function flash_modal($msg, $type = 'info')
    {
        if (is_array($msg)) {
            $msg = Arr::last($msg);
        }
        $icon = Config::get('enums.alerts.icons.'.$type);
        $title = Config::get('enums.alerts.titles.'.$type);
        session()->put('modals', compact('type', 'msg', 'icon', 'title'));
        // if(check_so()!='WIN')
        //    session()->save();
    }
}
