@extends('layouts.app')
@section('title', $product ? 'Edit Produk' : 'Tambah Produk')
@section('content')
<section class="bl-form-heading"><div><span class="kicker">{{ strtoupper($shop->name) }} · MANAJEMEN PRODUK</span>
    <h1>{{ $product ? 'Edit' : 'Tambah' }} <em>produk pasar.</em></h1>
    <p class="lead">Buat etalase produk yang menarik dengan foto asli, harga yang jelas, dan informasi stok terbaru.</p></div>
    <a href="{{ route('seller.products') }}" class="btn secondary">← Kembali ke produk</a></section>
<form method="post" enctype="multipart/form-data" action="{{ $product ? route('seller.product.update',$product) : route('seller.product.store') }}" class="bl-product-form-layout">
    @csrf @if($product) @method('PUT') @endif
    <section class="card bl-product-editor">
        <div class="bl-form-section-head"><span class="bl-section-number">01</span><div><h2>Informasi produk</h2><p class="lead">Informasi yang dilihat pelanggan saat belanja.</p></div></div>
        <div class="field"><label for="product-name">Nama produk</label><input id="product-name" name="name" required maxlength="150" placeholder="Contoh: Bayam Hijau Segar" value="{{ old('name',$product?->name) }}"></div>
        <div class="field-row">
            <x-market-category-select type="product" label="Kategori produk" :selected="old('category', $product?->category)" />
            <div class="field"><label for="product-unit">Satuan</label><select id="product-unit" name="unit" required>@foreach(['kg','gram','ikat','buah','pcs','pak','liter'] as $unit)<option value="{{ $unit }}" @selected(old('unit',$product?->unit ?? 'kg')===$unit)>{{ $unit }}</option>@endforeach</select></div>
        </div>
        <div class="field-row"><div class="field"><label for="price_display">Harga (Rp)</label><div class="rupiah-field"><span>Rp</span><input id="price_display" type="text" data-rupiah-display data-rupiah-target="product-price-raw" inputmode="numeric" placeholder="30.000" required></div><input id="product-price-raw" type="hidden" name="price" value="{{ old('price',(int)($product?->price ?? 10000)) }}"></div>
            <div class="field"><label for="product-stock">Stok tersedia</label><input id="product-stock" type="number" min="0" max="999999" name="stock" value="{{ old('stock',$product?->stock ?? 0) }}" required></div></div>
        <div class="field"><label for="product-description">Deskripsi produk</label><textarea id="product-description" name="description" rows="4" maxlength="3000" placeholder="Ceritakan kualitas, ukuran, dan kondisi produk...">{{ old('description',$product?->description) }}</textarea></div>
        <div class="bl-soft-note" style="margin:0">💡 Harga yang sudah tercatat dalam pesanan pelanggan tidak berubah walaupun kamu mengubah harga produk saat ini.</div>
    </section>
    <aside class="card bl-photo-editor"><div class="bl-form-section-head"><span class="bl-section-number">02</span><div><h2>Foto produk</h2><p class="lead">{{ $product ? 'Foto lama akan dipertahankan jika kamu tidak menggantinya.' : 'Foto wajib untuk produk baru.' }}</p></div></div>
        <label class="bl-photo-drop" for="product-photo-input" id="product-photo-label">
            <img id="product-photo-preview" src="{{ $product?->image_path ? \Illuminate\Support\Facades\Storage::url($product->image_path) : asset('images/produk-pasar.jpg') }}" alt="Pratinjau foto produk">
            <span class="bl-photo-overlay"><strong>📷 Pilih foto produk</strong><small>Klik untuk mengunggah / mengganti foto</small></span>
        </label>
        <input id="product-photo-input" name="image" type="file" accept="image/jpeg,image/png,image/webp" {{ $product ? '' : 'required' }} style="display:block;width:100%;padding:12px;border:1px solid #d5e1d2;border-radius:12px;background:white" aria-describedby="photo-help">
        <p id="photo-help" class="muted small">JPG, PNG atau WEBP · Maksimal 5 MB. Foto akan terlihat otomatis setelah dipilih.</p>
        <p id="product-photo-filename" class="bl-filename">{{ $product?->image_path ? 'Foto saat ini tersedia' : 'Belum ada foto yang dipilih' }}</p>
        <button type="submit" class="btn bl-full-btn">{{ $product ? 'Simpan perubahan' : 'Publikasikan produk' }} →</button>
        <a class="btn secondary bl-full-btn" href="{{ route('seller.products') }}">Batal</a>
    </aside>
</form>
<script>
(function () {
 const input=document.getElementById('product-photo-input');
 const preview=document.getElementById('product-photo-preview');
 const filename=document.getElementById('product-photo-filename');
 let previewURL=null;
 input.addEventListener('change', function () {
   const file=this.files && this.files[0];
   if (!file) return;
   if (!['image/jpeg','image/png','image/webp'].includes(file.type)) {alert('Format foto harus JPG, PNG, atau WEBP.');this.value='';return;}
   if (file.size > 5*1024*1024) {alert('Ukuran foto maksimal 5 MB.');this.value='';return;}
   if (previewURL) URL.revokeObjectURL(previewURL);
   previewURL=URL.createObjectURL(file);
   preview.src=previewURL;
   filename.textContent='✓ '+file.name+' — foto siap diunggah';
   document.getElementById('product-photo-label').classList.add('has-new-photo');
 });
})();
</script>
@endsection