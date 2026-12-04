<?php

namespace App\Services;

use App\Models\CourierProfile;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Satu pesanan, satu kurir tersedia pada pasar yang sama.
 * Tidak menggunakan GPS ataupun pemilihan manual Admin.
 */
class CourierAssignmentService
{
    public function assignIfReady(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId): bool {
            $order = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'pending') return false;

            $parts = $order->sellerOrders()->lockForUpdate()->get();
            if ($parts->isEmpty() || !$parts->every(fn($part)=>$part->status === 'ready')) return false;

            $payment = $order->payment;
            if ($order->payment_method !== 'cod' && $payment?->status !== 'paid_simulated') return false;

            $shipment = Shipment::where('order_id',$order->id)->lockForUpdate()->firstOrFail();
            if ($shipment->courier_id || !in_array($shipment->status,['pending','waiting_courier'],true)) return false;

            $profile = CourierProfile::query()
                ->where('market_id',$order->market_id)
                ->where('is_available',true)
                ->whereHas('user',fn($query)=>$query->where('role','kurir')->where('status','active'))
                ->orderBy('last_assigned_at')
                ->orderBy('id')
                ->lockForUpdate()->first();

            if (!$profile) {
                $shipment->update(['status'=>'waiting_courier']);
                return false;
            }

            // Periksa ulang agar satu kurir tidak memiliki dua tugas aktif.
            $busy = Shipment::where('courier_id',$profile->user_id)
                ->whereIn('status',['assigned','collecting','collected','shipped'])->exists();
            if ($busy) {
                $profile->update(['is_available'=>false]);
                $shipment->update(['status'=>'waiting_courier']);
                return false;
            }

            $profile->update(['is_available'=>false,'last_assigned_at'=>now()]);
            $shipment->update([
                'courier_id'=>$profile->user_id,
                'assigned_at'=>now(),
                'status'=>'assigned',
                'delivery_code_encrypted'=>Crypt::encryptString((string) random_int(100000,999999)),
            ]);
            return true;
        }, 3);
    }

    public function assignWaitingForMarket(int $marketId): void
    {
        $ids = Shipment::query()->whereIn('status',['pending','waiting_courier'])
            ->whereHas('order',fn($query)=>$query->where('market_id',$marketId)->where('status','pending'))
            ->orderBy('created_at')->limit(50)->pluck('order_id');
        foreach ($ids as $id) {
            $this->assignIfReady((int)$id);
        }
    }
}