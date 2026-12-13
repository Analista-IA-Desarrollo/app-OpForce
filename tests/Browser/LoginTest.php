<?php

namespace Tests\Browser;

use Tests\DuskTestCase;

class LoginTest extends DuskTestCase
{
    /**
     * Inicio y cierre de sesión para administrativos
     *
     * @return void
     */
    public function test_login_and_logout_owner()
    {
        $this->browse(function ($browser) {
            $browser->visit('/login')
                ->assertSee('OpForce')
                ->type('username', 'owner')
                ->type('password', 'Siamo2024*')
                ->press('Iniciar sesión')
                ->waitForText('Restablecer Contraseña')
                ->click('button.btn-success')
                ->click('a[name="dropdown-user"]')
                ->clickAndWaitForReload('button[name="logout"]')
                    // ->assertRouteIs('login')
                    // ->assertPathIs('/sgh-dev/public/login')
                ->assertSee('Iniciar sesión');
        });
    }
}
