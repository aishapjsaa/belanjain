<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'status'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at'=>'datetime','password'=>'hashed'];
    }

    public function shops() { return $this->hasMany(Shop::class,'seller_id'); }
    public function courierProfile() { return $this->hasOne(CourierProfile::class); }
    public function deliveryShipments() { return $this->hasMany(Shipment::class,'courier_id'); }
}