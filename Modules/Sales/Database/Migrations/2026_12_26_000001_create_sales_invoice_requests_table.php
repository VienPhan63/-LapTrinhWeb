<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
    
        Schema::create('sales_orders', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('customer_name');
            $t->foreignId('salesperson_id')->constrained('users');
            $t->string('status', 20)->default('confirmed'); // confirmed | completed | cancelled
            $t->unsignedInteger('version')->default(1);     // chống hai người sửa đè nhau
            $t->timestamps();
        });
        Schema::create('sales_order_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('sales_orders');
            $t->string('product_name');
            $t->unsignedInteger('ordered_qty');
            $t->unsignedInteger('delivered_qty')->default(0);
            $t->unsignedInteger('cancelled_qty')->default(0);
            $t->unsignedBigInteger('unit_price'); // VND, số nguyên, chưa tính thuế
        });

        // MF-04
        Schema::create('sales_invoice_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('sales_orders');
            $t->uuid('request_key')->unique();   // tham chiếu gửi sang Invoicing, thử lại vẫn giữ nguyên
            $t->string('payload_hash', 64);
            $t->string('status', 20)->default('pending'); // pending | issued | failed | voided
            $t->string('invoice_number')->nullable();
            $t->string('payment_status', 10)->default('unpaid'); // unpaid | paid
            $t->string('error')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });
        Schema::create('sales_invoice_request_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_request_id')->constrained('sales_invoice_requests');
            $t->foreignId('order_line_id')->constrained('sales_order_lines');
            $t->unsignedInteger('qty');
        });

        Schema::create('sales_audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('sales_orders');
            $t->foreignId('user_id')->constrained('users');
            $t->string('action', 50);
            $t->json('detail');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['audits', 'invoice_request_lines', 'invoice_requests', 'order_lines', 'orders'] as $table) {
            Schema::dropIfExists('sales_'.$table);
        }
    }
};
