<?php

use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Foundation\Application;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', health: '/up')
    ->withMiddleware(fn ($middleware) => $middleware->web(append: [EnsureActiveAccount::class]))
    ->withExceptions()
    ->create();
