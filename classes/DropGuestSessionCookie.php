<?php

declare(strict_types=1);

namespace Initbiz\InitDry\Classes;

use Arr;
use Config;
use Closure;
use Session;
use BackendAuth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel sends the session cookie with every response, so a CDN caches nothing. This leaves it
 * out while the session isn't used: a visitor without one doesn't get it, and a visitor whose
 * session got empty loses it on their next page
 */
class DropGuestSessionCookie
{
    /**
     * Leaves the session cookie out of the response when the session isn't used
     *
     * @param Request $request
     * @param Closure $next the rest of the middleware stack
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!Config::get('initbiz.initdry::drop_guest_cookie')) {
            return $response;
        }

        if ($this->usesSession($request, $response)) {
            return $response;
        }

        $this->dropSessionCookie($request, $response);

        return $response;
    }

    /**
     * Whether the visitor needs the session: something is saved in it, the page has a form
     * or a form was sent
     *
     * @param Request $request
     * @param Response $response
     * @return bool
     */
    protected function usesSession(Request $request, Response $response): bool
    {
        if ($this->hasSessionData()) {
            return true;
        }

        if ($this->hasForm($response)) {
            return true;
        }

        return $this->isFormPost($request);
    }

    /**
     * Doesn't send a guest the new session's cookie, or clears the cookie of a visitor whose
     * session got empty
     *
     * @param Request $request
     * @param Response $response
     * @return void
     */
    protected function dropSessionCookie(Request $request, Response $response): void
    {
        if ($this->isGuest($request)) {
            $this->serveGuest($request, $response);
        } elseif (!$request->ajax() && $this->isHtml($response)) {
            // a page, not AJAX or a file (a resized image): those come from a page that may hold a form
            $this->clearBrowserCookie($response);
        }
    }

    /**
     * Whether the session holds anything besides the keys in `ignored_session_keys`
     *
     * @return bool
     */
    protected function hasSessionData(): bool
    {
        return (bool) Arr::except(Session::all(), Config::get('initbiz.initdry::ignored_session_keys'));
    }

    /**
     * Whether the page has a form posting the session's token, which would fail without the cookie
     *
     * @param Response $response
     * @return bool
     */
    protected function hasForm(Response $response): bool
    {
        $token = Session::token();

        return $token && str_contains((string) $response->getContent(), $token);
    }

    /**
     * Whether a form was sent without AJAX
     *
     * @param Request $request
     * @return bool
     */
    protected function isFormPost(Request $request): bool
    {
        return !$request->isMethod('GET') && !$request->ajax();
    }

    /**
     * Whether the visitor came without the session cookie
     *
     * @param Request $request
     * @return bool
     */
    protected function isGuest(Request $request): bool
    {
        return !$request->hasCookie(Config::get('session.cookie'));
    }

    /**
     * Doesn't send the new session's cookie, and lets a CDN cache the page (not AJAX)
     *
     * @param Request $request
     * @param Response $response
     * @return void
     */
    protected function serveGuest(Request $request, Response $response): void
    {
        $response->headers->removeCookie(
            Config::get('session.cookie'),
            Config::get('session.path'),
            Config::get('session.domain')
        );

        if ($this->isCacheable($request, $response)) {
            $maxAge = Config::get('initbiz.initdry::guest_max_age');
            $response->headers->set('Cache-Control', 'public, max-age=0, s-maxage=' . $maxAge);
        }
    }

    /**
     * Whether a CDN may cache the response: not AJAX, not an error or a redirect, not marked `no-store`,
     * not seen by a backend user (remembered ones come without the session cookie)
     *
     * @param Request $request
     * @param Response $response
     * @return bool
     */
    protected function isCacheable(Request $request, Response $response): bool
    {
        return !$request->ajax()
            && $response->getStatusCode() === 200
            && !$response->headers->hasCacheControlDirective('no-store')
            && !BackendAuth::check();
    }

    /**
     * Whether the response is an HTML page
     *
     * @param Response $response
     * @return bool
     */
    protected function isHtml(Response $response): bool
    {
        return str_starts_with((string) $response->headers->get('Content-Type'), 'text/html');
    }

    /**
     * Clears the browser's cookie. The response stays private: it may show what the session held (a flash)
     *
     * @param Response $response
     * @return void
     */
    protected function clearBrowserCookie(Response $response): void
    {
        $response->headers->clearCookie(
            Config::get('session.cookie'),
            Config::get('session.path'),
            Config::get('session.domain')
        );
    }
}
