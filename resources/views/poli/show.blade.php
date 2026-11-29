@extends('layouts.app')

@section('content')
<h1>{{ $poli->nama }}</h1>
<p class="meta">{{ $poli->deskripsi }}</p>

<h2>Dokter</h2>
<div class="grid">
@foreach($dokters as $dokter)
    <div class="kartu">
        <h3>{{ $dokter->nama }}</h3>
        <p class="meta">{{ $dokter->jadwalLabel() }}</p>
    </div>
@endforeach
</div>
@if($dokters->isEmpty())<p class="meta">Belum ada dokter aktif di poli ini.</p>@endif

<h2>Papan Antrian Hari Ini ({{ date('d M Y', strtotime($tanggal)) }})</h2>
@php $dipanggil = $poli->nomorDipanggilHariIni($tanggal); @endphp
<p class="harga">
    @if($dipanggil)
        Sedang dipanggil: <strong>{{ $poli->kode }}-{{ sprintf('%03d', $dipanggil) }}</strong>
    @else
        Belum ada yang dipanggil hari ini
    @endif
</p>
<table>
    <tr><th>Nomor</th><th>Status</th><th>Dipanggil</th></tr>
    @forelse($antrians as $a)
    <tr>
        <td><strong>{{ $a->labelNomor() }}</strong></td>
        <td><span class="badge {{ $a->status }}">{{ $a->status }}</span></td>
        <td>{{ $a->dipanggil_at?->format('H:i') ?? '—' }}</td>
    </tr>
    @empty
    <tr><td colspan="3">Belum ada antrian hari ini.</td></tr>
    @endforelse
</table>

<p style="margin-top:16px">
@auth
    @if(auth()->user()->isPasien())
        <a class="btn" href="{{ route('antrian.ambil', $poli) }}">Ambil nomor antrian</a>
    @endif
@else
    <a class="btn" href="{{ route('login') }}">Masuk untuk ambil nomor</a>
@endauth
</p>
@endsection
