<?php

namespace LaveroAdmin\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use LaveroAdmin\Admin\Auth\Database\Permission;

abstract class Extension
{
    /**
     * The name of the extension.
     * 
     * @var string
     */
    protected $name;

    /**
     * The CSS files of the extension.
     * 
     * @var array
     */
    public $css = [];

    /**
     * The JS files of the extension.
     * 
     * @var array
     */
    public $js = [];

    /**
     * The assets of the extension.
     * 
     * @var string
     */
    public $assets = '';

    /**
     * The views of the extension.
     * 
     * @var string
     */
    public $views = '';

    /**
     * The migrations of the extension.
     * 
     * @var string
     */
    public $migrations = '';

    /**
     * The menu of the extension.
     * 
     * @var array
     */
    public $menu = [];

    /**
     * The permission of the extension.
     * 
     * @var array
     */
    public $permission = [];

    /**
     * Extension instance.
     *
     * @var Extension
     */
    protected static $instance;

    /**
     * The menu validation rules.
     *
     * @var array
     */
    protected $menuValidationRules = [
        'title'    => 'required',
        'path'     => 'required',
        'icon'     => 'required',
        'children' => 'nullable|array',
    ];

    /**
     * The permission validation rules.
     *
     * @var array
     */
    protected $permissionValidationRules = [
        'name'  => 'required',
        'slug'  => 'required',
        'path'  => 'required',
    ];

    /**
     * Returns the singleton instance.
     *
     * @return self
     */
    protected static function getInstance()
    {
        $class = get_called_class();

        if (!isset(self::$instance[$class]) || !self::$instance[$class] instanceof $class) {
            self::$instance[$class] = new static();
        }

        return static::$instance[$class];
    }

    /**
     * Bootstrap this extension.
     * 
     * @return bool
     */
    public static function boot()
    {
        $extension = static::getInstance();

        Admin::extend($extension->name, get_called_class());

        if ($extension->disabled()) {
            return false;
        }

        if (!empty($css = $extension->css())) {
            Admin::css($css);
        }

        if (!empty($js = $extension->js())) {
            Admin::js($js);
        }

        return true;
    }

    /**
     * Get the path of assets files.
     *
     * @return string
     */
    public function assets()
    {
        return $this->assets;
    }

    /**
     * Get the paths of css files.
     *
     * @return array
     */
    public function css()
    {
        return $this->css;
    }

    /**
     * Get the paths of js files.
     *
     * @return array
     */
    public function js()
    {
        return $this->js;
    }

    /**
     * Get the path of view files.
     *
     * @return string
     */
    public function views()
    {
        return $this->views;
    }

    /**
     * Get the path of migration files.
     *
     * @return string
     */
    public function migrations()
    {
        return $this->migrations;
    }

    /**
     * Get the menu of the extension.
     * 
     * @return array
     */
    public function menu()
    {
        return $this->menu;
    }

    /**
     * Collect all menu URIs declared by this extension (including children).
     *
     * @return array<int, string>
     */
    public static function menuUris(): array
    {
        $menu = static::getInstance()->menu();
        if (!is_array($menu) || empty($menu)) {
            return [];
        }

        $collect = function (array $node) use (&$collect): array {
            $uris = [];
            $path = $node['path'] ?? $node['uri'] ?? '';
            if (is_string($path) && trim($path, '/') !== '') {
                $uris[] = trim($path, '/');
            }
            foreach ((array) ($node['children'] ?? []) as $child) {
                if (is_array($child)) {
                    $uris = array_merge($uris, $collect($child));
                }
            }

            return $uris;
        };

        return array_values(array_unique($collect($menu)));
    }

    /**
     * Get the permission of the extension.
     * 
     * @return array
     */
    public function permission()
    {
        return $this->permission;
    }

    /**
     * Whether the extension is enabled.
     *
     * @return bool
     */
    public static function enabled()
    {
        return static::config('enable') !== false;
    }

    /**
     * Whether the extension is disabled.
     *
     * @return bool
     */
    public static function disabled()
    {
        return !static::enabled();
    }

    /**
     * Get config set in config/admin.php.
     *
     * @param string $key The key to get
     * @param null   $default The default value
     *
     * @return \Illuminate\Config\Repository|mixed
     */
    public static function config($key = null, $default = null)
    {
        $name = array_search(get_called_class(), Admin::$extensions);

        if (!$name) {
            $name = \Illuminate\Support\Str::kebab(class_basename(get_called_class()));
        }

        if (is_null($key)) {
            $key = sprintf('admin.extensions.%s', strtolower($name));
        } else {
            $key = sprintf('admin.extensions.%s.%s', strtolower($name), $key);
        }

        return config($key, $default);
    }

    /**
     * Import menu item and permission to lavero-admin.
     * 
     * @return void
     */
    public static function import()
    {
        $extension = static::getInstance();
        DB::transaction(function () use ($extension) {
            if ($menu = $extension->menu()) {
                if ($extension->validateMenu($menu)) {
                    extract($menu);
                    $children = Arr::get($menu, 'children', []);
                    static::createMenu($title, $path, $icon, 0, $children);
                }
            }
            if ($permission = $extension->permission()) {
                $name = Arr::get($permission, 'name', null);
                if (null !== $name) {
                    $permission = [$permission];
                }
                foreach ($permission as $item) {
                    if ($extension->validatePermission($item)) {
                        $method = [];
                        extract($item);
                        static::createPermission($name, $slug, implode("\r\n", $path), $method);
                    }
                }
            }
        });
    }

    /**
     * Validate menu fields.
     *
     * @param array $menu The menu array
     *
     * @throws \Exception
     *
     * @return bool
     */
    public function validateMenu(array $menu)
    {
        if (isset($menu['uri']) && !isset($menu['path'])) {
            $menu['path'] = $menu['uri'];
        }

        /** @var \Illuminate\Validation\Validator $validator */
        $validator = Validator::make($menu, $this->getMenuValidationRules());

        if ($validator->passes()) {
            return true;
        }

        $message = "Invalid menu:\r\n".implode("\r\n", Arr::flatten($validator->errors()->messages()));

        throw new \Exception($message);
    }

    /**
     * Get menu validation rules.
     *
     * @return array
     */
    protected function getMenuValidationRules()
    {
        return [
            'title'    => 'required',
            'path'     => ['required', Rule::unique(Config::get('admin.database.menu_table'), 'uri')],
            'icon'     => 'required',
            'children' => 'nullable|array',
        ];
    }

    /**
     * Validate permission fields.
     *
     * @param array $permission The permission array
     *
     * @throws \Exception
     *
     * @return bool
     */
    public function validatePermission(array $permission)
    {
        if (!empty($permission['method'])) {
            $permission['method'] = array_map('strtoupper', $permission['method']);
        }

        /** @var \Illuminate\Validation\Validator $validator */
        $validator = Validator::make($permission, $this->getPermissionValidationRules());

        if ($validator->passes()) {
            return true;
        }

        $message = "Invalid permission:\r\n".implode("\r\n", Arr::flatten($validator->errors()->messages()));

        throw new \Exception($message);
    }

    /**
     * Get permission validation rules.
     *
     * @return array
     */
    protected function getPermissionValidationRules()
    {
        return [
            'name'     => 'required',
            'slug'     => ['required', Rule::unique(Config::get('admin.database.permissions_table'), 'slug')],
            'path'     => 'required|array',
            'path.*'   => 'string',
            'method'   => 'nullable|array',
            'method.*' => ['string', Rule::in(Permission::$httpMethods)],
        ];
    }

    /**
     * Create a item in lavero-admin left side menu.
     *
     * @param string $title The title of the menu
     * @param string $uri The URI of the menu
     * @param string $icon The icon of the menu
     * @param int    $parentId The parent ID of the menu
     * @param array  $children The children of the menu
     *
     * @throws \Exception
     *
     * @return Model
     */
    protected static function createMenu($title, $uri, $icon = 'fa-bars', $parentId = 0, array $children = [])
    {
        $menuModel = config('admin.database.menu_model');

        $menu = $uri !== ''
            ? $menuModel::where('uri', $uri)->where('parent_id', $parentId)->first()
            : $menuModel::where('title', $title)->where('uri', '')->where('parent_id', $parentId)->first();
        if ($menu) {
            return $menu;
        }

        $lastOrder = $menuModel::max('order');
        /**
         * @var Model
         */
        $menu = $menuModel::create([
            'parent_id' => $parentId,
            'order'     => $lastOrder + 1,
            'title'     => $title,
            'icon'      => $icon,
            'uri'       => $uri,
        ]);
        if (!empty($children)) {
            $extension = static::getInstance();
            foreach ($children as $child) {
                if (isset($child['uri']) && !isset($child['path'])) {
                    $child['path'] = $child['uri'];
                }
                if ($extension->validateMenu($child)) {
                    $subTitle = Arr::get($child, 'title');
                    $subUri = Arr::get($child, 'path') ?? Arr::get($child, 'uri');
                    $subIcon = Arr::get($child, 'icon');
                    $subChildren = Arr::get($child, 'children', []);
                    static::createMenu($subTitle, $subUri, $subIcon, $menu->getKey(), $subChildren);
                }
            }
        }

        return $menu;
    }

    /**
     * Create a permission for this extension.
     *
     * @param       $name The name of the permission
     * @param       $slug The slug of the permission
     * @param       $path The path of the permission
     * @param array $methods The methods of the permission
     */
    protected static function createPermission($name, $slug, $path, $methods = [])
    {
        $permissionModel = config('admin.database.permissions_model');

        if ($permissionModel::where('slug', $slug)->exists()) {
            return;
        }

        $permissionModel::create([
            'name'        => $name,
            'slug'        => $slug,
            'http_path'   => '/'.trim($path, '/'),
            'http_method' => $methods,
        ]);
    }

    /**
     * Set routes for this extension.
     *
     * @param $callback The callback to set the routes
     */
    public static function routes($callback)
    {
        if (static::disabled()) {
            return;
        }

        $attributes = array_merge(
            [
                'prefix'     => config('admin.route.prefix'),
                'middleware' => config('admin.route.middleware'),
            ],
            static::config('route', [])
        );

        Route::group($attributes, $callback);
    }
}
