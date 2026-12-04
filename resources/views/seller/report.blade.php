@extends('layouts.app')
@section('title','Laporan Penjualan')
@section('content')
<section class="bl-hero bl-hero-report"><div><span class="bl-eyebrow">ANALISIS PENJUALAN · {{ strtoupper($shop->name) }}</span><h1>Catatan <em>hasil pasar.</em></h1>
    <p>Lihat perkembangan penjualan mingguan atau bulanan, lalu ekspor sebagai PDF atau Excel asli.</p></div><div class="bl-hero-art">↗<span>Rangkuman penjualan<br>lapakmu.</span></div></section>
<section class="bl-report-toolbar"><div class="button-row"><a class="btn {{ $period==='day'?'':'secondary' }}" href="{{ route('seller.report',['period'=>'day']) }}">Harian</a><a class="btn {{ $period==='week'?'':'secondary' }}" href="{{ route('seller.report',['period'=>'week']) }}">Mingguan</a>
    <a class="btn {{ $period==='month'?'':'secondary' }}" href="{{ route('seller.report',['period'=>'month']) }}">Bulanan</a></div>
    <div class="button-row"><a class="btn secondary" href="{{ route('seller.report.pdf',['period'=>$period]) }}">↓ Ekspor PDF</a>
    <a class="btn" href="{{ route('seller.report.excel',['period'=>$period]) }}">↓ Ekspor Excel (.xlsx)</a></div></section>
<p class="muted small">Periode: {{ $start->translatedFormat('d M Y') }} – {{ $end->translatedFormat('d M Y') }}</p>
<div class="bl-report-stats"><div class="bl-report-stat"><span>✳ Total produk terjual</span><strong>{{ number_format($sold,0,',','.') }}</strong><small>Unit barang dari pesanan selesai</small></div>
    <div class="bl-report-stat"><span>↗ Penjualan produk</span><strong>Rp{{ number_format($gross,0,',','.') }}</strong><small>Tanpa ongkir</small></div>
    <div class="bl-report-stat"><span>↘ Refund disetujui</span><strong>Rp{{ number_format($refund,0,',','.') }}</strong><small>Dicatat dalam periode ini</small></div>
    <div class="bl-report-stat bl-report-stat-feature"><span>◎ Pendapatan bersih estimasi</span><strong>Rp{{ number_format($net,0,',','.') }}</strong><small>Penjualan dikurangi refund disetujui</small></div>
</div>
<section class="card bl-report-table-card"><div class="bl-heading-line"><div><span class="kicker">TRANSAKSI SELESAI</span><h2>Rincian penjualan lapak</h2></div><span class="pill gray">{{ $sellerOrders->count() }} transaksi</span></div>
<div class="table-wrap"><table class="table"><thead><tr><th>Kode pesanan</th><th>Tanggal diterima</th><th>Jumlah produk terjual</th><th>Subtotal lapak</th></tr></thead><tbody>
@forelse($sellerOrders as $part)<tr><td><strong>#BLJ-{{ $part->order_id }}</strong></td><td>{{ $part->order->delivered_at?->translatedFormat('d M Y, H:i') }}</td><td>{{ $part->items->sum('quantity') }}</td><td><strong>Rp{{ number_format($part->items->sum('subtotal'),0,',','.') }}</strong></td></tr>
@empty <tr><td colspan="4" class="muted">Belum ada transaksi selesai pada periode ini.</td></tr> @endforelse
</tbody></table></div></section>
<div class="bl-soft-note">ℹ️ Laporan menghitung pesanan yang sudah selesai. Refund yang disetujui diperhitungkan sebagai pengurang estimasi pendapatan. Pencairan refund nyata tergantung metode pembayaran dan belum otomatis pada starter.</div>
@endsection