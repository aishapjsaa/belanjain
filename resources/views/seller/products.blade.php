@extends('layouts.app')
@section('title','Produk & Stok')
@section('content')
<section class="bl-hero bl-hero-products"><div><span class="bl-eyebrow">ETALASE LAPAK · {{ strtoupper($shop->name) }}</span><h1>Produk & <em>stok.</em></h1>
    <p>Kelola nama, harga, ketersediaan, dan foto produk pasar. Perubahan langsung terlihat pada katalog pelanggan.</p>
    <div class="bl-hero-stats"><strong>{{ $products->where('is_archived',false)->count() }}</strong><span>Produk aktif</span><strong>{{ $products->where('stock',0)->count() }}</strong><span>Stok habis</span></div>
    <a class="btn" href="{{ route('seller.product.create') }}">＋ Tambah produk baru</a></div>
    <div class="bl-hero-photo"><img src="{{ asset('images/produk-pasar.jpg') }}" alt="Produk pasar tradisional"></div>
</section>
<div class="bl-heading-line"><div><span class="kicker">CRUD · CREATE / READ / UPDATE / DELETE</span><h2>Semua produk lapak</h2></div><span class="pill gray">{{ $products->count() }} produk</span></div>
@if($products->isEmpty())
    <div class="card bl-empty-state">🥬<h3>Belum ada produk</h3><p>Tambah produk pertama beserta foto agar pelanggan bisa berbelanja.</p><a class="btn" href="{{ route('seller.product.create') }}">Tambah Produk</a></div>
@else
    <div class="bl-product-management-grid">
        @foreach($products as $product)
            <article class="card bl-product-management-card">
                <div class="bl-product-cover"><img loading="lazy" src="{{ $product->image_path ? \Illuminate\Support\Facades\Storage::url($product->image_path) : asset('images/produk-pasar.jpg') }}" alt="{{ $product->name }}">
                    <span class="bl-product-cover-pill {{ $product->is_archived?'is-muted':'' }}">{{ $product->is_archived?'Diarsip':($product->stock==0?'Stok habis':'Aktif') }}</span></div>
                <div class="bl-product-body"><span class="kicker">{{ $product->category }}</span><h3>{{ $product->name }}</h3>
                    <div class="bl-product-numbers"><div><small>HARGA</small><strong>Rp{{ number_format($product->price,0,',','.') }}</strong></div><div><small>STOK</small><strong>{{ number_format($product->stock,0,',','.') }} {{ $product->unit }}</strong></div></div>
                    <div class="bl-product-actions"><a href="{{ route('seller.product.edit',$product) }}" class="btn small">✎ Edit</a>
                    <form method="post" action="{{ route('seller.product.archive',$product) }}">@csrf<button class="btn small secondary">{{ $product->is_archived?'Aktifkan':'Arsipkan' }}</button></form>
                    <form method="post" action="{{ route('seller.product.destroy',$product) }}" onsubmit="return confirm('Hapus produk ini secara permanen? Produk yang sudah masuk pesanan/keranjang tidak bisa dihapus. Pilih OK untuk melanjutkan.')">@csrf @method('DELETE')<button class="btn small bl-danger-btn" type="submit">Hapus</button></form></div>
                </div>
            </article>
        @endforeach
    </div>
@endif
<div class="bl-soft-note">🔒 Produk yang sudah ada dalam pesanan atau keranjang tidak dapat dihapus permanen karena riwayat transaksi harus tetap utuh. Gunakan <strong>Arsipkan</strong> untuk menyembunyikannya dari katalog.</div>
@endsection