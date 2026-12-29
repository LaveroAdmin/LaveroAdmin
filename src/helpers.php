<?php

use Illuminate\Support\MessageBag;

if (!function_exists('admin_path')) {
    /**
     * Get admin path.
     *
     * @param string $path The path to get the admin path for
     *
     * @return string The admin path
     */
    function admin_path($path = '')
    {
        return ucfirst(config('admin.directory')).($path ? DIRECTORY_SEPARATOR.$path : $path);
    }
}

if (!function_exists('admin_url')) {
    /**
     * Get admin url.
     *
     * @param string $path The path to get the admin url for
     * @param mixed  $parameters The parameters to pass to the url
     * @param bool   $secure Whether to use secure url
     *
     * @return string The admin url
     */
    function admin_url($path = '', $parameters = [], $secure = null)
    {
        if (\Illuminate\Support\Facades\URL::isValidUrl($path)) {
            return $path;
        }

        $secure = $secure ?: (config('admin.https') || config('admin.secure'));

        return url(admin_base_path($path), $parameters, $secure);
    }
}

if (!function_exists('admin_base_path')) {
    /**
     * Get admin url.
     *
     * @param string $path The path to get the admin base path for
     *
     * @return string The admin base path
     */
    function admin_base_path($path = '')
    {
        $prefix = '/'.trim(config('admin.route.prefix'), '/');

        $prefix = ($prefix == '/') ? '' : $prefix;

        $path = trim($path, '/');

        if (is_null($path) || strlen($path) == 0) {
            return $prefix ?: '/';
        }

        return $prefix.'/'.$path;
    }
}

if (!function_exists('admin_toast')) {
    /**
     * Flash a toast message bag to session.
     *
     * @param string $message The message to flash
     * @param string $type The type of message to flash
     * @param array  $options The options to pass to the message bag
     */
    function admin_toastr($message = '', $type = 'success', $options = [])
    {
        $toastr = new MessageBag(get_defined_vars());

        session()->flash('toastr', $toastr);
    }
}

if (!function_exists('admin_success')) {
    /**
     * Flash a success message bag to session.
     *
     * @param string $title The title of the message to flash
     * @param string $message The message to flash
     */
    function admin_success($title, $message = '')
    {
        admin_info($title, $message, 'success');
    }
}

if (!function_exists('admin_error')) {
    /**
     * Flash a error message bag to session.
     *
     * @param string $title The title of the message to flash
     * @param string $message The message to flash
     */
    function admin_error($title, $message = '')
    {
        admin_info($title, $message, 'error');
    }
}

if (!function_exists('admin_warning')) {
    /**
     * Flash a warning message bag to session.
     *
     * @param string $title The title of the message to flash
     * @param string $message The message to flash
     */
    function admin_warning($title, $message = '')
    {
        admin_info($title, $message, 'warning');
    }
}

if (!function_exists('admin_info')) {
    /**
     * Flash a message bag to session.
     *
     * @param string $title The title of the message to flash
     * @param string $message The message to flash
     * @param string $type The type of message to flash
     */
    function admin_info($title, $message = '', $type = 'info')
    {
        $message = new MessageBag(get_defined_vars());

        session()->now($type, $message);
    }
}

if (!function_exists('admin_asset')) {
    /**
     * Get the admin asset.
     *
     * @param $path The path to get the admin asset for
     *
     * @return string The admin asset
     */
    function admin_asset($path)
    {
        return (config('admin.https') || config('admin.secure')) ? secure_asset($path) : asset($path);
    }
}

if (!function_exists('admin_trans')) {
    /**
     * Translate the given message.
     *
     * @param string $key The key to translate
     * @param array  $replace The replace to pass to the translation
     * @param string $locale The locale to translate the message for
     *
     * @return \Illuminate\Contracts\Translation\Translator|string|array|null
     */
    function admin_trans($key = null, $replace = [], $locale = null)
    {
        $line = __($key, $replace, $locale);

        if (!is_string($line)) {
            return $key;
        }

        return $line;
    }
}

if (!function_exists('array_delete')) {
    /**
     * Delete from array by value.
     *
     * @param array $array The array to delete from
     * @param mixed $value The value to delete from the array
     */
    function array_delete(&$array, $value)
    {
        $value = \Illuminate\Support\Arr::wrap($value);

        foreach ($array as $index => $item) {
            if (in_array($item, $value)) {
                unset($array[$index]);
            }
        }
    }
}

if (!function_exists('class_uses_deep')) {
    /**
     * To get ALL traits including those used by parent classes and other traits.
     *
     * @param $class The class to get the traits for
     * @param bool $autoload Whether to autoload the traits
     *
     * @return array The traits
     */
    function class_uses_deep($class, $autoload = true)
    {
        $traits = [];

        do {
            $traits = array_merge(class_uses($class, $autoload), $traits);
        } while ($class = get_parent_class($class));

        foreach ($traits as $trait => $same) {
            $traits = array_merge(class_uses($trait, $autoload), $traits);
        }

        return array_unique($traits);
    }
}

if (!function_exists('admin_dump')) {
    /**
     * Dump the given variable.
     *
     * @param $var The variable to dump
     *
     * @return string The dumped variable
     */
    function admin_dump($var)
    {
        ob_start();

        dump(...func_get_args());

        $contents = ob_get_contents();

        ob_end_clean();

        return $contents;
    }
}

if (!function_exists('file_size')) {
    /**
     * Convert file size to a human readable format like `100mb`.
     *
     * @param int $bytes The bytes to convert
     *
     * @return string The human readable file size
     *
     * @see https://stackoverflow.com/a/5501447/9443583
     */
    function file_size($bytes)
    {
        if ($bytes >= 1073741824) {
            $bytes = number_format($bytes / 1073741824, 2).' GB';
        } elseif ($bytes >= 1048576) {
            $bytes = number_format($bytes / 1048576, 2).' MB';
        } elseif ($bytes >= 1024) {
            $bytes = number_format($bytes / 1024, 2).' KB';
        } elseif ($bytes > 1) {
            $bytes = $bytes.' bytes';
        } elseif ($bytes == 1) {
            $bytes = $bytes.' byte';
        } else {
            $bytes = '0 bytes';
        }

        return $bytes;
    }
}

if (!function_exists('prepare_options')) {
    /**
     * Prepare the options for the given array.
     *
     * @param array $options The options to prepare
     *
     * @return array The prepared options
     */
    function prepare_options(array $options)
    {
        $original = [];
        $toReplace = [];

        foreach ($options as $key => &$value) {
            if (is_array($value)) {
                $subArray = prepare_options($value);
                $value = $subArray['options'];
                $original = array_merge($original, $subArray['original']);
                $toReplace = array_merge($toReplace, $subArray['toReplace']);
            } elseif (is_string($value) && strpos($value, 'function(') === 0) {
                $original[] = $value;
                $value = "%{$key}%";
                $toReplace[] = "\"{$value}\"";
            }
        }

        return compact('original', 'toReplace', 'options');
    }
}

if (!function_exists('json_encode_options')) {
    /**
     * Encode the options for the given array.
     *
     * @param array $options The options to encode
     *
     * @return string The encoded options
     *
     * @see http://web.archive.org/web/20080828165256/http://solutoire.com/2008/06/12/sending-javascript-functions-over-json/
     */
    function json_encode_options(array $options)
    {
        $data = prepare_options($options);

        $json = json_encode($data['options'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return str_replace($data['toReplace'], $data['original'], $json);
    }
}

if (!function_exists('admin_get_route')) {
    /**
     * Get the admin route.
     *
     * @param string $name The name of the route to get
     *
     * @return string The admin route
     */
    function admin_get_route(string $name): string
    {
        return config('admin.route.prefix').'.'.$name;
    }
}

if (!function_exists('cookie_consent')) {
    /**
     * Get the built-in LaveroAdmin Cookie Consent manager instance.
     *
     * @return \LaveroAdmin\Admin\CookieConsent\CookieConsent
     */
    function cookie_consent()
    {
        return app('lavero.cookie_consent');
    }
}
