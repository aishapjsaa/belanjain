<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        $cart=Cart::with('items.product.shop.market')->where('user_id',auth()->id())->first();
        return view('cart.index',compact('cart'));
    }

    public function add(Request $request, Product $product)
    {
        $data=$request->validate(['quantity'=>'required|integer|min:1|max:99']);
        $market=$product->shop->market;
        if($product->is_archived || $product->stock<$data['quantity'] || !$product->shop->is_active || $product->shop->seller->status!=='active' || !$market->is_active)
            return back()->withErrors(['cart'=>'Produk tidak tersedia atau stok tidak cukup.']);
        $cart=Cart::firstOrCreate(['user_id'=>auth()->id()],['market_id'=>$market->id]);
        if($cart->market_id!==$market->id)
            return back()->withErrors(['cart'=>'Keranjang hanya boleh berisi satu pasar. Kosongkan keranjang sebelum pindah pasar.']);
        $line=CartItem::firstOrNew(['cart_id'=>$cart->id,'product_id'=>$product->id]);
        $line->quantity=($line->exists?$line->quantity:0)+$data['quantity'];
        if($line->quantity>$product->stock) return back()->withErrors(['cart'=>'Stok tidak mencukupi.']);
        $line->save();
        return back()->with('success','Produk dimasukkan ke keranjang. Kamu bisa lanjut memilih produk.');
    }

    public function update(Request $request, CartItem $item)
    {
        abort_unless($item->cart->user_id===auth()->id(),403);
        $data=$request->validate(['quantity'=>'required|integer|min:1|max:99']);
        if($data['quantity']>$item->product->stock) return back()->withErrors(['cart'=>'Stok tidak cukup.']);
        $item->update($data);
        return back();
    }

    public function remove(CartItem $item)
    {
        abort_unless($item->cart->user_id===auth()->id(),403);
        $item->delete();
        return back()->with('success','Produk dihapus dari keranjang.');
    }

    public function clear()
    {
        $cart=Cart::where('user_id',auth()->id())->first();
        if($cart) $cart->delete();
        return redirect()->route('markets.index')->with('success','Keranjang dikosongkan.');
    }
}