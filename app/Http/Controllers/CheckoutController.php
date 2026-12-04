<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SellerOrder;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function form()
    {
        $cart=Cart::with('market','items.product.shop')->where('user_id',auth()->id())->first();
        if(!$cart || !$cart->items->count()) return redirect()->route('cart.index')->withErrors(['cart'=>'Keranjang masih kosong.']);
        return view('checkout.form',compact('cart'));
    }

    public function store(Request $request)
    {
        $data=$request->validate([
            'recipient'=>'required|string|max:120','phone'=>'required|string|max:25',
            'address'=>'required|string|max:1000','payment_method'=>'required|in:cod,qris,va',
        ]);
        $order=DB::transaction(function() use($data) {
            $cart=Cart::with('items')->where('user_id',auth()->id())->lockForUpdate()->first();
            if(!$cart || !$cart->items->count()) throw ValidationException::withMessages(['cart'=>'Keranjang kosong.']);
            $lines=$cart->items->sortBy('product_id');
            $products=[]; $subtotal=0;
            foreach($lines as $line){
                $p=Product::with('shop.market','shop.seller')->whereKey($line->product_id)->lockForUpdate()->first();
                if(!$p || $p->is_archived || $p->stock<$line->quantity || !$p->shop->is_active || $p->shop->seller->status!=='active' || !$p->shop->market->is_active || $p->shop->market_id!==$cart->market_id)
                    throw ValidationException::withMessages(['cart'=>'Stok, lapak, atau pasar berubah. Periksa kembali keranjang.']);
                $products[]=['product'=>$p,'quantity'=>$line->quantity];
                $subtotal += round($p->price*$line->quantity,2);
            }
            // Ongkir satu kali untuk satu pesanan, meskipun produk berasal dari banyak lapak.
            $shipping=7000;
            $order=Order::create(array_merge($data,[
                'user_id'=>auth()->id(),'market_id'=>$cart->market_id,
                'subtotal'=>$subtotal,'shipping_cost'=>$shipping,'total'=>$subtotal+$shipping,
                'status'=>'pending',
            ]));
            $sellerOrders=[];
            foreach($products as $entry){
                $p=$entry['product']; $qty=$entry['quantity'];
                if(!isset($sellerOrders[$p->shop_id])){
                    $sellerOrders[$p->shop_id]=SellerOrder::create(['order_id'=>$order->id,'shop_id'=>$p->shop_id,'status'=>'pending']);
                }
                $sellerOrders[$p->shop_id]->items()->create([
                    'product_id'=>$p->id,'product_name'=>$p->name,'unit'=>$p->unit,
                    'quantity'=>$qty,'unit_price'=>$p->price,'subtotal'=>round($p->price*$qty,2)
                ]);
                $p->decrement('stock',$qty);
            }
            Payment::create(['order_id'=>$order->id,'method'=>$data['payment_method'],
                'status'=>$data['payment_method']==='cod'?'cod_pending':'pending',
                'reference'=>'SIM-'.$order->id.'-'.strtoupper($data['payment_method'])]);
            Shipment::create(['order_id'=>$order->id,'status'=>'pending']);
            $cart->delete();
            return $order;
        });
        return redirect()->route('orders.show',$order)->with('success','Pesanan berhasil dibuat.');
    }

    public function simulatePayment(Order $order)
    {
        abort_unless($order->user_id===auth()->id(),403);
        DB::transaction(function() use($order){
            $order=Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless($order->status==='pending' && $order->payment_method!=='cod',403);
            $payment=Payment::where('order_id',$order->id)->lockForUpdate()->firstOrFail();
            abort_unless($payment->status==='pending',403);
            $payment->update(['status'=>'paid_simulated','paid_at'=>now()]);
            $order->update(['paid_at'=>now()]);
        });
        return redirect()->route('orders.show',$order)->with('success','Status pembayaran uji coba berhasil dicatat. Kamu dapat memantau perkembangan pesanan.');
    }
}