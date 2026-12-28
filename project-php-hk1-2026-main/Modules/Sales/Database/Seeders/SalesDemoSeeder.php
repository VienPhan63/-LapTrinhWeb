<?php

namespace Modules\Sales\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Sales\Models\SalesQuote;

/** Demo-only accepted quote for local UI testing. Never run on production data. */
class SalesDemoSeeder extends Seeder
{
    public function run(): void
    {
        $quote = SalesQuote::updateOrCreate(['quote_number' => 'QT-DEMO-001'], [
            'customer_ref' => 'CUS-DEMO-001', 'customer_name' => 'Khách hàng demo',
            'version' => 1, 'status' => 'accepted', 'accepted_at' => now(),
            'valid_until' => today()->addDays(14), 'delivery_terms' => 'Giao tại địa chỉ khách hàng',
            'payment_terms' => 'Thanh toán trong 15 ngày', 'credit_check_status' => 'not_required',
        ]);
        if ($quote->order()->exists()) return; // Do not alter a quote already converted to an order.
        $quote->lines()->delete();
        $quote->lines()->createMany([
            ['line_no' => 1, 'sku' => 'DEMO-SKU-01', 'product_name' => 'Sản phẩm demo A', 'quantity' => 6, 'unit_price' => 100000, 'discount_bps' => 0],
            ['line_no' => 2, 'sku' => 'DEMO-SKU-02', 'product_name' => 'Sản phẩm demo B', 'quantity' => 3, 'unit_price' => 250000, 'discount_bps' => 500],
        ]);
    }
}
