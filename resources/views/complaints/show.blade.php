@extends('layouts.app')
@section('title','Detail Komplain')
@section('content')
@php
    $refund = $complaint->refund;
    $statusText = match($complaint->status){
        'waiting_seller' => 'Menunggu tanggapan penjual',
        'waiting_customer' => 'Menunggu keputusan pelanggan',
        'waiting_admin' => 'Sedang ditinjau Admin',
        'closed' => 'Penanganan selesai',
        default => $complaint->status,
    };
    $statusNumber = match($complaint->status){
        'waiting_seller' => 1, 'waiting_customer' => 2, 'waiting_admin' => 3, 'closed' => 4, default => 1,
    };
@endphp
<section class="bl-complaint-banner">
    <div><span class="bl-eyebrow">BANTUAN & PERLINDUNGAN PEMBELI · #KMP-{{ str_pad($complaint->id,4,'0',STR_PAD_LEFT) }}</span>
        <h1>Solusi untuk <em>belanjamu.</em></h1>
        <p>Pantau keluhan, penawaran refund, dan hasil kesepakatan dengan pedagang secara transparan.</p>
        <div class="bl-banner-chips"><span>📦 Pesanan #BLJ-{{ $complaint->order_id }}</span><span>🏪 {{ $complaint->shop->name }}</span></div>
    </div><div class="bl-banner-graphic">✳<small>Belanjain Care</small></div>
</section>
<section class="bl-complaint-overview"><div><span class="kicker">STATUS TERKINI</span><h2>{{ $statusText }}</h2><p>Komplain dikirim {{ $complaint->created_at->translatedFormat('d F Y, H:i') }}</p></div><span class="bl-complaint-state {{ $complaint->status === 'closed' ? 'is-closed' : '' }}">{{ $complaint->status === 'closed' ? '✓ Ditutup' : '◉ Dalam proses' }}</span></section>
<section class="card bl-complaint-process"><div class="kicker">ALUR PENANGANAN</div><div class="bl-complaint-steps">
    <div class="{{ $statusNumber>=1?'done':'' }}"><span>01</span><strong>Komplain dikirim</strong><small>Foto dan alasan pelanggan</small></div>
    <div class="{{ $statusNumber>=2?'done':'' }}"><span>02</span><strong>Tawaran penjual</strong><small>Nominal pengembalian</small></div>
    <div class="{{ $statusNumber>=3?'done':'' }}"><span>03</span><strong>Kesepakatan / sengketa</strong><small>Jika ditolak, Admin menengahi</small></div>
    <div class="{{ $statusNumber>=4?'done':'' }}"><span>04</span><strong>Keputusan dicatat</strong><small>Status refund terpisah</small></div>
</div></section>
<div class="bl-complaint-main">
    <section class="card bl-complaint-evidence-card">
        <div class="bl-heading-line"><div><span class="kicker">LAPORAN PELANGGAN</span><h2>{{ $complaint->orderItem->product_name }}</h2></div><span class="pill warn">{{ $complaint->reason }}</span></div>
        <div class="bl-evidence-photo"><img src="{{ \Illuminate\Support\Facades\Storage::url($complaint->evidence_path) }}" alt="Foto bukti keluhan produk {{ $complaint->orderItem->product_name }}"></div>
        <h3>Keterangan masalah</h3><p class="bl-complaint-description">{{ $complaint->description }}</p>
        <div class="bl-money-comparison"><div><span>Refund diminta</span><strong>Rp{{ number_format($refund->requested_amount,0,',','.') }}</strong></div>
            <div><span>Penawaran penjual</span><strong>{{ $refund->offered_amount === null ? 'Belum ditawarkan' : 'Rp'.number_format($refund->offered_amount,0,',','.') }}</strong></div>
            <div><span>Hasil kesepakatan / keputusan</span><strong>{{ $refund->final_amount === null ? 'Belum diputuskan' : 'Rp'.number_format($refund->final_amount,0,',','.') }}</strong></div>
        </div>
        @if($refund->seller_response)<div class="bl-quote"><span class="kicker">RESPONS PEDAGANG</span><p>“{{ $refund->seller_response }}”</p></div>@endif
        @if($refund->admin_note)<div class="bl-quote"><span class="kicker">CATATAN ADMIN</span><p>{{ $refund->admin_note }}</p></div>@endif
        @if($complaint->status==='closed' && in_array($refund->status,['approved_pending_payment','approved_simulated'],true))
            <div class="bl-soft-note">✓ Refund disetujui dan dicatat sebesar <strong>Rp{{ number_format($refund->final_amount,0,',','.') }}</strong>. Ini <strong>bukan bukti uang telah ditransfer</strong>; pencairan uang sebenarnya perlu mekanisme pembayaran yang sesuai.</div>
        @elseif($refund->status==='paid')
            <div class="bl-soft-note">Status refund tercatat sebagai <strong>sudah dibayarkan</strong>. Verifikasi bukti pengembalian dana melalui pihak yang memproses pembayaran.</div>
        @elseif($refund->status==='rejected')
            <div class="bl-soft-note">Keputusan refund: ditolak. Periksa catatan keputusan di atas.</div>
        @endif
        @if($complaint->status==='closed' && in_array($refund->status,['approved_pending_payment','approved_simulated'],true))
            <div class="bl-refund-destination">
                <strong>Ke mana uang pengembalian akan masuk?</strong>
                <p>Pembayaran awal: <b>{{ strtoupper($complaint->order->payment_method) }}</b>.</p>
                @if($complaint->order->payment_method==='cod')
                    <p>Untuk COD, pengembalian dapat dilakukan melalui transfer ke rekening atau e-wallet pelanggan setelah detail tujuan dan proses transfer dikonfirmasi.</p>
                @else
                    <p>Untuk pembayaran online, pengembalian mengikuti fasilitas refund dari penyedia pembayaran, atau transfer terverifikasi jika fasilitas tersebut tidak tersedia.</p>
                @endif
                <small>Aplikasi Belanjain saat ini baru mencatat persetujuan. Belum ada integrasi yang otomatis mengirim uang ke pelanggan.</small>
            </div>
        @endif
    </section>
    <aside class="card bl-complaint-action-card"><div class="bl-complaint-action-icon">✳</div><div class="kicker">LANGKAH SELANJUTNYA</div>
        <h2>{{ $complaint->status==='closed'?'Penanganan selesai':'Tindak lanjut komplain' }}</h2>
        @if(auth()->user()->role==='penjual' && $complaint->status==='waiting_seller')
            <p class="lead">Periksa bukti, beri penjelasan, lalu ajukan nominal refund yang kamu tawarkan.</p>
            <form method="post" action="{{ route('seller.complaints.offer',$complaint) }}" class="stack">@csrf
                <div class="field"><label for="seller-response">Tanggapan untuk pelanggan</label><textarea id="seller-response" name="seller_response" required maxlength="2000" placeholder="Jelaskan solusi yang kamu tawarkan...">{{ old('seller_response') }}</textarea></div>
                <div class="field"><label for="offered_amount_display">Nominal refund (Rp)</label><div class="rupiah-field"><span>Rp</span><input type="text" id="offered_amount_display" data-rupiah-display data-rupiah-target="offered_amount_raw" inputmode="numeric" required></div><input type="hidden" id="offered_amount_raw" name="offered_amount" value="{{ old('offered_amount',0) }}"><small class="muted">Maksimal Rp{{ number_format($complaint->orderItem->subtotal,0,',','.') }}</small></div>
                <button class="btn bl-full-btn">Kirim penawaran →</button></form>
        @elseif(auth()->user()->role==='pelanggan' && $complaint->status==='waiting_customer')
            <div class="bl-offer-feature"><span>TAWARAN PENJUAL</span><strong>Rp{{ number_format($refund->offered_amount,0,',','.') }}</strong><small>Terima jika nominal dan solusi ini sudah sesuai.</small></div>
            <form method="post" action="{{ route('complaints.customer.reply',$complaint) }}">@csrf<input type="hidden" name="decision" value="accept"><button class="btn bl-full-btn">✓ Terima penawaran</button></form>
            <form method="post" action="{{ route('complaints.customer.reply',$complaint) }}" style="margin-top:9px">@csrf<input type="hidden" name="decision" value="reject"><button class="btn secondary bl-full-btn">Ajukan sengketa ke Admin</button></form>
        @elseif(auth()->user()->role==='admin' && $complaint->status==='waiting_admin')
            <p class="lead">Pelanggan dan penjual belum sepakat. Tinjau bukti sebelum memutuskan nominal akhir.</p>
            <form method="post" action="{{ route('admin.complaints.decide',$complaint) }}" class="stack">@csrf
                <div class="field"><label>Refund final (Rp)</label><div class="rupiah-field"><span>Rp</span><input id="final_amount_display" type="text" data-rupiah-display data-rupiah-target="final_amount_raw" inputmode="numeric" required></div><input type="hidden" id="final_amount_raw" name="final_amount" value="{{ old('final_amount', (int)($refund->offered_amount ?? 0)) }}"><small class="muted">Maksimal Rp{{ number_format($complaint->orderItem->subtotal,0,',','.') }}</small></div>
                <div class="field"><label>Alasan keputusan</label><textarea name="admin_note" maxlength="2000" required>{{ old('admin_note') }}</textarea></div>
                <button class="btn bl-full-btn">Simpan keputusan</button></form>
        @else
            <div class="bl-action-empty">✓<p>{{ match($complaint->status){'waiting_seller'=>'Menunggu penjual mengirim tanggapan.','waiting_customer'=>'Menunggu pelanggan memutuskan tawaran.','waiting_admin'=>'Perselisihan sedang ditangani Admin.','closed'=>'Tidak ada tindakan baru. Kamu masih bisa membaca semua detail komplain ini.',default=>'Tidak ada tindakan yang perlu dilakukan.'} }}</p></div>
        @endif
        <a href="{{ auth()->user()->role==='pelanggan' ? route('complaints.index') : (auth()->user()->role==='penjual' ? route('seller.complaints') : route('admin.complaints')) }}" class="btn white bl-full-btn" style="margin-top:18px">← Kembali ke daftar komplain</a>
    </aside>
</div>
@endsection