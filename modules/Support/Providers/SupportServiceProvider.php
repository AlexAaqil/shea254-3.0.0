<?php

namespace Modules\Support\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Modules\Blog\Providers\BlogServiceProvider;
use Modules\ContactMessage\Providers\ContactMessageServiceProvider;
use Modules\Delivery\Providers\DeliveryServiceProvider;
use Modules\Payment\Providers\PaymentServiceProvider;
use Modules\Product\Providers\ProductServiceProvider;
use Modules\Sales\Providers\SalesServiceProvider;
use Modules\Support\Http\Middleware\RoleMiddleware;
use Modules\User\Providers\UserServiceProvider;

class SupportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(UserServiceProvider::class);
        $this->app->register(BlogServiceProvider::class);
        $this->app->register(ContactMessageServiceProvider::class);
        $this->app->register(DeliveryServiceProvider::class);
        $this->app->register(PaymentServiceProvider::class);
        $this->app->register(ProductServiceProvider::class);
        $this->app->register(SalesServiceProvider::class);
    }

    public function boot(Router $router): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');

        // Register 'role' middleware alias globally
        $router->aliasMiddleware('role', RoleMiddleware::class);
    }
}
