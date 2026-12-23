<?php

declare(strict_types=1);

namespace Initbiz\InitDry\Classes;

use Arr;
use Config;
use Closure;
use Session;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A GET page of a visitor without a session, that stored nothing in it, goes out without
 * the session cookie and public, so a CDN may cache it. The session starts with the
 * visitor's first AJAX request
 */
class DropGuestSessionCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!Config::get('initbiz.initdry::drop_guest_cookie') || $this->needsSession($request, $response)) {
            return $response;
        }

        $maxAge = Config::get('initbiz.initdry::guest_max_age');
        $response->headers->set('Cache-Control', 'public, max-age=0, s-maxage=' . $maxAge);
        $cookie = Config::get('session.cookie');
        $response->headers->removeCookie($cookie, Config::get('session.path'), Config::get('session.domain'));

        return $response;
    }

    protected function needsSession(Request $request, Response $response): bool
    {
        if (!$request->isMethod('GET') || $request->hasCookie(Config::get('session.cookie'))) {
            return true;
        }

        if (Arr::except(Session::all(), ['_token', '_previous', '_flash'])) {
            return true;
        }

        // a form posting the token would fail without the cookie
        $token = Session::token();

        return $token && str_contains((string) $response->getContent(), $token);
    }
}
