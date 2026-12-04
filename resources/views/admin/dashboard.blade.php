@extends('layouts.app')
@section('title','Dashboard Admin')
@section('content')
<section class="dashboard-welcome admin-welcome">
    <div><div class="kicker">ADMIN CENTER / BELANJAIN</div><h1>Menjaga pasar, <em>setiap hari.</em></h1>
        <p>Kelola pedagang dan pasar, pantau seluruh transaksi, dan tangani komplain yang memerlukan keputusan.</p>
        <div class="button-row"><a href="{{ route('admin.sellers') }}" class="btn">+ Daftarkan Pedagang</a><a href="{{ route('admin.orders') }}" class="btn white">Pantau Transaksi</a><a href="{{ route('admin.couriers') }}" class="btn white">Kelola Kurir</a></div>
    </div>
    <div class="welcome-visual"><img src="{{ asset('images/pasar-hero-prototype.jpg') }}" alt="Suasana pasar tradisional"><div class="welcome-visual-caption">Pasar aktif. <em>Pelanggan terlayani.</em></div></div>
</section>
@if($waitingAdmin>0 || $pendingSellers>0)
    <div class="dashboard-alert"><span class="alert-dot"></span><div><strong>Perlu pemeriksaan Admin</strong><p>{{ $waitingAdmin }} komplain menunggu keputusan · {{ $pendingSellers }} pedagang menunggu aktivasi.</p></div><a href="{{ route('admin.complaints') }}">Periksa komplain ↗</a></div>
@endif
<div class="dashboard-metrics grid four">
    <a class="metric-card" href="{{ route('admin.orders') }}"><span class="metric-symbol">◫</span><span class="kicker">TRANSAKSI</span><strong>{{ $orders }}</strong><span>Seluruh pesanan ↗</span></a>
    <a class="metric-card" href="{{ route('admin.complaints') }}"><span class="metric-symbol">✧</span><span class="kicker">BUTUH KEPUTUSAN</span><strong>{{ $waitingAdmin }}</strong><span>{{ $openComplaints }} komplain terbuka ↗</span></a>
    <a class="metric-card" href="{{ route('admin.sellers') }}"><span class="metric-symbol">✳</span><span class="kicker">PEDAGANG PENDING</span><strong>{{ $pendingSellers }}</strong><span>{{ $shops }} lapak terdaftar ↗</span></a>
    <a class="metric-card" href="{{ route('admin.markets') }}"><span class="metric-symbol">❋</span><span class="kicker">PASAR TERDAFTAR</span><strong>{{ $markets }}</strong><span>Kelola pasar ↗</span></a>
</div>
<div class="grid two section dashboard-activity-grid">
    <section class="card editorial-list-card"><div class="row"><div><div class="kicker">PANTAU PESANAN</div><h2>Transaksi terbaru</h2></div><a href="{{ route('admin.orders') }}" class="text-action">Semua transaksi ↗</a></div>
        @forelse($recentOrders as $order)
            <div class="activity-row order-activity-row"><div><strong>#BLJ-{{ $order->id }} · {{ $order->customer->name }}</strong><p>{{ $order->market->name }} · Rp{{ number_format($order->total,0,',','.') }}</p></div><span class="pill {{ $order->status==='cancelled'?'red':'warn' }}">{{ $order->tracking_label }}</span></div>
        @empty<div class="empty mini-empty">Belum ada transaksi.</div>@endforelse
    </section>
    <section class="card editorial-list-card"><div class="row"><div><div class="kicker">PERLU PENANGANAN</div><h2>Komplain terbaru</h2></div><a href="{{ route('admin.complaints') }}" class="text-action">Semua komplain ↗</a></div>
        @forelse($recentComplaints as $complaint)
            <div class="activity-row order-activity-row"><div><strong>{{ $complaint->orderItem->product_name }}</strong><p>{{ $complaint->shop->name }} · Rp{{ number_format($complaint->refund->requested_amount,0,',','.') }}</p></div><a class="btn small secondary" href="{{ route('complaints.show',$complaint) }}">{{ $complaint->status==='waiting_admin'?'Putuskan':'Lihat' }} ↗</a></div>
        @empty<div class="empty mini-empty">Belum ada komplain.</div>@endforelse
    </section>
</div>
<div class="dashboard-bottom-link"><span>{{ $preparingOrders }} bagian pesanan sedang disiapkan oleh penjual.</span><a href="{{ route('admin.orders') }}">Monitoring semua transaksi ↗</a></div>
@endsection