@extends('layouts.activation')

@section('title', 'Aktivasi Berhasil')

@section('content')

<section class="auth-layout">

    <div class="auth-art">
        <strong>
            Selamat bergabung<br>
            di Belanjain.
        </strong>
    </div>

    <div class="auth-form">

        <div class="kicker">
            AKTIVASI BERHASIL
        </div>

        <h1>Akun sudah aktif.</h1>

        <p class="lead">
            Akun {{ $accountRole === 'kurir' ? 'kurir' : 'pedagang' }}
            berhasil diaktifkan.
        </p>

        <p class="lead">
            Browser ini masih memiliki sesi akun lain.
            Buka halaman masuk di browser lain atau
            jendela Incognito untuk masuk menggunakan
            akun yang baru diaktifkan.
            Sesi akun sebelumnya tetap aman.
        </p>

        <div class="field">

            <label>Alamat halaman masuk</label>

            <input type="text"
                   readonly
                   value="{{ route('login') }}"
                   onclick="this.select()">

        </div>

    </div>

</section>

@endsection