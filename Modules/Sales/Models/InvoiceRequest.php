<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceRequest extends Model
{
    protected $table = 'sales_invoice_requests';
    protected $guarded = []; // chỉ Service được ghi; không bao giờ truyền $request->all()

    public function lines() { return $this->hasMany(InvoiceRequestLine::class); }
    public function order() { return $this->belongsTo(SalesOrder::class, "order_id"); }
}
