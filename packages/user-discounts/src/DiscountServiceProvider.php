<?php

namespace Taskb\UserDiscounts;

use Illuminate\Support\ServiceProvider;
use Taskb\UserDiscounts\Services\DiscountManager;

class DiscountServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/discounts.php', 'user-discounts');

        $this->app->singleton(DiscountManager::class, function ($app) {
            return new DiscountManager($app);
        });

        $this->app->alias(DiscountManager::class, 'user-discounts.manager');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'user-discounts');

        $this->publishes([
            __DIR__.'/../config/discounts.php' => config_path('user-discounts.php'),
        ], 'user-discounts-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations/user-discounts'),
        ], 'user-discounts-migrations');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/user-discounts'),
        ], 'user-discounts-views');
    }
}
