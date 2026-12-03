<?php

namespace Tests\Support;

use App\Http\Middleware\RefuseSuspended;
use App\Models\User;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Facade;
use Illuminate\Testing\TestResponse;

/**
 * Separate browsers, each with its own cookies. A normal test request shares the session with the
 * request before it, so it can't show what happens to a person on another computer.
 */
trait Browsers
{
    /** @var array<string, array<string, string>> */
    private array $cookiesOf = [];

    protected function inBrowser(string $browser, string $method, string $address, array $data = []): TestResponse
    {
        foreach (['session', 'session.store', 'auth', 'auth.driver', StartSession::class, RefuseSuspended::class] as $instance) {
            $this->app->forgetInstance($instance);
        }

        Facade::clearResolvedInstances();

        $response = $this->call($method, $address, $data, $this->cookiesOf[$browser] ?? []);

        foreach ($response->headers->getCookies() as $cookie) {
            $this->cookiesOf[$browser][$cookie->getName()] = $cookie->getValue();
        }

        return $response;
    }

    protected function logInWith(string $browser, User $user, string $password = 'senha1234'): void
    {
        $this->inBrowser($browser, 'POST', '/entrar', ['email' => $user->email, 'password' => $password])
            ->assertSessionHasNoErrors();
        $this->inBrowser($browser, 'GET', '/meus-dados')->assertOk();
    }

    protected function assertLoggedOut(string $browser): void
    {
        $this->inBrowser($browser, 'GET', '/meus-dados')->assertRedirect('/entrar');
        $this->assertFalse(Auth::check());
    }
}
