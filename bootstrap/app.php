<?php

use App\Http\Middleware\AuthUser;
use App\Http\Middleware\GuestUser;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use App\Exceptions\ApiHandlerException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Auth\Access\AuthorizationException;
use Throwable;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        // ---------------------
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            SetLocale::class,
        ]);
        $middleware->validateCsrfTokens(except: [
        'stripe/webhook', 
    ]);
        $middleware->alias([
            'admin' => AuthUser::class,
            'guest' => GuestUser::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($e instanceof AuthorizationException && ($request->is('api/*') || $request->expectsJson())) {
                return api_error('Forbidden', 403);
            }

            return (new ApiHandlerException)($e, $request);
        });
    })->create();
