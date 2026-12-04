<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourierProfile extends Model
{
    protected $guarded = [];
    protected $casts = ['is_available'=>'boolean','last_assigned_at'=>'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function market() { return $this->belongsTo(Market::class); }
}
