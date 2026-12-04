@extends('layouts.app')
@section('title','Kelola Pasar dan Lapak')
@section('content')
<section class="bl-hero bl-hero-market">
    <div><span class="bl-eyebrow">BELANJAIN · MANAJEMEN PASAR</span>
        <h1>Pasar & <em>lapak.</em></h1>
        <p>Kelola pasar tradisional sekaligus lihat pedagang dan semua lapak yang bergabung dalam setiap pasar.</p>
        <div class="bl-hero-stats"><strong>{{ $markets->count() }}</strong><span>Pasar terdaftar</span><strong>{{ $markets->sum('shops_count') }}</strong><span>Total lapak</span></div>
    </div>
    <div class="bl-hero-photo"><img src="{{ asset('images/pasar-sayur.jpg') }}" alt="Suasana pasar tradisional"></div>
</section>
<div class="bl-split-layout">
    <section class="card bl-form-card">
        <div class="bl-form-icon">⌘</div><div class="kicker">DATA PASAR</div>
        <h2>Tambah pasar baru</h2><p class="lead">Isi informasi pasar. Lapak baru didaftarkan melalui menu Pedagang & Lapak.</p>
        <form method="post" action="{{ route('admin.markets.store') }}" class="stack">@csrf
            <div class="field"><label for="name">Nama pasar</label><input id="name" name="name" maxlength="150" value="{{ old('name') }}" placeholder="Contoh: Pasar Segar Pamulang" required></div>
            <div class="field"><label for="address">Alamat pasar</label><textarea id="address" name="address" rows="2" placeholder="Alamat lengkap" required>{{ old('address') }}</textarea></div>
            <div class="field"><label for="area">Area atau kecamatan</label><input id="area" name="area" value="{{ old('area') }}" placeholder="Contoh: Pamulang"></div>
            <div class="field-row"><div class="field"><label for="latitude">Latitude (opsional)</label><input id="latitude" name="latitude" type="number" step="any" value="{{ old('latitude') }}"></div>
            <div class="field"><label for="longitude">Longitude (opsional)</label><input id="longitude" name="longitude" type="number" step="any" value="{{ old('longitude') }}"></div></div>
            <button class="btn bl-full-btn">✳ Simpan Pasar</button>
        </form>
    </section>
    <section class="bl-market-list">
        <div class="bl-heading-line"><div><div class="kicker">KATALOG ADMIN</div><h2>Daftar pasar terdaftar</h2></div><span class="pill">{{ $markets->count() }} pasar</span></div>
        @forelse($markets as $market)
            <article class="card bl-market-detail-card">
                <div class="bl-market-card-head">
                    <div class="bl-market-initial">{{ mb_strtoupper(mb_substr($market->name,0,1)) }}</div>
                    <div class="bl-market-name"><h3>{{ $market->name }}</h3><p>{{ $market->area ?: $market->address }}</p>
                        <div class="bl-badges"><span class="pill {{ $market->is_active?'':'warn' }}">{{ $market->is_active?'Aktif':'Nonaktif' }}</span><span class="pill gray">{{ $market->shops_count }} lapak</span></div>
                    </div>
                    <form method="post" action="{{ route('admin.markets.toggle',$market) }}">@csrf<button class="btn small secondary">{{ $market->is_active?'Nonaktifkan':'Aktifkan' }}</button></form>
                </div>
                <details class="bl-lapak-details" {{ $loop->first ? 'open' : '' }}>
                    <summary>👥 Lihat nama lapak & pedagang <span>{{ $market->shops_count }} lapak</span></summary>
                    @forelse($market->shops as $shop)
                        <div class="bl-lapak-item"><div><strong>🏪 {{ $shop->name }}</strong><p>Pedagang: {{ $shop->seller?->name ?? 'Akun tidak tersedia' }} · {{ $shop->category ?: 'Umum' }}</p></div>
                            <div class="bl-badges"><span class="pill gray">{{ $shop->products_count }} produk</span><span class="pill {{ $shop->is_active ? '' : 'warn' }}">{{ $shop->is_active ? 'Aktif' : 'Nonaktif' }}</span></div></div>
                    @empty <p class="muted bl-empty-line">Belum ada lapak di pasar ini. Buka menu Pedagang & Lapak untuk mendaftarkan pedagang baru.</p> @endforelse
                    <a class="bl-text-link" href="{{ route('markets.catalog',$market) }}" target="_blank" rel="noopener">Lihat katalog pasar ↗</a>
                </details>
            </article>
        @empty
            <div class="card bl-empty-state">🏪<h3>Belum ada pasar</h3><p>Tambahkan pasar pertama agar pelanggan bisa berbelanja.</p></div>
        @endforelse
    </section>
</div>
@endsection