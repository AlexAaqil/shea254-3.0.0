<?php

namespace Modules\Payment\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Sales\Models\Sale;

class Payment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'response_description' => 'array',
    ];

    public function order()
    {
        return $this->belongsTo(Sale::class, 'order_id');
    }
}
