<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

// SAL-MF-05: bản đơn trước khi đổi
class OrderRevision extends Model
{
    protected $table = 'sales_order_revisions';
    // TODO: fillable, quan hệ
}
