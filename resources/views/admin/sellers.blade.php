@extends('layouts.app')
@section('title','Pedagang dan Undangan')
@section('content')
<section class="bl-hero bl-hero-invite"><div><span class="bl-eyebrow">AKTIVASI PEDAGANG · ADMIN</span><h1>Lapak baru, <em>peluang baru.</em></h1>
    <p>Daftarkan pedagang, pilih pasar, dan kirim undangan rahasia agar pedagang membuat password sendiri.</p></div>
    <div class="bl-hero-art">✳<span>Pedagang membuat akun<br>melalui tautan pribadi.</span></div></section>
@if(session('invitation_url'))
    <div class="card bl-invite-result"><div><span class="kicker">UNDANGAN BERHASIL DIBUAT</span><h3>Tautan aktivasi pribadi</h3><p class="muted">Tautan ini hanya tampil setelah pembuatan/kirim ulang. Jangan dibagikan di grup publik.</p></div>
    <div class="bl-copy-field"><input id="seller-invite-link" readonly aria-label="Tautan aktivasi pedagang" value="{{ session('invitation_url') }}"><button class="btn" type="button" onclick="belanjainSalinUndangan('seller-invite-link', this)">Salin tautan</button><a class="btn secondary" href="{{ session('invitation_url') }}" target="_blank" rel="noopener noreferrer">Buka Aktivasi ↗</a></div></div>
@endif
<div class="bl-step-grid">
    <div><strong>01</strong><h3>Admin mendaftarkan</h3><p>Nama, email, pasar, dan lapak disimpan dengan status menunggu aktivasi.</p></div>
    <div><strong>02</strong><h3>Undangan dikirim</h3><p>Untuk demo di satu laptop, klik Buka Aktivasi tanpa harus logout Admin atau memakai Incognito.</p></div>
    <div><strong>03</strong><h3>Pedagang mengaktifkan</h3><p>Penerima membuat password sendiri; tautan berlaku 48 jam dan hanya digunakan sekali.</p></div>
</div>
<div class="bl-split-layout">
    <section class="card bl-form-card"><div class="kicker">TAMBAH PEDAGANG</div><h2>Undang pedagang</h2>
        <form class="stack" method="post" action="{{ route('admin.sellers.invite') }}">@csrf
            <div class="field"><label>Nama pedagang</label><input name="name" value="{{ old('name') }}" required placeholder="Nama lengkap"></div>
            <div class="field"><label>Email pedagang</label><input name="email" type="email" value="{{ old('email') }}" required placeholder="nama@email.com"></div>
            <div class="field"><label>Nomor HP / WhatsApp</label><input name="phone" value="{{ old('phone') }}" placeholder="08..."></div>
            <div class="field"><label>Nama lapak</label><input name="shop_name" value="{{ old('shop_name') }}" required placeholder="Contoh: Lapak Bu Nani"></div>
            <x-market-category-select type="shop" label="Kategori lapak" :selected="old('category', 'Sayuran & Bumbu')" />
            <div class="field"><label>Lokasi pasar</label><select name="market_id" required><option value="">Pilih pasar</option>@foreach($markets as $market)<option value="{{ $market->id }}" @selected(old('market_id')==$market->id)>{{ $market->name }}</option>@endforeach</select></div>
            <button class="btn bl-full-btn">Kirim Undangan Aktivasi</button>
        </form>
    </section>
    <section class="card"><div class="kicker">DATA PEDAGANG</div><h2>Lapak terdaftar</h2><p class="lead">Pedagang yang belum aktivasi dapat dikirim ulang undangannya.</p>
        @forelse($shops as $shop)
            <div class="bl-person-row"><div class="bl-person-icon">🏪</div><div class="bl-person-detail"><strong>{{ $shop->name }}</strong><p>{{ $shop->seller->name }} · {{ $shop->market->name }}</p><span class="muted small">{{ $shop->seller->email }}</span></div>
                <div class="bl-person-actions"><span class="pill {{ $shop->seller->status==='pending'?'warn':'' }}">{{ $shop->seller->status==='pending'?'Belum aktivasi':'Aktif' }}</span>
                    @if($shop->seller->status==='pending')<form method="post" action="{{ route('admin.sellers.resend',$shop->seller) }}">@csrf<button class="btn small secondary">Undang ulang</button></form>@endif
                    <form method="post" action="{{ route('admin.shops.toggle',$shop) }}">@csrf<button class="btn small white">{{ $shop->is_active?'Nonaktifkan lapak':'Aktifkan lapak' }}</button></form>
                </div></div>
        @empty <div class="bl-empty-state">Belum ada pedagang terdaftar.</div> @endforelse
    </section>
</div>
<div class="bl-soft-note">💻 <strong>Demo satu laptop:</strong> gunakan <code>APP_URL=http://127.0.0.1:8000</code> pada file <code>.env</code>, jalankan <code>php artisan serve</code>, lalu klik <strong>Buka Aktivasi</strong>. Halaman aktivasi dibuka di tab baru meskipun Admin masih login. Akun akan menjadi aktif setelah penerima membuat password; sesi Admin tidak otomatis berganti.</div>
<script>
function belanjainSalinUndangan(id, tombol) {
    const input = document.getElementById(id);
    if (!input) return;
    const salinFallback = () => {
        input.focus(); input.select(); input.setSelectionRange(0, input.value.length);
        const berhasil = document.execCommand('copy');
        if (!berhasil) throw new Error('Clipboard tidak tersedia');
    };
    (async () => {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(input.value);
            } else {
                salinFallback();
            }
            tombol.textContent = 'Tautan tersalin ✓';
        } catch (error) {
            input.focus(); input.select();
            tombol.textContent = 'Tekan Ctrl+C untuk salin';
        }
    })();
}
</script>
@endsection