@extends('layouts.activation')

@section('title','Aktivasi Pedagang')

@section('content')

<section class="auth-layout">

    <div class="auth-art">
        <strong>
            Selamat datang<br>
            di pasar digital.
        </strong>
    </div>

    <div class="auth-form">

        <div class="kicker">
            AKTIVASI PENJUAL
        </div>

        <h1>Aktifkan akun.</h1>

        <p class="lead">
            {{ $invite->seller->name }}
            ({{ $invite->seller->email }}),
            buat password pribadimu.
            Admin tidak perlu mengetahui password.
        </p>

        <form method="post"
              action="{{ route('activation.submit', $token) }}"
              class="stack">

            @csrf

            <div class="field">
                <label>Password baru (min. 8)</label>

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
                Aktifkan Akun →
            </button>

        </form>

    </div>

</section>

@endsection