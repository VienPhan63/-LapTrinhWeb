<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MF-05
        Schema::create('sales_change_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('sales_orders');
            $t->uuid('request_key')->unique();
            $t->string('payload_hash', 64);
            $t->string('reason', 500);
            // pending_approval | rejected | releasing | applied | needs_reconciliation
            $t->string('status', 30)->default('pending_approval');
            $t->foreignId('requested_by')->constrained('users');
            $t->foreignId('decided_by')->nullable()->constrained('users');
            $t->string('decision_note', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('sales_change_request_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('change_request_id')->constrained('sales_change_requests');
            $t->foreignId('order_line_id')->constrained('sales_order_lines');
            $t->unsignedInteger('cancel_qty');
        });
        Schema::create('sales_order_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('sales_orders');
            $t->foreignId('change_request_id')->constrained('sales_change_requests');
            $t->unsignedInteger('version');
            $t->json('snapshot'); // đơn TRƯỚC khi đổi
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['order_revisions', 'change_request_lines', 'change_requests'] as $table) {
            Schema::dropIfExists('sales_'.$table);
        }
    }
};
