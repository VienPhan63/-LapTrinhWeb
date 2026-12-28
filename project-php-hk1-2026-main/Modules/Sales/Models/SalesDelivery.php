<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesDelivery extends Model
{
    protected $table = 'sales_deliveries';
    protected $guarded = ['id'];
    protected $casts = ['dispatched_at' => 'datetime'];
    public function lines(): HasMany { return $this->hasMany(SalesDeliveryLine::class, 'delivery_id'); }
}
