<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerOrder extends Model
{
    protected $guarded = [];
    protected $casts = ['picked_up_at'=>'datetime'];

    public function order() { return $this->belongsTo(Order::class); }
    public function shop() { return $this->belongsTo(Shop::class); }
    public function items() { return $this->hasMany(OrderItem::class); }
}