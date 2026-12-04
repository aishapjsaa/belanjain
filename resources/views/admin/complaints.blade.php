@extends('layouts.app')
@section('title','Komplain & Sengketa')
@section('content')
<section class="bl-hero bl-hero-invite"><div><span class="bl-eyebrow">BELANJAIN CARE · ADMIN</span><h1>Penanganan <em>sengketa.</em></h1>
    <p>Admin hanya menjadi penengah jika pelanggan menolak penawaran refund penjual. Kesepakatan biasa tidak perlu persetujuan Admin.</p></div><div class="bl-hero-art">✧<span>Keputusan yang adil<br>berdasarkan bukti.</span></div></section>
<div class="bl-heading-line"><div><span class="kicker">INBOX ADMIN</span><h2>Semua komplain</h2></div><span class="pill warn">{{ $complaints->where('status','waiting_admin')->count() }} sengketa menunggu</span></div>
<div class="bl-complaints-list">@forelse($complaints as $complaint)
    <article class="card bl-complaint-list-item"><div class="bl-complaint-list-icon">✧</div><div class="bl-complaint-list-info"><span class="kicker">#KMP-{{ $complaint->id }} · #BLJ-{{ $complaint->order_id }}</span>
    <h3>{{ $complaint->orderItem->product_name }}</h3><p>{{ $complaint->shop->name }} · {{ $complaint->reason }}</p>
    <span class="pill {{ $complaint->status==='waiting_admin'?'warn':'' }}">{{ match($complaint->status){'waiting_seller'=>'Ditangani penjual','waiting_customer'=>'Menunggu pelanggan','waiting_admin'=>'Perlu keputusan Admin','closed'=>'Selesai',default=>$complaint->status} }}</span></div>
    <div class="bl-complaint-list-side"><small>REFUND DIMINTA</small><strong>Rp{{ number_format($complaint->refund->requested_amount,0,',','.') }}</strong><a class="btn small" href="{{ route('complaints.show',$complaint) }}">{{ $complaint->status==='waiting_admin'?'Periksa sengketa':'Lihat detail' }} →</a></div></article>
@empty <div class="card bl-empty-state">✧<h3>Belum ada komplain</h3><p>Ketika ada sengketa yang perlu ditinjau Admin, akan muncul di sini.</p></div> @endforelse</div>
@endsection