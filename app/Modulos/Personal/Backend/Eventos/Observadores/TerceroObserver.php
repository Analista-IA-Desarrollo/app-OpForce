<?php

namespace App\Modulos\Personal\Backend\Eventos\Observadores;

use App\Models\User;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;

class TerceroObserver
{
    /**
     * Handle the Tercero "creating" event.
     */
    public function creating(Tercero $tercero): void
    {
        $this->dropFieldEmail($tercero);
    }

    /**
     * Handle the Tercero "updating" event.
     */
    public function updating(Tercero $tercero): void
    {
        $this->dropFieldEmail($tercero);
    }

    /**
     * Handle the Tercero "created" event.
     */
    public function created(Tercero $tercero): void
    {
        $conditionCedula = ! User::where('cedula', $tercero->TERC_IDENTIFICACION)->exists();
        $conditionEmail = ! User::where('email', $tercero->userEmail)->exists();

        if ($conditionCedula && $conditionEmail) {

            $user = User::create([
                'username' => $tercero->TERC_IDENTIFICACION,
                'name' => $tercero->TERC_NOMBRE,
                'cedula' => $tercero->TERC_IDENTIFICACION,
                'email' => $tercero->userEmail ?? $tercero->TERC_IDENTIFICACION.'@sinemail.com',
                'password' => Hash::make($tercero->TERC_IDENTIFICACION),
                'USER_CREADOPOR' => $tercero->TERC_CREADOPOR,
            ]);

            $user->assignRole('empleado')
                ->empleadores()->sync(1);

            if (isset($tercero->userEmail)) {
                $this->sendEmail($user);
            }
        } else {

            $user = User::where('cedula', $tercero->TERC_IDENTIFICACION)->first();
            if ($user) {
                $user->email = $tercero->userEmail ?? $tercero->TERC_IDENTIFICACION.'@sinemail.com';
                $user->save();
            }
        }
    }

    /**
     * Handle the Tercero "updated" event.
     */
    public function updated(Tercero $tercero): void
    {
        if ($user = User::where('cedula', $tercero->getOriginal('TERC_IDENTIFICACION'))->first()) {
            $user->update([
                'username' => $tercero->TERC_IDENTIFICACION,
                'name' => $tercero->TERC_NOMBRE,
                'cedula' => $tercero->TERC_IDENTIFICACION,
                'email' => $tercero->userEmail,
                'USER_MODIFICADOPOR' => $tercero->TERC_MODIFICADOPOR,
            ]);
            $this->sendEmail($user);
        }
    }

    /**
     * Handle the Tercero "deleted" event.
     */
    public function deleted(Tercero $tercero): void
    {
        /*
        if ($user = User::where('cedula', $tercero->TERC_IDENTIFICACION)->first()) {
            $user->delete();
        }
        */
    }

    /**
     * Handle the Tercero "restored" event.
     */
    public function restored(Tercero $tercero): void
    {
        if ($user = User::withTrashed()->where('cedula', $tercero->TERC_IDENTIFICACION)->first()) {
            $user->restore();
        }
    }

    /**
     * Guardar el email temporalmente si existe en los atributos.
     * Si no se elimina, Eloquent intentará guardar el campo de email en Tercero.
     */
    private function dropFieldEmail(Tercero $tercero)
    {
        if (array_key_exists('email', $tercero->getAttributes())) {
            $tercero->userEmail = $tercero->getAttribute('email');
            unset($tercero->email);
        }
    }

    /**
     * Envía correo si el usuario es nuevo o si cambió el correo.
     */
    private function sendEmail(User $user)
    {
        if ($user->wasRecentlyCreated || $user->wasChanged('email')) {
            event(new Registered($user));
        }
    }
}
