@extends('layouts.app')
@section('title', 'Penghasilan Kurir')
@section('content')
<section class="bl-hero bl-hero-report"><div><span class="bl-eyebrow">KURIR · RINGKASAN ONGKIR</span><h1>Hasil <em>perjalananmu.</em></h1>
<p>Lihat jumlah ongkir dari pesanan yang benar-benar selesai. Hanya pesanan yang sudah diterima pelanggan yang dihitung.</p></div><div class="bl-hero-art">↗<span>Pengiriman selesai,<br>catatan rapi.</span></div></section>
<div class="bl-courier-filter">
    <div class="button-row">
        @foreach(['day'=>'Hari ini','week'=>'Minggu ini','month'=>'Bulan ini','all'=>'Semua waktu'] as $value=>$label)
            <a href="{{ route('courier.earnings',['period'=>$value]) }}" class="btn {{ $period===$value?'':'secondary' }} small">{{ $label }}</a>
        @endforeach
    </div>
    <a href="{{ route('courier.history') }}" class="btn white small">Riwayat Pesanan ↗</a>
</div>
<div class="bl-courier-earnings-grid">
    <section class="card bl-courier-earning-feature"><span class="kicker">ESTIMASI PENGHASILAN</span><strong>Rp{{ number_format($totalOngkir,0,',','.') }}</strong><p>Total ongkir dari pengiriman selesai {{ $period==='all'?'(semua waktu)':'pada periode ini' }}.</p></section>
    <section class="card bl-courier-earning-secondary"><span class="kicker">PENGIRIMAN SELESAI</span><strong>{{ number_format($jumlahPengiriman,0,',','.') }}</strong><p>Pesanan yang sudah dikonfirmasi diterima pelanggan.</p></section>
</div>
<div class="bl-soft-note"><strong>Catatan penghasilan:</strong> Belanjain belum menentukan potongan platform atau pembagian ongkir. Untuk tahap ini, sistem menganggap <strong>100% ongkir sebagai estimasi hak kurir</strong>. Ini <strong>bukan saldo yang sudah dibayarkan</strong> atau bukti transfer. Nanti perlu fitur pencairan atau ledger apabila ingin menghitung saldo sungguhan.</div>
<section class="card bl-report-table-card"><div class="bl-heading-line"><div><span class="kicker">RINCIAN PER PESANAN</span><h2>Ongkir yang tercatat</h2></div><span class="pill">{{ $jumlahPengiriman }} pengiriman</span></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>Pesanan</th><th>Tanggal selesai</th><th>Pasar</th><th>Ongkir</th><th>Detail</th></tr></thead><tbody>
    @forelse($shipments as $shipment)
        <tr><td><strong>#BLJ-{{ str_pad($shipment->order->id,4,'0',STR_PAD_LEFT) }}</strong></td><td>{{ $shipment->order->delivered_at?->translatedFormat('d M Y, H:i') }}</td><td>{{ $shipment->order->market->name }}</td><td><strong>Rp{{ number_format((float)$shipment->order->shipping_cost,0,',','.') }}</strong></td><td><a href="{{ route('courier.show',$shipment) }}" class="btn small secondary">Lihat Detail</a></td></tr>
    @empty <tr><td colspan="5">Belum ada pengiriman selesai pada periode ini.</td></tr> @endforelse
    </tbody></table></div>
</section>
@endsection