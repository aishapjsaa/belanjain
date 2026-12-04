@extends('layouts.app')
@section('title','Checkout')
@section('content')
<div class="page-head">
    <div><div class="kicker">PESANAN SATU PASAR · MULTI-LAPAK</div><h1>Checkout.</h1><p class="lead">Periksa informasi pengiriman dan metode pembayaran sebelum membuat pesanan.</p></div>
</div>
<div class="two-panel">
    <form class="card stack" method="post" action="{{ route('checkout.store') }}">
        @csrf
        <div class="field"><label>Nama penerima</label><input name="recipient" value="{{ old('recipient', auth()->user()->name) }}" required></div>
        <div class="field"><label>Nomor HP</label><input name="phone" value="{{ old('phone', auth()->user()->phone) }}" required></div>
        <div class="field"><label>Alamat lengkap pengiriman</label><textarea name="address" required>{{ old('address') }}</textarea></div>
        <div class="field"><label>Metode pembayaran</label>
            <select name="payment_method" required>
                <option value="cod" @selected(old('payment_method') === 'cod')>COD — bayar saat diterima</option>
                <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                <option value="va" @selected(old('payment_method') === 'va')>Virtual Account / ATM</option>
            </select>
        </div>
        <div class="alert"><strong>Info pembayaran digital:</strong> fitur QRIS dan VA masih tahap pengujian integrasi. Kode yang ditampilkan tidak bisa menerima transfer uang sungguhan.</div>
        <button class="btn" type="submit">Buat Pesanan →</button>
    </form>
    <div class="card">
        <h3>{{ $cart->market->name }}</h3>
        @php($subtotal = 0)
        @foreach($cart->items as $line)
            @php($subtotal += $line->product->price * $line->quantity)
            <div class="row" style="padding:9px 0;border-bottom:1px solid #e9eee9">
                <span>{{ $line->product->name }} × {{ $line->quantity }}</span>
                <strong>Rp{{ number_format($line->product->price * $line->quantity,0,',','.') }}</strong>
            </div>
        @endforeach
        <div class="spacer"></div>
        <div class="row"><span>Subtotal semua produk</span><strong>Rp{{ number_format($subtotal,0,',','.') }}</strong></div>
        <div class="row"><span>Ongkir gabungan (1 kali)</span><strong>Rp7.000</strong></div>
        <hr>
        <div class="row"><strong>Total bayar termasuk ongkir</strong><div class="amount">Rp{{ number_format($subtotal+7000,0,',','.') }}</div></div>
    </div>
</div>
@endsection