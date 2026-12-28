<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrder extends Model
{
    protected $table = 'sales_orders';
    protected $guarded = ['id'];
    protected $casts = ['confirmed_at' => 'datetime', 'total_amount' => 'decimal:2'];

    public function lines(): HasMany { return $this->hasMany(SalesOrderLine::class, 'order_id'); }
    public function deliveries(): HasMany { return $this->hasMany(SalesDelivery::class, 'order_id'); }
    public function quote() { return $this->belongsTo(SalesQuote::class, 'quote_id'); }
}
