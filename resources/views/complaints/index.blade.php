@extends('layouts.app')
@section('title','Komplain Saya')
@section('content')
<section class="bl-complaint-banner"><div><span class="bl-eyebrow">LAYANAN PELANGGAN</span><h1>Riwayat <em>komplain.</em></h1><p>Semua laporan produk, tanggapan penjual, dan keputusan refund tersimpan di sini.</p><a class="btn bl-light-btn" href="{{ route('orders.index') }}">← Lihat riwayat pesanan</a></div><div class="bl-banner-graphic">✳<small>Belanjain Care</small></div></section>
<div class="bl-heading-line"><div><span class="kicker">CATATAN KELUHAN</span><h2>Komplain milikmu</h2></div><span class="pill gray">{{ $complaints->count() }} komplain</span></div>
<div class="bl-complaints-list">@forelse($complaints as $complaint)
    <article class="card bl-complaint-list-item"><div class="bl-complaint-list-icon">✧</div><div class="bl-complaint-list-info">
        <span class="kicker">#KMP-{{ str_pad($complaint->id,4,'0',STR_PAD_LEFT) }} · #BLJ-{{ $complaint->order_id }}</span><h3>{{ $complaint->orderItem->product_name }}</h3>
        <p>{{ $complaint->shop->name }} · {{ $complaint->reason }}</p><span class="pill {{ $complaint->status==='closed'?'':'warn' }}">{{ match($complaint->status){'waiting_seller'=>'Menunggu penjual','waiting_customer'=>'Perlu tanggapanmu','waiting_admin'=>'Sengketa ditinjau Admin','closed'=>'Selesai',default=>$complaint->status} }}</span>
    </div><div class="bl-complaint-list-side"><small>REFUND DIMINTA</small><strong>Rp{{ number_format($complaint->refund->requested_amount,0,',','.') }}</strong>
    <a class="btn small" href="{{ route('complaints.show',$complaint) }}">{{ $complaint->status==='waiting_customer'?'Tanggapi penawaran':'Lihat detail' }} →</a></div></article>
@empty <div class="card bl-empty-state">✧<h3>Belum ada komplain</h3><p>Kamu bisa mengajukan komplain dari detail pesanan yang sudah selesai.</p><a class="btn" href="{{ route('orders.index') }}">Lihat pesanan</a></div> @endforelse</div>
@endsection