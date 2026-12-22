<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureRequestWithinScope;
use App\Http\Middleware\EnsureUserHasPermission;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SetLocale::class]);
        $middleware->alias([
            'active' => EnsureActiveUser::class,
            'permission' => EnsureUserHasPermission::class,
            'scope' => EnsureRequestWithinScope::class,
            'password.changed' => EnsurePasswordChanged::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Browser navigation always gets HTML. JSON is rendered for the API and for
        // the inline "+ New" dialogs, which fetch() the store routes with
        // Accept: application/json and show validation errors in place.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->wantsJson(),
        );
    })->create();

// Windows drive-letter paths in APP_*_CACHE / VIEW_COMPILED_PATH are absolute too (local training capture);
// Laravel only recognises paths starting with a slash. No effect on Linux production.
if (PHP_OS_FAMILY === 'Windows') {
    foreach (range('A', 'Z') as $drive) {
        $app->addAbsoluteCachePathPrefix($drive.':');
    }
}

return $app;
