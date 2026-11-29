<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Klinik Sehat' }} — Sistem Antrian Klinik</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header>
    <div class="wrap">
        <a class="logo" href="{{ route('home') }}">Klinik<span>Sehat</span></a>
        <nav>
            <a href="{{ route('home') }}">Poli</a>
            @auth
                <a href="{{ route('antrian.saya') }}">Antrian Saya</a>
                @if(auth()->user()->isPetugas())
                    <a href="{{ route('petugas.board') }}">Papan Antrian</a>
                @endif
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}">Admin</a>
                    <a href="{{ route('admin.poli') }}">Poli &amp; Dokter</a>
                    <a href="{{ route('admin.users') }}">Pengguna</a>
                @endif
                <span class="nama">{{ auth()->user()->name }} ({{ auth()->user()->role }})</span>
                <form class="inline" method="POST" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="link">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}">Masuk</a>
                <a href="{{ route('register') }}">Daftar</a>
            @endauth
        </nav>
    </div>
</header>
<main>
    @if(session('sukses'))<div class="alert sukses">{{ session('sukses') }}</div>@endif
    @if($errors->any())
        <div class="alert error"><strong>Periksa lagi isian Anda:</strong>
            <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
<footer>
    Klinik Sehat — Sistem Antrian Klinik. Ambil nomor antrian hari ini sampai 7 hari ke depan. Belum ada notifikasi SMS/WhatsApp dan belum terintegrasi BPJS.
</footer>
</body>
</html>
