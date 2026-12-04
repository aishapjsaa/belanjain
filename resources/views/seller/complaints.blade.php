@extends('layouts.app')
@section('title','Komplain Pelanggan')
@section('content')
<section class="bl-hero bl-hero-invite"><div><span class="bl-eyebrow">LAYANAN PELANGGAN · PENJUAL</span><h1>Jaga kepercayaan <em>pelanggan.</em></h1>
    <p>Tinjau foto bukti, pahami masalah, lalu tawarkan pengembalian dana yang sesuai. Kesepakatan dua pihak tidak perlu menunggu Admin.</p></div><div class="bl-hero-art">✧<span>Kepercayaan tumbuh<br>dari penyelesaian yang baik.</span></div></section>
<div class="bl-heading-line"><div><span class="kicker">INBOX KOMPLAIN</span><h2>Keluhan pelanggan</h2></div><span class="pill gray">{{ $complaints->count() }} laporan</span></div>
<div class="bl-complaints-list">
@forelse($complaints as $complaint)
    <article class="card bl-complaint-list-item"><div class="bl-complaint-list-icon">✧</div>
        <div class="bl-complaint-list-info"><span class="kicker">#BLJ-{{ $complaint->order_id }} · #KMP-{{ $complaint->id }}</span><h3>{{ $complaint->orderItem->product_name }}</h3>
            <p>{{ $complaint->reason }}</p><span class="pill {{ $complaint->status==='waiting_seller'?'warn':'' }}">{{ match($complaint->status){'waiting_seller'=>'Perlu tanggapan penjual','waiting_customer'=>'Menunggu pelanggan','waiting_admin'=>'Sengketa Admin','closed'=>'Selesai',default=>$complaint->status} }}</span></div>
        <div class="bl-complaint-list-side"><small>REFUND DIMINTA</small><strong>Rp{{ number_format($complaint->refund->requested_amount,0,',','.') }}</strong>
            <a class="btn small" href="{{ route('complaints.show',$complaint) }}">{{ $complaint->status==='waiting_seller'?'Tanggapi':'Lihat detail' }} →</a></div>
    </article>
@empty <div class="card bl-empty-state">✓<h3>Belum ada komplain</h3><p>Keluhan dari pelanggan akan muncul di halaman ini.</p></div> @endforelse
</div>
@endsection