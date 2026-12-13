<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Nucleo\Backend\Controladores\Seguridad\UserControlador;
use App\Providers\RouteServiceProvider;
use Carbon\Carbon;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\View\Factory;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    public function __construct() {}

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Display the password reset view for the given token.
     *
     * If no token is present, display the link request form.
     *
     * @param  string|null  $token
     * @return Factory|View
     */
    public function showResetForm(Request $request, $token = null)
    {
        // Si está autenticado y no llegó un token...
        if (auth()->check() && $token == 'token') {
            // Si el usuario tiene permisos y el id recibido por GET no es null...
            if (isset($request->id)) {
                if (auth()->user()->can('user-passReset')) {
                    $user = User::findOrFail($request->id);
                    // Auditoría 2026-12: cambiar la clave de un owner/admin exige el mismo nivel (si no, toma de la cuenta).
                    abort_unless(UserControlador::puedeGestionar($user), 403,
                        'Solo un owner (o un admin, para usuarios admin) puede cambiar la contraseña de este usuario.');
                }
            }
            if (! isset($user)) {
                $user = $this->guard()->user();
            }

            if (is_null($user->email) || $user->email == '') {
                flash_alert($user->username.' no tiene un correo asignado.', 'danger');

                return redirect()->back();
            }
            $request->email = $user->email;
            $token = $this->broker()->getRepository()->create($user);
        }

        return view('auth.passwords.reset')->with(
            ['token' => $token, 'email' => $request->email]
        );
    }

    /**
     * Get the password reset validation rules.
     *
     * @return array
     */
    protected function rules()
    {
        return [
            'token' => 'required',
            'email' => 'required|email',
            // Auditoría 2026-12: una sola política para toda la app (SeguridadServiceProvider::contrasenas).
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];
    }

    /**
     * Reset the given user's password.
     *
     * @param  CanResetPassword  $user
     * @param  string  $password
     * @return void
     */
    protected function resetPassword($user, $password)
    {
        $this->setUserPassword($user, $password);
        $user->setRememberToken(Str::random(60));
        $user->password_changed_at = Carbon::now();
        if (request()->has('fromEmail') && $user->email_verified_at == null) {
            $user->email_verified_at = $user->password_changed_at;
        }
        $user->save();

        event(new PasswordReset($user));

        $userAuth = \Auth::guard('web')->user();
        $adminPassReset = isset($userAuth) && ($userAuth->can([$this->nameClass.'-passReset']) || $userAuth->hasRole(['admin', 'owner']));

        if ($adminPassReset) {
            $this->redirectTo = 'auth/usuarios';
        } else {
            $this->guard()->login($user);
        }
    }

    /**
     * Get the response for a successful password reset.
     *
     * @param  string  $response
     * @return RedirectResponse|\Illuminate\Http\JsonResponse
     */
    protected function sendResetResponse(Request $request, $response)
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['message' => trans($response)], 200);
        } else {
            flash_alert('¡Contraseña modificada para '.$request->get('email').'!', 'success');
        }

        return redirect($this->redirectPath())
            ->with('status', trans($response));
    }

    /**
     * Get the password reset credentials from the request.
     *
     * @return array
     */
    protected function credentials(Request $request)
    {
        $credentials = $request->only(
            'email', 'password', 'password_confirmation', 'token'
        );

        return $credentials;
    }
}
