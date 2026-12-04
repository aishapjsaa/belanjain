@extends('layouts.app')
@section('title','Daftar Pelanggan')
@section('content')
<section class="auth-layout"><div class="auth-art"><strong>Segar itu<br>sesederhana di rumah.</strong></div><div class="auth-form"><div class="kicker">DAFTAR PELANGGAN</div><h1>Mulai belanja.</h1>
<form method="post" action="{{ route('register.submit') }}" class="stack">@csrf
<div class="field"><label>Nama lengkap</label><input name="name" value="{{ old('name') }}" required></div>
<div class="field"><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required></div>
<div class="field"><label>Nomor HP</label><input name="phone" value="{{ old('phone') }}"></div>
<div class="field-row"><div class="field"><label>Password (min. 8)</label><input type="password" name="password" required></div><div class="field"><label>Ulangi password</label><input type="password" name="password_confirmation" required></div></div>
<button class="btn block">Buat Akun Pelanggan →</button></form>
</div></section>
@endsection
