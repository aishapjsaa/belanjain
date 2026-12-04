@extends('layouts.app')

@section('title', 'Kurir dan Undangan')

@section('content')

<section class="bl-hero bl-hero-invite">

    <div>
        <span class="bl-eyebrow">
            OPERASIONAL PENGIRIMAN · ADMIN
        </span>

        <h1>Kurir <em>pasar.</em></h1>

        <p>
            Admin mendaftarkan kurir, menentukan pasar tugas,
            serta mengelola status akun kurir.
            Satu kurir tersedia akan ditugaskan otomatis
            setelah seluruh lapak siap.
        </p>
    </div>

    <div class="bl-hero-art">
        🛵
        <span>
            Satu pesanan,<br>
            satu kurir.
        </span>
    </div>

</section>

@if(session('courier_invitation_url'))

    <div class="card bl-invite-result">

        <div>

            <span class="kicker">
                TAUTAN AKTIVASI BARU
            </span>

            <h3>Undangan kurir</h3>

            <p class="muted">
                Kirim pribadi kepada kurir,
                jangan dipublikasikan.
            </p>

        </div>

        <div class="bl-copy-field">

            <input id="courier-invite-link"
                   readonly
                   value="{{ session('courier_invitation_url') }}">

            <button class="btn"
                    type="button"
                    onclick="belanjainSalinUndangan('courier-invite-link', this)">

                Salin tautan

            </button>

            <a class="btn secondary"
               href="{{ session('courier_invitation_url') }}"
               target="_blank"
               rel="noopener noreferrer">

                Buka Aktivasi ↗

            </a>

        </div>

    </div>

@endif

<div class="bl-split-layout">

    {{-- FORM PENDAFTARAN KURIR --}}

    <section class="card bl-form-card">

        <span class="kicker">
            PENDAFTARAN
        </span>

        <h2>Undang kurir baru</h2>

        <p class="lead">
            Kurir membuat password sendiri melalui
            tautan sekali pakai yang berlaku 48 jam.
        </p>

        <form class="stack"
              method="post"
              action="{{ route('admin.couriers.store') }}">

            @csrf

            <div class="field">

                <label>Nama kurir</label>

                <input name="name"
                       value="{{ old('name') }}"
                       maxlength="120"
                       required
                       placeholder="Nama lengkap">

            </div>

            <div class="field">

                <label>Alamat email</label>

                <input type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       placeholder="nama@email.com">

            </div>

            <div class="field">

                <label>Nomor WhatsApp</label>

                <input name="phone"
                       value="{{ old('phone') }}"
                       placeholder="08...">

            </div>

            <div class="field">

                <label>Pasar tugas</label>

                <select name="market_id" required>

                    <option value="">
                        Pilih pasar tugas
                    </option>

                    @foreach($markets as $market)

                        <option value="{{ $market->id }}"
                            @selected(old('market_id') == $market->id)>

                            {{ $market->name }}

                        </option>

                    @endforeach

                </select>

            </div>

            <button class="btn bl-full-btn"
                    type="submit">

                Buat Undangan Aktivasi

            </button>

        </form>

    </section>

    {{-- DAFTAR KURIR --}}

    <section class="card">

        <span class="kicker">
            OPERASIONAL
        </span>

        <h2>Kurir terdaftar</h2>

        <p class="lead">
            Kelola status akun dan ketersediaan kurir.
            Kurir nonaktif tidak dapat menerima tugas pengiriman.
        </p>

        @forelse($couriers as $profile)

            <div class="bl-person-row">

                <div class="bl-person-icon">
                    🛵
                </div>

                <div class="bl-person-detail">

                    <strong>
                        {{ $profile->user->name }}
                    </strong>

                    <p>
                        {{ $profile->market->name }}
                    </p>

                    <span class="muted small">
                        {{ $profile->user->email }}
                    </span>

                </div>

                <div class="bl-person-actions">

                    {{-- BELUM AKTIVASI --}}

                    @if($profile->user->status === 'pending')

                        <span class="pill warn">
                            Belum aktivasi
                        </span>

                        <form method="post"
                              action="{{ route('admin.couriers.resend', $profile->user) }}">

                            @csrf

                            <button type="submit"
                                    class="btn small secondary">

                                Undang ulang

                            </button>

                        </form>

                    {{-- AKUN NONAKTIF --}}

                    @elseif($profile->user->status === 'inactive')

                        <span class="pill courier-inactive">
                            Nonaktif
                        </span>

                        <form method="post"
                              action="{{ route('admin.couriers.toggle', $profile->user) }}"
                              onsubmit="return confirm('Aktifkan kembali akun kurir ini?')">

                            @csrf

                            <button type="submit"
                                    class="btn small secondary">

                                Aktifkan kembali

                            </button>

                        </form>

                    {{-- AKUN AKTIF --}}

                    @elseif($profile->user->status === 'active')

                        @if($profile->user->has_active_task)

                            <span class="pill warn">
                                Sedang bertugas
                            </span>

                            <button class="btn small courier-disabled"
                                    type="button"
                                    disabled>

                                Nonaktifkan

                            </button>

                            <span class="muted courier-task-note">
                                Selesaikan tugas dahulu
                            </span>

                        @else

                            @if($profile->is_available)

                                <span class="pill">
                                    Tersedia
                                </span>

                            @else

                                <span class="pill gray">
                                    Istirahat
                                </span>

                            @endif

                            <form method="post"
                                  action="{{ route('admin.couriers.toggle', $profile->user) }}"
                                  onsubmit="return confirm('Nonaktifkan akun kurir ini? Kurir tidak dapat login atau menerima tugas baru.')">

                                @csrf

                                <button type="submit"
                                        class="btn small courier-deactivate">

                                    Nonaktifkan

                                </button>

                            </form>

                        @endif

                    @else

                        <span class="pill gray">
                            Status tidak diketahui
                        </span>

                    @endif

                </div>

            </div>

        @empty

            <div class="bl-empty-state">

                Belum ada kurir.
                Daftarkan kurir pertama untuk memulai
                pengiriman otomatis.

            </div>

        @endforelse

    </section>

</div>

<div class="bl-soft-note">

    🛵 <strong>Pengelolaan kurir:</strong>

    Kurir yang dinonaktifkan tidak dapat login
    maupun menerima pesanan baru.
    Riwayat pengiriman tetap tersimpan.
    Kurir yang sedang bertugas harus menyelesaikan
    pengiriman sebelum dinonaktifkan.

</div>

<style>

    .courier-inactive {
        background: #fbe8e8 !important;
        color: #a33f3f !important;
    }

    .courier-deactivate {
        background: #fff0f0 !important;
        color: #a33f3f !important;
        border: 1px solid #e9c5c5 !important;
        transition: all .2s ease;
    }

    .courier-deactivate:hover {
        background: #a33f3f !important;
        color: #ffffff !important;
        border-color: #a33f3f !important;
    }

    .courier-disabled {
        background: #eeeeea !important;
        color: #999999 !important;
        border: 1px solid #ddddda !important;
        cursor: not-allowed !important;
        opacity: .8;
    }

    .courier-task-note {
        font-size: 10px;
        text-align: right;
    }

</style>

<script>

function belanjainSalinUndangan(id, tombol) {

    const input = document.getElementById(id);

    if (!input) return;

    const salinFallback = () => {

        input.focus();
        input.select();

        input.setSelectionRange(
            0,
            input.value.length
        );

        const berhasil = document.execCommand('copy');

        if (!berhasil) {
            throw new Error('Clipboard tidak tersedia');
        }

    };

    (async () => {

        try {

            if (
                navigator.clipboard &&
                window.isSecureContext
            ) {

                await navigator.clipboard.writeText(
                    input.value
                );

            } else {

                salinFallback();

            }

            tombol.textContent = 'Tautan tersalin ✓';

        } catch (error) {

            input.focus();
            input.select();

            tombol.textContent = 'Tekan Ctrl+C untuk salin';

        }

    })();

}

</script>

@endsection