@extends('layouts.app')
@section('title','Pesanan & Riwayat')
@section('content')
<section class="editorial-header order-index-header">
    <div>
        <div class="kicker">BELANJAIN / AKTIVITAS BELANJA</div>
        <h1>Pesanan <em>& riwayat.</em></h1>
        <p class="lead">Setiap pesanan punya cerita. Pantau pengirimanmu, atau buka kembali detail belanja yang sudah selesai.</p>
    </div>
    <div class="header-aside"><span class="big-count">{{ $orders->count() }}</span><span>total pesanan<br>tercatat</span></div>
</section>
<div class="row section-titlebar"><h2>Aktivitas pesanan</h2><a href="{{ route('complaints.index') }}" class="text-action">Riwayat komplain <span aria-hidden="true">↗</span></a></div>
<div class="stack orders-feed">
    @forelse($orders as $order)
        @php
            $completed = in_array($order->status, ['delivered','cancelled'], true);
            $label = $order->status === 'cancelled' ? 'Dibatalkan' : ($completed ? 'Selesai' : $order->tracking_label);
        @endphp
        <article class="card order-feed-card {{ $completed ? 'is-completed' : '' }}">
            <div class="order-feed-id">
                <div class="kicker">PESANAN #BLJ-{{ str_pad($order->id,4,'0',STR_PAD_LEFT) }}</div>
                <p class="small muted">{{ $order->created_at->translatedFormat('d F Y · H:i') }}</p>
            </div>
            <div class="order-feed-main">
                <div class="order-feed-icon">{{ $completed ? '✓' : '✳' }}</div>
                <div>
                    <h3>{{ $order->market->name }}</h3>
                    <p class="muted small">{{ strtoupper($order->payment_method) }} · {{ $order->sellerOrders->count() }} lapak · Total termasuk ongkir</p>
                </div>
            </div>
            <div class="order-feed-side">
                <span class="pill {{ $order->status === 'cancelled' ? 'red' : ($completed ? '' : 'warn') }}">{{ $label }}</span>
                <strong class="product-price">Rp{{ number_format($order->total,0,',','.') }}</strong>
                <a href="{{ route('orders.show',$order) }}" class="btn {{ $completed ? 'secondary' : '' }}">{{ $completed ? 'Lihat Detail' : 'Lacak Pesanan' }} <span aria-hidden="true">↗</span></a>
            </div>
        </article>
    @empty
        <div class="card empty empty-editorial"><span class="empty-art">🧺</span><h3>Belum ada riwayat belanja</h3><p>Pasar terdekat sudah siap untuk kamu jelajahi.</p><a class="btn" href="{{ route('markets.index') }}">Mulai belanja ↗</a></div>
    @endforelse
</div>
@endsection
