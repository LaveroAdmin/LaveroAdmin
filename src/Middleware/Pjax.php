<?php

namespace LaveroAdmin\Admin\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use LaveroAdmin\Admin\Facades\Admin;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

class Pjax
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     *
     * @return Response
     */
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if (!$request->pjax() || $response->isRedirection() || Admin::guard()->guest()) {
            return $response;
        }

        if ($response instanceof \Illuminate\Http\JsonResponse || str_contains($response->headers->get('Content-Type', ''), 'application/json')) {
            return $response;
        }

        if (!$response->isSuccessful()) {
            return $this->handleErrorResponse($response);
        }

        try {
            $this->filterResponse($response, $request->header('X-PJAX-CONTAINER'))
                ->setUriHeader($response, $request);
        }
        catch (\Exception $exception) {
        }

        return $response;
    }

    /**
     * Send a response through this middleware.
     *
     * @param Response $response
     */
    public static function respond(Response $response)
    {
        $next = function () use ($response) {
            return $response;
        };

        $handled = (new static())->handle(Request::capture(), $next);

        throw new \Illuminate\Http\Exceptions\HttpResponseException($handled);
    }

    /**
     * Handle Response with exceptions.
     *
     * @param Response $response
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    protected function handleErrorResponse(Response $response)
    {
        $exception = $response->exception ?? null;

        if (!$exception) {
            return $response;
        }

        $error = new MessageBag([
            'type'    => get_class($exception),
            'message' => $exception->getMessage(),
            'file'    => $exception->getFile(),
            'line'    => $exception->getLine(),
        ]);

        return back()->withInput()->withErrors($error, 'exception');
    }

    /**
     * Prepare the PJAX-specific response content.
     *
     * @param Response $response
     * @param string   $container
     *
     * @return $this
     */
    protected function filterResponse(Response $response, $container)
    {
        $input = $response->getContent();

        $title = $this->makeFromBetween($input, '<title>', '</title>');
        $title = !empty($title) ? '<title>' . $title . '</title>' : '';

        $content = $this->makeFromBetween($input, '<!--start-pjax-container-->', '<!--end-pjax-container-->');
        $content = $this->decodeUtf8HtmlEntities($content);

        /*
        if (empty($content)) {
            // try dom-crwawler
            // this is much slower though
            $crawler = new Crawler($input);
            $title = $this->makeTitle($crawler);
            $content = $this->fetchContents($crawler, $container);
        }
        */

        if (empty($content)) {
            abort(422);
        }

        $response->setContent(
            $title . $content
        );

        return $this;
    }

    /**
     * Prepare an HTML title tag.
     *
     * @param Crawler $crawler
     *
     * @return string
     */
    protected function makeTitle($crawler)
    {
        $pageTitle = $crawler->filter('head > title')->html();

        return "<title>{$pageTitle}</title>";
    }

    /**
     * Extract substring between the first occurrence of $start and the first subsequent occurrence of $end.
     *
     * @param string $input
     * @param string $start
     * @param string $end
     *
     * @return string
     */
    protected function makeFromBetween($input, $start, $end)
    {
        $startPos = strpos($input, $start);
        if ($startPos === false) {
            return '';
        }

        $contentStart = $startPos + strlen($start);
        $endPos = strpos($input, $end, $contentStart);
        if ($endPos === false) {
            return '';
        }

        return substr($input, $contentStart, $endPos - $contentStart);
    }

    /**
     * Fetch the PJAX-specific HTML from the response.
     *
     * @param Crawler $crawler
     * @param string  $container
     *
     * @return string
     */
    protected function fetchContents($crawler, $container)
    {
        $content = $crawler->filter($container);

        if (!$content->count()) {
            abort(422);
        }

        return $this->decodeUtf8HtmlEntities($content->html());
    }

    /**
     * Decode numeric HTML entities to UTF-8 characters.
     *
     * Script and style blocks are left untouched. Their source is executed or
     * parsed literally, and decoding an entity such as &#39; inside a script
     * turns valid JavaScript into a syntax error after a pjax navigation.
     *
     * @param string $html
     *
     * @return string
     */
    protected function decodeUtf8HtmlEntities($html)
    {
        $decoded = preg_replace_callback(
            '/(<(script|style)\b[^>]*>.*?<\/\2\s*>)|(&#([0-9]+);)/is',
            function (array $match) {
                if ($match[1] !== '') {
                    return $match[1];
                }

                $codePoint = (int) ($match[4] ?? 0);
                // Preserve ASCII entities (e.g. &#039;, &#34;, &#60;, &#62;) to avoid attribute breakout XSS.
                if ($codePoint < 128 || $codePoint > 0x10FFFF) {
                    return $match[3];
                }

                $char = mb_chr($codePoint, 'UTF-8');

                return $char !== false ? $char : $match[3];
            },
            $html
        );

        return is_string($decoded) ? $decoded : $html;
    }

    /**
     * Set the PJAX-URL header to the current uri.
     *
     * @param Response $response
     * @param Request  $request
     */
    protected function setUriHeader(Response $response, Request $request)
    {
        $response->header(
            'X-PJAX-URL',
            $request->getRequestUri()
        );
    }
}
