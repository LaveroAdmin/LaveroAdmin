<?php

namespace LaveroAdmin\Admin\CookieConsent;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Built-in Cookie Consent manager, category/provider registry, and frontend renderer.
 */
class CookieConsent
{
    /**
     * Default regex patterns removed when visitor opts out of analytics cookies.
     *
     * @var array<int, string>
     */
    public const DEFAULT_ANALYTICS_PATTERNS = [
        '^_ga',
        '^_gid$',
        '^_gat',
        '^_ym_',
        '^ym_',
        '^__utm',
    ];

    /**
     * Default regex patterns removed when visitor opts out of advertising cookies.
     *
     * @var array<int, string>
     */
    public const DEFAULT_ADVERTISING_PATTERNS = [
        '^_fbp$',
        '^_fbc$',
        '^_gcl_',
        '^IDE$',
        '^yabs-',
        '^yandexuid$',
        '^bh$',
    ];

    /**
     * Reserved keys that cannot be used for custom categories.
     *
     * @var array<int, string>
     */
    public const RESERVED_KEYS = [
        'necessary',
        'analytics',
        'advertising',
        'decided',
        'updated_at',
    ];

    /**
     * Programmatically registered cookie categories (preserved across Octane requests).
     *
     * @var array<string, array<string, mixed>>
     */
    protected static array $registeredCategories = [];

    /**
     * Programmatically registered category providers (e.g. `laveroadmin/analytics`).
     *
     * @var array<string, array<string, array<string, mixed>>>
     */
    protected static array $registeredProviders = [];

    /**
     * Whether consented head scripts were already rendered for the current request.
     *
     * @var bool
     */
    protected bool $renderedHead = false;

    /**
     * Whether consented body scripts were already rendered for the current request.
     *
     * @var bool
     */
    protected bool $renderedBody = false;

    /**
     * Whether the cookie banner was already rendered for the current request.
     *
     * @var bool
     */
    protected bool $renderedBanner = false;

    /**
     * Register a programmatic cookie category (for extensions or host apps).
     *
     * @param string               $key        Category slug (`[a-z0-9_-]+`).
     * @param array<string, mixed> $definition Category options (`title`, `description`, `enabled`, `default_enabled`, `cookie_patterns`, `head_code`, `body_code`).
     *
     * @return void
     */
    public static function registerCategory(string $key, array $definition): void
    {
        $slug = static::normalizeSlug($key);
        if ($slug === '' || in_array($slug, self::RESERVED_KEYS, true)) {
            return;
        }

        static::$registeredCategories[$slug] = $definition;
    }

    /**
     * Register an external integration provider under a consent category (e.g. `analytics`).
     *
     * @param string               $category Category slug (typically `analytics` or `advertising`).
     * @param string               $key      Unique provider key (e.g. `lavero-analytics`).
     * @param array<string, mixed> $provider Provider metadata and lazy callbacks (`name`, `description`, `active`, `services`, `cookie_patterns`, `settings_url`, `respecting_consent`).
     *
     * @return void
     */
    public static function registerProvider(string $category, string $key, array $provider): void
    {
        $catSlug = static::normalizeSlug($category);
        $providerSlug = static::normalizeSlug($key);

        if ($catSlug === '' || $providerSlug === '') {
            return;
        }

        static::$registeredProviders[$catSlug][$providerSlug] = $provider;
    }

    /**
     * Clear programmatic registries (intended for automated tests only).
     *
     * @return void
     */
    public static function flushRegistries(): void
    {
        static::$registeredCategories = [];
        static::$registeredProviders = [];
    }

    /**
     * Reset per-request render flags (safe for Octane and long-lived workers).
     *
     * @return void
     */
    public function reset(): void
    {
        $this->renderedHead = false;
        $this->renderedBody = false;
        $this->renderedBanner = false;
    }

    /**
     * Get the primary JSON consent cookie name.
     *
     * @return string
     */
    public function cookieName(): string
    {
        return (string) config('admin.cookie_consent.cookie_name', 'cookie_consent');
    }

    /**
     * Determine whether Cookie Consent is enabled globally and in admin settings.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        if (!config('admin.cookie_consent.enable', true)) {
            return false;
        }

        return CookieConsentSetting::getBool('enabled', true);
    }

    /**
     * Determine whether built-in and admin-configured banner styles are enabled.
     *
     * @return bool
     */
    public function isStylesEnabled(): bool
    {
        return CookieConsentSetting::getBool('style_enabled', true);
    }

    /**
     * Determine whether head snippets were already rendered during this request.
     *
     * @return bool
     */
    public function isHeadRendered(): bool
    {
        return $this->renderedHead;
    }

    /**
     * Determine whether body snippets were already rendered during this request.
     *
     * @return bool
     */
    public function isBodyRendered(): bool
    {
        return $this->renderedBody;
    }

    /**
     * Determine whether the cookie banner was already rendered during this request.
     *
     * @return bool
     */
    public function isBannerRendered(): bool
    {
        return $this->renderedBanner;
    }

    /**
     * Determine whether the cookie banner and scripts should run for the given request.
     *
     * @param Request|null $request Optional HTTP request instance.
     *
     * @return bool
     */
    public function shouldDisplay(?Request $request = null): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $request = $this->resolveRequest($request);
        if (!$request instanceof Request) {
            return false;
        }

        $path = '/' . ltrim($request->getPathInfo(), '/');
        $adminPrefix = trim((string) config('admin.route.prefix', 'admin'), '/');

        if ($adminPrefix !== '' && ($path === '/' . $adminPrefix || str_starts_with($path, '/' . $adminPrefix . '/'))) {
            return false;
        }

        $rawPatterns = CookieConsentSetting::getValue('exclude_paths', '');
        $patterns = array_filter(array_map('trim', preg_split('/\r?\n/', $rawPatterns) ?: []));
        foreach ($patterns as $pattern) {
            $normalized = '/' . ltrim($pattern, '/');
            if ($path === $normalized || Str::is($normalized, $path)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get default allowed states for all registered and configured categories.
     *
     * @return array<string, bool>
     */
    public function defaultStates(): array
    {
        $defaults = [
            'necessary'   => true,
            'analytics'   => $this->isCategoryDefaultEnabled('analytics'),
            'advertising' => $this->isCategoryDefaultEnabled('advertising'),
        ];

        $seenCustom = [];
        foreach (static::$registeredCategories as $slug => $def) {
            $seenCustom[$slug] = true;
            $enabled = (bool) $this->resolveValue($def['enabled'] ?? true, true);
            $defaultEnabled = (bool) $this->resolveValue($def['default_enabled'] ?? false, false);
            $defaults[$slug] = $enabled && $defaultEnabled;
        }

        foreach ($this->getAdminCustomCategories() as $item) {
            $slug = (string) $item['key'];
            if (isset($seenCustom[$slug])) {
                continue;
            }
            $defaults[$slug] = (bool) $item['enabled'] && (bool) $item['default_enabled'];
        }

        return $defaults;
    }

    /**
     * Parse the visitor's cookie consent state from the current or provided request.
     *
     * @param Request|null $request Optional HTTP request instance.
     *
     * @return array<string, bool>
     */
    public function parse(?Request $request = null): array
    {
        $defaults = array_merge(['decided' => false], $this->defaultStates());

        $raw = $this->readRawCookie($request);
        if (!is_string($raw) || trim($raw) === '') {
            return $defaults;
        }

        $decoded = $this->decodeConsentJson($raw);
        if (!is_array($decoded)) {
            return $defaults;
        }

        $state = $defaults;
        $state['decided'] = true;
        $state['necessary'] = true;

        foreach (array_keys($defaults) as $key) {
            if ($key === 'decided' || $key === 'necessary') {
                continue;
            }
            if (array_key_exists($key, $decoded)) {
                $state[$key] = filter_var($decoded[$key], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $state;
    }

    /**
     * Determine whether the visitor has saved an explicit cookie choice.
     *
     * @param Request|null $request Optional HTTP request instance.
     *
     * @return bool
     */
    public function hasDecided(?Request $request = null): bool
    {
        return (bool) ($this->parse($request)['decided'] ?? false);
    }

    /**
     * Determine whether a specific consent category is allowed.
     *
     * @param string       $category Category slug.
     * @param Request|null $request  Optional HTTP request instance.
     *
     * @return bool
     */
    public function allows(string $category, ?Request $request = null): bool
    {
        $slug = static::normalizeSlug($category);
        if ($slug === 'necessary') {
            return true;
        }

        $state = $this->parse($request);

        return (bool) ($state[$slug] ?? false);
    }

    /**
     * Determine whether analytics cookies/scripts are allowed.
     *
     * @param Request|null $request Optional HTTP request instance.
     *
     * @return bool
     */
    public function allowsAnalytics(?Request $request = null): bool
    {
        return $this->allows('analytics', $request);
    }

    /**
     * Determine whether advertising cookies/scripts are allowed.
     *
     * @param Request|null $request Optional HTTP request instance.
     *
     * @return bool
     */
    public function allowsAdvertising(?Request $request = null): bool
    {
        return $this->allows('advertising', $request);
    }

    /**
     * Resolve registered providers for one category or all categories.
     *
     * @param string|null $category Optional category slug filter.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getProviders(?string $category = null): array
    {
        $resolved = [];
        $buckets = $category !== null
            ? [static::normalizeSlug($category) => static::$registeredProviders[static::normalizeSlug($category)] ?? []]
            : static::$registeredProviders;

        foreach ($buckets as $catSlug => $providers) {
            foreach ($providers as $providerKey => $definition) {
                $services = $this->resolveValue($definition['services'] ?? [], []);
                if (!is_array($services)) {
                    $services = [];
                }
                $services = array_values(array_filter(array_map('strval', $services), static function (string $item): bool {
                    return trim($item) !== '';
                }));

                $adminServices = isset($definition['admin_services'])
                    ? $this->resolveValue($definition['admin_services'], $services)
                    : $services;
                if (!is_array($adminServices)) {
                    $adminServices = $services;
                }
                $adminServices = array_values(array_filter(array_map('strval', $adminServices), static function (string $item): bool {
                    return trim($item) !== '';
                }));

                $patterns = $this->resolveValue($definition['cookie_patterns'] ?? [], []);
                if (!is_array($patterns)) {
                    $patterns = [];
                }
                $patterns = array_values(array_filter(array_map('strval', $patterns), static function (string $item): bool {
                    return trim($item) !== '';
                }));

                $resolved[] = [
                    'category'           => $catSlug,
                    'key'                => $providerKey,
                    'name'               => (string) $this->resolveValue($definition['name'] ?? $providerKey, $providerKey),
                    'description'        => (string) $this->resolveValue($definition['description'] ?? '', ''),
                    'is_active'          => (bool) $this->resolveValue($definition['active'] ?? false, false),
                    'services'           => $services,
                    'admin_services'     => $adminServices,
                    'cookie_patterns'    => $patterns,
                    'settings_url'       => (string) $this->resolveValue($definition['settings_url'] ?? '', ''),
                    'respecting_consent' => (bool) $this->resolveValue($definition['respecting_consent'] ?? true, true),
                ];
            }
        }

        return $resolved;
    }

    /**
     * Resolve ordered cookie category definitions including active providers and custom scripts.
     *
     * @param bool $includeInactive Include disabled categories (useful for admin settings UI).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(bool $includeInactive = false): array
    {
        $categories = [];

        // 1. Necessary (always active & locked).
        $categories[] = [
            'key'             => 'necessary',
            'title'           => $this->textOrTrans('custom_necessary_title', 'lavero-admin::cookie-consent.necessary_title'),
            'description'     => $this->textOrTrans('custom_necessary_desc', 'lavero-admin::cookie-consent.necessary_desc'),
            'required'        => true,
            'enabled'         => true,
            'default_enabled' => true,
            'has_scripts'     => false,
            'providers'       => [],
            'active_services' => [],
            'cookie_patterns' => [],
            'head_code'       => '',
            'body_code'       => '',
            'source'          => 'core',
        ];

        // 2. Analytics (auto-enabled when any analytics provider like `laveroadmin/analytics` is active).
        $analyticsProviders = $this->getProviders('analytics');
        $analyticsActiveProviders = array_values(array_filter($analyticsProviders, static function (array $p): bool {
            return (bool) ($p['is_active'] ?? false);
        }));
        $analyticsHead = CookieConsentSetting::getValue('analytics_head_code', '');
        $analyticsBody = CookieConsentSetting::getValue('analytics_body_code', '');
        $analyticsHasCustomScript = trim($analyticsHead) !== '' || trim($analyticsBody) !== '';
        $analyticsHasActiveProvider = !empty($analyticsActiveProviders);
        $analyticsEnabled = CookieConsentSetting::getBool('show_analytics_category', true)
            || $analyticsHasActiveProvider
            || $analyticsHasCustomScript;
        $analyticsServices = $this->collectServices($analyticsActiveProviders);
        $analyticsPatterns = $this->collectPatterns(self::DEFAULT_ANALYTICS_PATTERNS, $analyticsProviders);

        $categories[] = [
            'key'             => 'analytics',
            'title'           => $this->textOrTrans('custom_analytics_title', 'lavero-admin::cookie-consent.analytics_title'),
            'description'     => $this->textOrTrans('custom_analytics_desc', 'lavero-admin::cookie-consent.analytics_desc'),
            'required'        => false,
            'enabled'         => $analyticsEnabled,
            'default_enabled' => CookieConsentSetting::getBool('analytics_default_enabled', false),
            'has_scripts'     => $analyticsHasActiveProvider || $analyticsHasCustomScript,
            'auto_enabled'    => $analyticsHasActiveProvider,
            'providers'       => $analyticsProviders,
            'active_services' => $analyticsServices,
            'cookie_patterns' => $analyticsPatterns,
            'head_code'       => $analyticsHead,
            'body_code'       => $analyticsBody,
            'source'          => 'core',
        ];

        // 3. Advertising.
        $adsProviders = $this->getProviders('advertising');
        $adsActiveProviders = array_values(array_filter($adsProviders, static function (array $p): bool {
            return (bool) ($p['is_active'] ?? false);
        }));
        $adsHead = CookieConsentSetting::getValue('advertising_head_code', '');
        $adsBody = CookieConsentSetting::getValue('advertising_body_code', '');
        $adsHasCustomScript = trim($adsHead) !== '' || trim($adsBody) !== '';
        $adsHasActiveProvider = !empty($adsActiveProviders);
        $adsEnabled = CookieConsentSetting::getBool('show_advertising_category', false)
            || $adsHasActiveProvider
            || $adsHasCustomScript;

        $categories[] = [
            'key'             => 'advertising',
            'title'           => $this->textOrTrans('custom_advertising_title', 'lavero-admin::cookie-consent.advertising_title'),
            'description'     => $this->textOrTrans('custom_advertising_desc', 'lavero-admin::cookie-consent.advertising_desc'),
            'required'        => false,
            'enabled'         => $adsEnabled,
            'default_enabled' => CookieConsentSetting::getBool('advertising_default_enabled', false),
            'has_scripts'     => $adsHasActiveProvider || $adsHasCustomScript,
            'auto_enabled'    => $adsHasActiveProvider,
            'providers'       => $adsProviders,
            'active_services' => $this->collectServices($adsActiveProviders),
            'cookie_patterns' => $this->collectPatterns(self::DEFAULT_ADVERTISING_PATTERNS, $adsProviders),
            'head_code'       => $adsHead,
            'body_code'       => $adsBody,
            'source'          => 'core',
        ];

        // 4. Programmatically registered categories.
        $seenCustom = [];
        foreach (static::$registeredCategories as $slug => $def) {
            $seenCustom[$slug] = true;
            $providers = $this->getProviders($slug);
            $activeProviders = array_values(array_filter($providers, static function (array $p): bool {
                return (bool) ($p['is_active'] ?? false);
            }));
            $headCode = (string) $this->resolveValue($def['head_code'] ?? '', '');
            $bodyCode = (string) $this->resolveValue($def['body_code'] ?? '', '');
            $patterns = $this->resolveValue($def['cookie_patterns'] ?? [], []);
            if (!is_array($patterns)) {
                $patterns = [];
            }

            $categories[] = [
                'key'             => $slug,
                'title'           => (string) $this->resolveValue($def['title'] ?? ucfirst($slug), ucfirst($slug)),
                'description'     => (string) $this->resolveValue($def['description'] ?? '', ''),
                'required'        => false,
                'enabled'         => (bool) $this->resolveValue($def['enabled'] ?? true, true),
                'default_enabled' => (bool) $this->resolveValue($def['default_enabled'] ?? false, false),
                'has_scripts'     => !empty($activeProviders) || trim($headCode) !== '' || trim($bodyCode) !== '',
                'auto_enabled'    => !empty($activeProviders),
                'providers'       => $providers,
                'active_services' => $this->collectServices($activeProviders),
                'cookie_patterns' => $this->collectPatterns($patterns, $providers),
                'head_code'       => $headCode,
                'body_code'       => $bodyCode,
                'source'          => 'registry',
            ];
        }

        // 5. Admin-configured custom categories.
        foreach ($this->getAdminCustomCategories() as $item) {
            $slug = $item['key'];
            if (isset($seenCustom[$slug])) {
                continue;
            }
            $providers = $this->getProviders($slug);
            $activeProviders = array_values(array_filter($providers, static function (array $p): bool {
                return (bool) ($p['is_active'] ?? false);
            }));

            $categories[] = [
                'key'             => $slug,
                'title'           => $item['title'],
                'description'     => $item['description'],
                'required'        => false,
                'enabled'         => (bool) $item['enabled'],
                'default_enabled' => (bool) $item['default_enabled'],
                'has_scripts'     => !empty($activeProviders) || trim($item['head_code']) !== '' || trim($item['body_code']) !== '',
                'auto_enabled'    => !empty($activeProviders),
                'providers'       => $providers,
                'active_services' => $this->collectServices($activeProviders),
                'cookie_patterns' => $this->collectPatterns($item['cookie_patterns'], $providers),
                'head_code'       => $item['head_code'],
                'body_code'       => $item['body_code'],
                'source'          => 'custom',
            ];
        }

        if ($includeInactive) {
            return $categories;
        }

        return array_values(array_filter($categories, static function (array $category): bool {
            return (bool) ($category['enabled'] ?? false);
        }));
    }

    /**
     * Render consented custom `<head>` scripts across active categories.
     *
     * @param Request|null $request Optional HTTP request instance.
     *
     * @return string
     */
    public function renderHead(?Request $request = null): string
    {
        $this->renderedHead = true;

        if (!$this->shouldDisplay($request)) {
            return '';
        }

        $state = $this->parse($request);
        $chunks = [];
        foreach ($this->getCategories(false) as $category) {
            if ($category['required']) {
                continue;
            }
            $code = trim((string) ($category['head_code'] ?? ''));
            if ($code !== '' && !empty($state[(string) $category['key']])) {
                $chunks[] = $code;
            }
        }

        return implode("\n", $chunks);
    }

    /**
     * Render consented custom `<body>` scripts across active categories.
     *
     * @param Request|null $request Optional HTTP request instance.
     *
     * @return string
     */
    public function renderBody(?Request $request = null): string
    {
        $this->renderedBody = true;

        if (!$this->shouldDisplay($request)) {
            return '';
        }

        $state = $this->parse($request);
        $chunks = [];
        foreach ($this->getCategories(false) as $category) {
            if ($category['required']) {
                continue;
            }
            $code = trim((string) ($category['body_code'] ?? ''));
            if ($code !== '' && !empty($state[(string) $category['key']])) {
                $chunks[] = $code;
            }
        }

        return implode("\n", $chunks);
    }

    /**
     * Render the public cookie consent banner along with its self-contained CSS and Vanilla JS.
     *
     * @param Request|null $request Optional HTTP request instance.
     *
     * @return string
     */
    public function renderBanner(?Request $request = null): string
    {
        $this->renderedBanner = true;

        if (!$this->shouldDisplay($request)) {
            return '';
        }

        $categories = $this->getCategories(false);
        $state = $this->parse($request);
        $settings = CookieConsentSetting::allCached();

        $styleEnabled = $this->isStylesEnabled();
        $position = 'bottom-center';
        $theme = 'auto';
        $backdrop = false;
        $styleConfig = [
            'enabled'      => $styleEnabled,
            'shadow'       => 'medium',
            'backdrop'     => false,
            'custom_css'   => '',
            'inline_style' => '',
        ];

        if ($styleEnabled) {
            $position = (string) ($settings['position'] ?? 'bottom-center');
            if (!in_array($position, ['bottom-center', 'bottom-left', 'bottom-right', 'bottom-bar', 'top-bar'], true)) {
                $position = 'bottom-center';
            }

            $theme = (string) ($settings['theme'] ?? 'auto');
            if (!in_array($theme, ['auto', 'light', 'dark', 'glass'], true)) {
                $theme = 'auto';
            }

            $shadow = (string) ($settings['style_shadow'] ?? 'medium');
            if (!in_array($shadow, ['none', 'soft', 'medium', 'strong'], true)) {
                $shadow = 'medium';
            }

            $maxWidth = max(320, min(1200, (int) ($settings['style_max_width'] ?? 680)));
            $borderRadius = max(0, min(32, (int) ($settings['style_border_radius'] ?? 16)));
            $buttonRadius = max(0, min(32, (int) ($settings['style_button_radius'] ?? 9)));
            $backdrop = in_array(strtolower(trim((string) ($settings['style_backdrop'] ?? '0'))), ['1', 'true', 'yes', 'on'], true);

            $colorMap = [
                'bg_color'             => '--lcc-bg',
                'text_color'           => '--lcc-text',
                'border_color'         => '--lcc-border',
                'primary_color'        => '--lcc-primary',
                'primary_text_color'   => '--lcc-primary-text',
                'secondary_bg_color'   => '--lcc-secondary-bg',
                'secondary_text_color' => '--lcc-secondary-text',
            ];

            $inlineVars = [
                '--lcc-max-width: ' . $maxWidth . 'px',
                '--lcc-radius: ' . $borderRadius . 'px',
                '--lcc-btn-radius: ' . $buttonRadius . 'px',
            ];

            $validatedColors = [];
            foreach ($colorMap as $shortKey => $cssVar) {
                $hex = static::sanitizeHexColor((string) ($settings['style_' . $shortKey] ?? ''));
                $validatedColors[$shortKey] = $hex;
                if ($hex !== '') {
                    $inlineVars[] = $cssVar . ': ' . $hex;
                    if ($shortKey === 'primary_color') {
                        $inlineVars[] = '--lcc-switch-on: ' . $hex;
                        $inlineVars[] = '--lcc-primary-hover: ' . $hex;
                    }
                }
            }

            $customCss = static::sanitizeCustomCss((string) ($settings['style_custom_css'] ?? ''));

            $styleConfig = array_merge([
                'enabled'       => true,
                'max_width'     => $maxWidth,
                'border_radius' => $borderRadius,
                'button_radius' => $buttonRadius,
                'shadow'        => $shadow,
                'backdrop'      => $backdrop,
                'custom_css'    => $customCss,
                'inline_style'  => implode('; ', $inlineVars) . ';',
            ], $validatedColors);
        }

        $cookieDays = max(1, min(730, CookieConsentSetting::getInt('cookie_days', 365)));
        $privacyUrl = trim((string) ($settings['privacy_url'] ?? ''));
        if ($privacyUrl !== '' && !$this->isSafeUrl($privacyUrl)) {
            $privacyUrl = '';
        }

        $categoryMeta = [];
        foreach ($categories as $category) {
            $key = (string) $category['key'];
            $categoryMeta[$key] = [
                'required'       => (bool) $category['required'],
                'defaultEnabled' => !empty($category['required']) || !empty($category['default_enabled']),
                'hasScripts'     => (bool) $category['has_scripts'],
                'patterns'       => array_values($category['cookie_patterns'] ?? []),
                'initial'        => $category['required'] ? true : (bool) ($state[$key] ?? false),
            ];
        }

        $clientConfig = [
            'cookieName'     => $this->cookieName(),
            'cookieMaxAge'   => $cookieDays * 86400,
            'decided'        => (bool) ($state['decided'] ?? false),
            'reloadOnChange' => CookieConsentSetting::getBool('reload_on_change', true),
            'backdrop'       => $backdrop,
            'categories'     => $categoryMeta,
            'state'          => $state,
        ];

        $texts = [
            'aria_label'      => trans('lavero-admin::cookie-consent.aria_label'),
            'settings_label'  => trans('lavero-admin::cookie-consent.settings_label'),
            'message'         => $this->textOrTrans('custom_message', 'lavero-admin::cookie-consent.message'),
            'privacy_label'   => $this->textOrTrans('custom_privacy_label', 'lavero-admin::cookie-consent.privacy_link'),
            'accept_all'      => $this->textOrTrans('custom_accept_label', 'lavero-admin::cookie-consent.accept_all'),
            'reject_optional' => $this->textOrTrans('custom_reject_label', 'lavero-admin::cookie-consent.reject_optional'),
            'customize'       => $this->textOrTrans('custom_customize_label', 'lavero-admin::cookie-consent.customize'),
            'save'            => $this->textOrTrans('custom_save_label', 'lavero-admin::cookie-consent.save'),
            'hide_settings'   => trans('lavero-admin::cookie-consent.hide_settings'),
        ];

        return view('admin::cookie-consent.banner', [
            'categories'           => $categories,
            'state'                => $state,
            'position'             => $position,
            'theme'                => $theme,
            'styleEnabled'         => $styleEnabled,
            'styleConfig'          => $styleConfig,
            'privacyUrl'           => $privacyUrl,
            'showDetectedServices' => CookieConsentSetting::getBool('show_detected_services', true),
            'texts'                => $texts,
            'clientConfig'         => $clientConfig,
        ])->render();
    }

    /**
     * Render a button that re-opens the Cookie Consent settings panel.
     *
     * @param string|null          $label      Optional custom button label.
     * @param array<string, mixed> $attributes Extra HTML attributes.
     *
     * @return string
     */
    public function renderTrigger(?string $label = null, array $attributes = []): string
    {
        if (!$this->isEnabled()) {
            return '';
        }

        $text = ($label !== null && trim($label) !== '')
            ? trim($label)
            : $this->textOrTrans('custom_trigger_label', 'lavero-admin::cookie-consent.manage_button');

        $attrs = array_merge([
            'type'                     => 'button',
            'id'                       => 'openCookieSettingsBtn',
            'class'                    => 'cookie-settings-trigger',
            'data-cookie-consent-open' => '1',
        ], $attributes);

        $htmlAttrs = [];
        foreach ($attrs as $name => $value) {
            if ($value === false || $value === null) {
                continue;
            }
            $safeName = preg_replace('/[^a-zA-Z0-9_:-]/', '', (string) $name);
            if ($safeName === '') {
                continue;
            }
            $safeValue = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            $htmlAttrs[] = $safeName . '="' . $safeValue . '"';
        }

        return '<button ' . implode(' ', $htmlAttrs) . '>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</button>';
    }

    /**
     * Inject not-yet-rendered Cookie Consent head/body scripts and banner into an HTML document.
     *
     * @param string  $html    Raw HTML response content.
     * @param Request $request Current HTTP request.
     *
     * @return string
     */
    public function injectIntoHtml(string $html, Request $request): string
    {
        if (!$this->renderedHead && stripos($html, '</head>') !== false) {
            $headCode = $this->renderHead($request);
            if ($headCode !== '') {
                $html = preg_replace('/<\/head>/i', $headCode . "\n</head>", $html, 1) ?? $html;
            }
        }

        if (!$this->renderedBody && preg_match('/<body[^>]*>/i', $html) === 1) {
            $bodyCode = $this->renderBody($request);
            if ($bodyCode !== '') {
                $html = preg_replace('/(<body[^>]*>)/i', "$1\n" . $bodyCode, $html, 1) ?? $html;
            }
        }

        if (!$this->renderedBanner && stripos($html, '</body>') !== false) {
            $bannerHtml = $this->renderBanner($request);
            if ($bannerHtml !== '') {
                $html = preg_replace('/<\/body>/i', $bannerHtml . "\n</body>", $html, 1) ?? $html;
            }
        }

        return $html;
    }

    /**
     * Validate a CSS hex color (`#rgb` or `#rrggbb`) and return empty string when invalid.
     *
     * @param string $value Raw color string.
     *
     * @return string
     */
    public static function sanitizeHexColor(string $value): string
    {
        $trimmed = trim($value);

        return preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $trimmed) === 1 ? strtolower($trimmed) : '';
    }

    /**
     * Sanitize user-provided CSS to prevent breaking out of a `<style>` tag.
     *
     * @param string $css Raw CSS string.
     *
     * @return string
     */
    public static function sanitizeCustomCss(string $css): string
    {
        $cleaned = preg_replace('/<\/?\s*style[^>]*>/i', '', $css);

        return trim($cleaned ?? '');
    }

    /**
     * Normalize a category or provider slug.
     *
     * @param string $value Raw identifier.
     *
     * @return string
     */
    public static function normalizeSlug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9_-]+/', '-', $slug) ?? '';

        return trim($slug, '-_');
    }

    /**
     * Determine whether a built-in optional category is allowed by default.
     *
     * @param string $category Category slug (`analytics` or `advertising`).
     *
     * @return bool
     */
    protected function isCategoryDefaultEnabled(string $category): bool
    {
        if ($category === 'analytics') {
            return CookieConsentSetting::getBool('analytics_default_enabled', false)
                && $this->isAnalyticsCategoryEnabled();
        }

        if ($category === 'advertising') {
            return CookieConsentSetting::getBool('advertising_default_enabled', false)
                && $this->isAdvertisingCategoryEnabled();
        }

        return false;
    }

    /**
     * Determine whether the Analytics category is active.
     *
     * @return bool
     */
    protected function isAnalyticsCategoryEnabled(): bool
    {
        if (CookieConsentSetting::getBool('show_analytics_category', true)) {
            return true;
        }

        if (trim(CookieConsentSetting::getValue('analytics_head_code', '')) !== ''
            || trim(CookieConsentSetting::getValue('analytics_body_code', '')) !== ''
        ) {
            return true;
        }

        return $this->hasActiveProvider('analytics');
    }

    /**
     * Determine whether the Advertising category is active.
     *
     * @return bool
     */
    protected function isAdvertisingCategoryEnabled(): bool
    {
        if (CookieConsentSetting::getBool('show_advertising_category', false)) {
            return true;
        }

        if (trim(CookieConsentSetting::getValue('advertising_head_code', '')) !== ''
            || trim(CookieConsentSetting::getValue('advertising_body_code', '')) !== ''
        ) {
            return true;
        }

        return $this->hasActiveProvider('advertising');
    }

    /**
     * Check whether any registered provider in the given category is active.
     *
     * @param string $category Category slug.
     *
     * @return bool
     */
    protected function hasActiveProvider(string $category): bool
    {
        $bucket = static::$registeredProviders[static::normalizeSlug($category)] ?? [];
        foreach ($bucket as $definition) {
            if ((bool) $this->resolveValue($definition['active'] ?? false, false)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Load sanitized custom category entries saved via the admin UI.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function getAdminCustomCategories(): array
    {
        $rawList = CookieConsentSetting::getJsonArray('custom_categories');
        $result = [];
        $seen = [];

        foreach ($rawList as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $slug = static::normalizeSlug((string) ($entry['key'] ?? ''));
            if ($slug === '' || in_array($slug, self::RESERVED_KEYS, true) || isset($seen[$slug])) {
                continue;
            }

            $title = trim((string) ($entry['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $rawPatterns = $entry['cookie_patterns'] ?? [];
            if (is_string($rawPatterns)) {
                $patterns = preg_split('/[\r\n,]+/', $rawPatterns) ?: [];
            } elseif (is_array($rawPatterns)) {
                $patterns = $rawPatterns;
            } else {
                $patterns = [];
            }
            $patterns = array_values(array_filter(array_map('trim', array_map('strval', $patterns)), static function (string $p): bool {
                return $p !== '';
            }));

            $seen[$slug] = true;
            $result[] = [
                'key'             => $slug,
                'title'           => $title,
                'description'     => trim((string) ($entry['description'] ?? '')),
                'enabled'         => !isset($entry['enabled']) || filter_var($entry['enabled'], FILTER_VALIDATE_BOOLEAN),
                'default_enabled' => isset($entry['default_enabled']) && filter_var($entry['default_enabled'], FILTER_VALIDATE_BOOLEAN),
                'cookie_patterns' => $patterns,
                'head_code'       => (string) ($entry['head_code'] ?? ''),
                'body_code'       => (string) ($entry['body_code'] ?? ''),
            ];
        }

        return $result;
    }

    /**
     * Read the raw consent cookie from the request, falling back to the raw Cookie header.
     *
     * Falling back to the raw header ensures client-written JSON cookies work even
     * if the host app has not added `cookie_consent` to `EncryptCookies::$except`.
     *
     * @param Request|null $request Optional HTTP request instance.
     *
     * @return string|null
     */
    protected function readRawCookie(?Request $request = null): ?string
    {
        $name = $this->cookieName();
        $resolved = $this->resolveRequest($request);

        if ($resolved instanceof Request) {
            $value = $resolved->cookie($name);
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }

            $header = (string) $resolved->headers->get('cookie', '');
            if ($header !== '') {
                $fromHeader = $this->extractCookieFromHeader($header, $name);
                if ($fromHeader !== null && trim($fromHeader) !== '') {
                    return $fromHeader;
                }
            }
        }

        if ($request === null && isset($_COOKIE[$name]) && is_string($_COOKIE[$name])) {
            return $_COOKIE[$name];
        }

        return null;
    }

    /**
     * Extract a named cookie value from an HTTP `Cookie` header string.
     *
     * @param string $header Raw `Cookie` header.
     * @param string $name   Target cookie name.
     *
     * @return string|null
     */
    protected function extractCookieFromHeader(string $header, string $name): ?string
    {
        foreach (explode(';', $header) as $pair) {
            $parts = explode('=', $pair, 2);
            if (count($parts) !== 2) {
                continue;
            }
            if (trim($parts[0]) === $name) {
                return trim($parts[1]);
            }
        }

        return null;
    }

    /**
     * Decode a possibly URL-encoded JSON consent cookie payload.
     *
     * @param string $raw Raw cookie value.
     *
     * @return array<string, mixed>|null
     */
    protected function decodeConsentJson(string $raw): ?array
    {
        $candidates = [$raw, rawurldecode($raw)];

        foreach ($candidates as $candidate) {
            $decoded = json_decode($candidate, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Resolve a static value or lazy callable safely.
     *
     * @param mixed $value    Value or callable.
     * @param mixed $fallback Fallback returned if callable throws.
     *
     * @return mixed
     */
    protected function resolveValue($value, $fallback = null)
    {
        if (is_callable($value) && !is_string($value)) {
            try {
                return $value();
            } catch (\Throwable $e) {
                return $fallback;
            }
        }

        return $value;
    }

    /**
     * Collect unique active service labels across resolved providers.
     *
     * @param array<int, array<string, mixed>> $providers Active provider entries.
     *
     * @return array<int, string>
     */
    protected function collectServices(array $providers): array
    {
        $services = [];
        foreach ($providers as $provider) {
            foreach (($provider['services'] ?? []) as $service) {
                $label = trim((string) $service);
                if ($label !== '' && !in_array($label, $services, true)) {
                    $services[] = $label;
                }
            }
        }

        return $services;
    }

    /**
     * Merge base regex cookie patterns with provider-supplied patterns.
     *
     * @param array<int, string>               $base      Base regex patterns.
     * @param array<int, array<string, mixed>> $providers Provider entries.
     *
     * @return array<int, string>
     */
    protected function collectPatterns(array $base, array $providers): array
    {
        $patterns = $base;
        foreach ($providers as $provider) {
            foreach (($provider['cookie_patterns'] ?? []) as $pattern) {
                $trimmed = trim((string) $pattern);
                if ($trimmed !== '') {
                    $patterns[] = $trimmed;
                }
            }
        }

        return array_values(array_unique(array_filter($patterns, static function (string $item): bool {
            return trim($item) !== '';
        })));
    }

    /**
     * Return a custom text override if non-empty, otherwise fall back to translation.
     *
     * @param string $settingKey Settings key holding optional override text.
     * @param string $transKey   Translation key fallback.
     *
     * @return string
     */
    protected function textOrTrans(string $settingKey, string $transKey): string
    {
        $override = trim(CookieConsentSetting::getValue($settingKey, ''));
        if ($override !== '') {
            return $override;
        }

        return (string) trans($transKey);
    }

    /**
     * Validate that a privacy policy URL uses a safe scheme or relative path.
     *
     * @param string $url Candidate URL.
     *
     * @return bool
     */
    protected function isSafeUrl(string $url): bool
    {
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }

    /**
     * Resolve the current HTTP request from argument or container.
     *
     * @param Request|null $request Optional explicit request.
     *
     * @return Request|null
     */
    protected function resolveRequest(?Request $request = null): ?Request
    {
        if ($request instanceof Request) {
            return $request;
        }

        if (function_exists('app') && app()->bound('request')) {
            $bound = app('request');

            return $bound instanceof Request ? $bound : null;
        }

        return null;
    }
}
