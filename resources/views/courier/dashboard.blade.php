@extends('layouts.app')
@section('title', 'Dashboard Kurir')
@section('content')
@php
    $activeTasks = $tasks->filter(fn ($task) => in_array($task->status, ['assigned', 'collecting', 'collected', 'shipped'], true));
    $recentCompleted = $tasks->where('status', 'delivered')->take(3);
@endphp
<section class="dashboard-welcome seller-welcome">
    <div>
        <div class="kicker">KURIR PASAR · {{ strtoupper($profile->market->name) }}</div>
        <h1>Halo, <em>{{ auth()->user()->name }}.</em></h1>
        <p>Satu pengiriman, satu kurir. Ambil barang dari seluruh lapak sebelum mengantar ke pelanggan.</p>
        <div class="button-row">
            <a href="{{ route('courier.history') }}" class="btn secondary">Riwayat Pengiriman ↗</a>
            <a href="{{ route('courier.earnings') }}" class="btn secondary">Lihat Penghasilan ↗</a>
        </div>
    </div>
    <div class="welcome-visual">
        <img src="{{ asset('images/pasar-hero-prototype.jpg') }}" alt="Pasar tradisional">
        <div class="welcome-visual-caption">Satu kurir, <em>banyak lapak.</em></div>
    </div>
</section>
<div class="bl-courier-stats">
    <div class="card bl-courier-metric"><div class="kicker">TUGAS AKTIF</div><strong>{{ $activeTasks->count() }}</strong><small>Perlu diambil atau dikirim</small></div>
    <div class="card bl-courier-metric"><div class="kicker">STATUS KURIR</div><strong class="bl-metric-word">{{ $profile->is_available ? 'Tersedia' : ($activeTasks->isNotEmpty() ? 'Bertugas' : 'Istirahat') }}</strong><small>Penugasan otomatis sesuai ketersediaan</small></div>
    <div class="card bl-courier-metric"><div class="kicker">PENGIRIMAN SELESAI</div><strong>{{ $tasks->where('status', 'delivered')->count() }}</strong><small>Yang tercantum dalam daftar tugas terbaru</small></div>
</div>
<section class="card bl-courier-status-card">
    <div>
        <div class="kicker">KETERSEDIAAN UNTUK TUGAS BARU</div>
        <h2>{{ $profile->is_available ? 'Siap menerima pesanan' : ($activeTasks->isNotEmpty() ? 'Sedang menjalankan pengiriman' : 'Belum tersedia') }}</h2>
        <p class="muted small">Jika kurir sedang menjalankan tugas, ketersediaan otomatis nonaktif. Setelah pengiriman selesai, kamu bisa menerima tugas baru lagi.</p>
    </div>
    @if($activeTasks->isEmpty())
        <form action="{{ route('courier.availability') }}" method="post">
            @csrf
            <input type="hidden" name="is_available" value="{{ $profile->is_available ? 0 : 1 }}">
            <button class="btn secondary" type="submit">{{ $profile->is_available ? 'Istirahat / Nonaktif' : 'Aktifkan Ketersediaan' }}</button>
        </form>
    @else
        <span class="pill warn">Sedang bertugas</span>
    @endif
</section>
<section class="section">
    <div class="bl-heading-line"><div><span class="kicker">PESANAN BERJALAN</span><h2>Tugas pengiriman aktif</h2></div><span class="pill">{{ $activeTasks->count() }} tugas aktif</span></div>
    <div class="stack">
        @forelse($activeTasks as $shipment)
            <article class="card bl-courier-task">
                <div class="bl-courier-task-main">
                    <span class="kicker">PESANAN #BLJ-{{ str_pad($shipment->order->id,4,'0',STR_PAD_LEFT) }}</span>
                    <h3>{{ $shipment->order->recipient }}</h3>
                    <p class="muted small">{{ $shipment->order->market->name }} · {{ $shipment->order->sellerOrders->count() }} lapak</p>
                    <p class="small">{{ $shipment->order->address }}</p>
                </div>
                <div class="bl-courier-task-actions">
                    <span class="pill warn">{{ match($shipment->status){'assigned'=>'Ditugaskan','collecting'=>'Sedang ambil barang','collected'=>'Siap dikirim','shipped'=>'Dalam pengiriman', default=>'Diproses'} }}</span>
                    <a class="btn" href="{{ route('courier.show',$shipment) }}">Lihat Tugas ↗</a>
                </div>
            </article>
        @empty
            <div class="card bl-courier-empty"><div class="bl-courier-empty-icon">✓</div><div><h3>Belum ada tugas aktif</h3><p class="muted small">Ketika semua lapak sudah siap, Laravel akan menugaskan kurir yang tersedia secara otomatis.</p></div></div>
        @endforelse
    </div>
</section>
@if($recentCompleted->isNotEmpty())
<section class="section">
    <div class="bl-heading-line"><div><span class="kicker">PENGIRIMAN BERHASIL</span><h2>Pesanan selesai terbaru</h2></div><a class="btn secondary small" href="{{ route('courier.history') }}">Semua riwayat ↗</a></div>
    <div class="stack">
        @foreach($recentCompleted as $shipment)
            <article class="card bl-courier-task">
                <div class="bl-courier-task-main"><span class="kicker">#BLJ-{{ str_pad($shipment->order->id,4,'0',STR_PAD_LEFT) }}</span><h3>{{ $shipment->order->recipient }}</h3><p class="muted small">{{ $shipment->order->market->name }} · {{ $shipment->order->delivered_at?->translatedFormat('d M Y, H:i') }}</p></div>
                <div class="bl-courier-task-actions"><span class="pill">Selesai ✓</span><a href="{{ route('courier.show',$shipment) }}" class="btn secondary">Lihat Detail Pesanan ↗</a></div>
            </article>
        @endforeach
    </div>
</section>
@endif
@endsection