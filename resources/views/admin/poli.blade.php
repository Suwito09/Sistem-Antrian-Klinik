@extends('layouts.app')

@section('content')
<h1>Kelola Poli</h1>
<table>
    <tr><th>Kode</th><th>Nama</th><th>Deskripsi</th><th>Dokter</th><th>Status</th><th>Aksi</th></tr>
    @foreach($polis as $poli)
    <tr>
        <td><strong>{{ $poli->kode }}</strong></td>
        <td>{{ $poli->nama }}</td>
        <td>{{ $poli->deskripsi }}</td>
        <td>{{ $poli->dokters()->count() }}</td>
        <td><span class="badge {{ $poli->aktif ? 'aktif' : 'nonaktif' }}">{{ $poli->aktif ? 'aktif' : 'nonaktif' }}</span></td>
        <td>
            <form class="inline" method="POST" action="{{ route('admin.poli.toggle', $poli) }}">@csrf
                <button type="submit" class="btn kecil ghost">{{ $poli->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
        </td>
    </tr>
    @endforeach
</table>

<h2>Tambah Poli</h2>
<form method="POST" action="{{ route('admin.poli.store') }}" class="kartu">
    @csrf
    <label for="nama">Nama poli</label>
    <input id="nama" name="nama" required maxlength="80" value="{{ old('nama') }}">
    <label for="kode">Kode (unik, mis. UMU)</label>
    <input id="kode" name="kode" required maxlength="10" value="{{ old('kode') }}">
    <label for="deskripsi">Deskripsi</label>
    <input id="deskripsi" name="deskripsi" maxlength="255" value="{{ old('deskripsi') }}">
    <button type="submit">Tambah poli</button>
</form>
<p><a href="{{ route('admin.dokter') }}">Kelola Dokter →</a></p>
@endsection
