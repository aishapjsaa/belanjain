@extends('layouts.app')
@section('title','Belanja dari Pasar')
@section('content')
<section class="catalog-hero">
    <div><div class="kicker">BELANJAIN / KATALOG PASAR</div><h1>{{ $market->name }}</h1><p>{{ $market->address }} · Pilihan bahan segar dari lapak pedagang pasar ini.</p><a class="btn" href="{{ route('markets.index') }}">← Ganti pasar</a></div>
    <img src="{{ asset('images/sayur-prototype.jpg') }}" alt="Sayuran segar dari pasar tradisional">
</section>
<form class="bj-filterbar bl-catalog-search" action="{{ route('markets.catalog',$market) }}" method="get" aria-label="Cari dan pilih kategori produk">
    <div class="field"><label for="bj-search-products">Cari produk di pasar ini</label><input type="search" id="bj-search-products" name="q" value="{{ $q }}" placeholder="Contoh: bayam, cabai, jeruk ..." autocomplete="off"></div>
    <div class="field"><label for="bj-category-products">Kategori dagangan</label><select id="bj-category-products" name="category"><option value="">Semua kategori</option>
        @foreach($categories as $itemCategory)
            <option value="{{ $itemCategory }}" @selected($category===$itemCategory)>{{ $itemCategory }}</option>
        @endforeach
    </select></div>
    <button type="submit" class="btn">Cari produk ↗</button>
    @if($q!=='' || $category!=='')<a href="{{ route('markets.catalog',$market) }}" class="btn white">Hapus Filter</a>@endif
</form>
<div class="row section-titlebar"><div><div class="kicker">PILIHAN DARI LAPAK LOKAL</div><h2>Belanja bahan segar.</h2></div><span class="small muted">Stok diperbarui oleh masing-masing pedagang</span></div>
<div class="grid four" id="bj-product-grid">
    @forelse($products as $p)
    <article class="card product-card">
        <a href="{{ route('products.show',$p) }}"><img class="product-img" src="{{ $p->image_path ? \Illuminate\Support\Facades\Storage::url($p->image_path) : asset('images/'.(str_contains(mb_strtolower($p->category ?? ''),'buah')?'buah-prototype.jpg':(str_contains(mb_strtolower($p->category ?? ''),'bumbu')?'bumbu-prototype.jpg':'sayur-prototype.jpg'))) }}" alt="{{ $p->name }}"></a>
        <div class="product-content"><div class="kicker">{{ $p->category }} · {{ $p->shop->name }}</div><h3><a href="{{ route('products.show',$p) }}">{{ $p->name }}</a></h3>
            <small>{{ $p->stock===0?'Stok habis':'Stok '.$p->stock.' '.$p->unit }}</small>
            <div class="row" style="margin-top:17px"><div class="product-price">Rp{{ number_format($p->price,0,',','.') }}<small style="font-size:10px;font-weight:500"> / {{ $p->unit }}</small></div><a class="btn small" href="{{ route('products.show',$p) }}">Detail ↗</a></div>
        </div>
    </article>
    @empty
        <div class="card empty">Belum ada produk tersedia di pasar ini.</div>
    @endforelse
</div>
@if($products->hasPages())
<nav class="bl-pagination" aria-label="Navigasi halaman katalog">
    @if($products->onFirstPage())<span class="is-disabled">← Sebelumnya</span>
    @else <a href="{{ $products->previousPageUrl() }}">← Sebelumnya</a> @endif

    @foreach(range(max(1,$products->currentPage()-2),min($products->lastPage(),$products->currentPage()+2)) as $page)
        @if($page===$products->currentPage())
            <span class="is-current" aria-current="page">{{ $page }}</span>
        @else
            <a href="{{ $products->url($page) }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
        @endif
    @endforeach

    @if($products->hasMorePages())<a href="{{ $products->nextPageUrl() }}">Selanjutnya →</a>
    @else <span class="is-disabled">Selanjutnya →</span> @endif
</nav>
@endif
@endsection