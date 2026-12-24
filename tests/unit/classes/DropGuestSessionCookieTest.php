<?php

declare(strict_types=1);

namespace Initbiz\InitDry\Tests\Unit\Classes;

use Config;
use Session;
use PluginTestCase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Cookie;
use Initbiz\InitDry\Classes\DropGuestSessionCookie;

class DropGuestSessionCookieTest extends PluginTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Config::set('initbiz.initdry::drop_guest_cookie', true);
        Config::set('initbiz.initdry::guest_max_age', 600);
        Session::flush();
    }

    public function testGuestPageIsPublic(): void
    {
        $response = $this->handle(Request::create('/'));

        $this->assertEmpty($response->headers->getCookies());
        $this->assertStringContainsString('public', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('s-maxage=600', $response->headers->get('Cache-Control'));
    }

    public function testLeftAloneWhenDisabled(): void
    {
        Config::set('initbiz.initdry::drop_guest_cookie', false);

        $this->assertNotEmpty($this->handle(Request::create('/'))->headers->getCookies());
    }

    public function testVisitorWithSessionDataKeepsTheCookie(): void
    {
        Session::put('cart', [1]);
        $request = Request::create('/', 'GET', [], [Config::get('session.cookie') => 'abc']);

        $cookies = $this->handle($request)->headers->getCookies();

        $this->assertNotEmpty($cookies);
        $this->assertFalse($cookies[0]->isCleared());
    }

    public function testVisitorWithEmptySessionLosesTheCookieButStaysPrivate(): void
    {
        $request = Request::create('/', 'GET', [], [Config::get('session.cookie') => 'abc']);

        $response = $this->handle($request);
        $cookies = $response->headers->getCookies();

        $this->assertCount(1, $cookies);
        $this->assertTrue($cookies[0]->isCleared());
        $this->assertStringNotContainsString('public', (string) $response->headers->get('Cache-Control'));
    }

    public function testSessionWithDataKeepsItsCookie(): void
    {
        Session::put('cart', [1]);

        $this->assertNotEmpty($this->handle(Request::create('/'))->headers->getCookies());
    }

    public function testPageWithTheSessionTokenKeepsItsCookie(): void
    {
        Session::put('_token', 'token-in-a-form');

        $form = '<form><input name="_token" value="token-in-a-form"></form>';
        $response = $this->handle(Request::create('/'), $form);

        $this->assertNotEmpty($response->headers->getCookies());
    }

    public function testPostIsLeftAlone(): void
    {
        $response = $this->handle(Request::create('/', 'POST'));

        $this->assertNotEmpty($response->headers->getCookies());
    }

    public function testImageOfVisitorWithCookieKeepsIt(): void
    {
        $request = Request::create('/resize/photo.jpg', 'GET', [], [Config::get('session.cookie') => 'abc']);

        $cookies = $this->handle($request, 'jpeg', 'image/jpeg')->headers->getCookies();

        $this->assertNotEmpty($cookies);
        $this->assertFalse($cookies[0]->isCleared());
    }

    public function testAjaxOfVisitorWithCookieKeepsIt(): void
    {
        $cookies = [Config::get('session.cookie') => 'abc'];
        $request = Request::create('/', 'POST', [], $cookies, [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        $cookies = $this->handle($request)->headers->getCookies();

        $this->assertNotEmpty($cookies);
        $this->assertFalse($cookies[0]->isCleared());
    }

    public function testAjaxThatStoredNothingDropsTheCookieButStaysPrivate(): void
    {
        $request = Request::create('/', 'POST', [], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        $response = $this->handle($request);

        $this->assertEmpty($response->headers->getCookies());
        $this->assertStringNotContainsString('public', (string) $response->headers->get('Cache-Control'));
    }

    public function testAjaxThatFlashedAMessageKeepsItsCookie(): void
    {
        Session::put('_flash_oc', ['success' => ['Sent']]);

        $request = Request::create('/', 'POST', [], [], [], ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

        $this->assertNotEmpty($this->handle($request)->headers->getCookies());
    }

    public function testIgnoredSessionKeysAreConfigurable(): void
    {
        Config::set('initbiz.initdry::ignored_session_keys', ['_token', 'theme_preview']);
        Session::put('theme_preview', true);

        $this->assertEmpty($this->handle(Request::create('/'))->headers->getCookies());
    }

    protected function handle(Request $request, string $content = '<p>Page</p>', string $type = 'text/html'): Response
    {
        return (new DropGuestSessionCookie())->handle($request, function () use ($content, $type) {
            $response = new Response($content, 200, ['Content-Type' => $type . '; charset=UTF-8']);
            $response->headers->setCookie(new Cookie(Config::get('session.cookie'), 'new-session'));

            return $response;
        });
    }
}
