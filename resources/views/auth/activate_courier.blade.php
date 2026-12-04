@extends('layouts.activation')

@section('title','Aktivasi Kurir')

@section('content')

<section class="auth-layout">

    <div class="auth-art">
        <strong>
            Satu pengantaran,<br>
            banyak lapak.
        </strong>
    </div>

    <div class="auth-form">

        <div class="kicker">
            AKTIVASI AKUN KURIR
        </div>

        <h1>Selamat bergabung.</h1>

        <p class="lead">
            {{ $invite->courier->name }}
            ({{ $invite->courier->email }}),
            buat password sendiri untuk mengakses
            tugas pengiriman.
        </p>

        <form method="post"
              action="{{ route('courier.activation.submit', $token) }}"
              class="stack">

            @csrf

            <div class="field">
                <label>Password baru</label>

                <input type="password"
                       name="password"
                       minlength="8"
                       autocomplete="new-password"
                       required>
            </div>

            <div class="field">
                <label>Konfirmasi password</label>

                <input type="password"
                       name="password_confirmation"
                       minlength="8"
                       autocomplete="new-password"
                       required>
            </div>

            <button type="submit" class="btn block">
                Aktifkan Akun Kurir →
            </button>

        </form>

    </div>

</section>

@endsection