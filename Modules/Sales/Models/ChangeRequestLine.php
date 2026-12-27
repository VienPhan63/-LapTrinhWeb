<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

class ChangeRequestLine extends Model
{
    protected $table = 'sales_change_request_lines';
    protected $guarded = []; // chỉ Service được ghi; không bao giờ truyền $request->all()
    public $timestamps = false;
}
