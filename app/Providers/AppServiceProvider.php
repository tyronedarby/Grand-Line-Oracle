<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('administer', fn (User $user) => $user->role === User::ROLE_ADMINISTRATOR);
        Gate::define('moderate', fn (User $user) => in_array($user->role, ['moderator', User::ROLE_ADMINISTRATOR], true));
        RateLimiter::for('registration', fn (Request $r) => Limit::perHour(5)->by($r->ip()));
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(30)->by('ip:'.$r->ip()),
            Limit::perMinute(5)->by('id:'.$r->ip().':'.strtolower((string) $r->string('identity'))),
        ]);
    }
}
