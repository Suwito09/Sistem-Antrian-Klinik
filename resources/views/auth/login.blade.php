@extends('layouts.app')

@section('content')
<h1>Masuk</h1>
<form method="POST" action="{{ route('login') }}" class="kartu">
    @csrf
    <label for="email">Email</label>
    <input id="email" name="email" type="email" required value="{{ old('email') }}">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required>
    <p><label><input type="checkbox" name="remember" value="1"> Ingat saya</label></p>
    <button type="submit">Masuk</button>
</form>
<p>Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
<p class="meta">Akun demo (password: demo1234): admin@demo.local · petugas@demo.local · pasien@demo.local</p>
@endsection
