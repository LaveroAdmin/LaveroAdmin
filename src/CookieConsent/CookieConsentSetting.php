<?php

namespace LaveroAdmin\Admin\CookieConsent;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Key-value settings store for LaveroAdmin built-in Cookie Consent.
 */
class CookieConsentSetting extends Model
{
    /**
     * Cache key used for permanently cached settings.
     *
     * @var string
     */
    public const CACHE_KEY = 'lavero_admin_cookie_consent_settings_v1';

    /**
     * Mass-assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Initialize connection and table name from LaveroAdmin config.
     *
     * @param array<string, mixed> $attributes Initial model attributes.
     */
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        $this->setConnection(config('admin.database.connection') ?: config('database.default'));
        $this->setTable(config('admin.cookie_consent.table', 'admin_cookie_consent_settings'));
    }

    /**
     * Determine whether the cookie consent settings table exists.
     *
     * @return bool
     */
    public static function tableExists(): bool
    {
        try {
            $instance = new static();

            return Schema::connection($instance->getConnectionName())->hasTable($instance->getTable());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Default settings map.
     *
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'enabled'                   => '1',
            'auto_inject'               => '1',
            'position'                  => 'bottom-center',
            'theme'                     => 'auto',
            'cookie_days'               => (string) max(1, (int) config('admin.cookie_consent.cookie_days', 365)),
            'privacy_url'               => '/privacy',
            'reload_on_change'          => '1',
            'show_detected_services'    => '1',
            'show_analytics_category'     => '1',
            'analytics_default_enabled'   => '0',
            'show_advertising_category'   => '0',
            'advertising_default_enabled' => '0',
            'analytics_head_code'       => '',
            'analytics_body_code'       => '',
            'advertising_head_code'     => '',
            'advertising_body_code'     => '',
            'custom_categories'         => '[]',
            'exclude_paths'             => "/admin/*\n/api/*\n/sanctum/*\n/_debugbar/*",
            'custom_message'            => '',
            'custom_privacy_label'      => '',
            'custom_accept_label'       => '',
            'custom_reject_label'       => '',
            'custom_customize_label'    => '',
            'custom_hide_label'         => '',
            'custom_save_label'         => '',
            'custom_trigger_label'      => '',
            'custom_necessary_title'    => '',
            'custom_necessary_desc'     => '',
            'custom_analytics_title'    => '',
            'custom_analytics_desc'     => '',
            'custom_advertising_title'  => '',
            'custom_advertising_desc'   => '',
            'translations'              => '{}',
            'style_enabled'             => '1',
            'style_max_width'           => '680',
            'style_border_radius'       => '16',
            'style_button_radius'       => '9',
            'style_shadow'              => 'medium',
            'style_backdrop'            => '0',
            'style_bg_color'            => '',
            'style_text_color'          => '',
            'style_border_color'        => '',
            'style_primary_color'       => '',
            'style_primary_text_color'  => '',
            'style_secondary_bg_color'  => '',
            'style_secondary_text_color'=> '',
            'style_custom_css'          => '',
        ];
    }

    /**
     * Load all settings merged with defaults from permanent cache.
     *
     * @return array<string, string>
     */
    public static function allCached(): array
    {
        $defaults = static::defaults();

        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
                if (!static::tableExists()) {
                    return [];
                }

                return static::query()
                    ->get(['key', 'value'])
                    ->mapWithKeys(static function (self $row): array {
                        return [(string) $row->key => $row->value === null ? '' : (string) $row->value];
                    })
                    ->all();
            });

            if (!is_array($stored)) {
                return $defaults;
            }

            return array_merge($defaults, $stored);
        } catch (\Throwable $e) {
            return $defaults;
        }
    }

    /**
     * Read a setting string value.
     *
     * @param string      $key      Setting key.
     * @param string|null $fallback Optional fallback when empty.
     *
     * @return string
     */
    public static function getValue(string $key, ?string $fallback = null): string
    {
        $all = static::allCached();

        if (isset($all[$key]) && $all[$key] !== '') {
            return $all[$key];
        }

        return $fallback ?? ($all[$key] ?? '');
    }

    /**
     * Read a boolean setting value.
     *
     * @param string $key     Setting key.
     * @param bool   $default Fallback value.
     *
     * @return bool
     */
    public static function getBool(string $key, bool $default = false): bool
    {
        $all = static::allCached();
        if (!array_key_exists($key, $all)) {
            return $default;
        }

        return in_array(strtolower(trim((string) $all[$key])), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Read an integer setting value.
     *
     * @param string $key     Setting key.
     * @param int    $default Fallback value.
     *
     * @return int
     */
    public static function getInt(string $key, int $default = 0): int
    {
        $value = static::getValue($key, '');
        if ($value === '' || !is_numeric($value)) {
            return $default;
        }

        return (int) $value;
    }

    /**
     * Decode a JSON-encoded array setting value safely.
     *
     * @param string $key Setting key.
     *
     * @return array<int|string, mixed>
     */
    public static function getJsonArray(string $key): array
    {
        $raw = trim(static::getValue($key, '[]'));
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Persist multiple settings and invalidate cache.
     *
     * @param array<string, mixed> $values Setting key/value pairs to save.
     *
     * @return void
     */
    public static function setMany(array $values): void
    {
        $allowed = array_keys(static::defaults());

        foreach ($values as $key => $val) {
            $key = (string) $key;
            if (!in_array($key, $allowed, true)) {
                continue;
            }

            if (is_array($val)) {
                $serialized = json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
            } elseif (is_bool($val)) {
                $serialized = $val ? '1' : '0';
            } else {
                $serialized = (string) ($val ?? '');
            }

            static::updateOrCreate(
                ['key' => $key],
                ['value' => $serialized]
            );
        }

        static::flushCache();
    }

    /**
     * Invalidate cached cookie consent settings.
     *
     * @return void
     */
    public static function flushCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
        }
    }

    /**
     * Register model lifecycle hooks.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::saved(static function (): void {
            static::flushCache();
        });

        static::deleted(static function (): void {
            static::flushCache();
        });
    }
}
