<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Debug\Exception\FatalErrorException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        AuthenticationException::class,
        AuthorizationException::class,
        HttpException::class,
        ModelNotFoundException::class,
        ValidationException::class,
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  Request  $request
     * @return Response
     *
     * @throws Throwable
     */
    public function render($request, Throwable $e)
    {
        // Si se presentó problemas con el token (caducado)...
        if ($e instanceof TokenMismatchException) {
            flash_alert('La página ha caducado por inactividad.', 'danger');

            return redirect()->route('login')->send();
        }
        // Si no está en modo depuración
        if (! config()->get('app.debug')) {
            if (! (
                // Si el error no corresponde a ruta no existe
                $e instanceof HttpResponseException || $e instanceof NotFoundHttpException
            ) and (
                $e instanceof \ErrorException or
                $e instanceof \BadMethodCallException or
                $e instanceof \SoapFault or
                $e instanceof \PDOException or
                $e instanceof FatalErrorException
            )
            ) {// ... renderizar vista para error 500
                return $this->returnResponseError($e, $request);
            }
        }

        return parent::render($request, $e);
    }

    private function returnResponseError(Throwable $e, $request)
    {
        $errorFile = last(explode('\\', $e->getFile()));
        $errorMsg = get_class($e).'['.$e->getCode().']';
        $errorCode = method_exists('getStatusCode', $e) ? $e->getStatusCode() : 500;
        if ($request->expectsJson()) {
            return response()->json($errorMsg, $errorCode, []);
        } else {
            return response(
                view('errors.'.$errorCode, compact('errorMsg')),
                $errorCode
            );
        }
    }
}
