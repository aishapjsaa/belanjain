@extends('layouts.app')
@section('title','Ajukan Komplain')
@section('content')
<section class="bl-complaint-banner"><div><span class="bl-eyebrow">BANTUAN PRODUK · PESANAN #BLJ-{{ $order->id }}</span>
    <h1>Ada kendala? <em>Ceritakan.</em></h1><p>Sampaikan kondisi produk dan unggah foto bukti agar penjual dapat memberikan solusi yang tepat.</p></div><div class="bl-banner-graphic">✧<small>Belanjain Care</small></div></section>
<div class="bl-split-layout bl-complaint-create-layout">
    <section class="card bl-form-card"><div class="kicker">LAPORKAN PRODUK</div><h2>{{ $item->product_name }}</h2><p class="lead">Maksimal refund: Rp{{ number_format($item->subtotal,0,',','.') }}</p>
        <form method="post" enctype="multipart/form-data" action="{{ route('complaints.store',$item) }}" class="stack">@csrf
            <div class="field"><label for="reason">Alasan komplain</label><select id="reason" name="reason" required>@foreach(['Barang kurang segar','Produk rusak','Barang tidak sesuai','Jumlah kurang'] as $reason)<option value="{{ $reason }}" @selected(old('reason')===$reason)>{{ $reason }}</option>@endforeach</select></div>
            <div class="field"><label for="description">Ceritakan kondisi barang</label><textarea id="description" name="description" rows="5" maxlength="2000" required placeholder="Contoh: Bayam yang diterima sudah layu dan sebagian rusak...">{{ old('description') }}</textarea></div>
            <div class="field"><label for="requested_amount_display">Nominal refund yang diminta (Rp)</label><div class="rupiah-field"><span>Rp</span><input id="requested_amount_display" type="text" data-rupiah-display data-rupiah-target="requested_amount_raw" placeholder="Contoh: 45.000" inputmode="numeric" required></div><input id="requested_amount_raw" type="hidden" name="requested_amount" value="{{ old('requested_amount',(int)$item->subtotal) }}"><small class="muted">Titik rupiah otomatis · Maksimal Rp{{ number_format($item->subtotal,0,',','.') }}</small></div>
            <div class="field"><label for="complaint-evidence">Foto bukti kondisi produk (wajib)</label><input type="file" id="complaint-evidence" name="evidence" accept="image/jpeg,image/png,image/webp" required><p class="muted small">JPG, PNG, WEBP · Maksimal 5 MB.</p></div>
            <button class="btn bl-full-btn" type="submit">✳ Kirim komplain ke pedagang</button>
        </form>
    </section>
    <aside class="card bl-photo-editor"><div class="kicker">PRATINJAU FOTO BUKTI</div><h2>Foto yang akan dilampirkan</h2>
        <div class="bl-evidence-preview"><img id="complaint-preview" src="{{ asset('images/produk-pasar.jpg') }}" alt="Pratinjau foto bukti"><span id="complaint-filename">Foto bukti belum dipilih</span></div>
        <div class="bl-soft-note">🔒 Foto disimpan sebagai bukti komplain. Penjual hanya menerima keluhan untuk produk dari lapaknya. Admin hanya terlibat jika terjadi sengketa.</div>
    </aside>
</div>
<script>
(function(){const input=document.getElementById('complaint-evidence');const preview=document.getElementById('complaint-preview');let current=null;
input.addEventListener('change',()=>{const file=input.files&&input.files[0];if(!file)return;
if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>5*1024*1024){alert('Pilih foto JPG, PNG, WEBP maksimal 5 MB');input.value='';return;}
if(current)URL.revokeObjectURL(current);current=URL.createObjectURL(file);preview.src=current;document.getElementById('complaint-filename').textContent='✓ '+file.name;});})();
</script>
@endsection