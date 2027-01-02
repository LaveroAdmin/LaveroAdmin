<?php

namespace LaveroAdmin\Admin;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use LaveroAdmin\Admin\Auth\Database\Menu;
use LaveroAdmin\Admin\Controllers\AuthController;
use LaveroAdmin\Admin\Layout\Content;
use LaveroAdmin\Admin\Traits\HasAssets;
use LaveroAdmin\Admin\Widgets\Navbar;

/**
 * Class Admin.
 */
class Admin
{
    use HasAssets;

    /**
     * The Lavero-admin version.
     *
     * @var string
     */
    public const VERSION = '1.16.1';

    /**
     * The navbar object.
     * 
     * @var Navbar
     */
    protected $navbar;

    /**
     * The menu array.
     * 
     * @var array
     */
    protected $menu = [];

    /**
     * The meta title.
     * 
     * @var string
     */
    public static $metaTitle;

    /**
     * The favicon.
     * 
     * @var string
     */
    public static $favicon;

    /**
     * The extensions array.
     * 
     * @var array
     */
    public static $extensions = [];

    /**
     * The booting callbacks array.
     * 
     * @var []Closure
     */
    protected static $bootingCallbacks = [];

    /**
     * The booted callbacks array.
     * 
     * @var []Closure
     */
    protected static $bootedCallbacks = [];

    /**
     * Returns the version of Lavero-admin.
     *
     * @return string
     */
    public static function getVersion(): string
    {
        return self::VERSION;
    }

    /**
     * Returns the long version of Lavero-admin.
     *
     * @return string The long application version
     */
    public static function getLongVersion()
    {
        return sprintf('Lavero Admin <comment>version</comment> <info>%s</info>', self::VERSION);
    }

    /**
     * Build a grid.
     * 
     * @param         $model The model to build the grid for
     * @param Closure $callable The callable to build the grid
     *
     * @return \LaveroAdmin\Admin\Grid
     *
     * @deprecated since v1.6.1
     */
    public function grid($model, Closure $callable)
    {
        return new Grid($this->getModel($model), $callable);
    }

    /**
     * Build a form.
     * 
     * @param         $model The model to build the form for
     * @param Closure $callable The callable to build the form
     *
     * @return \LaveroAdmin\Admin\Form
     *
     * @deprecated since v1.6.1
     */
    public function form($model, Closure $callable)
    {
        return new Form($this->getModel($model), $callable);
    }

    /**
     * Build a tree.
     *
     * @param              $model The model to build the tree for
     * @param Closure|null $callable The callable to build the tree
     *
     * @return \LaveroAdmin\Admin\Tree
     */
    public function tree($model, ?Closure $callable = null)
    {
        return new Tree($this->getModel($model), $callable);
    }

    /**
     * Build show page.
     *
     * @param       $model The model to build the show page for
     * @param mixed $callable The callable to build the show page
     *
     * @return Show
     */
    public function show($model, $callable = null)
    {
        return new Show($this->getModel($model), $callable);
    }

    /**
     * Build a content.
     * 
     * @param Closure $callable The callable to build the content
     *
     * @return \LaveroAdmin\Admin\Layout\Content
     */
    public function content(?Closure $callable = null)
    {
        return new Content($callable);
    }

    /**
     * Get a model.
     * 
     * @param $model The model to get
     *
     * @return mixed
     */
    public function getModel($model)
    {
        if ($model instanceof Model) {
            return $model;
        }

        if (is_string($model) && class_exists($model)) {
            return $this->getModel(new $model());
        }

        throw new InvalidArgumentException("$model is not a valid model");
    }

    /**
     * Left sider-bar menu.
     *
     * @return array
     */
    public function menu()
    {
        if (!empty($this->menu)) {
            return $this->menu;
        }

        $menuClass = config('admin.database.menu_model');

        /** @var Menu $menuModel */
        $menuModel = new $menuClass();

        $menu = $menuModel->toTree();

        return $this->menu = $this->filterDisabledExtensions($menu);
    }

    /**
     * Filter out menu items belonging to disabled extensions.
     *
     * @param array $menu The menu array
     *
     * @return array
     */
    protected function filterDisabledExtensions(array $menu): array
    {
        $disabledUris = [];

        $extensionsConfig = config('admin.extensions', []);
        if (is_array($extensionsConfig)) {
            foreach ($extensionsConfig as $name => $cfg) {
                if (is_array($cfg) && isset($cfg['enable']) && $cfg['enable'] === false) {
                    $disabledUris[] = strtolower($name);
                }
            }
        }

        foreach (static::$extensions as $name => $class) {
            if (class_exists($class) && method_exists($class, 'disabled') && $class::disabled()) {
                $disabledUris[] = strtolower($name);
                if (method_exists($class, 'menuUris')) {
                    foreach ((array) $class::menuUris() as $extUri) {
                        $trimmed = trim((string) $extUri, '/');
                        if ($trimmed !== '') {
                            $disabledUris[] = $trimmed;
                        }
                    }
                }
            }
        }

        $uriAliases = [
            'log-viewer'    => ['logs'],
            'media-manager' => ['media'],
            'reporter'      => ['exceptions'],
            'helpers'       => ['helpers', 'helpers/scaffold', 'helpers/terminal/database'],
        ];

        $allDisabled = [];
        foreach ($disabledUris as $u) {
            $allDisabled[] = $u;
            if (isset($uriAliases[$u])) {
                foreach ($uriAliases[$u] as $alias) {
                    $allDisabled[] = $alias;
                }
            }
        }
        $allDisabled = array_unique($allDisabled);

        if (empty($allDisabled)) {
            return $menu;
        }

        return $this->filterMenuNodes($menu, $allDisabled);
    }

    /**
     * Recursively filter menu nodes by disabled URIs.
     *
     * @param array $nodes The nodes array
     * @param array $disabledUris The disabled URIs array
     *
     * @return array
     */
    protected function filterMenuNodes(array $nodes, array $disabledUris): array
    {
        $filtered = [];

        foreach ($nodes as $node) {
            $uri = trim($node['uri'] ?? '', '/');

            $isDisabled = false;
            foreach ($disabledUris as $dUri) {
                if ($uri === $dUri || \Illuminate\Support\Str::startsWith($uri, $dUri . '/')) {
                    $isDisabled = true;
                    break;
                }
            }

            if ($isDisabled) {
                continue;
            }

            if (!empty($node['children'])) {
                $node['children'] = $this->filterMenuNodes($node['children'], $disabledUris);
                if (empty($uri) && empty($node['children'])) {
                    continue;
                }
            }

            $filtered[] = $node;
        }

        return $filtered;
    }

    /**
     * Get menu links.
     * 
     * @param array $menu The menu array
     *
     * @return array
     */
    public function menuLinks($menu = [])
    {
        if (empty($menu)) {
            $menu = $this->menu();
        }

        $links = [];

        foreach ($menu as $item) {
            if (!empty($item['children'])) {
                $links = array_merge($links, $this->menuLinks($item['children']));
            } else {
                $links[] = Arr::only($item, ['title', 'uri', 'icon']);
            }
        }

        return $links;
    }

    /**
     * Set admin title.
     *
     * @param string $title The title to set
     *
     * @return void
     */
    public static function setTitle($title)
    {
        self::$metaTitle = $title;
    }

    /**
     * Get admin title.
     *
     * @return string
     */
    public function title()
    {
        return self::$metaTitle ? self::$metaTitle : config('admin.title');
    }

    /**
     * Set favicon.
     * 
     * @param null|string $favicon The favicon to set
     *
     * @return string|void
     */
    public function favicon($favicon = null)
    {
        if (is_null($favicon)) {
            return static::$favicon;
        }

        static::$favicon = $favicon;
    }

    /**
     * Get the currently authenticated user.
     *
     * @return \Illuminate\Contracts\Auth\Authenticatable|null
     */
    public function user()
    {
        return static::guard()->user();
    }

    /**
     * Get the guard name.
     *
     * @return string
     */
    public function guardName()
    {
        return config('admin.auth.guard') ?: 'admin';
    }

    /**
     * Attempt to get the guard from the local cache.
     *
     * @return \Illuminate\Contracts\Auth\Guard|\Illuminate\Contracts\Auth\StatefulGuard
     */
    public function guard()
    {
        return Auth::guard(static::guardName());
    }

    /**
     * Set navbar.
     *
     * @param Closure|null $builder The builder to set
     *
     * @return Navbar
     */
    public function navbar(?Closure $builder = null)
    {
        if (is_null($builder)) {
            return $this->getNavbar();
        }

        call_user_func($builder, $this->getNavbar());
    }

    /**
     * Get navbar object.
     *
     * @return \LaveroAdmin\Admin\Widgets\Navbar
     */
    public function getNavbar()
    {
        if (is_null($this->navbar)) {
            $this->navbar = new Navbar();
        }

        return $this->navbar;
    }

    /**
     * Register the lavero-admin builtin routes.
     *
     * @return void
     *
     * @deprecated Use Admin::routes() instead();
     */
    public function registerAuthRoutes()
    {
        $this->routes();
    }

    /**
     * Register the lavero-admin builtin routes.
     *
     * @return void
     */
    public function routes()
    {
        $attributes = [
            'prefix'     => config('admin.route.prefix'),
            'middleware' => config('admin.route.middleware'),
        ];

        app('router')->group($attributes, function ($router) {
            /* @var \Illuminate\Support\Facades\Route $router */
            $router->namespace('\LaveroAdmin\Admin\Controllers')->group(function ($router) {
                /* @var \Illuminate\Routing\Router $router */
                $router->resource('auth/users', 'UserController')->names('admin.auth.users');
                $router->resource('auth/roles', 'RoleController')->names('admin.auth.roles');
                $router->resource('auth/permissions', 'PermissionController')->names('admin.auth.permissions');
                $router->resource('auth/menu', 'MenuController', ['except' => ['create']])->names('admin.auth.menu');
                $router->resource('auth/logs', 'LogController', ['only' => ['index', 'destroy']])->names('admin.auth.logs');
                $router->get('auth/cookie-consent', 'CookieConsentController@index')->name('admin.cookie-consent.index');
                $router->post('auth/cookie-consent', 'CookieConsentController@save')->name('admin.cookie-consent.save');

                $router->post('_handle_form_', 'HandleController@handleForm')->name('admin.handle-form');
                $router->post('_handle_action_', 'HandleController@handleAction')->name('admin.handle-action');
                $router->get('_handle_selectable_', 'HandleController@handleSelectable')->name('admin.handle-selectable');
                $router->get('_handle_renderable_', 'HandleController@handleRenderable')->name('admin.handle-renderable');
            });

            $authController = config('admin.auth.controller', AuthController::class);

            /* @var \Illuminate\Routing\Router $router */
            $router->get('auth/login', $authController . '@getLogin')->name('admin.login');
            $router->post('auth/login', $authController . '@postLogin');
            $router->post('auth/logout', $authController . '@postLogout')->name('admin.logout');
            $router->get('auth/setting', $authController . '@getSetting')->name('admin.setting');
            $router->put('auth/setting', $authController . '@putSetting');
            $router->put('auth/setting/password', $authController . '@updatePassword')->name('admin.setting.password');

            $router->get('auth/2fa', $authController . '@get2FaChallenge')->name('admin.2fa.challenge');
            $router->post('auth/2fa', $authController . '@post2FaChallenge');
            $router->post('auth/2fa/setup', $authController . '@setup2Fa')->name('admin.2fa.setup');
            $router->post('auth/2fa/confirm', $authController . '@confirm2Fa')->name('admin.2fa.confirm');
            $router->post('auth/2fa/disable', $authController . '@disable2Fa')->name('admin.2fa.disable');
            $router->post('auth/2fa/recovery-codes', $authController . '@regenerate2FaRecoveryCodes')->name('admin.2fa.recovery-codes');

            $router->post('auth/tokens', $authController . '@createApiToken')->name('admin.tokens.store');
            $router->delete('auth/tokens', $authController . '@revokeAllApiTokens')->name('admin.tokens.destroy-all');
            $router->delete('auth/tokens/{id}', $authController . '@revokeApiToken')->name('admin.tokens.destroy');

            $router->post('auth/passkeys/login/options', $authController . '@passkeyLoginOptions')->name('admin.passkeys.login.options');
            $router->post('auth/passkeys/login/verify', $authController . '@passkeyLoginVerify')->name('admin.passkeys.login.verify');
            $router->post('auth/passkeys/register/options', $authController . '@passkeyRegisterOptions')->name('admin.passkeys.register.options');
            $router->post('auth/passkeys/register/verify', $authController . '@passkeyRegisterVerify')->name('admin.passkeys.register.verify');
            $router->put('auth/passkeys/{id}', $authController . '@renamePasskey')->name('admin.passkeys.rename');
            $router->delete('auth/passkeys/{id}', $authController . '@deletePasskey')->name('admin.passkeys.destroy');

            $router->delete('auth/sessions', $authController . '@revokeOtherSessions')->name('admin.sessions.destroy-others');
            $router->delete('auth/sessions/{id}', $authController . '@revokeSession')->name('admin.sessions.destroy');
        });
    }

    /**
     * Extend a extension.
     *
     * @param string $name The name of the extension
     * @param string $class The class of the extension
     *
     * @return void
     */
    public static function extend($name, $class)
    {
        static::$extensions[$name] = $class;
    }

    /**
     * Register a booting callback.
     * 
     * @param callable $callback The callback to register
     */
    public static function booting(callable $callback)
    {
        if (!in_array($callback, static::$bootingCallbacks, true)) {
            static::$bootingCallbacks[] = $callback;
        }
    }

    /**
     * Register a booted callback.
     *
     * @param callable $callback The callback to register
     */
    public static function booted(callable $callback)
    {
        if (!in_array($callback, static::$bootedCallbacks, true)) {
            static::$bootedCallbacks[] = $callback;
        }
    }

    /**
     * Reset mutable static and instance state between long-lived worker requests.
     *
     * @return void
     */
    public static function resetState(): void
    {
        static::resetAssets();
        static::$metaTitle = null;
        static::$favicon = null;
        static::$bootingCallbacks = [];
        static::$bootedCallbacks = [];

        if (class_exists(Grid\Column::class) && method_exists(Grid\Column::class, 'resetState')) {
            Grid\Column::resetState();
        }

        if (class_exists(Actions\Action::class) && method_exists(Actions\Action::class, 'resetSelectors')) {
            Actions\Action::resetSelectors();
        }

        if (class_exists(Auth\Session\AdminSessionTracker::class)) {
            Auth\Session\AdminSessionTracker::resetState();
        }

        if (class_exists(Grid\Preferences\GridPreferenceStore::class)) {
            Grid\Preferences\GridPreferenceStore::resetState();
        }

        if (function_exists('app') && app()->resolved(self::class)) {
            $instance = app(self::class);
            if ($instance instanceof self) {
                $instance->menu = [];
                $instance->navbar = null;
            }
        }

        if (function_exists('app') && app()->resolved('lavero.cookie_consent')) {
            $cookieConsent = app('lavero.cookie_consent');
            if ($cookieConsent instanceof CookieConsent\CookieConsent) {
                $cookieConsent->reset();
            }
        }
    }

    /**
     * Bootstrap the admin application.
     */
    public function bootstrap()
    {
        $this->fireBootingCallbacks();

        require config('admin.bootstrap', admin_path('bootstrap.php'));

        $this->addAdminAssets();

        $this->fireBootedCallbacks();
    }

    /**
     * Add JS & CSS assets to pages.
     */
    protected function addAdminAssets()
    {
        $assets = Form::collectFieldAssets();

        self::css($assets['css']);
        self::js($assets['js']);
    }

    /**
     * Call the booting callbacks for the admin application.
     */
    protected function fireBootingCallbacks()
    {
        foreach (static::$bootingCallbacks as $callable) {
            call_user_func($callable);
        }
    }

    /**
     * Call the booted callbacks for the admin application.
     */
    protected function fireBootedCallbacks()
    {
        foreach (static::$bootedCallbacks as $callable) {
            call_user_func($callable);
        }
    }

    /**
     * Get an asset URL.
     * 
     * @param string $asset The asset to get
     *
     * @return string
     */
    public static function asset($asset)
    {
        return url('/vendor/lavero-admin/' . $asset);
    }

    /**
     * Get the JavaScript translation.
     *
     * @return string
     */
    public static function js_trans()
    {
        $lang_array = json_encode(
            __('admin'),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
        );

        return '<script>var admin_lang_arr = ' . $lang_array . ';</script>';
    }
}
