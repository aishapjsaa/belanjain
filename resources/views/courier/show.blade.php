@extends('layouts.app')
@section('title','Detail Tugas Kurir')
@section('content')
@php $order=$shipment->order; @endphp
<section class="editorial-header"><div><div class="kicker">TUGAS KURIR / #BLJ-{{ str_pad($order->id,4,'0',STR_PAD_LEFT) }}</div>
    <h1>Ambil barang, <em>antar bersama.</em></h1>
    <p class="lead">{{ $order->market->name }} · {{ $order->sellerOrders->count() }} lapak dalam satu pengiriman.</p></div>
    <a href="{{ route('courier.dashboard') }}" class="btn secondary">← Semua Tugas</a>
</section>
<div class="grid two section">
    <section class="card stack"><div class="kicker">LOKASI PENGAMBILAN</div><h2>Daftar lapak</h2>
        @foreach($order->sellerOrders as $part)
        <div class="card" style="background:#f7f8f3"><div class="row">
            <div><strong>{{ $part->shop->name }}</strong><p class="muted small">{{ $part->items->sum('quantity') }} item · {{ $part->shop->category }}</p></div>
            <span class="pill">{{ $part->picked_up_at ? 'Sudah diambil' : 'Belum diambil' }}</span>
        </div>
        <div class="small muted">@foreach($part->items as $item){{ $item->product_name }} ({{ $item->quantity }} {{ $item->unit }}){{ !$loop->last?', ':'' }}@endforeach</div>
        @if(!$part->picked_up_at && in_array($shipment->status,['assigned','collecting'],true))
            <form method="post" action="{{ route('courier.pickup',[$shipment,$part]) }}" onsubmit="return confirm('Barang benar-benar sudah diambil dari lapak ini?')">@csrf
                <button class="btn small" type="submit">Konfirmasi Ambil Barang</button></form>
        @endif</div>
        @endforeach
        @if($shipment->status==='collected')
            <form method="post" action="{{ route('courier.start',$shipment) }}">@csrf
                <button class="btn" type="submit">Semua Barang Terkumpul — Mulai Pengiriman →</button></form>
        @endif
    </section>
    <section class="card stack"><div class="kicker">TUJUAN PENGIRIMAN</div><h2>Data penerima</h2>
        <p><strong>{{ $order->recipient }}</strong></p><p>{{ $order->phone }}</p><p>{{ $order->address }}</p>
        <p class="muted small">Pembayaran: {{ strtoupper($order->payment_method) }} · Total Rp{{ number_format($order->total,0,',','.') }}</p>
        @if($shipment->status==='shipped')
            <div class="alert">Setelah pesanan diterima pelanggan, minta 6 digit kode yang terlihat di halaman pesanan pelanggan. Jangan meminta kode sebelum barang diserahkan.</div>
            <form method="post" action="{{ route('courier.finish',$shipment) }}" class="stack">@csrf
                <div class="field"><label>Kode penerimaan (6 angka)</label><input name="delivery_code" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required></div>
                @if($order->payment_method==='cod')
                    <label><input type="checkbox" name="cod_paid" value="1" required> Uang COD Rp{{ number_format($order->total,0,',','.') }} sudah saya terima.</label>
                @endif
                <button class="btn" type="submit">Verifikasi Kode & Selesaikan Pengiriman →</button>
            </form>
        @elseif($shipment->status==='delivered')
            <div class="notice-inline">Pesanan sudah selesai dan status kurir kembali tersedia.</div>
        @else
            <div class="notice-inline">Ambil seluruh barang dari lapak terlebih dahulu sebelum menuju alamat pelanggan.</div>
        @endif
    </section>
</div>
@endsection