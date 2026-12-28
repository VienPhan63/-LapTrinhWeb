<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

class SalesQuoteLine extends Model
{
    protected $table = 'sales_quote_lines';
    protected $guarded = ['id'];
    protected $casts = ['quantity' => 'integer', 'unit_price' => 'decimal:2', 'discount_bps' => 'integer'];
}
