<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceRequestLine extends Model
{
    protected $table = 'sales_invoice_request_lines';
    protected $guarded = []; // chỉ Service được ghi; không bao giờ truyền $request->all()
    public $timestamps = false;
}
