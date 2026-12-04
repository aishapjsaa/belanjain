<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans, sans-serif;color:#213c2f;font-size:11px}h1{color:#194c37;font-size:24px;margin:0 0 8px}h2{font-size:15px;margin:23px 0 10px}p{margin:4px 0;color:#697b70}.summary{margin-top:20px;width:100%;border-collapse:collapse}.summary td{width:25%;padding:13px;background:#edf4ed;border:4px solid white}.summary strong{font-size:15px;color:#194c37;display:block;margin-top:7px}table.items{border-collapse:collapse;width:100%;margin-top:15px}table.items th{background:#1c4f38;color:white;text-align:left;padding:10px}table.items td{padding:10px;border-bottom:1px solid #dfe7dd}.footer{margin-top:27px;border-top:1px solid #dfe7dd;padding-top:12px;font-size:10px}
</style></head><body>
<h1>belanjain · Laporan Penjualan</h1>
<p><strong>{{ $shop->name }}</strong> · {{ match($period){'day'=>'Laporan harian','week'=>'Laporan mingguan',default=>'Laporan bulanan'} }}</p>
<p>Periode {{ $start->format('d/m/Y') }} hingga {{ $end->format('d/m/Y') }}</p>
<table class="summary"><tr><td>Produk terjual<strong>{{ number_format($sold,0,',','.') }}</strong></td><td>Penjualan produk<strong>Rp{{ number_format($gross,0,',','.') }}</strong></td><td>Refund disetujui<strong>Rp{{ number_format($refund,0,',','.') }}</strong></td><td>Pendapatan bersih estimasi<strong>Rp{{ number_format($net,0,',','.') }}</strong></td></tr></table>
<h2>Pesanan selesai</h2>
<table class="items"><thead><tr><th>Pesanan</th><th>Tanggal diterima</th><th>Unit terjual</th><th>Subtotal produk (Rp)</th></tr></thead><tbody>
@forelse($sellerOrders as $part)<tr><td>#BLJ-{{ $part->order_id }}</td><td>{{ $part->order->delivered_at?->format('d/m/Y H:i') }}</td><td>{{ $part->items->sum('quantity') }}</td><td>{{ number_format($part->items->sum('subtotal'),0,',','.') }}</td></tr>
@empty<tr><td colspan="4">Tidak ada transaksi selesai pada periode ini.</td></tr>@endforelse
</tbody></table>
<div class="footer">Laporan dibuat pada {{ now()->format('d/m/Y H:i') }} · Ongkir tidak dihitung sebagai pendapatan penjual. Refund yang disetujui belum tentu sudah dicairkan.</div>
</body></html>