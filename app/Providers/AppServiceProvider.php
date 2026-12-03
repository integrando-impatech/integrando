<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Date::use(CarbonImmutable::class);

        // Every write lists its fields, so no request can fill a field by itself.
        Model::unguard();
        Model::shouldBeStrict(! $this->app->isProduction());

        // Commands such as migrate:fresh delete every table of the database, the old site's included.
        DB::prohibitDestructiveCommands(! $this->app->environment('local', 'testing'));

        TrustProxies::at(config('integrando.trusted_proxies'));

        if ($this->app->environment('staging')) {
            Mail::alwaysTo(config('integrando.staging_mailbox') ?? config('mail.from.address'));
        }
    }
}
