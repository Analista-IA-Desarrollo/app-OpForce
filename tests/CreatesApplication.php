<?php

namespace Tests;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function validatePermissions($user, $url_array, $codeStatus = 403, $text = 'Error 403: Forbidden')
    {
        $this->be($user); // You are now authenticated
        foreach ($url_array as $url) {
            // dump('validatePermissions in '.$url);
            $this->actingAs($user)
                ->get($url)
                ->assertResponseStatus($codeStatus)
                ->assertSee($text);
        }
    }

    protected function findUser($username)
    {
        // Usuario de pruebas: el indicado, o el primero con rol owner/admin de la base de pruebas.
        return User::where('username', $username)->first()
            ?? User::role(['owner', 'admin'])->orderBy('id')->first();
    }

    protected function auth($user = 'admin')
    {
        // $defaultGuard = config('auth.defaults.guard');
        $user = $this->findUser($user);
        $user->password_changed_at = Carbon::now();
        $user->save();

        $this->be($user);

        // $this->actingAs($user, 'web');
        // $this->actingAs($this->prospecto, 'employee');
        // \Auth::shouldUse($defaultGuard);
    }
}
