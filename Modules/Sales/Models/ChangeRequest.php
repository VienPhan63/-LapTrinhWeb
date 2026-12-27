<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

class ChangeRequest extends Model
{
    protected $table = 'sales_change_requests';
    protected $guarded = []; // chỉ Service được ghi; không bao giờ truyền $request->all()

    public function lines() { return $this->hasMany(ChangeRequestLine::class); }
    public function order() { return $this->belongsTo(SalesOrder::class, "order_id"); }
}
