@extends('layouts.app')

@section('content')
<h1>Daftar Akun Pasien</h1>
<form method="POST" action="{{ route('register') }}" class="kartu">
    @csrf
    <label for="name">Nama lengkap</label>
    <input id="name" name="name" required maxlength="100" value="{{ old('name') }}">
    <label for="email">Email</label>
    <input id="email" name="email" type="email" required value="{{ old('email') }}">
    <label for="password">Password (min. 8 karakter)</label>
    <input id="password" name="password" type="password" required>
    <label for="password_confirmation">Ulangi password</label>
    <input id="password_confirmation" name="password_confirmation" type="password" required>
    <button type="submit">Daftar sebagai pasien</button>
</form>
<p class="meta">Pendaftaran publik hanya membuat akun pasien. Akun petugas dan admin dibuat oleh admin klinik.</p>
@endsection
