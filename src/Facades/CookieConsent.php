<?php

namespace LaveroAdmin\Admin\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * Facade for LaveroAdmin built-in Cookie Consent manager.
 *
 * @method static string cookieName()
 * @method static array defaultStates()
 * @method static bool isEnabled()
 * @method static bool isStylesEnabled()
 * @method static bool shouldDisplay(\Illuminate\Http\Request|null $request = null)
 * @method static array parse(\Illuminate\Http\Request|null $request = null)
 * @method static bool hasDecided(\Illuminate\Http\Request|null $request = null)
 * @method static bool allows(string $category, \Illuminate\Http\Request|null $request = null)
 * @method static bool allowsAnalytics(\Illuminate\Http\Request|null $request = null)
 * @method static bool allowsAdvertising(\Illuminate\Http\Request|null $request = null)
 * @method static array getProviders(string|null $category = null)
 * @method static array getCategories(bool $includeInactive = false)
 * @method static string renderHead(\Illuminate\Http\Request|null $request = null)
 * @method static string renderBody(\Illuminate\Http\Request|null $request = null)
 * @method static string renderBanner(\Illuminate\Http\Request|null $request = null)
 * @method static string renderTrigger(string|null $label = null, array $attributes = [])
 * @method static string injectIntoHtml(string $html, \Illuminate\Http\Request $request)
 * @method static void registerCategory(string $key, array $definition)
 * @method static void registerProvider(string $category, string $key, array $provider)
 * @method static void reset()
 *
 * @see \LaveroAdmin\Admin\CookieConsent\CookieConsent
 */
class CookieConsent extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'lavero.cookie_consent';
    }
}
