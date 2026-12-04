<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SellerInvitation extends Model
{
    protected $guarded = [];

    protected $casts = ['expires_at'=>'datetime', 'used_at'=>'datetime'];

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}
