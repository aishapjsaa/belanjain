@extends('layouts.app')
@section('title',$product->name)
@section('content')
<div style="margin-bottom:24px"><a class="text-action" href="{{ route('markets.catalog',$product->shop->market) }}">← Kembali ke katalog {{ $product->shop->market->name }}</a></div>
<div class="grid two" style="align-items:stretch;gap:28px">
    <div><img class="photo-detail" src="{{ $product->image_path ? \Illuminate\Support\Facades\Storage::url($product->image_path) : asset('images/'.(str_contains(mb_strtolower($product->category ?? ''),'buah')?'buah-prototype.jpg':(str_contains(mb_strtolower($product->category ?? ''),'bumbu')?'bumbu-prototype.jpg':'sayur-prototype.jpg'))) }}" alt="{{ $product->name }}"></div>
    <div class="card bj-product-detail-info">
        <div class="kicker">✳ &nbsp; {{ strtoupper($product->category) }} / {{ $product->shop->name }}</div>
        <h1>{{ $product->name }}</h1>
        <p class="lead">{{ $product->description ?: 'Pilihan segar dari pedagang pasar tradisional. Belanja secukupnya, nikmati kesegarannya di rumah.' }}</p>
        <div class="amount">Rp{{ number_format($product->price,0,',','.') }} <span class="muted small">/ {{ $product->unit }}</span></div>
        <div style="padding:15px 18px;margin:14px 0 24px;background:#edf2e8;border-radius:12px"><div class="kicker">KETERSEDIAAN PRODUK</div><p style="margin:7px 0 0">{{ $product->stock > 0 ? 'Tersedia · '.$product->stock.' '.$product->unit.' di lapak' : 'Stok habis · Tidak dapat dibeli' }}</p></div>
        @if($product->stock===0)
            <p class="pill warn">Stok habis</p>
        @else
            @auth
                @if(auth()->user()->role==='pelanggan')
                    <form method="post" action="{{ route('cart.add',$product) }}" class="stack">@csrf
                        <div class="field"><label>Berapa banyak yang kamu butuhkan?</label><input type="number" name="quantity" min="1" max="{{ $product->stock }}" value="1" required></div>
                        <button class="btn block" type="submit">Tambahkan ke Keranjang &nbsp; ↗</button>
                        <p class="small muted">Setelah ditambahkan, kamu tetap berada di halaman produk.</p>
                    </form>
                @endif
            @else
                <a href="{{ route('login') }}" class="btn">Masuk untuk mulai belanja</a>
            @endauth
        @endif
        <div style="border-top:1px solid #e5e8df;margin-top:25px;padding-top:20px" class="small muted">✳ Produk dari lapak aktif dalam satu pasar. Pembelian multi-lapak akan dihitung menjadi satu pesanan.</div>
    </div>
</div>
@endsection
