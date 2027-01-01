<?php

namespace LaveroAdmin\Admin\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Route;
use LaveroAdmin\Admin\CookieConsent\CookieConsent;
use LaveroAdmin\Admin\CookieConsent\CookieConsentSetting;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Layout\Content;

/**
 * Manage built-in Cookie Consent settings, categories, and integrations.
 */
class CookieConsentController extends Controller
{
    /**
     * Render the Cookie Consent settings screen.
     *
     * @param CookieConsent $cookieConsent Cookie Consent manager.
     *
     * @return Content
     */
    public function index(CookieConsent $cookieConsent): Content
    {
        $settings = CookieConsentSetting::allCached();
        $tableExists = CookieConsentSetting::tableExists();
        $categories = $cookieConsent->getCategories(true);
        $analyticsProviders = $cookieConsent->getProviders('analytics');
        $advertisingProviders = $cookieConsent->getProviders('advertising');
        $customCategories = CookieConsentSetting::getJsonArray('custom_categories');
        $configEnabled = (bool) config('admin.cookie_consent.enable', true);
        $autoMiddleware = (bool) config('admin.cookie_consent.auto_middleware', true);

        $contentLocales = $cookieConsent->getContentLocales();
        $multilingualEnabled = $cookieConsent->hasTranslationsExtension() && !empty($contentLocales);
        $defaultLocale = $cookieConsent->getDefaultLocale();
        $fallbackLocale = $cookieConsent->getFallbackLocale();

        $savedTranslations = $cookieConsent->getTranslationsMap();
        $translationsData = [];
        $defaultTextsByLocale = [];

        $textKeyMap = [
            'message'           => 'lavero-admin::cookie-consent.message',
            'privacy_link'      => 'lavero-admin::cookie-consent.privacy_link',
            'accept_all'        => 'lavero-admin::cookie-consent.accept_all',
            'reject_optional'   => 'lavero-admin::cookie-consent.reject_optional',
            'customize'         => 'lavero-admin::cookie-consent.customize',
            'hide_settings'     => 'lavero-admin::cookie-consent.hide_settings',
            'save'              => 'lavero-admin::cookie-consent.save',
            'manage_button'     => 'lavero-admin::cookie-consent.manage_button',
            'necessary_title'   => 'lavero-admin::cookie-consent.necessary_title',
            'necessary_desc'    => 'lavero-admin::cookie-consent.necessary_desc',
            'analytics_title'   => 'lavero-admin::cookie-consent.analytics_title',
            'analytics_desc'    => 'lavero-admin::cookie-consent.analytics_desc',
            'advertising_title' => 'lavero-admin::cookie-consent.advertising_title',
            'advertising_desc'  => 'lavero-admin::cookie-consent.advertising_desc',
        ];

        $defaultTexts = [];
        foreach ($textKeyMap as $shortKey => $transKey) {
            $defaultTexts[$shortKey] = (string) trans($transKey);
        }

        if ($multilingualEnabled) {
            foreach (array_keys($contentLocales) as $code) {
                $translationsData[$code] = [];
                foreach (CookieConsent::TRANSLATABLE_FIELDS as $fieldKey) {
                    if (isset($savedTranslations[$code]) && array_key_exists($fieldKey, $savedTranslations[$code])) {
                        $translationsData[$code][$fieldKey] = (string) $savedTranslations[$code][$fieldKey];
                    } elseif ($code === $defaultLocale) {
                        $translationsData[$code][$fieldKey] = (string) ($settings[$fieldKey] ?? '');
                    } else {
                        $translationsData[$code][$fieldKey] = '';
                    }
                }

                $defaultTextsByLocale[$code] = $this->resolveDefaultTextsForLocale($textKeyMap, $code, $fallbackLocale);
            }

            $customCategories = $this->normalizeCustomCategoriesForView($customCategories, array_keys($contentLocales), $defaultLocale);
        }

        $localesManageUrl = '';
        try {
            if (Route::has('admin.translations.locales.index')) {
                $localesManageUrl = route('admin.translations.locales.index');
            }
        } catch (\Throwable $e) {
            $localesManageUrl = '';
        }

        return Admin::content(static function (Content $content) use (
            $settings,
            $tableExists,
            $categories,
            $analyticsProviders,
            $advertisingProviders,
            $customCategories,
            $configEnabled,
            $autoMiddleware,
            $cookieConsent,
            $contentLocales,
            $multilingualEnabled,
            $defaultLocale,
            $fallbackLocale,
            $translationsData,
            $defaultTextsByLocale,
            $localesManageUrl,
            $defaultTexts
        ): void {
            $content->header(trans('lavero-admin::cookie-consent.admin_title'));
            $content->description(trans('lavero-admin::cookie-consent.admin_description'));
            $content->body(view('admin::cookie-consent.settings', [
                'settings'             => $settings,
                'tableExists'          => $tableExists,
                'categories'           => $categories,
                'analyticsProviders'   => $analyticsProviders,
                'advertisingProviders' => $advertisingProviders,
                'customCategories'     => $customCategories,
                'configEnabled'        => $configEnabled,
                'autoMiddleware'       => $autoMiddleware,
                'cookieName'           => $cookieConsent->cookieName(),
                'contentLocales'       => $contentLocales,
                'multilingualEnabled'  => $multilingualEnabled,
                'defaultLocale'        => $defaultLocale,
                'fallbackLocale'       => $fallbackLocale,
                'translationsData'     => $translationsData,
                'defaultTextsByLocale' => $defaultTextsByLocale,
                'localesManageUrl'     => $localesManageUrl,
                'defaultTexts'         => $defaultTexts,
            ])->render());
        });
    }

    /**
     * Save Cookie Consent settings.
     *
     * @param Request       $request       Current HTTP request.
     * @param CookieConsent $cookieConsent Cookie Consent manager.
     *
     * @return RedirectResponse
     */
    public function save(Request $request, CookieConsent $cookieConsent): RedirectResponse
    {
        if (!CookieConsentSetting::tableExists()) {
            admin_toastr(trans('lavero-admin::cookie-consent.migration_missing'), 'error');

            return redirect()->route('admin.cookie-consent.index');
        }

        $booleans = [
            'enabled',
            'auto_inject',
            'reload_on_change',
            'show_detected_services',
            'show_analytics_category',
            'analytics_default_enabled',
            'show_advertising_category',
            'advertising_default_enabled',
            'style_enabled',
            'style_backdrop',
        ];

        $texts = [
            'position',
            'theme',
            'cookie_days',
            'privacy_url',
            'analytics_head_code',
            'analytics_body_code',
            'advertising_head_code',
            'advertising_body_code',
            'exclude_paths',
            'custom_message',
            'custom_privacy_label',
            'custom_accept_label',
            'custom_reject_label',
            'custom_customize_label',
            'custom_hide_label',
            'custom_save_label',
            'custom_trigger_label',
            'custom_necessary_title',
            'custom_necessary_desc',
            'custom_analytics_title',
            'custom_analytics_desc',
            'custom_advertising_title',
            'custom_advertising_desc',
            'style_max_width',
            'style_border_radius',
            'style_button_radius',
            'style_shadow',
            'style_bg_color',
            'style_text_color',
            'style_border_color',
            'style_primary_color',
            'style_primary_text_color',
            'style_secondary_bg_color',
            'style_secondary_text_color',
            'style_custom_css',
        ];

        $values = [];
        foreach ($booleans as $key) {
            $values[$key] = $request->has($key) ? '1' : '0';
        }

        foreach ($texts as $key) {
            if ($request->has($key)) {
                $values[$key] = trim((string) $request->input($key, ''));
            }
        }

        if (!in_array($values['position'] ?? 'bottom-center', ['bottom-center', 'bottom-left', 'bottom-right', 'bottom-bar', 'top-bar'], true)) {
            $values['position'] = 'bottom-center';
        }

        if (!in_array($values['theme'] ?? 'auto', ['auto', 'light', 'dark', 'glass'], true)) {
            $values['theme'] = 'auto';
        }

        if (!in_array($values['style_shadow'] ?? 'medium', ['none', 'soft', 'medium', 'strong'], true)) {
            $values['style_shadow'] = 'medium';
        }

        $values['style_max_width'] = (string) max(320, min(1200, (int) ($values['style_max_width'] ?? 680)));
        $values['style_border_radius'] = (string) max(0, min(32, (int) ($values['style_border_radius'] ?? 16)));
        $values['style_button_radius'] = (string) max(0, min(32, (int) ($values['style_button_radius'] ?? 9)));

        $colorKeys = [
            'style_bg_color',
            'style_text_color',
            'style_border_color',
            'style_primary_color',
            'style_primary_text_color',
            'style_secondary_bg_color',
            'style_secondary_text_color',
        ];
        foreach ($colorKeys as $colorKey) {
            $values[$colorKey] = CookieConsent::sanitizeHexColor((string) ($values[$colorKey] ?? ''));
        }

        $values['style_custom_css'] = CookieConsent::sanitizeCustomCss((string) ($values['style_custom_css'] ?? ''));

        $days = (int) ($values['cookie_days'] ?? 365);
        $values['cookie_days'] = (string) max(1, min(730, $days > 0 ? $days : 365));

        $defaultLocale = $cookieConsent->getDefaultLocale();
        $submittedTranslations = $request->input('translations');

        if (is_array($submittedTranslations)) {
            $cleanTranslations = $cookieConsent->getTranslationsMap();

            foreach ($submittedTranslations as $locale => $fields) {
                if (!is_array($fields)) {
                    continue;
                }

                $normLocale = CookieConsent::normalizeLocale((string) $locale);
                if ($normLocale === '') {
                    continue;
                }

                if (!isset($cleanTranslations[$normLocale])) {
                    $cleanTranslations[$normLocale] = [];
                }

                foreach (CookieConsent::TRANSLATABLE_FIELDS as $fieldKey) {
                    if (array_key_exists($fieldKey, $fields)) {
                        $cleanTranslations[$normLocale][$fieldKey] = trim((string) ($fields[$fieldKey] ?? ''));
                    }
                }

                $locPrivacyUrl = $cleanTranslations[$normLocale]['privacy_url'] ?? '';
                if ($locPrivacyUrl !== '' && !$this->isSafeUrl($locPrivacyUrl)) {
                    admin_toastr(
                        trans('lavero-admin::cookie-consent.invalid_privacy_url_locale', ['locale' => strtoupper($normLocale)]),
                        'error'
                    );

                    return redirect()->route('admin.cookie-consent.index');
                }
            }

            if (isset($cleanTranslations[$defaultLocale])) {
                foreach (CookieConsent::TRANSLATABLE_FIELDS as $fieldKey) {
                    if (array_key_exists($fieldKey, $cleanTranslations[$defaultLocale])) {
                        $values[$fieldKey] = $cleanTranslations[$defaultLocale][$fieldKey];
                    }
                }
            }

            $values['translations'] = $cleanTranslations;
        }

        $privacyUrl = trim((string) ($values['privacy_url'] ?? ''));
        if ($privacyUrl !== '' && !$this->isSafeUrl($privacyUrl)) {
            admin_toastr(trans('lavero-admin::cookie-consent.invalid_privacy_url'), 'error');

            return redirect()->route('admin.cookie-consent.index');
        }

        $values['custom_categories'] = $this->sanitizeCustomCategories(
            (array) $request->input('custom_categories', []),
            $defaultLocale
        );

        CookieConsentSetting::setMany($values);
        admin_toastr(trans('lavero-admin::cookie-consent.saved'), 'success');

        return redirect()->route('admin.cookie-consent.index');
    }

    /**
     * Sanitize custom cookie category rows submitted from the settings form.
     *
     * @param array<int|string, mixed> $rows          Raw submitted rows.
     * @param string                   $defaultLocale Normalized default content locale.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function sanitizeCustomCategories(array $rows, string $defaultLocale = ''): array
    {
        $clean = [];
        $seen = [];
        $normDefault = CookieConsent::normalizeLocale($defaultLocale);

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $slug = CookieConsent::normalizeSlug((string) ($row['key'] ?? ''));
            if ($slug === '' || in_array($slug, CookieConsent::RESERVED_KEYS, true) || isset($seen[$slug])) {
                continue;
            }

            $title = trim((string) ($row['title'] ?? ''));
            $description = trim((string) ($row['description'] ?? ''));
            $cleanTranslations = null;

            if (isset($row['translations']) && is_array($row['translations'])) {
                $cleanTranslations = [];
                $firstTitle = '';
                $firstDesc = '';

                foreach ($row['translations'] as $loc => $values) {
                    if (!is_array($values)) {
                        continue;
                    }

                    $normLoc = CookieConsent::normalizeLocale((string) $loc);
                    if ($normLoc === '') {
                        continue;
                    }

                    $locTitle = trim((string) ($values['title'] ?? ''));
                    $locDesc = trim((string) ($values['description'] ?? ''));

                    $cleanTranslations[$normLoc] = [
                        'title'       => $locTitle,
                        'description' => $locDesc,
                    ];

                    if ($firstTitle === '' && $locTitle !== '') {
                        $firstTitle = $locTitle;
                    }
                    if ($firstDesc === '' && $locDesc !== '') {
                        $firstDesc = $locDesc;
                    }
                }

                if ($normDefault !== '' && isset($cleanTranslations[$normDefault])) {
                    if ($cleanTranslations[$normDefault]['title'] !== '') {
                        $title = $cleanTranslations[$normDefault]['title'];
                    }
                    if ($cleanTranslations[$normDefault]['description'] !== '') {
                        $description = $cleanTranslations[$normDefault]['description'];
                    }
                }

                if ($title === '' && $firstTitle !== '') {
                    $title = $firstTitle;
                }
                if ($description === '' && $firstDesc !== '') {
                    $description = $firstDesc;
                }
            }

            if ($title === '') {
                continue;
            }

            $rawPatterns = (string) ($row['cookie_patterns'] ?? '');
            $patterns = preg_split('/[\r\n,]+/', $rawPatterns) ?: [];
            $patterns = array_values(array_filter(array_map('trim', $patterns), static function (string $item): bool {
                return $item !== '';
            }));

            $seen[$slug] = true;
            $entry = [
                'key'             => $slug,
                'title'           => $title,
                'description'     => $description,
                'enabled'         => isset($row['enabled']) && in_array(strtolower((string) $row['enabled']), ['1', 'true', 'on', 'yes'], true),
                'default_enabled' => isset($row['default_enabled']) && in_array(strtolower((string) $row['default_enabled']), ['1', 'true', 'on', 'yes'], true),
                'cookie_patterns' => $patterns,
                'head_code'       => trim((string) ($row['head_code'] ?? '')),
                'body_code'       => trim((string) ($row['body_code'] ?? '')),
            ];

            if ($cleanTranslations !== null) {
                $entry['translations'] = $cleanTranslations;
            }

            $clean[] = $entry;
        }

        return $clean;
    }

    /**
     * Resolve built-in default texts for a specific locale with fallback support.
     *
     * @param array<string, string> $textKeyMap     Map of short keys to translation keys.
     * @param string                $locale         Target normalized locale code.
     * @param string                $fallbackLocale Fallback normalized locale code.
     *
     * @return array<string, string>
     */
    protected function resolveDefaultTextsForLocale(array $textKeyMap, string $locale, string $fallbackLocale): array
    {
        $translator = app()->bound('translator') ? app('translator') : null;
        $hasForLocale = is_object($translator) && method_exists($translator, 'hasForLocale');
        $primary = explode('-', $locale, 2)[0];
        $fallbackPrimary = explode('-', $fallbackLocale, 2)[0];
        $resolved = [];

        foreach ($textKeyMap as $shortKey => $transKey) {
            if ($hasForLocale && $translator->hasForLocale($transKey, $locale)) {
                $resolved[$shortKey] = (string) trans($transKey, [], $locale);
            } elseif ($hasForLocale && $primary !== $locale && $translator->hasForLocale($transKey, $primary)) {
                $resolved[$shortKey] = (string) trans($transKey, [], $primary);
            } elseif ($hasForLocale && $fallbackLocale !== '' && $translator->hasForLocale($transKey, $fallbackLocale)) {
                $resolved[$shortKey] = (string) trans($transKey, [], $fallbackLocale);
            } elseif ($hasForLocale && $fallbackPrimary !== '' && $fallbackPrimary !== $fallbackLocale && $translator->hasForLocale($transKey, $fallbackPrimary)) {
                $resolved[$shortKey] = (string) trans($transKey, [], $fallbackPrimary);
            } else {
                $resolved[$shortKey] = (string) trans($transKey);
            }
        }

        return $resolved;
    }

    /**
     * Ensure each custom category row has a normalized `translations` map for all enabled locales.
     *
     * @param array<int|string, mixed> $customCategories Saved custom categories.
     * @param array<int, string>       $localeCodes      Enabled locale codes.
     * @param string                   $defaultLocale    Default content locale code.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeCustomCategoriesForView(array $customCategories, array $localeCodes, string $defaultLocale): array
    {
        $normalized = [];

        foreach ($customCategories as $cat) {
            if (!is_array($cat)) {
                continue;
            }

            $existing = isset($cat['translations']) && is_array($cat['translations'])
                ? $cat['translations']
                : [];
            $normExisting = [];
            foreach ($existing as $loc => $vals) {
                if (is_array($vals)) {
                    $normExisting[CookieConsent::normalizeLocale((string) $loc)] = [
                        'title'       => (string) ($vals['title'] ?? ''),
                        'description' => (string) ($vals['description'] ?? ''),
                    ];
                }
            }

            $map = [];
            foreach ($localeCodes as $code) {
                if (isset($normExisting[$code])) {
                    $map[$code] = $normExisting[$code];
                } elseif ($code === $defaultLocale) {
                    $map[$code] = [
                        'title'       => (string) ($cat['title'] ?? ''),
                        'description' => (string) ($cat['description'] ?? ''),
                    ];
                } else {
                    $map[$code] = [
                        'title'       => '',
                        'description' => '',
                    ];
                }
            }

            $cat['translations'] = $map;
            $normalized[] = $cat;
        }

        return $normalized;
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
}
