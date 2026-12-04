@extends('layouts.app')
@section('title', 'Monitoring Transaksi dan Pengiriman')
@section('content')
<div class="page-head">
    <div>
        <div class="kicker">MONITORING SISTEM</div>
        <h1>Transaksi & Pengiriman.</h1>
        <p class="lead">Periksa status terkini pesanan pelanggan dan aktivitas pengiriman penjual.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn secondary">← Dashboard Admin</a>
</div>
<div class="card table-wrap">
    <table class="table">
        <thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Pasar</th><th>Total</th><th>Perkembangan</th><th>Status Pengiriman</th></tr></thead>
        <tbody>
        @forelse($orders as $o)
            <tr>
                <td><strong>#BLJ-{{ $o->id }}</strong><div class="small muted">{{ $o->created_at->format('d M Y, H:i') }}</div></td>
                <td>{{ $o->customer->name }}</td>
                <td>{{ $o->market->name }}</td>
                <td><strong>Rp{{ number_format($o->total,0,',','.') }}</strong></td>
                <td><span class="pill {{ $o->tracking_step === -1 ? 'red' : 'warn' }}">{{ $o->tracking_label }}</span></td>
                <td>{{ match($o->shipment?->status){ 'pending' => 'Menunggu', 'shipped' => 'Dalam pengiriman', 'delivered' => 'Diterima', 'cancelled' => 'Dibatalkan', default => '-' } }}</td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada transaksi.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection