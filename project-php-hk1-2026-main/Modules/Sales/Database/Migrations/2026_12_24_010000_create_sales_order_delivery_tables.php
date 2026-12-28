<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sales_quotes', function (Blueprint $table) {
            $table->id(); $table->string('quote_number', 60)->unique();
            $table->string('customer_ref', 100); $table->string('customer_name', 190);
            $table->unsignedInteger('version'); $table->string('status', 30)->default('draft');
            $table->timestamp('accepted_at')->nullable(); $table->date('valid_until');
            $table->string('delivery_terms')->nullable(); $table->string('payment_terms')->nullable();
            $table->string('credit_check_status', 30)->default('not_required');
            $table->timestamps(); $table->unique(['quote_number', 'version']);
        });
        Schema::create('sales_quote_lines', function (Blueprint $table) {
            $table->id(); $table->foreignId('quote_id')->constrained('sales_quotes')->cascadeOnDelete();
            $table->unsignedInteger('line_no'); $table->string('sku', 60); $table->string('product_name', 190);
            $table->unsignedInteger('quantity'); $table->decimal('unit_price', 15, 2);
            $table->unsignedInteger('discount_bps')->default(0); $table->timestamps();
            $table->unique(['quote_id', 'line_no']);
        });
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id(); $table->string('order_number', 60)->unique();
            $table->foreignId('quote_id')->constrained('sales_quotes'); $table->unsignedInteger('quote_version');
            $table->string('idempotency_key', 100)->unique(); $table->string('customer_ref', 100);
            $table->string('customer_name', 190); $table->string('status', 35)->default('pending_inventory');
            $table->decimal('total_amount', 15, 2)->default(0); $table->text('inventory_message')->nullable();
            $table->timestamp('confirmed_at')->nullable(); $table->timestamps();
            $table->unique(['quote_id', 'quote_version']);
        });
        Schema::create('sales_order_lines', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('quote_line_id')->constrained('sales_quote_lines');
            $table->string('sku', 60); $table->string('product_name', 190);
            $table->unsignedInteger('ordered_quantity'); $table->unsignedInteger('reserved_quantity')->default(0);
            $table->unsignedInteger('shortage_quantity')->default(0); $table->unsignedInteger('delivered_quantity')->default(0);
            $table->decimal('unit_price', 15, 2); $table->unsignedInteger('discount_bps')->default(0); $table->timestamps();
            $table->unique(['order_id', 'quote_line_id']);
        });
        Schema::create('sales_deliveries', function (Blueprint $table) {
            $table->id(); $table->string('delivery_number', 60)->unique();
            $table->foreignId('order_id')->constrained('sales_orders');
            $table->string('idempotency_key', 100)->unique(); $table->string('status', 35)->default('pending_inventory');
            $table->text('inventory_message')->nullable(); $table->timestamp('dispatched_at')->nullable(); $table->timestamps();
        });
        Schema::create('sales_delivery_lines', function (Blueprint $table) {
            $table->id(); $table->foreignId('delivery_id')->constrained('sales_deliveries')->cascadeOnDelete();
            $table->foreignId('order_line_id')->constrained('sales_order_lines');
            $table->string('sku', 60); $table->unsignedInteger('requested_quantity');
            $table->unsignedInteger('dispatched_quantity')->default(0); $table->timestamps();
            $table->unique(['delivery_id', 'order_line_id']);
        });
        Schema::create('sales_order_audits', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60); $table->string('from_status', 35)->nullable();
            $table->string('to_status', 35)->nullable(); $table->json('details')->nullable(); $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_order_audits'); Schema::dropIfExists('sales_delivery_lines');
        Schema::dropIfExists('sales_deliveries'); Schema::dropIfExists('sales_order_lines');
        Schema::dropIfExists('sales_orders'); Schema::dropIfExists('sales_quote_lines'); Schema::dropIfExists('sales_quotes');
    }
};
