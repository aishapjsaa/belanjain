<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];
    protected $casts = [
        'paid_at'=>'datetime','shipped_at'=>'datetime',
        'delivered_at'=>'datetime','cancelled_at'=>'datetime',
    ];

    public function customer() { return $this->belongsTo(User::class,'user_id'); }
    public function market() { return $this->belongsTo(Market::class); }
    public function sellerOrders() { return $this->hasMany(SellerOrder::class); }
    public function payment() { return $this->hasOne(Payment::class); }
    public function shipment() { return $this->hasOne(Shipment::class); }
    public function complaints() { return $this->hasMany(Complaint::class); }

    public function getTrackingStepAttribute(): int
    {
        if ($this->status === 'cancelled') return -1;
        if ($this->status === 'delivered') return 7;
        if ($this->status === 'shipped') return 6;

        $shipmentStatus = $this->shipment?->status;
        if (in_array($shipmentStatus,['assigned','collecting','collected'],true)) return 5;
        if ($shipmentStatus === 'waiting_courier') return 4;

        $parts = $this->sellerOrders;
        if ($parts->isNotEmpty() && $parts->every(fn($part)=>in_array($part->status,['ready','completed'],true))) return 4;
        if ($parts->contains(fn($part)=>in_array($part->status,['preparing','ready','completed'],true))) return 3;
        if ($this->payment_method === 'cod') return 3;
        if ($this->payment?->status === 'paid_simulated') return 3;
        return 2;
    }

    public function getTrackingLabelAttribute(): string
    {
        if ($this->status === 'cancelled') return 'Dibatalkan';
        if ($this->status === 'delivered') return 'Selesai';
        if ($this->status === 'shipped') return 'Dalam pengiriman';
        return match($this->shipment?->status) {
            'waiting_courier' => 'Menunggu kurir tersedia',
            'assigned' => 'Kurir ditugaskan',
            'collecting' => 'Kurir mengambil barang dari lapak',
            'collected' => 'Barang terkumpul, siap dikirim',
            default => match($this->tracking_step) {
                2 => ($this->payment_method !== 'cod' && $this->payment?->status === 'pending') ? 'Menunggu pembayaran' : 'Menunggu diproses',
                3 => 'Sedang disiapkan',
                4 => 'Siap diambil kurir',
                default => 'Pesanan dibuat',
            }
        };
    }

    public function getCanCancelAttribute(): bool
    {
        return $this->status === 'pending'
            && in_array($this->shipment?->status,['pending',null],true)
            && $this->sellerOrders->isNotEmpty()
            && $this->sellerOrders->every(fn($part)=>$part->status === 'pending');
    }
}