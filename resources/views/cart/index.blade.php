@extends('layouts.app')
@section('title','Keranjang Belanja')
@section('content')
<div class="page-head"><div><div class="kicker">BELANJA DARI SATU PASAR</div><h1>Keranjang Belanja.</h1><p class="lead">Satu keranjang dapat berisi produk dari beberapa lapak dalam satu pasar.</p></div></div>
@if(!$cart || !$cart->items->count())<div class="card empty">Keranjang masih kosong. <a href="{{ route('markets.index') }}">Pilih pasar dan produk dahulu →</a></div>
@else
<div class="two-panel"><div class="card"><h3>{{ $cart->market->name }}</h3><div class="table-wrap"><table class="table"><thead><tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th>Aksi</th></tr></thead><tbody>
@php($total=0)
@foreach($cart->items as $item)
@php($line=$item->product->price*$item->quantity)
@php($total+=$line)
<tr><td><strong>{{ $item->product->name }}</strong><div class="small muted">{{ $item->product->shop->name }}</div></td><td>Rp{{ number_format($item->product->price,0,',','.') }}</td><td><form class="button-row" action="{{ route('cart.update',$item) }}" method="post">@csrf @method('PATCH')<input type="number" style="width:64px" min="1" max="{{ $item->product->stock }}" name="quantity" value="{{ $item->quantity }}"><button class="btn small secondary">Ubah</button></form></td><td>Rp{{ number_format($line,0,',','.') }}</td><td><form method="post" action="{{ route('cart.remove',$item) }}">@csrf @method('DELETE')<button class="btn small danger">Hapus</button></form></td></tr>
@endforeach
</tbody></table></div></div><div class="card"><div class="kicker">RINGKASAN</div><h3>Subtotal produk</h3><div class="amount">Rp{{ number_format($total,0,',','.') }}</div><p class="lead">Ongkos kirim gabungan Rp7.000, dihitung satu kali saat checkout.</p><a class="btn block" href="{{ route('checkout.form') }}">Lanjut Checkout →</a><div class="spacer"></div><form method="post" action="{{ route('cart.clear') }}">@csrf @method('DELETE')<button class="btn secondary block">Kosongkan Keranjang</button></form></div></div>
@endif
@endsection
