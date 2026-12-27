<?php

namespace Modules\Sales\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Sales\Services\{InventoryGateway, InvoicingGateway, FakeInventory, FakeInvoicing, PendingInventory, PendingInvoicing};

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/options.php', 'sales_options');
        // Invoicing và Inventory chưa có chức năng thật.
        // môi trường khác giữ "đang chờ", không bao giờ tự báo thành công.
        $fake = $this->app->environment('local', 'testing');
        $this->app->singleton(InvoicingGateway::class, $fake ? FakeInvoicing::class : PendingInvoicing::class);
        $this->app->singleton(InventoryGateway::class, $fake ? FakeInventory::class : PendingInventory::class);
    }

    public function boot(): void
    {
        // Scanner lõi không tự nạp view và migration của module nên phải khai báo ở đây.
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'sales');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}
