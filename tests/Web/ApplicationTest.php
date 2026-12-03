<?php

namespace Tests\Web;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    public function test_addresses_use_https_even_when_the_request_says_http(): void
    {
        config(['app.url' => 'https://integrando.test']);
        Route::get('/endereco', fn () => ['url' => url('/entrar'), 'current' => request()->fullUrl(), 'secure' => request()->isSecure()]);

        $this->get('http://integrando.test/endereco', ['X-Forwarded-Proto' => 'http'])
            ->assertExactJson([
                'url' => 'https://integrando.test/entrar',
                'current' => 'https://integrando.test/endereco',
                'secure' => true,
            ]);
    }

    public function test_dates_use_the_time_zone_of_sao_paulo(): void
    {
        $this->travelTo('2026-12-08T17:30:00Z');

        Route::get('/agora', fn () => now()->toIso8601String());

        $this->get('/agora')->assertContent('2026-12-08T14:30:00-03:00');
    }

    public function test_sessions_the_cache_and_the_queue_are_in_the_database(): void
    {
        $this->assertSame(
            ['database', 'database', 'database'],
            [config('session.driver'), config('cache.default'), config('queue.default')],
        );
    }

    public function test_every_validation_message_exists_in_portuguese(): void
    {
        $english = Arr::dot(require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php'));
        $portuguese = Arr::dot(require lang_path('pt_BR/validation.php'));

        $missing = array_diff(array_keys($english), array_keys($portuguese), ['custom.attribute-name.rule-name', 'attributes']);

        $this->assertSame([], array_values($missing));
    }

    #[TestWith([403])]
    #[TestWith([404])]
    #[TestWith([419])]
    #[TestWith([500])]
    public function test_errors_show_a_page_in_the_look_of_the_site(int $status): void
    {
        Route::middleware('web')->get('/erro', fn () => $status === 500 ? throw new RuntimeException('secret') : abort($status));

        $this->get('/erro')
            ->assertStatus($status)
            ->assertDontSee('secret')
            ->assertInertia(fn (Page $page) => $page->component('Error')->where('status', $status)->where('auth.user', null));
    }

    public function test_an_unknown_address_shows_the_error_page(): void
    {
        $this->get('/nao-existe')
            ->assertNotFound()
            ->assertInertia(fn (Page $page) => $page->component('Error')->where('status', 404));
    }

    public function test_search_engines_ignore_staging_only(): void
    {
        $this->get('/')->assertHeaderMissing('X-Robots-Tag');

        $this->app['env'] = 'staging';

        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
