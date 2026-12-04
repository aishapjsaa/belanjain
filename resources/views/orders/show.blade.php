@extends('layouts.app')
@section('title','Detail Pesanan')
@section('content')
@php
    $finished = in_array($order->status,['delivered','cancelled'],true);
    $waitingPayment = $order->payment_method !== 'cod' && $order->payment?->status === 'pending';
    $steps = [
        1 => ['Pesanan dibuat','Pesanan berhasil dicatat'],
        2 => ['Pembayaran',$order->payment_method === 'cod' ? 'COD saat diterima' : 'Pembayaran tercatat'],
        3 => ['Sedang disiapkan','Diproses setiap lapak'],
        4 => ['Siap diambil','Seluruh lapak siap'],
        5 => ['Kurir mengambil barang','Pengambilan gabungan multi-lapak'],
        6 => ['Dalam pengiriman','Menuju alamat tujuan'],
        7 => ['Selesai','Diterima pelanggan'],
    ];
    if ($order->payment_method === 'cod') { unset($steps[2]); }
@endphp
<section class="editorial-header detail-order-head">
    <div>
        <div class="kicker">PESANAN / #BLJ-{{ str_pad($order->id,4,'0',STR_PAD_LEFT) }}</div>
        <h1>@if($finished) Rincian <em>pesanan.</em> @else Detail &amp; <em>pelacakan.</em> @endif</h1>
        <p class="lead">{{ $order->market->name }} · {{ $order->created_at->translatedFormat('d F Y, H:i') }}</p>
    </div>
    <a href="{{ route('orders.index') }}" class="btn secondary">← Semua Pesanan</a>
</section>

@if($order->status === 'delivered')
    <section class="delivery-success card">
        <span class="delivery-success-icon">✓</span>
        <div><div class="kicker">PESANAN SELESAI</div><h2>Terima kasih sudah belanja di pasar!</h2><p class="muted">Pesanan telah kamu konfirmasi diterima pada {{ $order->delivered_at?->translatedFormat('d F Y H:i') }}. Kamu masih bisa melihat rincian dan mengajukan komplain produk.</p></div>
    </section>
@elseif($order->status === 'cancelled')
    <div class="card delivery-success cancelled-panel"><span class="delivery-success-icon">×</span><div><h2>Pesanan dibatalkan</h2><p class="muted">Pesanan ini tidak lagi diproses oleh penjual.</p></div></div>
@else
    <section class="card tracking-card editorial-tracker">
        <div class="row tracking-heading">
            <div><div class="kicker">PERKEMBANGAN PESANAN</div><h2>{{ $order->tracking_label }}</h2>
            <p class="muted small">{{ $waitingPayment ? 'Selesaikan pembayaran online terlebih dahulu.' : ($order->status === 'shipped' ? 'Barang sedang dikirim. Berikan kode penerimaan hanya setelah pesanan sampai.' : 'Pesanan diteruskan ke setiap lapak. Penjual akan memproses dan menyiapkan barangmu.') }}</p></div>
            <a class="btn small secondary" href="{{ route('orders.show',$order) }}">↻ Perbarui Status</a>
        </div>
        <ol class="tracking-steps" style="--timeline-cols:{{ count($steps) }}">
            @foreach($steps as $number => $step)
                <li class="tracking-step {{ $number < $order->tracking_step ? 'complete' : ($number === $order->tracking_step ? 'current' : 'waiting') }}">
                    <span class="track-mark">{{ $number < $order->tracking_step ? '✓' : $loop->iteration }}</span>
                    <strong>{{ $step[0] }}</strong><p>{{ $step[1] }}</p>
                </li>
            @endforeach
        </ol>
        <div class="substatus"><strong>Status persiapan:</strong>
            @foreach($order->sellerOrders as $part)
                <span>{{ $part->shop->name }}: {{ match($part->status){'pending'=>'Menunggu penjual','preparing'=>'Sedang disiapkan','ready'=>'Siap diambil kurir','completed'=>'Selesai','cancelled'=>'Dibatalkan',default=>$part->status} }}</span>
            @endforeach
        </div>
    </section>
@endif

@if($order->shipment?->courier)
    <section class="card section">
        <div class="kicker">KURIR PENGANTAR</div><h2>{{ $order->shipment->courier->name }}</h2>
        @if($order->shipment->courier->phone)<p class="muted">Kontak kurir: {{ $order->shipment->courier->phone }}</p>@endif
        <p class="muted">Satu kurir akan mengumpulkan semua produk dari {{ $order->sellerOrders->count() }} lapak dalam pasar yang sama.</p>
        <p><strong>Perkembangan kurir:</strong> {{ match($order->shipment->status) {
            'assigned'=>'Kurir sudah ditugaskan',
            'collecting'=>'Kurir sedang mengambil barang dari lapak',
            'collected'=>'Semua barang terkumpul',
            'shipped'=>'Kurir menuju alamatmu',
            'delivered'=>'Pengantaran selesai',default=>'Menunggu kurir'
        } }}</p>
        @if($order->status==='shipped' && $order->shipment->delivery_code_encrypted)
            <div class="delivery-code-box">
                <div class="kicker">KODE PENERIMAAN PESANAN</div>
                <h2 style="font-size:36px;letter-spacing:7px">{{ \Illuminate\Support\Facades\Crypt::decryptString($order->shipment->delivery_code_encrypted) }}</h2>
                <p class="muted small">Berikan 6 angka ini kepada kurir <strong>hanya setelah semua barang sampai dan kamu menerimanya</strong>. Jangan bagikan kode lebih awal.</p>
            </div>
        @endif
    </section>
@elseif($order->shipment?->status==='waiting_courier')
    <div class="card section"><h3>Menunggu kurir tersedia</h3><p class="muted">Semua lapak sudah siap. Sistem akan menugaskan satu kurir secara otomatis begitu ada kurir yang tersedia.</p></div>
@elseif($order->status==='shipped' && $order->shipment?->courier_id===null)
    <section class="card section">
        <h3>Konfirmasi pesanan lama</h3>
        <p>Pesanan ini dibuat sebelum fitur kurir otomatis. Untuk pesanan baru, penyelesaian hanya melalui kode penerimaan kurir.</p>
        <form method="post" action="{{ route('orders.received.legacy',$order) }}" class="stack">@csrf
            <label><input type="checkbox" name="received" value="1" required> Semua barang sudah saya terima.</label>
            @if($order->payment_method==='cod')<label><input type="checkbox" name="cod_paid" value="1" required> COD sudah dibayar.</label>@endif
            <button class="btn">Konfirmasi Pesanan Lama</button>
        </form>
    </section>
@endif

<div class="grid two section details-two-col">
    <section class="card details-info-card">
        <div class="kicker">PENERIMA & PENGIRIMAN</div><h2>Informasi pesanan</h2>
        <dl class="detail-list">
            <div><dt>Nama penerima</dt><dd>{{ $order->recipient }}</dd></div>
            <div><dt>Nomor telepon</dt><dd>{{ $order->phone }}</dd></div>
            <div><dt>Alamat tujuan</dt><dd>{{ $order->address }}</dd></div>
            <div><dt>Metode pembayaran</dt><dd>{{ strtoupper($order->payment_method) }}</dd></div>
            @if($order->payment_method === 'cod')
                <div><dt>Ketentuan COD</dt><dd>Bayar kepada kurir saat barang diterima. Tidak perlu pembayaran di muka.</dd></div>
            @else
                <div><dt>Status pembayaran</dt><dd>{{ match($order->payment?->status){'paid_simulated'=>'Tercatat berhasil (mode uji coba)','pending'=>'Menunggu konfirmasi','cancelled'=>'Dibatalkan','refunded_simulated'=>'Refund tercatat (uji coba)',default=>$order->payment?->status ?? '-'} }}</dd></div>
            @endif
        </dl>
        @if($waitingPayment && $order->status==='pending')
            <div class="payment-area">
                <div class="kicker">LANJUTKAN PEMBAYARAN {{ strtoupper($order->payment_method) }}</div>
                <p class="muted small">Kode transaksi: {{ $order->payment?->reference }}</p>
                @if($order->payment_method === 'qris')
                    <img class="payment-qr" src="{{ asset('images/qris-simulasi.png') }}" alt="QR contoh, bukan pembayaran aktif">
                @else
                    <p class="va-number">8800-0000-{{ str_pad($order->id,6,'0',STR_PAD_LEFT) }}</p>
                @endif
                <div class="alert error">Ini belum terhubung payment gateway. Jangan mentransfer uang ke QR atau nomor VA contoh.</div>
                <form method="post" action="{{ route('payments.simulate',$order) }}">@csrf<button class="btn">Catat Pembayaran Uji Coba →</button></form>
            </div>
        @endif
        @if($order->can_cancel)
            <form method="post" action="{{ route('orders.cancel',$order) }}" onsubmit="return confirm('Batalkan semua produk dalam pesanan ini?')">@csrf<button class="btn danger" type="submit">Batalkan Seluruh Pesanan</button></form>
            <p class="muted small">Pembatalan berlaku selama belum ada lapak yang memulai persiapan.</p>
        @endif
    </section>
    <section class="card payment-summary-card">
        <div class="kicker">RINCIAN BIAYA</div><h2>Ringkasan pembayaran</h2>
        <div class="price-row"><span>Subtotal seluruh produk</span><strong>Rp{{ number_format($order->subtotal,0,',','.') }}</strong></div>
        <div class="price-row"><span>Ongkir gabungan (1 kali)</span><strong>Rp{{ number_format($order->shipping_cost,0,',','.') }}</strong></div>
        <div class="price-divider"></div>
        <div class="price-row price-grand"><span>Total yang dibayar</span><strong>Rp{{ number_format($order->total,0,',','.') }}</strong></div>
        <div class="shipping-note">✳ Satu pesanan dari beberapa lapak, cukup satu biaya pengiriman.</div>
    </section>
</div>

<section class="section">
    <div class="section-titlebar"><div><div class="kicker">BELANJA MULTI-LAPAK</div><h2>Rincian lapak & produk</h2></div><span class="subtle-label">{{ $order->sellerOrders->count() }} lapak dalam pesanan</span></div>
    <div class="stack">
        @foreach($order->sellerOrders as $part)
            <article class="card shop-order-card">
                <div class="row"><div><div class="kicker">LAPAK #{{ $loop->iteration }}</div><h3>{{ $part->shop->name }}</h3></div>
                    <span class="pill {{ $part->status==='pending' ? 'warn' : '' }}">{{ match($part->status){'pending'=>'Menunggu penjual','preparing'=>'Sedang disiapkan','ready'=>'Siap diambil kurir','completed'=>'Selesai','cancelled'=>'Dibatalkan',default=>$part->status} }}</span></div>
                <div class="table-wrap"><table class="table"><thead><tr><th>Produk</th><th>Jumlah</th><th>Harga saat checkout</th><th>Subtotal</th><th>Komplain</th></tr></thead><tbody>
                    @foreach($part->items as $item)
                    <tr><td><strong>{{ $item->product_name }}</strong></td><td>{{ $item->quantity }} {{ $item->unit }}</td><td>Rp{{ number_format($item->unit_price,0,',','.') }}</td><td>Rp{{ number_format($item->subtotal,0,',','.') }}</td><td>
                    @if($item->complaint)<a href="{{ route('complaints.show',$item->complaint) }}" class="text-action">Lihat komplain ↗</a>
                    @elseif($order->status === 'delivered')<a href="{{ route('complaints.create',$item) }}" class="btn small secondary">Ajukan Komplain</a>
                    @else<span class="small muted">Setelah diterima</span>@endif
                    </td></tr>
                    @endforeach
                </tbody></table></div>
                <div class="shop-subtotal"><span>Subtotal produk {{ $part->shop->name }} (ongkir tidak dihitung ulang)</span><strong>Rp{{ number_format($part->items->sum('subtotal'),0,',','.') }}</strong></div>
            </article>
        @endforeach
        <div class="order-final-bill"><div><div class="kicker">TOTAL TRANSAKSI</div><p>{{ $order->sellerOrders->count() }} lapak · termasuk ongkir Rp{{ number_format($order->shipping_cost,0,',','.') }}</p></div><strong>Rp{{ number_format($order->total,0,',','.') }}</strong></div>
    </div>
</section>
@endsection