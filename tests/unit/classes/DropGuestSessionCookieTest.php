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

    public function testVisitorWithSessionIsLeftAlone(): void
    {
        $request = Request::create('/', 'GET', [], [Config::get('session.cookie') => 'abc']);

        $this->assertNotEmpty($this->handle($request)->headers->getCookies());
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

    protected function handle(Request $request, string $content = '<p>Page</p>'): Response
    {
        return (new DropGuestSessionCookie())->handle($request, function () use ($content) {
            $response = new Response($content, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
            $response->headers->setCookie(new Cookie(Config::get('session.cookie'), 'new-session'));

            return $response;
        });
    }
}
