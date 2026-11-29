@extends('layouts.app')

@section('content')
<h1>Kelola Dokter</h1>
<table>
    <tr><th>Nama</th><th>Poli</th><th>Jadwal praktik</th><th>Status</th><th>Aksi</th></tr>
    @foreach($dokters as $dokter)
    <tr>
        <td><strong>{{ $dokter->nama }}</strong></td>
        <td>{{ $dokter->poli->nama }}</td>
        <td>{{ $dokter->jadwalLabel() }}</td>
        <td><span class="badge {{ $dokter->aktif ? 'aktif' : 'nonaktif' }}">{{ $dokter->aktif ? 'aktif' : 'nonaktif' }}</span></td>
        <td>
            <form class="inline" method="POST" action="{{ route('admin.dokter.toggle', $dokter) }}">@csrf
                <button type="submit" class="btn kecil ghost">{{ $dokter->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </form>
        </td>
    </tr>
    @endforeach
</table>

<h2>Tambah Dokter</h2>
<form method="POST" action="{{ route('admin.dokter.store') }}" class="kartu">
    @csrf
    <label for="poli_id">Poli</label>
    <select id="poli_id" name="poli_id" required>
        @foreach($polis as $poli)
        <option value="{{ $poli->id }}" @selected(old('poli_id') == $poli->id)>{{ $poli->nama }}</option>
        @endforeach
    </select>
    <label for="nama">Nama dokter</label>
    <input id="nama" name="nama" required maxlength="120" value="{{ old('nama') }}" placeholder="cth: dr. Andi Prasetyo">
    <label for="hari_praktik">Hari praktik</label>
    <input id="hari_praktik" name="hari_praktik" required maxlength="120" value="{{ old('hari_praktik') }}" placeholder="cth: Senin, Rabu, Jumat">
    <label for="jam_mulai">Jam mulai</label>
    <input id="jam_mulai" name="jam_mulai" type="time" required value="{{ old('jam_mulai', '08:00') }}">
    <label for="jam_selesai">Jam selesai</label>
    <input id="jam_selesai" name="jam_selesai" type="time" required value="{{ old('jam_selesai', '12:00') }}">
    <button type="submit">Tambah dokter</button>
</form>
@endsection
