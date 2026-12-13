<?php

namespace App\Providers;

use Blade;
use Carbon\Carbon;
use Config;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Pluralizer;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Lang;
use Opcodes\LogViewer\Facades\LogViewer;
use Validator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        setlocale(LC_TIME, 'Spanish');
        Carbon::setLocale(config('app.locale'));

        Pluralizer::useLanguage('spanish');

        // Directiva Blade para imprimir una variable Carbon/Date con formato de fecha.
        Blade::directive('datetime', function ($expression) {
            return "<?php echo ($expression)->format('d/m/Y h:i A'); ?>";
        });

        // Directiva Blade para incluir una vista Blade desde otra vista.
        // A diferencia de @include, la ruta no es estática sino relativa al blade desde donde se llama.
        Blade::directive('rinclude', function ($expression) {
            $viewBasePath = config('view.paths')[0];
            $curCompiledFilePath = Blade::getPath();
            $prefijo = '';

            // Vistas de un módulo (app/Modulos/<Modulo>/Frontend/Vistas => '<clave>::', ver ModulosServiceProvider)
            $actual = str_replace('\\', '/', $curCompiledFilePath);
            foreach (app('view')->getFinder()->getHints() as $espacio => $carpetas) {
                foreach ($carpetas as $carpeta) {
                    $carpeta = rtrim(str_replace('\\', '/', $carpeta), '/');
                    if (str_starts_with($actual, $carpeta.'/')) {
                        $viewBasePath = $carpeta;
                        $curCompiledFilePath = $actual;
                        $prefijo = $espacio.'::';
                        break 2;
                    }
                }
            }

            $paths = explode('/', substr($curCompiledFilePath, strlen($viewBasePath)), -1);
            $basePath = '';

            foreach ($paths as $path) {
                $basePath .= $path.'.';
            }

            $basePath = trim($basePath, '.');

            if (Str::startsWith($expression, '(')) {
                $expression = substr($expression, 2, -2);
            }

            $expression = str_replace("'", '', $expression);
            $vista = $prefijo === '' ? "$basePath.$expression" : $prefijo.ltrim("$basePath.$expression", '.');

            return "<?php echo \$__env->make('$vista', Arr::except(get_defined_vars(), array('__data', '__path')))->render(); ?>";
        });

        Validator::extend('greater_than_field', function ($attribute, $value, $parameters, $validator) {
            $min_field = $parameters[0];
            $data = $validator->getData();
            $min_value = $data[$min_field];

            return $value > $min_value;
        });

        LogViewer::auth(function ($request) {
            $user = $request->user();

            return $user && ($user->hasAnyRole(['admin', 'owner']) || $user->can(['app-logs']));
        });

        Gate::define('viewPulse', function ($user) {
            return $user && ($user->hasAnyRole(['admin', 'owner']) || $user->can(['app-logs']));
        });

        if (Config::get('app.env') != 'production') {
            // //Model::shouldBeStrict();
            Model::preventLazyLoading();
            // Model::preventSilentlyDiscardingAttributes();
            // Model::preventAccessingMissingAttributes();
        }

        VerifyEmail::toMailUsing(function (object $notifiable, string $url) {
            $urlExpire = Config::get('auth.passwords.users.expire');

            return (new MailMessage)
                ->subject(Lang::get('Verify Email Address'))
                ->line(Lang::get('Please click the button below to verify your email address.'))
                ->action(Lang::get('Verify Email Address'), $url)
                ->line(Lang::get('If you did not create an account, no further action is required.'))
                ->line(Lang::get('The link will expire in :urlExpire minutes.', ['urlExpire' => $urlExpire]));
        });
    }
}
