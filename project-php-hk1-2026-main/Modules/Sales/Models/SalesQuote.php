<?php

namespace Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesQuote extends Model
{
    protected $table = 'sales_quotes';
    protected $guarded = ['id'];
    protected $casts = ['accepted_at' => 'datetime', 'valid_until' => 'date'];

    public function lines(): HasMany { return $this->hasMany(SalesQuoteLine::class, 'quote_id'); }
    public function order(): HasMany { return $this->hasMany(SalesOrder::class, 'quote_id'); }
}
