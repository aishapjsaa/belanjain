@extends('layouts.app')
@section('title', 'Riwayat Pengiriman Kurir')
@section('content')
<section class="bl-hero bl-hero-report">
    <div><span class="bl-eyebrow">KURIR · ARSIP PENGIRIMAN</span><h1>Jejak <em>pengantaran.</em></h1><p>Semua pesanan yang telah kamu antarkan dan dikonfirmasi selesai, tersimpan di sini.</p></div>
    <div class="bl-hero-art">✓<span>Satu perjalanan,<br>banyak belanjaan.</span></div>
</section>
<div class="bl-heading-line"><div><span class="kicker">PENGIRIMAN SELESAI</span><h2>Riwayat pesanan</h2></div><a class="btn secondary" href="{{ route('courier.dashboard') }}">← Tugas aktif</a></div>
<div class="stack">
    @forelse($shipments as $shipment)
        @php $order = $shipment->order; @endphp
        <article class="card bl-courier-task">
            <div class="bl-courier-task-main">
                <span class="kicker">#BLJ-{{ str_pad($order->id,4,'0',STR_PAD_LEFT) }} · {{ $order->delivered_at?->translatedFormat('d M Y, H:i') }}</span>
                <h3>{{ $order->recipient }}</h3>
                <p class="muted small">{{ $order->market->name }} · {{ $order->sellerOrders->count() }} lapak · {{ $order->address }}</p>
                <strong class="bl-courier-price">Ongkir Rp{{ number_format((float)$order->shipping_cost,0,',','.') }}</strong>
            </div>
            <div class="bl-courier-task-actions"><span class="pill">Pesanan selesai</span><a class="btn secondary" href="{{ route('courier.show',$shipment) }}">Lihat Detail Pesanan ↗</a></div>
        </article>
    @empty
        <div class="card bl-courier-empty"><div class="bl-courier-empty-icon">✓</div><div><h3>Belum ada riwayat pengiriman</h3><p class="muted small">Pesanan akan muncul di sini setelah kurir menyelesaikan pengantaran dan kode penerimaan berhasil diverifikasi.</p></div></div>
    @endforelse
</div>
@if($shipments->hasPages())
    <nav class="bl-pagination" aria-label="Halaman riwayat kurir">
        @if($shipments->previousPageUrl())<a href="{{ $shipments->previousPageUrl() }}">← Sebelumnya</a>@endif
        <span>Halaman {{ $shipments->currentPage() }} dari {{ $shipments->lastPage() }}</span>
        @if($shipments->nextPageUrl())<a href="{{ $shipments->nextPageUrl() }}">Selanjutnya →</a>@endif
    </nav>
@endif
<div class="bl-soft-note">Riwayat adalah catatan tugas selesai. Jika ingin melihat jumlah ongkir yang terkumpul, buka <a href="{{ route('courier.earnings') }}"><strong>Penghasilan Kurir</strong></a>.</div>
@endsection