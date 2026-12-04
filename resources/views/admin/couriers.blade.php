@extends('layouts.app')
@section('title','Kurir dan Undangan')
@section('content')
<section class="bl-hero bl-hero-invite"><div><span class="bl-eyebrow">OPERASIONAL PENGIRIMAN · ADMIN</span><h1>Kurir <em>pasar.</em></h1>
    <p>Admin mendaftarkan kurir dan pasar tugasnya. Satu kurir tersedia akan ditugaskan otomatis setelah seluruh lapak siap.</p></div><div class="bl-hero-art">🛵<span>Satu pesanan,<br>satu kurir.</span></div></section>
@if(session('courier_invitation_url'))
    <div class="card bl-invite-result"><div><span class="kicker">TAUTAN AKTIVASI BARU</span><h3>Undangan kurir</h3><p class="muted">Kirim pribadi kepada kurir, jangan dipublikasikan.</p></div>
        <div class="bl-copy-field"><input id="courier-invite-link" readonly value="{{ session('courier_invitation_url') }}"><button class="btn" type="button" onclick="belanjainSalinUndangan('courier-invite-link', this)">Salin tautan</button><a class="btn secondary" href="{{ session('courier_invitation_url') }}" target="_blank" rel="noopener noreferrer">Buka Aktivasi ↗</a></div></div>
@endif
<div class="bl-split-layout">
    <section class="card bl-form-card"><span class="kicker">PENDAFTARAN</span><h2>Undang kurir baru</h2>
        <p class="lead">Kurir membuat password sendiri melalui tautan sekali pakai yang berlaku 48 jam.</p>
        <form class="stack" method="post" action="{{ route('admin.couriers.store') }}">@csrf
            <div class="field"><label>Nama kurir</label><input name="name" value="{{ old('name') }}" maxlength="120" required placeholder="Nama lengkap"></div>
            <div class="field"><label>Alamat email</label><input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com"></div>
            <div class="field"><label>Nomor WhatsApp</label><input name="phone" value="{{ old('phone') }}" placeholder="08..."></div>
            <div class="field"><label>Pasar tugas</label><select name="market_id" required><option value="">Pilih pasar tugas</option>@foreach($markets as $market)<option value="{{ $market->id }}" @selected(old('market_id')==$market->id)>{{ $market->name }}</option>@endforeach</select></div>
            <button class="btn bl-full-btn" type="submit">Buat Undangan Aktivasi</button>
        </form>
    </section>
    <section class="card"><span class="kicker">OPERASIONAL</span><h2>Kurir terdaftar</h2><p class="lead">Ketersediaan kurir ditentukan oleh status akun dan tugas aktifnya.</p>
        @forelse($couriers as $profile)
            <div class="bl-person-row"><div class="bl-person-icon">🛵</div><div class="bl-person-detail"><strong>{{ $profile->user->name }}</strong><p>{{ $profile->market->name }}</p><span class="muted small">{{ $profile->user->email }}</span></div>
            <div class="bl-person-actions"><span class="pill {{ $profile->user->status==='pending'?'warn':($profile->is_available?'':'gray') }}">{{ $profile->user->status==='pending'?'Belum aktivasi':($profile->is_available?'Tersedia':'Sedang bertugas / istirahat') }}</span>
                @if($profile->user->status==='pending')<form method="post" action="{{ route('admin.couriers.resend',$profile->user) }}">@csrf<button class="btn small secondary">Undang ulang</button></form>@endif
            </div></div>
        @empty <div class="bl-empty-state">Belum ada kurir. Daftarkan kurir pertama untuk memulai pengiriman otomatis.</div> @endforelse
    </section>
</div>
<div class="bl-soft-note">💻 <strong>Demo satu laptop:</strong> gunakan <code>APP_URL=http://127.0.0.1:8000</code> pada file <code>.env</code> dan jalankan <code>php artisan serve</code>. Ketika link undangan dibuat, klik <strong>Buka Aktivasi</strong> untuk membuat password tanpa Incognito dan tanpa logout Admin. Setelah selesai, Admin tetap login di tab sebelumnya.</div>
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