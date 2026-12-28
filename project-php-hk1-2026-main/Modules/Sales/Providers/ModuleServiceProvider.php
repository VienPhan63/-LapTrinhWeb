<?php

namespace Modules\Sales\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Sales\Contracts\InventoryGateway;
use Modules\Sales\Services\UnavailableInventoryGateway;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InventoryGateway::class, UnavailableInventoryGateway::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'sales');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
