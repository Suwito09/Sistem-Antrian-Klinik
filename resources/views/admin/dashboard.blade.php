@extends('layouts.app')

@section('content')
<h1>Dashboard Admin</h1>
<p class="meta">Antrian tanggal {{ date('d M Y', strtotime($tanggal)) }}</p>
<div class="stat">
    <div class="kartu"><div class="angka">{{ $totalHariIni }}</div><div class="meta">Antrian hari ini</div></div>
    <div class="kartu"><div class="angka">{{ $totalPasien }}</div><div class="meta">Total pasien terdaftar</div></div>
</div>

<table>
    <tr><th>Poli</th><th>Total</th><th>Menunggu</th><th>Dipanggil</th><th>Dilayani</th><th>Selesai</th><th>Dibatalkan</th><th>Sedang dipanggil</th></tr>
    @foreach($perPoli as $row)
    <tr>
        <td><strong>{{ $row['poli']->nama }}</strong></td>
        <td>{{ $row['total'] }}</td>
        <td>{{ $row['menunggu'] }}</td>
        <td>{{ $row['dipanggil'] }}</td>
        <td>{{ $row['dilayani'] }}</td>
        <td>{{ $row['selesai'] }}</td>
        <td>{{ $row['dibatalkan'] }}</td>
        <td>
            @if($row['sedang_dipanggil'])
                <strong>{{ $row['poli']->kode }}-{{ sprintf('%03d', $row['sedang_dipanggil']) }}</strong>
            @else — @endif
        </td>
    </tr>
    @endforeach
</table>

<p style="margin-top:16px">
    <a class="btn kecil" href="{{ route('admin.poli') }}">Kelola Poli</a>
    <a class="btn kecil" href="{{ route('admin.dokter') }}">Kelola Dokter</a>
    <a class="btn kecil" href="{{ route('admin.users') }}">Kelola Pengguna</a>
    <a class="btn kecil" href="{{ route('admin.audit') }}">Audit Log</a>
    <a class="btn kecil ghost" href="{{ route('petugas.board') }}">Papan Antrian</a>
</p>
@endsection
