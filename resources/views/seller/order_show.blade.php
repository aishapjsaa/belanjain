@extends('layouts.app')
@section('title','Detail Pesanan Penjual')
@section('content')
@php
    $order = $sellerOrder->order;
    $paid = $order->payment_method === 'cod' || $order->payment?->status === 'paid_simulated';
    $allReady = $order->sellerOrders->isNotEmpty() && $order->sellerOrders->every(fn($part) => $part->status==='ready');
    $stepStatus = match($sellerOrder->status){'pending'=>'Menunggu diproses','preparing'=>'Sedang disiapkan','ready'=>'Siap diambil kurir','completed'=>'Selesai','cancelled'=>'Dibatalkan',default=>$sellerOrder->status};
@endphp
<section class="editorial-header">
    <div><div class="kicker">{{ strtoupper($shop->name) }} / PESANAN #BLJ-{{ str_pad($order->id,4,'0',STR_PAD_LEFT) }}</div>
        <h1>Detail <em>pesanan.</em></h1>
        <p class="lead">Diterima {{ $order->created_at->translatedFormat('d F Y · H:i') }} · {{ $order->market->name }}</p>
    </div>
    <a href="{{ route('seller.orders') }}" class="btn secondary">← Daftar Pesanan</a>
</section>

<div class="grid two section seller-detail-columns">
    <section class="card seller-detail-primary">
        <div class="row"><div><div class="kicker">STATUS LAPAK</div><h2>{{ $stepStatus }}</h2></div><span class="pill {{ $sellerOrder->status==='pending'?'warn':'' }}">{{ $stepStatus }}</span></div>
        <div class="seller-progress-mini"><span class="{{ in_array($sellerOrder->status,['preparing','ready','completed'])?'is-active':'' }}">1 · Proses</span><span class="{{ in_array($sellerOrder->status,['ready','completed'])?'is-active':'' }}">2 · Siap diambil</span><span class="{{ $order->status==='shipped'||$order->status==='delivered'?'is-active':'' }}">3 · Diantar kurir</span><span class="{{ $order->status==='delivered'?'is-active':'' }}">4 · Selesai</span></div>
        @if(!$paid && $order->status==='pending')
            <p class="notice-inline">Menunggu konfirmasi pembayaran pelanggan sebelum barang dapat diproses.</p>
        @elseif($order->status === 'cancelled')
            <p class="notice-inline">Pesanan telah dibatalkan. Tidak ada tindakan lanjutan.</p>
        @elseif($order->status === 'delivered')
            <div class="notice-inline">✓ Pelanggan telah mengonfirmasi penerimaan. Pesanan dan laporan penjualan telah diperbarui.</div>
        @elseif($order->status === 'shipped')
            <div class="notice-inline">✳ Sedang dalam pengiriman oleh kurir. Kurir akan memasukkan kode penerimaan dari pelanggan untuk menyelesaikannya.</div>
        @elseif($sellerOrder->status === 'pending')
            <form method="post" action="{{ route('seller.orders.progress',$sellerOrder) }}">@csrf<button class="btn" type="submit">Mulai Siapkan Pesanan →</button></form>
        @elseif($sellerOrder->status === 'preparing')
            <form method="post" action="{{ route('seller.orders.progress',$sellerOrder) }}">@csrf<button class="btn" type="submit">Tandai Siap Diambil Kurir →</button></form>
        @elseif($sellerOrder->status === 'ready')
            @if($allReady)
                <p class="notice-inline">Semua lapak sudah siap. Sistem otomatis menugaskan satu kurir tersedia pada pasar yang sama. Status sekarang: <strong>{{ $order->shipment?->status==='waiting_courier'?'Menunggu kurir':($order->shipment?->courier?->name ?? 'Mencari kurir') }}</strong>.</p>
            @else
                <p class="notice-inline">Barang lapakmu sudah siap diambil. Sistem menunggu lapak lain selesai menyiapkan pesanan.</p>
            @endif
        @endif
        <div class="seller-detail-divider"></div>
        <div class="kicker">PRODUK DARI LAPAKMU</div>
        <div class="table-wrap"><table class="table"><thead><tr><th>Produk</th><th>Jumlah</th><th>Harga satuan</th><th>Subtotal</th></tr></thead><tbody>
            @foreach($sellerOrder->items as $item)
            <tr><td><strong>{{ $item->product_name }}</strong></td><td>{{ $item->quantity }} {{ $item->unit }}</td><td>Rp{{ number_format($item->unit_price,0,',','.') }}</td><td>Rp{{ number_format($item->subtotal,0,',','.') }}</td></tr>
            @endforeach
        </tbody></table></div>
        <div class="shop-subtotal"><span>Total produk lapakmu</span><strong>Rp{{ number_format($sellerOrder->items->sum('subtotal'),0,',','.') }}</strong></div>
    </section>
    <aside class="card seller-recipient">
        <div class="kicker">ALAMAT PENGIRIMAN</div><h2>Detail penerima</h2>
        <dl class="detail-list"><div><dt>Nama pelanggan</dt><dd>{{ $order->recipient }}</dd></div><div><dt>No. telepon</dt><dd>{{ $order->phone }}</dd></div><div><dt>Alamat tujuan</dt><dd>{{ $order->address }}</dd></div><div><dt>Pembayaran</dt><dd>{{ strtoupper($order->payment_method) }} · {{ $paid ? ($order->payment_method==='cod'?'COD saat diterima':'Tercatat berhasil (uji coba)') : 'Menunggu pembayaran' }}</dd></div></dl>
        <div class="shipping-note">Satu ongkir gabungan berlaku untuk seluruh lapak, dan tercantum pada total pembayaran pelanggan. Nilai pada tabel kiri adalah nilai produk lapakmu saja.</div>
        <div class="kicker" style="margin-top:22px">KURIR PENGANTAR</div><p><strong>{{ $order->shipment?->courier?->name ?? 'Belum ditugaskan' }}</strong></p><div class="kicker" style="margin-top:22px">KEMAJUAN LAPAK LAIN</div>
        @foreach($order->sellerOrders as $part)
            <div class="activity-row"><strong>{{ $part->shop->name }}</strong><span class="pill {{ $part->status==='pending'?'warn':'' }}">{{ match($part->status){'pending'=>'Menunggu','preparing'=>'Disiapkan','ready'=>'Siap diambil','completed'=>'Selesai',default=>$part->status} }}</span></div>
        @endforeach
    </aside>
</div>
@endsection