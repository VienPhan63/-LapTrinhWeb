<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

class SalesOrderLine extends Model
{
    protected $table = 'sales_order_lines';
    protected $guarded = ['id'];
    protected $casts = ['ordered_quantity' => 'integer', 'reserved_quantity' => 'integer', 'shortage_quantity' => 'integer', 'delivered_quantity' => 'integer', 'unit_price' => 'decimal:2'];
}
