<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title','Belanjain') — Belanjain</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/belanjain.css') }}?v=20261203-KURIR-KATEGORI-EXCEL-3">
    <script defer src="{{ asset('js/belanjain.js') }}?v=20261203-KURIR-KATEGORI-EXCEL-3"></script>
</head>
@php $role = auth()->user()?->role; @endphp
<body data-belanjain-theme="PROTOTYPE-FINAL-4" class="{{ $role === 'penjual' ? 'seller-mode' : ($role === 'admin' ? 'admin-mode' : ($role === 'kurir' ? 'courier-mode' : 'customer-mode')) }}">
<div class="market-ticker">Dari pasar tradisional, untuk rumah yang lebih segar</div>
<header class="navbar">
    <a class="brand" href="{{ route('markets.index') }}">belanjain</a>
    <nav class="links" aria-label="Navigasi utama">
        @auth
            @if($role === 'pelanggan')
                @php
                    $cartCount = (int) \Illuminate\Support\Facades\DB::table('cart_items')
                        ->join('carts', 'cart_items.cart_id', '=', 'carts.id')
                        ->where('carts.user_id',auth()->id())->sum('cart_items.quantity');
                @endphp
                <a class="{{ request()->routeIs('markets.*','products.*')?'active':'' }}" href="{{ route('markets.index') }}">Pilih Pasar</a>
                <a class="{{ request()->routeIs('cart.*')?'active':'' }}" href="{{ route('cart.index') }}">Keranjang <span class="nav-count">{{ $cartCount }}</span></a>
                <a class="{{ request()->routeIs('orders.*')?'active':'' }}" href="{{ route('orders.index') }}">Pesanan & Riwayat</a>
                <a class="{{ request()->routeIs('complaints.*')?'active':'' }}" href="{{ route('complaints.index') }}">Komplain Saya</a>
            @elseif($role === 'penjual')
                <a class="{{ request()->routeIs('seller.dashboard')?'active':'' }}" href="{{ route('seller.dashboard') }}">Dashboard</a>
                <a class="{{ request()->routeIs('seller.products','seller.product.*')?'active':'' }}" href="{{ route('seller.products') }}">Produk</a>
                <a class="{{ request()->routeIs('seller.orders*')?'active':'' }}" href="{{ route('seller.orders') }}">Pesanan</a>
                <a href="{{ route('seller.report') }}">Laporan</a>
                <a href="{{ route('seller.complaints') }}">Komplain</a>
            @elseif($role === 'kurir')
                <a class="{{ request()->routeIs('courier.dashboard','courier.show')?'active':'' }}" href="{{ route('courier.dashboard') }}">Tugas Pengiriman</a>
                <a class="{{ request()->routeIs('courier.history')?'active':'' }}" href="{{ route('courier.history') }}">Riwayat Kurir</a>
                <a class="{{ request()->routeIs('courier.earnings')?'active':'' }}" href="{{ route('courier.earnings') }}">Penghasilan</a>
            @elseif($role === 'admin')
                <a class="{{ request()->routeIs('admin.dashboard')?'active':'' }}" href="{{ route('admin.dashboard') }}">Dashboard</a>
                <a href="{{ route('admin.markets') }}">Pasar</a>
                <a href="{{ route('admin.sellers') }}">Pedagang & Lapak</a>
                <a href="{{ route('admin.couriers') }}">Kurir</a>
                <a href="{{ route('admin.orders') }}">Transaksi</a>
                <a href="{{ route('admin.complaints') }}">Komplain</a>
            @endif
            <span class="user-label"><span class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</span>{{ auth()->user()->name }}</span>
            <form action="{{ route('logout') }}" method="post" class="inline-form">@csrf<button type="submit" class="btn small secondary">Keluar</button></form>
        @else
            <a href="{{ route('markets.index') }}">Pilih Pasar</a>
            <a href="{{ route('login') }}">Masuk</a>
            <a href="{{ route('register') }}" class="btn small">Daftar</a>
        @endauth
    </nav>
</header>
<main class="wrap {{ in_array($role,['penjual','admin','kurir'],true) ? 'wrap-workspace' : '' }}">
    @if(in_array($role,['penjual','admin','kurir'],true))
        <div class="workbench">
            <aside class="app-sidebar" aria-label="Menu {{ $role === 'penjual' ? 'Penjual' : ($role === 'kurir' ? 'Kurir' : 'Admin') }}">
                <div class="sidebar-eyebrow">MENU {{ strtoupper($role) }}</div>
                @if($role === 'penjual')
                    <a class="{{ request()->routeIs('seller.dashboard')?'is-active':'' }}" href="{{ route('seller.dashboard') }}"><span>▦</span> Dashboard</a>
                    <a class="{{ request()->routeIs('seller.products','seller.product.*')?'is-active':'' }}" href="{{ route('seller.products') }}"><span>❋</span> Produk & Stok</a>
                    <a class="{{ request()->routeIs('seller.orders*')?'is-active':'' }}" href="{{ route('seller.orders') }}"><span>◫</span> Pesanan Masuk</a>
                    <a class="{{ request()->routeIs('seller.report')?'is-active':'' }}" href="{{ route('seller.report') }}"><span>↗</span> Laporan Penjualan</a>
                    <a class="{{ request()->routeIs('seller.complaints')?'is-active':'' }}" href="{{ route('seller.complaints') }}"><span>✧</span> Komplain Pelanggan</a>
                @elseif($role === 'kurir')
                    <a class="{{ request()->routeIs('courier.dashboard','courier.show')?'is-active':'' }}" href="{{ route('courier.dashboard') }}"><span>▦</span> Tugas Pengiriman</a>
                    <a class="{{ request()->routeIs('courier.history')?'is-active':'' }}" href="{{ route('courier.history') }}"><span>◷</span> Riwayat Kurir</a>
                    <a class="{{ request()->routeIs('courier.earnings')?'is-active':'' }}" href="{{ route('courier.earnings') }}"><span>↗</span> Penghasilan</a>
                @else
                    <a class="{{ request()->routeIs('admin.dashboard')?'is-active':'' }}" href="{{ route('admin.dashboard') }}"><span>▦</span> Dashboard</a>
                    <a class="{{ request()->routeIs('admin.markets')?'is-active':'' }}" href="{{ route('admin.markets') }}"><span>⌘</span> Pasar</a>
                    <a class="{{ request()->routeIs('admin.sellers')?'is-active':'' }}" href="{{ route('admin.sellers') }}"><span>✳</span> Pedagang & Lapak</a>
                    <a class="{{ request()->routeIs('admin.orders')?'is-active':'' }}" href="{{ route('admin.orders') }}"><span>◫</span> Monitoring Transaksi</a>
                    <a class="{{ request()->routeIs('admin.couriers')?'is-active':'' }}" href="{{ route('admin.couriers') }}"><span>◉</span> Kelola Kurir</a>
                    <a class="{{ request()->routeIs('admin.complaints')?'is-active':'' }}" href="{{ route('admin.complaints') }}"><span>✧</span> Komplain & Refund</a>
                @endif
                <div class="sidebar-bottom"><div class="sidebar-bottom-icon">✳</div><strong>Dari pasar, untuk rumah.</strong><span>Platform pedagang pasar tradisional</span></div>
            </aside>
            <div class="app-main">
    @endif
    @if(session('success'))
        <div class="alert flash-message" role="status" aria-live="polite"><span>{{ session('success') }}</span><button type="button" class="flash-close" data-dismiss-flash aria-label="Tutup">×</button></div>
    @endif
    @if($errors->any())
        <div class="alert error" role="alert"><strong>Periksa kembali:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @yield('content')
    @if(in_array($role,['penjual','admin','kurir'],true))
            </div>
        </div>
    @endif
</main>
<footer class="footer"><span>© Belanjain — Belanja bahan pasar tradisional dengan lebih mudah.</span><span>Pembayaran QRIS/VA masih pengujian, belum menerima uang sungguhan.</span></footer>
</body>
</html>