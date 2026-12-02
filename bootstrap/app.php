<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [
            \App\Http\Middleware\CheckInstalled::class,
        ]);
        $middleware->web(append: [
            \App\Http\Middleware\SetLocaleMiddleware::class,
        ]);
        $middleware->encryptCookies(except: [
            'propertykoi_locale',
        ]);
        $middleware->alias([
            'admin.access'   => \App\Http\Middleware\EnforceAdminAccess::class,
            'api.guide.auth' => \App\Http\Middleware\VerifyGuideApiKey::class,
            'api.auth'       => \App\Http\Middleware\VerifyGuideApiKey::class,
            'all.countries'  => \App\Http\Middleware\IncludeAllCountries::class,
            'url.locale'     => \App\Http\Middleware\ForceUrlLocale::class,
        ]);
        // Admin/API must see every country before {property} route model binding runs.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\IncludeAllCountries::class,
        );
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'property/*/track-whatsapp',
            'install/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
