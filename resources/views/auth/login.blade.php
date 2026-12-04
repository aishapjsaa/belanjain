@extends('layouts.app')
@section('title','Masuk Akun')
@section('content')
<section class="auth-layout"><div class="auth-art"><strong>Selamat datang<br>di pasar digital.</strong></div><div class="auth-form">
 <div class="kicker">BELANJAIN • AKUN</div><h1>Masuk ke Belanjain.</h1><p class="lead">Masuk menggunakan akun pelanggan, penjual, atau Admin.</p>
 <form method="post" action="{{ route('login.submit') }}" class="stack">@csrf
  <div class="field"><label>Email</label><input name="email" type="email" value="{{ old('email') }}" required autocomplete="username"></div>
  <div class="field"><label>Password</label><input name="password" type="password" required autocomplete="current-password"></div>
  <button class="btn block">Masuk →</button></form>
 <p class="lead" style="margin-top:22px">Belum punya akun pelanggan? <a class="highlight" href="{{ route('register') }}"><strong>Daftar di sini</strong></a></p>
</div></section>
@endsection
