<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Modules\Support\Http\Middleware\ActiveMiddleware;
use Modules\Support\Http\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'active' => ActiveMiddleware::class,
            'admin' => RoleMiddleware::class.':admin,super_admin',
            'super_admin' => RoleMiddleware::class.':super_admin',
            'cashier' => RoleMiddleware::class.':cashier',
            'admin_cashier' => RoleMiddleware::class.':admin,super_admin,cashier',
        ]);

        $middleware->group('authenticated_user', [
            'auth',
            'active',
            'verified',
        ]);

        $middleware->group('admin_only', [
            'auth',
            'active',
            'verified',
            'role:admin,super_admin',
        ]);

        $middleware->group('super_admin_only', [
            'auth',
            'active',
            'verified',
            'role:super_admin',
        ]);

        $middleware->group('cashier_only', [
            'auth',
            'active',
            'verified',
            'role:cashier',
        ]);

        $middleware->group('admin_or_cashier', [
            'auth',
            'active',
            'verified',
            'role:admin,super_admin,cashier',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
