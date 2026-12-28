<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

class SalesDeliveryLine extends Model
{
    protected $table = 'sales_delivery_lines';
    protected $guarded = ['id'];
    protected $casts = ['requested_quantity' => 'integer', 'dispatched_quantity' => 'integer'];
}
