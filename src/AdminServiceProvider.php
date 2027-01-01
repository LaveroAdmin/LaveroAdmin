<?php

namespace LaveroAdmin\Admin;

use Illuminate\Routing\Router;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use LaveroAdmin\Admin\Layout\Content;

class AdminServiceProvider extends ServiceProvider
{
    /**
     * The commands array.
     * 
     * @var array
     */
    protected $commands = [
        Console\AdminCommand::class,
        Console\MakeCommand::class,
        Console\ControllerCommand::class,
        Console\MenuCommand::class,
        Console\InstallCommand::class,
        Console\PublishCommand::class,
        Console\UninstallCommand::class,
        Console\ImportCommand::class,
        Console\CreateUserCommand::class,
        Console\ResetPasswordCommand::class,
        Console\ExtendCommand::class,
        Console\ExportSeedCommand::class,
        Console\MinifyCommand::class,
        Console\FormCommand::class,
        Console\PermissionCommand::class,
        Console\ActionCommand::class,
        Console\GenerateMenuCommand::class,
        Console\ConfigCommand::class,
        Console\DevLinksCommand::class,
        Console\DiagnosticsCommand::class,
    ];

    /**
     * The application's route middleware.
     *
     * @var array
     */
    protected $routeMiddleware = [
        'admin.auth'           => Middleware\Authenticate::class,
        'admin.api'            => Middleware\AuthenticateApiToken::class,
        'admin.throttle'       => Middleware\Throttle::class,
        'admin.pjax'           => Middleware\Pjax::class,
        'admin.log'            => Middleware\LogOperation::class,
        'admin.permission'     => Middleware\Permission::class,
        'admin.bootstrap'      => Middleware\Bootstrap::class,
        'admin.session'        => Middleware\Session::class,
        'admin.cookie-consent' => Middleware\CookieConsentMiddleware::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array
     */
    protected $middlewareGroups = [
        'admin' => [
            'admin.auth',
            'admin.throttle',
            'admin.pjax',
            'admin.log',
            'admin.bootstrap',
            'admin.permission',
            //            'admin.session',
        ],
    ];

    /**
     * Boot the service provider.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'admin');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'lavero-admin');
        $this->loadMigrationsFrom(__DIR__.'/../database/cookie_consent_migrations');

        if (file_exists($routes = admin_path('routes.php'))) {
            $this->loadRoutesFrom($routes);
        }

        $this->registerPublishing();
        $this->registerCookieConsentMiddleware();
        $this->bladeDirectives();

        $this->app->terminating(function () {
            Admin::resetState();
        });

        if (class_exists('\Laravel\Octane\Events\RequestTerminated') && $this->app->bound('events')) {
            $this->app['events']->listen('\Laravel\Octane\Events\RequestTerminated', function () {
                Admin::resetState();
            });
        }
    }

    /**
     * Register automatic public HTML injection middleware for built-in Cookie Consent.
     *
     * @return void
     */
    protected function registerCookieConsentMiddleware()
    {
        if (!config('admin.cookie_consent.enable', true) || !config('admin.cookie_consent.auto_middleware', true)) {
            return;
        }

        $kernelContract = \Illuminate\Contracts\Http\Kernel::class;
        if ($this->app->bound($kernelContract)) {
            $kernel = $this->app->make($kernelContract);
            if (method_exists($kernel, 'pushMiddleware')) {
                $kernel->pushMiddleware(Middleware\CookieConsentMiddleware::class);
            }
        }
    }

    /**
     * Force to set https scheme if https enabled.
     *
     * @return void
     */
    protected function ensureHttps()
    {
        if (config('admin.https') || config('admin.secure')) {
            url()->forceScheme('https');
            if ($this->app->has('request') && isset($this->app['request']->server)) {
                $this->app['request']->server->set('HTTPS', true);
            }
        }
    }

    /**
     * Register the package's publishable resources.
     *
     * @return void
     */
    protected function registerPublishing()
    {
        $langPath = function_exists('lang_path') ? lang_path() : resource_path('lang');
        $assetsPath = __DIR__.'/../resources/assets';
        $publicAssets = public_path('vendor/lavero-admin');

        $this->publishes([__DIR__.'/../config' => config_path()], 'lavero-admin-config');
        $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/admin')], 'lavero-admin-views');
        $this->publishes([__DIR__.'/../resources/lang' => $langPath], 'lavero-admin-lang');
        $this->publishes([__DIR__.'/../database/migrations' => database_path('migrations')], 'lavero-admin-migrations');
        $this->publishes([
            $assetsPath.'/axios'                              => $publicAssets.'/axios',
            $assetsPath.'/bootstrap5/bootstrap.bundle.min.js' => $publicAssets.'/bootstrap5/bootstrap.bundle.min.js',
            $assetsPath.'/bootstrap5/plugins'                 => $publicAssets.'/bootstrap5/plugins',
            $assetsPath.'/choicesjs'                          => $publicAssets.'/choicesjs',
            $assetsPath.'/coloris'                            => $publicAssets.'/coloris',
            $assetsPath.'/dual-listbox'                       => $publicAssets.'/dual-listbox',
            $assetsPath.'/fields'                             => $publicAssets.'/fields',
            $assetsPath.'/flatpickr'                          => $publicAssets.'/flatpickr',
            $assetsPath.'/fontawesome/webfonts'               => $publicAssets.'/fontawesome/webfonts',
            $assetsPath.'/inputmask'                          => $publicAssets.'/inputmask',
            $assetsPath.'/lavero-admin/css'                   => $publicAssets.'/lavero-admin/css',
            $assetsPath.'/lavero-admin/fonts'                 => $publicAssets.'/lavero-admin/fonts',
            $assetsPath.'/lavero-admin/gfx'                   => $publicAssets.'/lavero-admin/gfx',
            $assetsPath.'/lavero-admin/js'                    => $publicAssets.'/lavero-admin/js',
            $assetsPath.'/leaflet'                            => $publicAssets.'/leaflet',
            $assetsPath.'/bprogress'                          => $publicAssets.'/bprogress',
            $assetsPath.'/sortablejs'                         => $publicAssets.'/sortablejs',
            $assetsPath.'/sweetalert2'                        => $publicAssets.'/sweetalert2',
            $assetsPath.'/toastify-js'                        => $publicAssets.'/toastify-js',
        ], 'lavero-admin-assets');
    }

    /**
     * Remove default feature of double encoding enable in laravel 5.6 or later.
     *
     * @return void
     */
    protected function compatibleBlade()
    {
        $reflectionClass = new \ReflectionClass('\Illuminate\View\Compilers\BladeCompiler');

        if ($reflectionClass->hasMethod('withoutDoubleEncoding')) {
            Blade::withoutDoubleEncoding();
        }
    }

    /**
     * Extends laravel router.
     * 
     * @return void
     */
    protected function macroRouter()
    {
        Router::macro('content', function ($uri, $content, $options = []) {
            return $this->match(['GET', 'HEAD'], $uri, function (Content $layout) use ($content, $options) {
                return $layout
                    ->title(Arr::get($options, 'title', ' '))
                    ->description(Arr::get($options, 'desc', ' '))
                    ->body($content);
            });
        });

        Router::macro('component', function ($uri, $component, $data = [], $options = []) {
            return $this->match(['GET', 'HEAD'], $uri, function (Content $layout) use ($component, $data, $options) {
                return $layout
                    ->title(Arr::get($options, 'title', ' '))
                    ->description(Arr::get($options, 'desc', ' '))
                    ->component($component, $data);
            });
        });
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton('lavero.cookie_consent', function () {
            return new CookieConsent\CookieConsent();
        });
        $this->app->alias('lavero.cookie_consent', CookieConsent\CookieConsent::class);

        $this->loadAdminAuthConfig();

        $this->registerRouteMiddleware();

        $this->commands($this->commands);

        $this->macroRouter();
    }

    /**
     * Setup auth configuration.
     *
     * @return void
     */
    protected function loadAdminAuthConfig()
    {
        config(Arr::dot(config('admin.auth', []), 'auth.'));
    }

    /**
     * Register the route middleware.
     *
     * @return void
     */
    protected function registerRouteMiddleware()
    {
        // register route middleware.
        foreach ($this->routeMiddleware as $key => $middleware) {
            app('router')->aliasMiddleware($key, $middleware);
        }

        // register middleware group.
        foreach ($this->middlewareGroups as $key => $middleware) {
            app('router')->middlewareGroup($key, $middleware);
        }
    }

    /**
     * Register the blade box directive.
     *
     * @return void
     */
    public function bladeDirectives()
    {
        Blade::directive('box', function ($title) {
            return "<?php ob_start(); \$__laveroBoxTitle = {$title}; ?>";
        });

        Blade::directive('endbox', function ($expression) {
            return "<?php echo (new \LaveroAdmin\Admin\Widgets\Box(\$__laveroBoxTitle, ob_get_clean()))->render(); ?>";
        });

        Blade::directive('cookieConsentHead', function () {
            return "<?php echo app('lavero.cookie_consent')->renderHead(); ?>";
        });

        Blade::directive('cookieConsentBody', function () {
            return "<?php echo app('lavero.cookie_consent')->renderBody(); ?>";
        });

        Blade::directive('cookieBanner', function () {
            return "<?php echo app('lavero.cookie_consent')->renderBanner(); ?>";
        });

        Blade::directive('cookieSettingsButton', function ($expression) {
            $label = trim((string) $expression);
            $arg = $label !== '' ? $label : 'null';

            return "<?php echo app('lavero.cookie_consent')->renderTrigger({$arg}); ?>";
        });
    }
}
