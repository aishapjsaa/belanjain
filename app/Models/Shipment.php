<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $guarded = [];
    protected $hidden = ['delivery_code_encrypted'];
    protected $casts = ['assigned_at'=>'datetime','picked_up_at'=>'datetime'];

    public function order() { return $this->belongsTo(Order::class); }
    public function courier() { return $this->belongsTo(User::class,'courier_id'); }
}