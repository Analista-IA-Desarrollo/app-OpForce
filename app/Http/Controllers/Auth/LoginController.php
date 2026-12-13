<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Controladores\Configuracion\MenuControlador;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as RulePassword;
use Illuminate\View\View;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        // Lista de acciones que no requieren autenticación
        $arrActionsLogin = [
            'logout',
            'login',
            'getLogout',
            'showLoginForm',
        ];

        // Requiere que el usuario inicie sesión, excepto en la vista logout.
        $this->middleware('auth', ['except' => $arrActionsLogin]);

        $this->middleware('permission:user-index', ['only' => ['index']]);
        $this->middleware('permission:user-create', ['only' => ['showRegistrationForm', 'register']]);
        $this->middleware('permission:user-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:user-delete', ['only' => ['destroy']]);
    }

    /**
     * Show the application's login form.
     *
     * @return View
     */
    public function showLoginForm()
    {
        return auth()->check()
            ? redirect()->route('app.home')->send()
            : view('auth.login');
    }

    /**
     * Get the login username to be used by the controller.
     *
     * @return string
     */
    public function username()
    {
        return 'username';
    }

    /**
     * Get the needed authorization credentials from the request.
     *
     * @return array
     */
    protected function credentials(Request $request)
    {
        $credentials = $request->only($this->username(), 'password');
        $credentials['username'] = strtolower($credentials['username']);

        return $credentials;
    }

    /**
     * The user has logged out of the application.
     *
     * @return mixed
     */
    protected function loggedOut(Request $request)
    {
        // Se elimina arreglo en session con los items del menú disponibles
        MenuControlador::destroyMenu();
    }

    /**
     * Ensures the password has not been compromised in data leaks.
     *
     * @param  mixed  $user
     * @return mixed
     */
    protected function authenticated(Request $request, $user)
    {
        $validator = Validator::make($request->only(['password']), ['password' => [RulePassword::min(8)->uncompromised()]]);
        if ($validator->fails()) {
            flash_modal('Su contraseña se encuentra en listas públicas y no es segura, se recomienda cambiarla.', 'warning');

            return redirect()->route('password.reset', ['token' => 'token']);
        }

    }
}
