<?php

namespace Modules\Product\Models;

use Illuminate\Database\Eloquent\Model;

class ProductMeasurement extends Model
{
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class, 'measurement_id');
    }
}
