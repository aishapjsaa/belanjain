<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::with('payment','market','sellerOrders','shipment')
            ->where('user_id', auth()->id())->latest()->get();
        return view('orders.index', compact('orders'));
    }

    public function show(Order $order)
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);
        $order->load('payment','shipment','market','sellerOrders.shop','sellerOrders.items.complaint');
        return view('orders.show', compact('order'));
    }

    public function cancel(Order $order)
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $sellerOrders = $order->sellerOrders()->lockForUpdate()->get();
            abort_unless($order->status === 'pending'
                && $sellerOrders->isNotEmpty()
                && $sellerOrders->every(fn ($part) => $part->status === 'pending'),
                403, 'Pesanan sudah mulai disiapkan atau dikirim.');

            foreach ($sellerOrders as $sellerOrder) {
                foreach ($sellerOrder->items as $line) {
                    Product::whereKey($line->product_id)->increment('stock', $line->quantity);
                }
                $sellerOrder->update(['status' => 'cancelled']);
            }
            $order->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $payment = $order->payment;
            if ($payment) {
                $payment->update(['status' => $payment->status === 'paid_simulated'
                    ? 'refunded_simulated' : 'cancelled']);
            }
            $order->shipment?->update(['status' => 'cancelled']);
        });
        return redirect()->route('orders.index')
            ->with('success', 'Pesanan dibatalkan. Status pembayaran telah diperbarui.');
    }

    /** Selesaikan hanya pengiriman lama, dibuat sebelum fitur kurir otomatis. */
    public function confirmLegacyReceived(Request $request,Order $order)
    {
        abort_unless((int)$order->user_id===(int)auth()->id(),403);
        $request->validate([
            'received'=>['required','accepted'],
            'cod_paid'=>[$order->payment_method==='cod'?'required':'nullable','accepted'],
        ]);
        DB::transaction(function() use($order) {
            $order=Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $shipment=$order->shipment()->lockForUpdate()->firstOrFail();
            abort_unless($order->status==='shipped' && $shipment->status==='shipped'
                && $shipment->courier_id===null,403,'Pesanan sudah memakai sistem kurir atau belum dikirim.');
            $order->update(['status'=>'delivered','delivered_at'=>now()]);
            $shipment->update(['status'=>'delivered']);
            $order->sellerOrders()->update(['status'=>'completed']);
            if ($order->payment_method==='cod') $order->payment()->update(['status'=>'paid_cod','paid_at'=>now()]);
        },3);
        return redirect()->route('orders.show',$order)->with('success','Pesanan lama telah dikonfirmasi selesai.');
    }
}