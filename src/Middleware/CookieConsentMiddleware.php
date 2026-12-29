<?php

namespace LaveroAdmin\Admin\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use LaveroAdmin\Admin\CookieConsent\CookieConsent;
use LaveroAdmin\Admin\CookieConsent\CookieConsentSetting;

/**
 * Automatically inject Cookie Consent scripts and banner into public HTML responses.
 */
class CookieConsentMiddleware
{
    /**
     * Cookie Consent manager instance.
     *
     * @var CookieConsent
     */
    protected CookieConsent $cookieConsent;

    /**
     * Create a new middleware instance.
     *
     * @param CookieConsent $cookieConsent Cookie Consent manager.
     */
    public function __construct(CookieConsent $cookieConsent)
    {
        $this->cookieConsent = $cookieConsent;
    }

    /**
     * Handle an incoming request.
     *
     * @param Request $request Current HTTP request.
     * @param Closure $next    Next middleware handler.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $this->cookieConsent->reset();

        try {
            $response = $next($request);

            if (!$this->shouldInject($request, $response)) {
                return $response;
            }

            $content = $response->getContent();
            if (!is_string($content) || stripos($content, '</body>') === false) {
                return $response;
            }

            $updated = $this->cookieConsent->injectIntoHtml($content, $request);
            if ($updated !== $content) {
                $response->setContent($updated);
            }

            return $response;
        } finally {
            $this->cookieConsent->reset();
        }
    }

    /**
     * Determine whether Cookie Consent markup should be injected into the response.
     *
     * @param Request $request  Current HTTP request.
     * @param mixed   $response Produced HTTP response.
     *
     * @return bool
     */
    protected function shouldInject(Request $request, $response): bool
    {
        if (!$response instanceof Response) {
            return false;
        }

        if ($response->getStatusCode() !== 200) {
            return false;
        }

        if ($request->ajax() || $request->pjax() || $request->expectsJson()) {
            return false;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        if ($contentType !== '' && !str_contains($contentType, 'text/html')) {
            return false;
        }

        if (!$this->cookieConsent->isEnabled()) {
            return false;
        }

        if (!CookieConsentSetting::getBool('auto_inject', true)) {
            return false;
        }

        return $this->cookieConsent->shouldDisplay($request);
    }
}
