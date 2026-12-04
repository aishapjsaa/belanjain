@extends('layouts.app')
@section('title','Dashboard Penjual')
@section('content')
<section class="dashboard-welcome seller-welcome">
    <div><div class="kicker">DASHBOARD / {{ strtoupper($shop->market->name) }}</div>
        <h1>Halo, <em>{{ auth()->user()->name }}!</em> <span aria-hidden="true">✳</span></h1>
        <p>Lapak {{ $shop->name }}. Pesanan, persiapan produk, dan komplain ada di satu tempat.</p>
        <div class="button-row"><a href="{{ route('seller.orders') }}" class="btn">Kelola Pesanan ↗</a><a href="{{ route('seller.products') }}" class="btn white">Atur Produk</a></div>
    </div>
    <div class="welcome-visual"><img src="{{ asset('images/pasar-hero-prototype.jpg') }}" alt="Suasana pedagang di pasar tradisional"><div class="welcome-visual-caption">Dari lapakmu, <em>untuk banyak rumah.</em></div></div>
</section>
@if($pending>0 || $newComplaints>0)
    <div class="dashboard-alert"><span class="alert-dot"></span><div><strong>Ada aktivitas yang membutuhkan perhatianmu.</strong><p>{{ $pending }} pesanan menunggu diproses · {{ $newComplaints }} komplain perlu tanggapan.</p></div><a href="{{ route('seller.orders') }}">Periksa sekarang ↗</a></div>
@endif
<div class="dashboard-metrics grid stats">
    <a href="{{ route('seller.orders') }}" class="metric-card"><span class="metric-symbol">◫</span><span class="kicker">PESANAN MENUNGGU</span><strong>{{ $pending }}</strong><span>Perlu diproses di lapakmu ↗</span></a>
    <a href="{{ route('seller.complaints') }}" class="metric-card"><span class="metric-symbol">✧</span><span class="kicker">KOMPLAIN BARU</span><strong>{{ $newComplaints }}</strong><span>{{ $openComplaints }} komplain masih terbuka ↗</span></a>
    <a href="{{ route('seller.products') }}" class="metric-card"><span class="metric-symbol">❋</span><span class="kicker">PRODUK AKTIF</span><strong>{{ $products }}</strong><span>Kelola harga dan stok ↗</span></a>
</div>
<div class="grid two section dashboard-activity-grid">
    <section class="card editorial-list-card">
        <div class="row"><div><div class="kicker">AKTIVITAS TERBARU</div><h2>Pesanan masuk</h2></div><a href="{{ route('seller.orders') }}" class="text-action">Lihat semua ↗</a></div>
        @forelse($recentOrders as $part)
            <div class="activity-row order-activity-row"><div><strong>#BLJ-{{ $part->order->id }} · {{ $part->order->recipient }}</strong><p>{{ $part->items->sum('quantity') }} item · {{ $part->order->created_at->translatedFormat('d M H:i') }}</p>
            <span class="pill {{ $part->status==='pending'?'warn':'' }}">{{ match($part->status){'pending'=>'Menunggu diproses','preparing'=>'Disiapkan','ready'=>'Siap diambil kurir','completed'=>'Selesai',default=>$part->status} }}</span></div>
            <a href="{{ route('seller.orders.show',$part) }}" class="btn small secondary">Detail ↗</a></div>
        @empty<div class="empty mini-empty">Belum ada pesanan.</div>@endforelse
    </section>
    <section class="card editorial-list-card"><div class="row"><div><div class="kicker">LAYANAN PELANGGAN</div><h2>Komplain terbaru</h2></div><a href="{{ route('seller.complaints') }}" class="text-action">Lihat semua ↗</a></div>
        @forelse($recentComplaints as $complaint)
            <div class="activity-row order-activity-row"><div><strong>{{ $complaint->orderItem->product_name }}</strong><p>Pesanan #BLJ-{{ $complaint->order_id }} · {{ $complaint->reason }}</p></div><a href="{{ route('complaints.show',$complaint) }}" class="btn small secondary">{{ $complaint->status === 'waiting_seller' ? 'Tanggapi' : 'Detail' }} ↗</a></div>
        @empty<div class="empty mini-empty">Belum ada komplain. Semoga pelanggan puas dengan hasil belanjanya.</div>@endforelse
    </section>
</div>
<div class="dashboard-bottom-link"><span>Butuh ringkasan penjualan mingguan atau bulanan?</span><a href="{{ route('seller.report') }}">Buka Laporan Penjualan ↗</a></div>
@endsection