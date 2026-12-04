<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = ['is_archived'=>'boolean', 'stock'=>'integer', 'price'=>'decimal:2'];

    public function shop()
    {
        return $this->belongsTo(Shop::class);
    }
}
