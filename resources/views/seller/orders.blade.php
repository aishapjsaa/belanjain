@extends('layouts.app')
@section('title','Pesanan Masuk')
@section('content')
<section class="editorial-header">
    <div><div class="kicker">LAPAK / {{ strtoupper($shop->name) }}</div><h1>Pesanan <em>masuk.</em></h1><p class="lead">Kelola setiap pesanan dari lapakmu. Buka detail untuk melihat produk, alamat, dan langkah persiapannya.</p></div>
    <div class="header-aside"><span class="big-count">{{ $sellerOrders->where('status','pending')->count() }}</span><span>menunggu<br>diproses</span></div>
</section>
<div class="stack orders-feed">
    @forelse($sellerOrders as $part)
        @php
            $locked = $part->order->payment_method !== 'cod' && $part->order->payment?->status !== 'paid_simulated';
            $badge = match($part->status){'pending'=>$locked?'Menunggu pembayaran':'Menunggu diproses','preparing'=>'Sedang disiapkan','ready'=>'Siap diambil kurir','completed'=>'Selesai','cancelled'=>'Dibatalkan',default=>$part->status};
        @endphp
        <article class="card seller-order-preview {{ $part->status==='pending' && !$locked && $part->order->status==='pending' ? 'needs-action':'' }}">
            <div class="seller-order-preview-left"><div class="kicker">PESANAN #BLJ-{{ str_pad($part->order->id,4,'0',STR_PAD_LEFT) }} / {{ $part->order->created_at->translatedFormat('d M Y H:i') }}</div><h3>{{ $part->order->recipient }}</h3>
            <p class="muted small">{{ $part->items->sum('quantity') }} item · {{ strtoupper($part->order->payment_method) }} · {{ $part->order->market->name ?? $shop->market->name }}</p>
            <strong class="preview-price">Rp{{ number_format($part->items->sum('subtotal'),0,',','.') }}</strong></div>
            <div class="seller-order-preview-right"><span class="pill {{ $part->status==='pending'?'warn':'' }}">{{ $badge }}</span>
            <a href="{{ route('seller.orders.show',$part) }}" class="btn">Lihat Detail <span aria-hidden="true">↗</span></a></div>
        </article>
    @empty
        <div class="card empty empty-editorial"><span class="empty-art">📦</span><h3>Belum ada pesanan masuk</h3><p>Pesanan dari pelanggan akan muncul di sini secara otomatis.</p></div>
    @endforelse
</div>
@endsection