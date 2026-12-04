<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Market extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active'=>'boolean'];

    public function shops()
    {
        return $this->hasMany(Shop::class);
    }
}
