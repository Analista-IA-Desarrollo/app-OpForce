<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\EmailVerificationRequest;
// use Illuminate\Foundation\Auth\EmailVerificationRequest;
use App\Models\Prospecto;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class EmailVerifyController extends BaseController
{
    public function __construct()
    {
        $this->middleware('auth')->except('verify');
    }

    /**
     * @return View
     */
    public function show()
    {
        return view('auth.verify');
    }

    /**
     * @return View
     */
    public function verify(EmailVerificationRequest $request)
    {
        $user = $request->user();

        $request->fulfill();

        flash_alert('¡Correo '.$user->email.' verificado!', 'success');

        return redirect('/');
    }

    /**
     * @return View
     */
    public function sendNotification(Request $request, $user = null)
    {
        $user = $this->getUser($request, $user);
        $user->sendEmailVerificationNotification();

        flash_alert('Correo para verificación enviado a '.$user->email, 'success');

        return back();
    }

    /**
     * @return User|Prospecto
     */
    private function getUser(Request $request, $user = null)
    {
        $isEmployee = $request->has('employee');
        if ($user && ($isEmployee || $request->user()->getKey() != $user)) {
            // Auditoría 2026-12: enviar la verificación a otra cuenta solo con user-edit (o admin/owner).
            $auth = $request->user();
            abort_unless($auth->can('user-edit') || $auth->hasAnyRole(['admin', 'owner']), 403);
            $user = $isEmployee ? Prospecto::find($user) : User::find($user);
            abort_if(! $user, 404);
        } else {
            $user = $request->user();
        }

        return $user;
    }
}
